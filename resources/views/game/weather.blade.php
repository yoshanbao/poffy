@if(($quiz->weather['schema'] ?? 1) === 2)
    @include('weather.board', ['weather' => $quiz->weather, 'locationName' => $quiz->location_name, 'saved' => true])
@else
    @include('game.weather-legacy')
@endif
