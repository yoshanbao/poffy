@php($weather = $quiz->weather)
<aside class="panel weather-panel">
    <div class="weather-heading"><p class="eyebrow">YOUR WEATHER BRIEFING</p><span class="weather-mark" aria-hidden="true">◒</span></div>
    <h3>{{ $quiz->location_name }}</h3>
    <p class="small muted">Cagayan Valley · Philippines</p>
    <div class="temperature">{{ round($weather['temperature_2m']) }}<span>°C</span></div>
    <p class="feels-like">Feels like {{ round($weather['apparent_temperature']) }}°C</p>
    <dl class="weather-metrics"><div><dt>Rain chance</dt><dd>{{ $weather['precipitation_probability'] }}%</dd></div><div><dt>Wind</dt><dd>{{ $weather['wind_speed_10m'] }} <small>km/h</small></dd></div><div><dt>Rainfall</dt><dd>{{ $weather['precipitation'] }} <small>mm</small></dd></div><div><dt>UV index</dt><dd>{{ $weather['uv_index'] }}</dd></div></dl>
    <details class="weather-details"><summary>More forecast details</summary><dl class="weather-metrics"><div><dt>Cloud cover</dt><dd>{{ $weather['cloud_cover'] }}%</dd></div><div><dt>Wind gusts</dt><dd>{{ $weather['wind_gusts_10m'] }} km/h</dd></div><div><dt>WMO code</dt><dd>{{ $weather['weather_code'] }}</dd></div></dl></details>
    @if($weather['practice'])
        <div class="weather-source practice"><strong>Practice weather</strong><p>Example values. The live forecast is unavailable or offline mode is enabled.</p></div>
    @else
        <div class="weather-source"><strong><span class="status-dot"></span> Open-Meteo forecast</strong><p>Valid: {{ \Carbon\Carbon::parse($weather['valid_at'])->format('M j, g:i A') }} PHT<br>Fetched: {{ \Carbon\Carbon::parse($weather['retrieved_at'])->format('M j, g:i A') }} PHT</p><a href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer">Weather data by Open-Meteo ↗</a></div>
    @endif
    <p class="field-help">This briefing stays fixed throughout your quiz. Feels-like temperature is not an official PAGASA heat index.</p>
</aside>
