<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WeatherService
{
    public const VARIABLES = ['temperature_2m', 'apparent_temperature', 'precipitation_probability', 'precipitation', 'weather_code', 'cloud_cover', 'wind_speed_10m', 'wind_gusts_10m', 'uv_index'];
    public const CURRENT = ['temperature_2m', 'apparent_temperature', 'relative_humidity_2m', 'is_day', 'precipitation', 'weather_code', 'cloud_cover', 'wind_speed_10m', 'wind_gusts_10m'];
    public const DAILY = ['temperature_2m_max', 'temperature_2m_min', 'apparent_temperature_max', 'precipitation_sum', 'rain_sum', 'showers_sum', 'precipitation_probability_max', 'uv_index_max', 'wind_gusts_10m_max'];

    public function get(array $location): ?array
    {
        if (config('poffy.offline')) return $this->practice($location);

        // Open-Meteo publishes current conditions at quarter-hour intervals.
        $now = now('Asia/Manila');
        $key = 'cagayan-weather:'.$location['code'].':'.intdiv($now->timestamp, 900);
        $cached = Cache::get($key);
        if (is_array($cached)) return $cached;
        if ($cached === false) return null;

        try {
            return Cache::lock($key.':fetching', 12)->block(9, function () use ($key, $location) {
                $cached = Cache::get($key);
                if ($cached !== null) return $cached ?: null;
                $weather = $this->fetch($location);
                $ttl = $weather
                    ? min(900, max(1, Carbon::parse($weather['valid_at'])->addMinutes(30)->timestamp - now()->timestamp))
                    : 45;
                Cache::put($key, $weather ?? false, $ttl);
                return $weather;
            });
        } catch (LockTimeoutException) {
            return Cache::get($key) ?: null;
        }
    }

    private function fetch(array $location): ?array
    {
        try {
            $response = Http::acceptJson()->connectTimeout(2)->timeout(8)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude' => $location['latitude'], 'longitude' => $location['longitude'],
                'timezone' => 'Asia/Manila', 'forecast_days' => 2,
                'temperature_unit' => 'celsius', 'wind_speed_unit' => 'kmh', 'precipitation_unit' => 'mm',
                'current' => implode(',', self::CURRENT),
                'hourly' => implode(',', self::VARIABLES),
                'daily' => implode(',', self::DAILY),
            ]);
            return $response->successful() ? $this->parse($response->json(), $location) : null;
        } catch (\Illuminate\Http\Client\ConnectionException) {
            return null;
        }
    }

    private function parse(mixed $data, array $location): ?array
    {
        if (!is_array($data)) return null;
        $now = now('Asia/Manila');
        $current = $data['current'] ?? [];
        if (!is_array($current)) return null;
        $time = $current['time'] ?? '';
        if (!is_string($time) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $time)) return null;
        try { $valid = Carbon::parse($time, 'Asia/Manila'); } catch (\Exception $e) { return null; }
        if ($valid->format('Y-m-d\TH:i') !== $time || !$valid->isSameDay($now) || $valid->lt($now->copy()->subMinutes(30)) || $valid->gt($now->copy()->addMinutes(15))) return null;
        $current = ['time' => $time, 'interval' => $current['interval'] ?? null] + $this->readings($current, self::CURRENT);
        if ($current['temperature_2m'] === null) return null;

        $daily = $data['daily'] ?? [];
        $dates = is_array($daily['time'] ?? null) ? $daily['time'] : [];
        $dayIndex = array_search($now->toDateString(), $dates, true);
        $today = ['date' => $now->toDateString()] + $this->readings(is_array($daily) ? $daily : [], self::DAILY, $dayIndex === false ? -1 : $dayIndex);
        if (isset($today['temperature_2m_min'], $today['temperature_2m_max']) && $today['temperature_2m_min'] > $today['temperature_2m_max']) {
            $today['temperature_2m_min'] = $today['temperature_2m_max'] = null;
        }

        $hours = [];
        $hourly = $data['hourly'] ?? [];
        $times = is_array($hourly['time'] ?? null) ? $hourly['time'] : [];
        for ($offset = 1; $offset <= 6; $offset++) {
            $hour = $now->copy()->startOfHour()->addHours($offset)->format('Y-m-d\TH:i');
            $index = array_search($hour, $times, true);
            if ($index === false) continue;
            $row = $this->readings($hourly, self::VARIABLES, $index);
            if (count(array_filter($row, fn ($value) => $value !== null))) {
                $hours[] = ['time' => $hour] + $row;
            }
        }

        return $this->snapshot($location, $current, $today, $hours, false);
    }

    private function readings(array $data, array $fields, ?int $index = null): array
    {
        $result = [];
        foreach ($fields as $field) {
            $raw = $data[$field] ?? null;
            $value = $index === null ? $raw : (is_array($raw) ? ($raw[$index] ?? null) : null);
            $result[$field] = $this->validReading($field, $value) ? $value + 0 : null;
        }
        return $result;
    }

    private function validReading(string $field, mixed $value): bool
    {
        if (!is_numeric($value) || !is_finite((float) $value)) return false;
        if (str_contains($field, 'temperature')) return $value >= -90 && $value <= 70;
        if ($value < 0) return false;
        if (str_contains($field, 'probability') || in_array($field, ['cloud_cover', 'relative_humidity_2m'], true)) {
            return $value <= 100;
        }
        return $field !== 'is_day' || in_array($value, [0, 1], true);
    }

    private function snapshot(array $location, array $current, array $today, array $hours, bool $practice): array
    {
        // Flat fields keep older saved-game views compatible. New screens use the timed groups.
        return $current + [
            'precipitation_probability' => $hours[0]['precipitation_probability'] ?? null, 'uv_index' => $hours[0]['uv_index'] ?? null,
            'schema' => 2, 'current' => $current, 'today' => $today, 'hours' => $hours,
            'location' => ['code' => $location['code'], 'name' => $location['name'], 'province' => $location['province'], 'latitude' => $location['latitude'], 'longitude' => $location['longitude']],
            'source' => $practice ? 'Practice example' : 'Open-Meteo', 'practice' => $practice,
            'valid_at' => $practice ? null : Carbon::parse($current['time'], 'Asia/Manila')->toIso8601String(),
            'retrieved_at' => $practice ? null : now('Asia/Manila')->toIso8601String(),
        ];
    }

    private function practice(array $location): array
    {
        $now = now('Asia/Manila');
        $current = ['time' => $now->format('Y-m-d\TH:i'), 'interval' => 900,
            'temperature_2m' => 30, 'apparent_temperature' => 34, 'relative_humidity_2m' => 78,
            'is_day' => 1, 'precipitation' => 0, 'weather_code' => 3, 'cloud_cover' => 75,
            'wind_speed_10m' => 12, 'wind_gusts_10m' => 22];
        $today = ['date' => $now->toDateString(), 'temperature_2m_min' => 24, 'temperature_2m_max' => 32,
            'apparent_temperature_max' => 36, 'precipitation_sum' => 9.2, 'rain_sum' => 4.2, 'showers_sum' => 5,
            'precipitation_probability_max' => 80, 'uv_index_max' => 7, 'wind_gusts_10m_max' => 30];
        $hours = [];
        foreach ([20, 40, 80, 70, 40, 20] as $index => $chance) {
            $hours[] = ['time' => $now->copy()->startOfHour()->addHours($index + 1)->format('Y-m-d\TH:i'),
                'temperature_2m' => [30, 31, 29, 28, 27, 26][$index], 'apparent_temperature' => [34, 35, 33, 31, 29, 28][$index],
                'precipitation_probability' => $chance, 'precipitation' => [0, 0.4, 3.2, 2, 0.2, 0][$index],
                'weather_code' => 61, 'cloud_cover' => 75, 'wind_speed_10m' => 12, 'wind_gusts_10m' => 22, 'uv_index' => 3];
        }
        return $this->snapshot($location, $current, $today, $hours, true);
    }

    public static function condition(int $code): string
    {
        return match ($code) {
            0 => 'Clear sky', 1 => 'Mainly clear', 2 => 'Partly cloudy', 3 => 'Overcast',
            45, 48 => 'Fog', 51, 53, 55 => 'Drizzle', 56, 57 => 'Freezing drizzle',
            61 => 'Light rain', 63 => 'Moderate rain', 65 => 'Heavy rain', 66, 67 => 'Freezing rain',
            71, 73, 75, 77 => 'Snow', 80, 81, 82 => 'Rain showers', 85, 86 => 'Snow showers',
            95, 96, 99 => 'Thunderstorm', default => 'Conditions unavailable',
        };
    }
}
