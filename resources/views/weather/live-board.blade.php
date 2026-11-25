@if($weather)
    @include('weather.board', ['locationName' => $location['name']])
@else
    <section class="weather-offline">
        <h2 tabindex="-1">Weather is unavailable for {{ $location['name'] }}.</h2>
        <p>Open-Meteo couldn’t supply a current reading. Check again in a moment.</p>
        <a data-retry-weather href="{{ route('weather.show', ['location' => $location['code']]) }}">Check weather again →</a>
    </section>
@endif
