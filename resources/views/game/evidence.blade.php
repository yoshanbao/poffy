@if(isset($question['table'], $question['data_label']))
    <figure class="decision-data">
        <figcaption>
            <strong>{{ $question['data_label'] }}</strong>
            <span>{{ $question['table']['caption'] }}</span>
        </figcaption>
        <table>
            <caption class="sr-only">Readings for {{ $question['title'] }}</caption>
            <thead><tr>
                @foreach($question['table']['columns'] as $column)
                    <th scope="col">{{ $column }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @foreach($question['table']['rows'] as $row)
                    <tr>
                        <th scope="row">{{ $row[0] }}</th>
                        @foreach(array_slice($row, 1) as $value)
                            <td>{{ $value }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </figure>
@elseif(isset($question['evidence']))
    <figure class="question-evidence">
        <figcaption>{{ $question['data_label'] }}</figcaption>
        <dl>
            @foreach($question['evidence'] as $label => $value)
                @php
                    $term = match (true) {
                        str_contains(strtolower($label), 'feels') => 'feels',
                        str_contains(strtolower($label), 'chance') => 'rain',
                        str_contains(strtolower($label), 'gust') => 'gust',
                        str_contains(strtolower($label), 'uv') => 'uv',
                        default => null,
                    };
                @endphp
                <div><dt>@if($term)<x-weather-term :term="$term" :label="$label" />@else{{ $label }}@endif</dt><dd>{{ $value }}</dd></div>
            @endforeach
        </dl>
    </figure>
@endif
