<?php

namespace App\Services;

use Carbon\Carbon;

class QuestionService
{
    public function generate(array $location, array $weather, array $recentTitles = []): array
    {
        $place = $location['name'];
        $now = $weather['current'];
        $today = $weather['today'];
        $hours = collect($weather['hours']);
        $example = $weather['practice'];
        $night = $now['is_day'] === 0;
        $stamp = Carbon::parse($now['time'])->format('M j, g:i A');
        $reading = $example ? 'Practice readings' : "Saved reading · $stamp PHT";
        $day = $example ? 'Practice readings' : 'Forecast for '.Carbon::parse($today['date'])->format('M j').' PHT';
        $bank = [];
        $openingTitles = [];
        // Store everything the player sees with the question so later forecasts cannot change its answer.
        $add = function ($topic, $title, $prompt, $evidence, $answer, $choices, $why, $when, bool $opening = false) use (&$bank, &$openingTitles, $place) {
            if ($opening) $openingTitles[$title] = true;
            shuffle($choices);
            $bank[$topic][] = [
                'topic' => $topic, 'title' => $title, 'question' => $prompt, 'evidence' => $evidence,
                'choices' => $choices, 'correct' => array_search($answer, $choices, true),
                'friend_reply' => true, 'explanation' => $why, 'data_label' => "$place · $when",
                'lesson' => config('weather-lessons.'.$topic), 'weather_based' => true,
            ];
        };

        $air = $now['temperature_2m'];
        $feels = $now['apparent_temperature'];
        if ($feels !== null) {
            $clue = ['Air' => "$air °C", 'Feels like' => "$feels °C"];
            $options = ['It will feel warmer.', 'It will feel cooler.', 'It will feel about the same.'];
            $answer = $options[$feels > $air ? 0 : ($feels < $air ? 1 : 2)];
            $why = "The town’s air reading was $air °C and its feels-like reading was $feels °C.";
            $add('temperature', $night ? 'A walk after dark' : 'Walking to the market', 'A friend asks, “When we step outside, will it feel warmer or cooler than the thermometer says?”',
                $clue, $answer, $options, $why, $reading);
            $options = ['The air and feels-like readings match.', 'The air reading is higher.', 'The feels-like reading is higher.'];
            $add('temperature', 'A message from home', 'A friend texts, “My weather card has two temperatures. Which one is higher?”',
                $clue, $options[$air == $feels ? 0 : ($air > $feels ? 1 : 2)], $options, $why, $reading);
        }

        $wetHours = $hours->whereNotNull('precipitation_probability')->values();
        if ($first = $wetHours->first()) {
            $p = $first['precipitation_probability'];
            $period = $this->period($first['time']);
            $label = $example ? 'Practice readings · '.$period : $period;
            $clue = ['Chance of rain' => "$p%"];
            $options = ['Let’s take the covered path.', 'The usual path fits your rule.', 'We need the rain chance before choosing.'];
            $add('rain', 'Walking with a parcel', 'A friend has a paper parcel. “I take the covered path if there’s at least a 50% chance of rain. Which way today?”',
                $clue, $options[$p >= 50 ? 0 : 1], $options, "$p% ".($p >= 50 ? 'reaches' : 'is below')." the cutoff your friend chose for this walk.", $label);
            if ($second = $wetHours->get(1)) {
                $q = $second['precipitation_probability'];
                $later = $this->period($second['time']);
                $options = ['Go in the first hour.', 'Go in the second hour.', 'Either hour has the same rain chance.'];
                $add('rain', 'Picking a delivery time', 'A friend is delivering books. “I can go in either hour. Which has the lower chance of rain?”',
                    [$period => "$p%", $later => "$q%"], $options[$p < $q ? 0 : ($q < $p ? 1 : 2)], $options,
                    "The first hour has a $p% chance of rain and the next has a $q% chance.", $reading);
            }
        }

        $amountHours = $hours->whereNotNull('precipitation')->values();
        if ($first = $amountHours->first()) {
            $amount = $first['precipitation'];
            $when = $this->period($first['time']);
            if ($second = $amountHours->get(1)) {
                $laterAmount = $second['precipitation'];
                $later = $this->period($second['time']);
                $choices = ['The first hour looks wetter.', 'The second hour looks wetter.', 'Both hours have the same amount forecast.'];
                $add('rain', 'The rain gauge', 'A friend is tracking rain for school. “When does the forecast expect more water in our rain gauge?”',
                    [$when => "$amount mm", $later => "$laterAmount mm"],
                    $choices[$amount > $laterAmount ? 0 : ($laterAmount > $amount ? 1 : 2)], $choices,
                    "The forecast gives $amount mm for the first hour and $laterAmount mm for the second. Millimetres measure the water expected.", $reading);
            } else {
                $choices = ['That amount is for the hour shown.', 'That amount covers the whole day.', 'Expect that amount every hour today.'];
                $add('rain', 'The weather notebook', 'A classmate asks, “I’m writing down this hourly rain amount. How much time does it cover?”',
                    ['Expected precipitation' => "$amount mm"], $choices[0], $choices, "$amount mm is the total expected during this one hour.",
                    ($example ? 'Practice readings · ' : '').$when);
            }
        }

        $high = $today['temperature_2m_max'];
        $low = $today['temperature_2m_min'];
        if ($high !== null && $low !== null) {
            $choices = ["From $low to $high °C.", 'From '.($low - 2)." to $high °C.", "From $low to ".($high + 2).' °C.'];
            $add('planning', 'The class weather board', 'Poffy’s classmate texts, “I’m writing today’s coolest and warmest temperatures. What range should I put?”',
                ['Daily low' => "$low °C", 'Daily high' => "$high °C"], $choices[0], $choices,
                "The low of $low °C and the high of $high °C mark the two ends of the day’s forecast.", $day);
        }
        $temps = $hours->whereNotNull('temperature_2m')->values();
        if ($temps->count() >= 2) {
            [$first, $second] = $temps->take(2)->all();
            $a = $first['temperature_2m'];
            $b = $second['temperature_2m'];
            $firstTime = Carbon::parse($first['time']);
            $secondTime = Carbon::parse($second['time']);
            $clue = [$firstTime->format('M j, g A') => "$a °C", $secondTime->format('M j, g A') => "$b °C"];
            $firstTime = $firstTime->format('g A');
            $secondTime = $secondTime->format('g A');
            $options = ["Let’s go at $firstTime. It looks cooler.", "Let’s go at $secondTime. It looks cooler.", 'Either time looks just as warm.'];
            $add('planning', 'Waiting for a ride', 'Poffy’s friend asks, “We can take either bus. When will it be cooler at the bus stop?”',
                $clue, $options[$a < $b ? 0 : ($b < $a ? 1 : 2)], $options, "At $firstTime the forecast is $a °C. At $secondTime it is $b °C.", $reading, true);
            $options = ['It looks warmer on the way home.', 'It looks cooler on the way home.', 'Both trips look just as warm.'];
            $add('planning', 'The return trip', "A friend asks, “We leave at $firstTime and return at $secondTime. How will the temperature change?”",
                $clue, $options[$b > $a ? 0 : ($b < $a ? 1 : 2)], $options, "The forecast changes from $a °C to $b °C between the two trips.", $reading);
        }

        $uv = $today['uv_index_max'];
        $uvHours = $hours->whereNotNull('uv_index');
        $uvHour = $uvHours->firstWhere('time', $today['date'].'T08:00') ?? $uvHours->first();
        if ($uv !== null) {
            $clue = ['Peak UV for the day' => $uv];
            $choices = ['Check UV for the hour we’ll be outside.', 'Use this daily peak for our entire picnic.', 'Use the air temperature at lunchtime.'];
            $add('uv', 'A picnic invitation', 'A friend texts Poffy, “I found the day’s highest UV. How can I tell how strong the sun will be during our picnic?”',
                $clue, $choices[0], $choices, "The peak of $uv is the highest UV forecast that day. Check the hourly UV for the picnic.", $day);
        }
        if ($uvHour) {
            $hourUV = $uvHour['uv_index'];
            $period = $this->period($uvHour['time']);
            $label = ($example ? 'Practice readings · ' : '').$period;
            $choices = ['It’s below our shade target.', 'It’s right at our shade target.', 'It’s above our shade target.'];
            $add('uv', 'Choosing a bench', 'A friend asks, “Our club books the shaded bench when UV reaches 3. How does our hour look?”',
                ['UV for the hour' => $hourUV], $choices[$hourUV < 3 ? 0 : ($hourUV == 3 ? 1 : 2)], $choices,
                "The average UV forecast for this hour is $hourUV. The club checks it against 3.", $label);
            if ($uv !== null && $hourUV <= $uv && str_starts_with($uvHour['time'], $today['date'].'T')) {
                $choices = $hourUV < $uv
                    ? ["About $hourUV for our hour.", "About $uv throughout our hour.", "It stays near $hourUV all day."]
                    : ["About $hourUV for our hour.", "Our hour is below $uv.", 'Only the daily peak is available.'];
                $add('uv', 'The sun on our route', 'A friend asks, “My phone shows the day’s peak UV. What number should I use for this hour outside?”',
                    ['Average UV for our hour' => $hourUV, 'Daily peak UV' => $uv], $choices[0], $choices,
                    "Use the hourly average of $hourUV for that time outside. The day’s peak is $uv.", $label, true);
            }
        }

        $gust = $now['wind_gusts_10m'];
        if ($gust !== null) {
            $choices = ['It’s below our clip rule.', 'It’s exactly at our clip rule.', 'It’s above our clip rule.'];
            $add('wind', 'Posters at the market', 'A friend asks, “We clip our posters down when gusts reach 20 km/h. Where does this reading fall?”',
                ['Recent gust' => "$gust km/h"], $choices[$gust < 20 ? 0 : ($gust == 20 ? 1 : 2)], $choices,
                "The gust was $gust km/h. The market team uses clips from 20 km/h upward.", $reading);
            if (($wind = $now['wind_speed_10m']) !== null) {
                $choices = ['The wind between gusts is stronger.', 'The gust is stronger.', 'Both readings are equally strong.'];
                $add('wind', 'A loose sign', 'A friend is holding a sign. “Which looks stronger on the weather card, the usual wind or a short gust?”',
                    ['Usual wind' => "$wind km/h", 'Recent gust' => "$gust km/h"], $choices[$wind > $gust ? 0 : ($gust > $wind ? 1 : 2)], $choices,
                    "The wind reading is $wind km/h and the gust reading is $gust km/h. A gust is a brief burst of wind.", $reading);
            }
        }
        $gustHours = $hours->whereNotNull('wind_gusts_10m')->values();
        if ($gustHours->count() >= 2) {
            [$first, $second] = $gustHours->take(2)->all();
            $a = $first['wind_gusts_10m'];
            $b = $second['wind_gusts_10m'];
            $choices = ['Hang it in the first hour.', 'Hang it in the second hour.', 'Either hour has the same peak gust.'];
            $add('wind', 'Putting up a banner', 'A friend asks Poffy, “We can hang the banner in either hour. When are gentler gusts forecast?”',
                [$this->period($first['time']) => "$a km/h", $this->period($second['time']) => "$b km/h"],
                $choices[$a < $b ? 0 : ($b < $a ? 1 : 2)], $choices, "The strongest gust forecast for the first hour is $a km/h. For the second it is $b km/h.", $reading);
        } elseif ($gustHours->isNotEmpty() && $gust === null) {
            $hour = $gustHours->first();
            $peak = $hour['wind_gusts_10m'];
            $choices = ['It’s the strongest gust forecast for that hour.', 'It’s the usual wind speed throughout that hour.', 'It’s the strongest gust forecast all day.'];
            $add('wind', 'Checking the bunting', 'A friend asks, “My weather card shows an hourly gust. What does that tell us about the wind on our bunting?”',
                ['Forecast gust' => "$peak km/h"], $choices[0], $choices, "The strongest brief burst expected in the hour is $peak km/h.",
                ($example ? 'Practice readings · ' : '').$this->period($hour['time']));
        }

        $this->addOutingQuestions($weather, $add, $reading, $day);

        $topics = array_keys($bank);
        shuffle($topics);
        $priority = match (true) {
            $now['precipitation'] > 0 || in_array($now['weather_code'], [51,53,55,61,63,65,80,81,82,95,96,99], true) => 'rain',
            $gust >= 30 => 'wind', $night => 'planning', default => null,
        };
        if ($priority && isset($bank[$priority])) {
            $topics = array_merge([$priority], array_diff($topics, [$priority]));
        }
        $result = [];
        $seen = array_flip($recentTitles);
        foreach ($topics as $topic) {
            $variants = $bank[$topic];
            shuffle($variants);
            // Try new titles first. Among equally fresh options, open with the outing scenarios.
            usort($variants, function ($a, $b) use ($seen, $openingTitles) {
                $recency = ($seen[$b['title']] ?? PHP_INT_MAX) <=> ($seen[$a['title']] ?? PHP_INT_MAX);
                return $recency ?: isset($openingTitles[$b['title']]) <=> isset($openingTitles[$a['title']]);
            });
            $result[] = $variants[0];
        }
        return $result;
    }

