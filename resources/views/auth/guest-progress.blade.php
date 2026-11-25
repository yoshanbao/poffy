@if($guestQuizzes->isNotEmpty())
    <details class="play-options"><summary>Save guest games to this account</summary>
        <fieldset><legend>Select your games from this browser</legend>
            @foreach($guestQuizzes as $run)
                <label class="checkbox-label"><input type="checkbox" name="save_quizzes[]" value="{{ $run->id }}" @checked(in_array($run->id, (array) old('save_quizzes', []), true))>
                    {{ $run->players->pluck('name')->join(', ') }} · {{ $run->location_name }} · {{ $run->created_at->format('M j, g:i A') }} · {{ $run->status }}
                </label>
            @endforeach
        </fieldset>
    </details>
@endif
