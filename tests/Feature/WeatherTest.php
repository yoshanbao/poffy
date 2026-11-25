<?php

namespace Tests\Feature;

use App\Services\LocationService;
use App\Services\QuestionService;
use App\Services\WeatherService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->freezeTime();
    }

    public function test_forecast_uses_requested_variables_and_caches_for_fifteen_minutes(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response($this->forecast())]);
        $location = config('poffy.locations.021529000') + ['code' => '021529000'];
        $service = app(WeatherService::class);
        $weather = $service->get($location);
        $this->assertFalse($weather['practice']);
        $this->assertSame(35, $weather['apparent_temperature']);
        $service->get($location);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['timezone'] === 'Asia/Manila'
            && $request['forecast_days'] === 2 && str_contains($request['hourly'], 'uv_index')
            && str_contains($request['current'], 'relative_humidity_2m')
            && str_contains($request['daily'], 'precipitation_sum')
            && $request['latitude'] === $location['latitude'] && $request['longitude'] === $location['longitude']);
        $this->travel(16)->minutes();
        $service->get($location);
        Http::assertSentCount(2);
    }

    public function test_malformed_forecast_is_unavailable(): void
    {
        Http::fake(['*' => Http::response(['hourly' => ['time' => [now()->format('Y-m-d\TH:00')]]])]);
        $weather = app(WeatherService::class)->get(config('poffy.locations.021529000') + ['code' => '021529000']);
        $this->assertNull($weather);
    }

    public function test_api_connection_failure_leaves_live_weather_unavailable(): void
    {
        Http::fake(fn () => Http::failedConnection());
        $location = app(LocationService::class)->find('021529000');
        $this->assertFalse($location['verified_online']);
        $this->assertSame('Tuguegarao City', $location['name']);
        $this->assertNull(app(WeatherService::class)->get($location));
    }

    public function test_outage_is_shared_briefly_then_the_town_recovers(): void
    {
        $this->travelTo(now()->setTime(9, 2));
        $location = app(LocationService::class)->find('021529000');
        Http::fake(['*' => Http::sequence()->pushStatus(503)->push($this->forecast())]);
        $service = app(WeatherService::class);
        $this->assertNull($service->get($location));
        $this->assertNull($service->get($location));
        Http::assertSentCount(1);
        $this->travel(50)->seconds();
        $this->assertNotNull($service->get($location));
        Http::assertSentCount(2);
    }

    public function test_town_directory_and_forecast_points_are_available_without_a_network_request(): void
    {
        $service = app(LocationService::class);
        $this->assertCount(29, $service->all()['places']);
        $this->assertSame('Tuguegarao City', $service->find('021529000')['name']);
        Http::assertNothingSent();
    }

    public function test_generated_questions_have_unique_titles_and_cover_all_topics(): void
    {
        config(['poffy.offline' => true]);
        $location = app(LocationService::class)->find('021529000');
        $weather = app(WeatherService::class)->get($location);
        $questions = app(QuestionService::class)->generate($location, $weather);
        $this->assertCount(5, $questions);
        $this->assertCount(5, array_unique(array_column($questions, 'title')));
        $this->assertCount(5, array_unique(array_column($questions, 'topic')));
        foreach ($questions as $question) {
            $this->assertGreaterThanOrEqual(2, count($question['choices']));
            $this->assertSame(count($question['choices']), count(array_unique($question['choices'])));
            $this->assertArrayHasKey($question['correct'], $question['choices']);
            $this->assertStringNotContainsString('{place}', $question['question']);
            $this->assertStringStartsWith('https://', $question['lesson']['url']);
        }
    }

    public function test_reward_weights_preserve_the_proposals_exact_probabilities(): void
    {
        $rewards = config('poffy.rewards');
        $this->assertSame(2000000000, array_sum(array_column($rewards, 'weight')));
        foreach ($rewards as $reward) {
            $probability = $reward['weight'] / 2000000000 * 100;
            $this->assertEqualsWithDelta((float) $reward['chance'], $probability, 0.0000000001);
        }
        $this->assertSame(3, $rewards['aaron']['weight']);
    }

    public function test_each_town_has_its_own_request_and_cached_forecast(): void
    {
        Http::fake(function ($request) {
            $forecast = $this->forecast();
            $forecast['current']['temperature_2m'] = $request['latitude'] > 18 ? 23 : 31;
            return Http::response($forecast);
        });
        $service = app(WeatherService::class);
        $tuguegarao = config('poffy.locations.021529000') + ['code' => '021529000'];
        $aparri = config('poffy.locations.021505000') + ['code' => '021505000'];
        $first = $service->get($tuguegarao);
        $second = $service->get($aparri);
        $this->assertSame(31, $first['current']['temperature_2m']);
        $this->assertSame(23, $second['current']['temperature_2m']);
        $this->assertSame('021505000', $second['location']['code']);
        $service->get($tuguegarao);
        Http::assertSentCount(2);
    }

    public function test_forecast_rolls_over_at_manila_midnight_and_labels_tomorrow_hours(): void
    {
        $this->travelTo(now('Asia/Manila')->setTime(23, 55));
        Http::fake(fn () => Http::response($this->forecast()));
        $location = config('poffy.locations.021529000') + ['code' => '021529000'];
        $service = app(WeatherService::class);
        $before = $service->get($location);
        $this->assertFalse($before['practice']);
        $this->assertSame(now()->addDay()->format('Y-m-d').'T00:00', $before['hours'][0]['time']);
        $this->travel(6)->minutes();
        $after = $service->get($location);
        $this->assertNotSame($before['today']['date'], $after['today']['date']);
        $this->assertSame(now()->format('Y-m-d').'T01:00', $after['hours'][0]['time']);
        Http::assertSentCount(2);
    }

    public function test_missing_or_stale_readings_are_never_presented_as_live_weather(): void
    {
        $location = config('poffy.locations.021529000') + ['code' => '021529000'];
        $data = $this->forecast();
        $data['current']['time'] = now()->subHours(3)->format('Y-m-d\TH:i');
        Http::fake(['*' => Http::response($data)]);
        $this->assertNull(app(WeatherService::class)->get($location));
    }

    public function test_bad_optional_data_is_omitted_while_good_values_and_zeroes_survive(): void
    {
        $location = app(LocationService::class)->find('021529000');
        $data = $this->forecast();
        $data['daily']['rain_sum'] = 'not a list';
        $data['hourly']['temperature_2m'] = 'not a list';
        $data['hourly']['time'] = null;
        $data['current']['relative_humidity_2m'] = 150;
        $data['current']['precipitation'] = 0;
        Http::fake(['*' => Http::response($data)]);
        $weather = app(WeatherService::class)->get($location);
        $this->assertNull($weather['today']['rain_sum']);
        $this->assertNull($weather['current']['relative_humidity_2m']);
        $this->assertSame(0, $weather['current']['precipitation']);
        $this->assertSame([], $weather['hours']);
        $this->assertNotContains('rain', array_column(app(QuestionService::class)->generate($location, $weather), 'topic'));
    }

    public function test_rain_decision_changes_with_the_towns_hour_and_prioritizes_wet_conditions(): void
    {
        config(['poffy.offline' => true]);
        $this->travelTo(now('Asia/Manila')->setTime(7, 15));
        $place = app(LocationService::class)->find('021529000');
        $weather = app(WeatherService::class)->get($place);
        $weather['current']['weather_code'] = 61;
        $weather['today']['precipitation_probability_max'] = 100;
        foreach ([100 => 'Rain looks more likely', 67 => 'Rain looks more likely', 50 => 'Rain and dry weather look equally likely', 0 => 'A dry walk looks more likely'] as $chance => $meaning) {
            $weather['hours'][0]['precipitation_probability'] = $chance;
            $question = app(QuestionService::class)->generate($place, $weather)[0];
            $this->assertTrue($question['friend_reply']);
            $this->assertSame('rain', $question['topic']);
            $this->assertSame("$chance%", $question['evidence']['Rain chance for our walk']);
            $this->assertStringStartsWith($meaning, $question['choices'][$question['correct']]);
        }
    }

    public function test_overnight_walk_uses_its_own_hour_when_todays_peak_is_from_another_date(): void
    {
        config(['poffy.offline' => true]);
        $this->travelTo(now('Asia/Manila')->setTime(23, 45));
        $place = app(LocationService::class)->find('021528000');
        $weather = app(WeatherService::class)->get($place);
        $weather['hours'] = array_slice($weather['hours'], 1);
        $weather['today']['precipitation_probability_max'] = 99;
        $questions = collect(app(QuestionService::class)->generate($place, $weather))->keyBy('topic');
        $rain = $questions['rain'];
        $this->assertSame(['Rain chance for our walk' => '40%'], $rain['evidence']);
        $this->assertStringContainsString(now()->addDay()->format('M j').', 12 AM–1 AM', $rain['data_label']);
        $this->assertStringNotContainsString('99%', $rain['explanation']);
        $this->assertNotContains('The class banner', $questions->pluck('title')->all());
    }

    public function test_matching_hourly_and_daily_peaks_have_one_clear_reply(): void
    {
        config(['poffy.offline' => true]);
        $this->travelTo(now()->setTime(7, 0));
        $place = app(LocationService::class)->find('021528000');
        $weather = app(WeatherService::class)->get($place);
        $weather['today']['temperature_2m_max'] = $weather['hours'][0]['temperature_2m'] = 30;
        $weather['today']['wind_gusts_10m_max'] = $weather['hours'][0]['wind_gusts_10m'] = 0;
        $questions = collect(app(QuestionService::class)->generate($place, $weather))->keyBy('topic');
        foreach (['temperature' => 'Around 30 °C on our walk.', 'wind' => 'Yes. Both readings give gusts of 0 km/h.'] as $topic => $reply) {
            $question = $questions[$topic];
            $this->assertCount(3, array_unique($question['choices']));
            $this->assertSame($reply, $question['choices'][$question['correct']]);
        }
    }

    public function test_three_full_trails_offer_fresh_conversations_with_three_distinct_replies(): void
    {
        config(['poffy.offline' => true]);
        $this->travelTo(now()->setTime(7, 0));
        $place = app(LocationService::class)->find('021528000');
        $weather = app(WeatherService::class)->get($place);
        $seen = [];
        $service = app(QuestionService::class);
        for ($trail = 0; $trail < 3; $trail++) {
            $questions = $service->generate($place, $weather, $seen);
            $titles = array_column($questions, 'title');
            $this->assertCount(5, $titles);
            $this->assertSame([], array_intersect($titles, $seen));
            foreach ($questions as $question) {
                $this->assertTrue($question['friend_reply']);
                $this->assertStringContainsString('“', $question['question']);
                $this->assertCount(3, array_unique($question['choices']));
                $this->assertArrayHasKey($question['correct'], $question['choices']);
                $this->assertLessThanOrEqual(2, count($question['evidence']));
            }
            $seen = array_merge($titles, $seen);
        }
    }

    public function test_two_rainfall_amounts_can_teach_an_hourly_decision_without_rain_probability(): void
    {
        config(['poffy.offline' => true]);
        $this->travelTo(now()->setTime(9, 30));
        $place = app(LocationService::class)->find('021505000');
        $weather = app(WeatherService::class)->get($place);
        $weather['hours'] = array_slice($weather['hours'], 0, 2);
        foreach (array_keys($weather['hours']) as $index) {
            $weather['hours'][$index]['precipitation_probability'] = null;
        }
        foreach ([[0, 4, 'The second hour looks wetter.'], [4, 0, 'The first hour looks wetter.'], [0, 0, 'Both hours have the same amount forecast.']] as [$first, $second, $reply]) {
            $weather['hours'][0]['precipitation'] = $first;
            $weather['hours'][1]['precipitation'] = $second;
            $question = collect(app(QuestionService::class)->generate($place, $weather))->firstWhere('topic', 'rain');
            $this->assertSame('The rain gauge', $question['title']);
            $this->assertSame(["$first mm", "$second mm"], array_values($question['evidence']));
            $this->assertStringContainsString('9 AM–10 AM PHT', array_key_first($question['evidence']));
            $this->assertSame($reply, $question['choices'][$question['correct']]);
        }
    }

    public function test_banner_uses_the_hourly_gust_window_and_uv_uses_the_average_for_the_same_hour(): void
    {
        config(['poffy.offline' => true]);
        $this->travelTo(now()->setTime(7, 0));
        $place = app(LocationService::class)->find('021528000');
        $weather = app(WeatherService::class)->get($place);
        $questions = collect(app(QuestionService::class)->generate($place, $weather))->keyBy('topic');
        foreach (['wind' => 'Gusts during setup', 'uv' => 'Average UV for our hour'] as $topic => $clue) {
            $this->assertArrayHasKey($clue, $questions[$topic]['evidence']);
            $this->assertStringContainsString('7 AM–8 AM PHT', $questions[$topic]['data_label']);
        }
    }

    public function test_temperature_only_forecast_has_a_second_conversation_about_planning_a_return_trip(): void
    {
        $place = app(LocationService::class)->find('021528000');
        Http::fake(['*' => Http::response(['current' => ['time' => now()->format('Y-m-d\TH:i'), 'temperature_2m' => 28]])]);
        $snapshot = app(WeatherService::class)->get($place);
        $service = app(QuestionService::class);
        $first = $service->generate($place, $snapshot);
        $second = $service->generate($place, $snapshot, array_column($first, 'title'));
        $this->assertCount(1, $first);
        $this->assertCount(1, $second);
        $this->assertNotSame($first[0]['title'], $second[0]['title']);
        $this->assertSame('The ride home', $second[0]['title']);
        $this->assertSame(['Air at the last reading' => '28 °C'], $second[0]['evidence']);
        $this->assertSame('Check the hourly temperature for the return trip.', $second[0]['choices'][$second[0]['correct']]);
    }

    private function forecast(): array
    {
        $hourly = ['time' => []];
        foreach (range(0, 47) as $hour) {
            $hourly['time'][] = now('Asia/Manila')->startOfDay()->addHours($hour)->format('Y-m-d\\TH:i');
            foreach (WeatherService::VARIABLES as $variable) $hourly[$variable][] = 35;
        }
        $current = ['time' => now('Asia/Manila')->format('Y-m-d\\TH:i'), 'interval' => 900];
        foreach (WeatherService::CURRENT as $variable) $current[$variable] = $variable === 'is_day' ? 1 : 35;
        $daily = ['time' => [now('Asia/Manila')->toDateString(), now('Asia/Manila')->addDay()->toDateString()]];
        foreach (WeatherService::DAILY as $variable) $daily[$variable] = [35, 35];
        return compact('hourly', 'current', 'daily');
    }
}
