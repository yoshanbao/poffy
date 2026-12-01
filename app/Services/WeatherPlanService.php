<?php

namespace App\Services;

use Carbon\Carbon;

class WeatherPlanService
{
    public const ACTIVITIES = [
        'school' => [
            'label' => 'Going to school',
            'group' => 'Daily routines',
            'focus' => 'Compare rain chances for your journey to class.',
            'metric' => 'precipitation_probability',
            'comparison' => 'a lower chance of rain',
            'note' => 'Allow time for the journey and check school announcements separately.',
        ],
        'commute' => [
            'label' => 'Commuting',
            'group' => 'Daily routines',
            'focus' => 'Compare rain chances before travelling to work or taking public transport.',
            'metric' => 'precipitation_probability',
            'comparison' => 'a lower chance of rain',
            'note' => 'Check local transport and road updates before leaving.',
        ],
        'errands' => [
            'label' => 'Market & errands',
            'group' => 'Daily routines',
            'focus' => 'Compare rain chances while you carry groceries or other supplies.',
            'metric' => 'precipitation_probability',
            'comparison' => 'a lower chance of rain',
            'note' => 'Keep bags covered and check the weather for your return trip.',
        ],
        'laundry' => [
            'label' => 'Doing laundry',
            'group' => 'Daily routines',
            'focus' => 'Look for a lower rain chance before hanging clothes outside.',
            'metric' => 'precipitation_probability',
            'comparison' => 'a lower chance of rain',
            'note' => 'Clothes may need longer to dry, so check the following hours too.',
        ],
        'outdoors' => [
            'label' => 'Playing outdoors',
            'group' => 'Outside time',
            'focus' => 'Compare feels-like temperatures for games outside.',
            'metric' => 'apparent_temperature',
            'comparison' => 'a lower feels-like temperature',
            'note' => 'Look at rain, gusts and UV alongside the temperature.',
        ],
        'exercise' => [
            'label' => 'Walking & jogging',
            'group' => 'Outside time',
            'focus' => 'Compare feels-like temperatures for your walk or jog.',
            'metric' => 'apparent_temperature',
            'comparison' => 'a lower feels-like temperature',
            'note' => 'Plan breaks and check rain, gusts and UV before heading out.',
        ],
        'cycling' => [
            'label' => 'Cycling',
            'group' => 'Outside time',
            'focus' => 'Compare the strongest forecast gusts for your ride.',
            'metric' => 'wind_gusts_10m',
            'comparison' => 'weaker forecast gusts',
            'note' => 'Check the route and rain forecast too. A lower gust reading alone does not establish riding safety.',
        ],
        'picnic' => [
            'label' => 'Picnic & gathering',
            'group' => 'Outside time',
            'focus' => 'Compare rain chances for a meal or gathering outside.',
            'metric' => 'precipitation_probability',
            'comparison' => 'a lower chance of rain',
            'note' => 'Check the full event period and have a covered place available.',
        ],
        'gardening' => [
            'label' => 'Gardening',
            'group' => 'Around home',
            'focus' => 'Compare feels-like temperatures for time in the garden.',
            'metric' => 'apparent_temperature',
            'comparison' => 'a lower feels-like temperature',
            'note' => 'Check rain and UV too. These readings do not show how wet your soil is.',
        ],
        'chores' => [
            'label' => 'Outdoor chores',
            'group' => 'Around home',
            'focus' => 'Compare gusts before sweeping the yard or cleaning outside.',
            'metric' => 'wind_gusts_10m',
            'comparison' => 'weaker forecast gusts',
            'note' => 'Check rain too, and keep lightweight items secure.',
        ],
    ];

