@props(['stop' => 1, 'total' => 5, 'walk' => false, 'finished' => false, 'weather' => 'clear', 'results' => null])
@php
    $description = $finished ? "All $total stops completed." : "Poffy is at stop $stop of $total.";
    foreach ($results ?? [] as $index => $answer) {
        $description .= ' Stop '.($index + 1).($answer->is_correct ? ' correct.' : ' missed.');
    }
@endphp

<div @class(['trail-map', 'trail-map-walk' => $walk]) data-weather="{{ $weather }}" style="--trail-index: {{ $stop - 1 }}; --trail-step: {{ 100 / $total }}cqw" role="img" aria-label="{{ $description }}">
    <div class="trail-map-landscape" aria-hidden="true"></div>
    <div class="trail-map-shade" aria-hidden="true"></div>
    <ol class="trail-stops" aria-hidden="true">
        @for($number = 1; $number <= $total; $number++)
            @php($result = $results?->get($number - 1))
            <li @class(['stop-reached' => $number <= $stop, 'stop-current' => $number === $stop, 'stop-correct' => $result?->is_correct, 'stop-missed' => $result && !$result->is_correct])>
                @if($number === $stop)
                    <img class="map-cat" src="{{ asset('images/poffy-scout.svg') }}" alt="" width="54" height="54">
                @endif
                <span>{{ $result ? ($result->is_correct ? '✓' : '×') : $number }}</span>
            </li>
        @endfor
    </ol>
</div>
