@props(['term', 'label' => null, 'context' => ''])
@php($definition = config('weather-terms.'.$term))
<details class="weather-term" data-forecast-detail="term-{{ $term }}-{{ md5(($label ?? '').$context) }}">
    <summary>{{ $label ?? $definition['label'] }} <span aria-hidden="true">?</span></summary>
    <p>{{ $definition['text'] }}</p>
</details>