    public function compare(array $weather, string $activity, ?string $first, ?string $second): array
    {
        $choice = self::ACTIVITIES[$activity];
        $hours = collect($weather['hours'])->keyBy('time');
        $first = $hours->has($first) ? $first : $hours->keys()->first();
        $second = $hours->has($second) ? $second : $hours->keys()->get(1);
        $selected = collect([$first, $second])->filter()->unique()->map(fn ($time) => $hours->get($time))->values();
        $preferredTime = null;
        $metricLabel = ['precipitation_probability' => 'rain chance', 'apparent_temperature' => 'feels-like temperature', 'wind_gusts_10m' => 'strongest gust'];
        $message = 'Two different hours with readings are needed to compare your options.';
        if ($selected->count() === 2) {
            $readings = $selected->pluck($choice['metric']);
            if (in_array(null, $readings->all(), true)) {
                $message = 'A reading is missing for this comparison. Try another hour.';
            } elseif ($readings[0] == $readings[1]) {
                $message = 'Both options have the same '.$metricLabel[$choice['metric']].'.'.' Check the other clues before choosing.';
            } else {
                $preferred = $selected[$readings[0] < $readings[1] ? 0 : 1];
                $preferredTime = $preferred['time'];
                $message = self::period($preferred['time']).' has '.$choice['comparison'].'. Compare the other clues too.';
            }
        }

        $metrics = [
            'precipitation_probability' => ['term' => 'rain', 'unit' => '%'],
            'apparent_temperature' => ['term' => 'feels', 'unit' => '°C'],
            'wind_gusts_10m' => ['term' => 'gust', 'unit' => ' km/h'],
            'uv_index' => ['term' => 'uv', 'unit' => ''],
        ];
        $metrics = [$choice['metric'] => $metrics[$choice['metric']]] + $metrics;
        $decision = $this->recommend($selected->all(), $activity, $choice['metric'], $metrics[$choice['metric']]['unit']);

        return compact('activity', 'choice', 'hours', 'first', 'second', 'selected', 'message', 'preferredTime', 'metrics', 'decision');
    }

