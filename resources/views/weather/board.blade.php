@php
    $current = $weather['current'];
    $day = $weather['today'];
    $hours = collect($weather['hours']);
    $rainHours = $hours->whereNotNull('precipitation_probability');
    $firstRain = $rainHours->first();
    $driest = $rainHours->sortBy('precipitation_probability')->first();
    $sample = $weather['practice'];
    $value = fn ($number, $unit = '') => $number === null ? 'Unavailable' : round($number, 1).$unit;
    $rainTotal = isset($day['rain_sum'], $day['showers_sum']) ? $day['rain_sum'] + $day['showers_sum'] : null;
    $stamp = \Carbon\Carbon::parse($current['time'])->format('M j, g:i A');
    $period = function ($time) use ($day) {
        $end = \Carbon\Carbon::parse($time);
        $start = $end->copy()->subHour();
        $startLabel = $start->format($start->toDateString() === $day['date'] ? 'g A' : 'M j, g A');
        return $startLabel.'–'.$end->format($start->isSameDay($end) ? 'g A' : 'M j, g A');
    };
@endphp
<section class="weather-board station-board" aria-label="Weather in {{ $locationName }}">
    <div class="station-current">
        <div class="station-current-text">
            <p class="station-source">{{ $sample ? 'Example weather' : (($saved ?? false) ? 'Saved town forecast' : 'Town forecast') }}</p>
            <h2 tabindex="-1">{{ \App\Services\WeatherService::condition($current['weather_code'] ?? -1) }}</h2>
            <p class="station-degrees">{{ $value($current['temperature_2m']) }}<span>°C</span></p>
            @if($current['apparent_temperature'] !== null)
                <p class="station-feels">Feels like <strong>{{ $value($current['apparent_temperature'], ' °C') }}</strong></p>
            @endif
        </div>
        <p class="station-reading-time">{{ $sample ? 'Classroom example' : 'Model estimate' }} · {{ $stamp }} PHT</p>
    </div>
    @if(isset($plan))
        @include('weather.planner')
    @endif
    <div class="station-day">
        <h3>{{ \Carbon\Carbon::parse($day['date'])->format('M j') }} · Day forecast</h3>
        <dl>
            <div><dt>High</dt><dd>{{ $value($day['temperature_2m_max'], '°C') }}</dd></div>
            <div><dt>Low</dt><dd>{{ $value($day['temperature_2m_min'], '°C') }}</dd></div>
            <div><dt><x-weather-term term="amount" label="Rain + showers" /></dt><dd>{{ $value($rainTotal, ' mm') }}</dd></div>
        </dl>
    </div>
    @if($firstRain && !isset($plan))
        <div class="station-rain-note">
            <h3>Rain on your trip</h3>
            <p><strong>{{ $period($firstRain['time']) }}</strong> has a {{ $firstRain['precipitation_probability'] }}% chance of rain.
                @if($driest['precipitation_probability'] < $firstRain['precipitation_probability'])
                    The chance drops to {{ $driest['precipitation_probability'] }}% for <strong>{{ $period($driest['time']) }}</strong>.
                @else
                    {{ $firstRain['precipitation_probability'] >= 50 ? 'Keep rain cover handy for that hour.' : 'Check again before leaving if your plans need dry weather.' }}
                @endif
            </p>
        </div>
    @endif
    <details class="outlook-details" data-forecast-detail="outlook">
        <summary>Hourly forecast and town readings</summary>
        <div class="forecast-hours">
            @if($hours->isEmpty())
                <p>Hourly readings are unavailable.</p>
            @else
                <p class="hour-guide">All times are Philippine time. Open an hour for wind, gusts and UV.</p>
                <div class="station-hours">
                    <div class="station-hour-key" aria-hidden="true"><span>Hour ending</span><span>Air</span><span>Rain chance</span></div>
                    @foreach($hours as $hour)
                        @php($end = \Carbon\Carbon::parse($hour['time']))
                        <details class="hour-card station-hour" data-forecast-detail="{{ $hour['time'] }}">
                            <summary>
                                <span><strong>{{ $end->format('g A') }}</strong> <small>{{ $end->format('M j') }}</small></span>
                                <span><span class="sr-only">Air </span>{{ $value($hour['temperature_2m'], '°C') }}</span>
                                <span><span class="sr-only">Rain chance </span>{{ $value($hour['precipitation_probability'], '%') }}</span>
                            </summary>
                            <dl>
                                <div><dt><x-weather-term :context="$hour['time']" term="feels" :label="'Feels like at '.$end->format('g A')" /></dt><dd>{{ $value($hour['apparent_temperature'], '°C') }}</dd></div>
                                <div><dt>Wind at {{ $end->format('g A') }}</dt><dd>{{ $value($hour['wind_speed_10m'], ' km/h') }}</dd></div>
                            </dl>
                            <p class="hour-period">During {{ $period($hour['time']) }}</p>
                            <dl>
                                <div><dt><x-weather-term :context="$hour['time']" term="amount" label="Precipitation total" /></dt><dd>{{ $value($hour['precipitation'], ' mm') }}</dd></div>
                                <div><dt><x-weather-term :context="$hour['time']" term="gust" /></dt><dd>{{ $value($hour['wind_gusts_10m'], ' km/h') }}</dd></div>
                                <div><dt><x-weather-term :context="$hour['time']" term="uv" /></dt><dd>{{ $value($hour['uv_index']) }}</dd></div>
                            </dl>
                        </details>
                    @endforeach
                </div>
                <p class="weather-footnote">Rain chance covers the hour ending at each time shown. Millimetres describe how much water is forecast.</p>
            @endif
            <h3>Town readings</h3>
            <dl class="extra-readings">
                @foreach(['Humidity' => [$current['relative_humidity_2m'], '%'], 'Cloud cover' => [$current['cloud_cover'], '%'], 'Wind' => [$current['wind_speed_10m'], ' km/h'], 'Daily peak UV' => [$day['uv_index_max'], ''], 'Daily peak gust' => [$day['wind_gusts_10m_max'], ' km/h'], 'Daily peak feels-like' => [$day['apparent_temperature_max'], '°C'], 'Highest hourly rain chance today' => [$day['precipitation_probability_max'], '%']] as $label => [$number, $unit])
                    <div><dt>{{ $label }}</dt><dd>{{ $value($number, $unit) }}</dd></div>
                @endforeach
            </dl>
            <p>Daily highs and totals cover the whole calendar day. For official weather warnings, check <a href="https://bagong.pagasa.dost.gov.ph/">PAGASA</a>.</p>
            <a href="https://open-meteo.com/en/docs">Open-Meteo forecast definitions</a>
        </div>
    </details>
    @unless($sample)
        <p class="weather-attribution">Data from <a href="https://open-meteo.com/">Open-Meteo</a> · Retrieved {{ \Carbon\Carbon::parse($weather['retrieved_at'])->timezone('Asia/Manila')->format('M j, g:i A') }} PHT</p>
    @endunless
</section>
