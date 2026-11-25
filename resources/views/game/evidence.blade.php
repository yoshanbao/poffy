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
                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
        </dl>
    </figure>
@endif