    private function recommend(array $hours, string $activity, string $metric, string $unit): array
    {
        $decision = ['action' => 'Choose two different hours first.', 'reason' => 'Poffy needs two forecast options to suggest a plan.', 'time' => null, 'steps' => [], 'sources' => []];
        if (count($hours) !== 2) return $decision;

        $storms = array_map(fn ($hour) => in_array($hour['weather_code'] ?? null, [95, 96, 99], true), $hours);
        $lightningSource = ['title' => 'Lightning guidance', 'url' => 'https://www.weather.gov/safety/lightning-outdoors'];
        if ($storms[0] && $storms[1]) {
            return array_replace($decision, [
                'action' => 'Stay indoors and reconsider the outdoor part of your plan.',
                'reason' => 'Both selected hours have a thunderstorm forecast.',
                'steps' => ['If you hear thunder, get inside a substantial building or an enclosed vehicle.', self::ACTIVITIES[$activity]['note']],
                'sources' => [$lightningSource],
            ]);
        }
        if (collect($hours)->contains(fn ($hour) => !isset($hour['weather_code'], $hour['precipitation_probability'], $hour[$metric]))) {
            return array_replace($decision, [
                'action' => 'Check another pair of hours.',
                'reason' => 'Some weather clues are missing. Recheck the forecast before deciding.',
                'steps' => in_array(true, $storms, true) ? ['One hour has a thunderstorm forecast. Keep the outdoor part of your plan on hold.'] : [],
                'sources' => in_array(true, $storms, true) ? [$lightningSource] : [],
            ]);
        }

        // These are transparent planning preferences, not official warning thresholds.
        $ranks = array_map(fn ($hour, $storm) => [$storm, $hour['precipitation_probability'] >= 50, $hour[$metric]], $hours, $storms);
        $order = $ranks[0] <=> $ranks[1];
        $chosen = $order === 0 ? null : $hours[$order < 0 ? 0 : 1];
        $other = $order < 0 ? $hours[1] : $hours[0];
        $wet = $chosen ? $chosen['precipitation_probability'] >= 50 : $ranks[0][1];
        $indoorPlan = $wet && !in_array($activity, ['school', 'commute', 'errands'], true);

        $actions = [
            'school' => ['Keep your school things covered and leave time for the journey.', 'Use a covered route and protect your school bag from rain.'],
            'commute' => ['Plan your departure around the suggested hour if your schedule allows.', 'Bring rain cover and check transport updates before leaving.'],
            'errands' => ['Use the suggested hour if it fits your errands, and keep your bags covered.', 'Carry groceries in covered bags, or move flexible errands to another hour.'],
            'laundry' => ['Try hanging clothes outside, and keep an eye on later rain forecasts.', 'Use an indoor or roofed drying space.'],
            'outdoors' => ['Plan a short outdoor game with breaks and an indoor backup.', 'Choose an indoor game or a fully sheltered activity.'],
            'exercise' => ['Plan a walk or jog with breaks and a route you can shorten.', 'Choose an indoor workout or postpone the outdoor session.'],
            'cycling' => ['Consider the suggested hour, then check the route before riding.', 'Choose another way to travel, or move a recreational ride to another hour.'],
            'picnic' => ['Keep a covered backup venue and check the full event period.', 'Move the gathering indoors or to a covered venue.'],
            'gardening' => ['Plan a short gardening session and check the soil before watering.', 'Work on plants under cover and leave open-air gardening for another hour.'],
            'chores' => ['Keep loose items secure while you do the outdoor chores.', 'Do indoor chores first and recheck the forecast for outdoor work.'],
        ];
        $decision['action'] = $actions[$activity][$wet ? 1 : 0];
        $decision['time'] = $chosen['time'] ?? null;
        $decision['reason'] = 'The main planning clues are tied. Either hour has the same priority in this comparison.';
        if ($chosen) {
            $decision['reason'] = 'This hour has '.self::ACTIVITIES[$activity]['comparison'].' ('.$chosen[$metric].$unit.').';
            if ($storms[0] !== $storms[1]) {
                $decision['reason'] = 'The other hour has a thunderstorm forecast. Recheck local conditions before using the suggested hour.';
                $decision['sources'][] = $lightningSource;
            } elseif ($ranks[0][1] !== $ranks[1][1]) {
                $decision['reason'] = 'Rain chance is '.$chosen['precipitation_probability'].'% here and '.$other['precipitation_probability'].'% in the other hour. This suggestion favours the lower rain chance.';
            }
        }
        if (!$chosen && in_array($activity, ['commute', 'errands', 'cycling'], true) && !$wet) {
            $decision['action'] = 'Choose the hour that fits your schedule and check the route before leaving.';
        }
        if ($wet) {
            $decision['reason'] = 'Rain chance is '.$hours[0]['precipitation_probability'].'% and '.$hours[1]['precipitation_probability'].'%. Both options have at least a 50% rain chance, so plan for rain.';
            if (in_array(true, $storms, true)) $decision['reason'] .= ' One hour also has a thunderstorm forecast.';
            if ($indoorPlan) $decision['time'] = null;
        }

        $considered = $decision['time'] ? [$chosen] : $hours;
        $uv = collect($considered)->pluck('uv_index')->filter(fn ($value) => $value !== null)->max();
        if (!$indoorPlan && $uv !== null && $uv >= 3) {
            $decision['steps'][] = 'UV reaches '.$uv.' in this plan. Include shade and sun protection.';
            $decision['sources'][] = ['title' => 'WHO sun protection guidance', 'url' => config('weather-lessons.uv.url')];
        }
        if ($decision['time'] && $chosen['precipitation_probability'] > $other['precipitation_probability']) {
            $decision['steps'][] = 'Rain chance is higher in this hour ('.$chosen['precipitation_probability'].'% versus '.$other['precipitation_probability'].'%). Keep rain cover handy.';
        }
        if ($decision['time'] && isset($chosen['apparent_temperature'], $other['apparent_temperature']) && $chosen['apparent_temperature'] > $other['apparent_temperature']) {
            $decision['steps'][] = 'This hour feels warmer ('.$chosen['apparent_temperature'].'°C versus '.$other['apparent_temperature'].'°C). Keep breaks in your plan.';
        }
        if ($decision['time'] && isset($chosen['wind_gusts_10m'], $other['wind_gusts_10m']) && $chosen['wind_gusts_10m'] > $other['wind_gusts_10m']) {
            $decision['steps'][] = 'Gusts are stronger in this hour ('.$chosen['wind_gusts_10m'].' km/h versus '.$other['wind_gusts_10m'].' km/h). Keep loose items secure.';
        }

        return $decision;
    }

    public static function period(string $time): string
    {
        $end = Carbon::parse($time, 'Asia/Manila');
        $start = $end->copy()->subHour();
        return $start->format('M j, g A').'–'.$end->format($start->isSameDay($end) ? 'g A' : 'M j, g A');
    }
}