    private function addOutingQuestions(array $weather, callable $add, string $reading, string $label): void
    {
        $day = $weather['today'];
        $date = $day['date'];
        // A daily peak only belongs beside a reading from the same Philippine date.
        $hours = collect($weather['hours'])->filter(fn ($row) => str_starts_with($row['time'], $date.'T'));

        // Prefer the school run if it is in the forecast. Otherwise use an hour the API actually returned.
        $outingHour = function (string $field) use ($hours, $date) {
            $available = $hours->whereNotNull($field);
            return $available->firstWhere('time', $date.'T08:00') ?? $available->first();
        };

        $hour = $outingHour('temperature_2m');
        $high = $day['temperature_2m_max'];
        if ($hour && $high !== null && $hour['temperature_2m'] <= $high) {
            $clock = Carbon::parse($hour['time'])->format('g A');
            $air = $hour['temperature_2m'];
            $title = $clock === '8 AM' ? 'Walking to school' : 'Walking to the stop';
            $reply = "Around $air °C on our walk.";
            $choices = $air < $high
                ? [$reply, "Around $high °C when we leave.", "Around $air °C all day, even at its warmest."]
                : [$reply, "Cooler than $high °C when we leave.", 'We only know the high. The hour is missing.'];
            $add('temperature', $title, "A friend asks Poffy, “It could reach $high °C today. How warm will it be on our walk at $clock?”",
                ["Air at $clock" => "$air °C", 'High for the day' => "$high °C"], $reply, $choices,
                "At $clock the forecast is $air °C. The daily high of $high °C is the warmest point expected across the day.", $label, true);
        } elseif ($weather['current']['apparent_temperature'] === null) {
            $air = $weather['current']['temperature_2m'];
            $choices = ['It was still below 30 °C.', 'It was exactly 30 °C.', 'It was already above 30 °C.'];
            $add('temperature', 'A message from the market', 'A friend texts Poffy, “Is it 30 °C at the market right now?”',
                ['Air at the last reading' => "$air °C"], $choices[$air < 30 ? 0 : ($air == 30 ? 1 : 2)], $choices,
                "The town reading was $air °C when Poffy checked.", $reading, true);
            $choices = ['Check the hourly temperature for the return trip.', "Plan for $air °C on the return trip too.", "Use $air °C as the high for the whole day."];
            $add('temperature', 'The ride home', 'A friend asks, “This is the temperature on our way out. How can we tell how warm it will be when we come back?”',
                ['Air at the last reading' => "$air °C"], $choices[0], $choices,
                "$air °C describes the time Poffy checked. Look up the hour you plan to return.", $reading);
        }

        $hour = $outingHour('precipitation_probability')
            ?? collect($weather['hours'])->first(fn ($row) => $row['precipitation_probability'] !== null);
        if ($hour) {
            $period = $this->period($hour['time']);
            $chance = $hour['precipitation_probability'];
            $peak = $day['precipitation_probability_max'];
            $evidence = ['Rain chance for our walk' => "$chance%"];
            $choices = ['Rain looks more likely on our walk.', 'A dry walk looks more likely.', 'Rain and dry weather look equally likely.'];
            [$answer, $why] = match (true) {
                $chance > 50 => [$choices[0], "$chance% is more than half, so rain looks more likely during the walk."],
                $chance < 50 => [$choices[1], "$chance% is less than half, so dry weather looks more likely during the walk."],
                default => [$choices[2], 'A 50% chance gives rain and dry weather equal odds for the walk.'],
            };
            if (str_starts_with($hour['time'], $date.'T') && $peak !== null && $peak >= $chance) {
                $evidence['Highest hourly chance today'] = "$peak%";
                $why .= " The $peak% is the highest hourly chance that day.";
            }
            $title = str_ends_with($hour['time'], 'T08:00') ? 'On the way to school' : 'On the way to the stop';
            $add('rain', $title, 'Poffy’s friend checks the hour of their walk. “Do you think we’ll get wet on the way?”',
                $evidence, $answer, $choices, $why, ($weather['practice'] ? 'Practice readings · ' : '').$period, true);
        }

        $hour = $outingHour('wind_gusts_10m');
        $peak = $day['wind_gusts_10m_max'];
        if ($hour && $peak !== null && $hour['wind_gusts_10m'] <= $peak) {
            $gust = $hour['wind_gusts_10m'];
            $hourOfDay = Carbon::parse($hour['time'])->hour;
            $daytime = $hourOfDay >= 7 && $hourOfDay <= 18;
            $prompt = $daytime
                ? 'We’re hanging the banner during this hour. Should we expect the day’s strongest gust?'
                : 'Our banner is still up. Do the gusts in this hour reach the day’s strongest gust?';
            $reply = $gust < $peak ? "Around $gust km/h this hour. The day’s peak is stronger." : "Yes. Both readings give gusts of $gust km/h.";
            $choices = $gust < $peak
                ? [$reply, "Yes. Expect the peak of $peak km/h then.", "Expect gusts of only $gust km/h all day."]
                : [$reply, "Gusts should be gentler than $peak km/h then.", 'We’ll need an hourly forecast to tell.'];
            $add('wind', 'The class banner', "Poffy’s friend asks, “{$prompt}”",
                [($daytime ? 'Gusts during setup' : 'Gusts in this hour') => "$gust km/h", 'Strongest gust forecast today' => "$peak km/h"], $reply, $choices,
                "The strongest burst expected in this hour is $gust km/h. If the banner stays up, check the next hours too.",
                ($weather['practice'] ? 'Practice readings · ' : '').$this->period($hour['time']), true);
        }
    }

    private function period(string $time): string
    {
        $end = Carbon::parse($time);
        $start = $end->copy()->subHour();
        return $start->format('M j, g A').'–'.$end->format($start->isSameDay($end) ? 'g A' : 'M j, g A').' PHT';
    }
}
