@auth
    <p class="playing-as">Playing as <strong>{{ auth()->user()->name }}</strong></p>
@else
    <div class="field">
        <label for="name">What should Poffy call you?</label>
        <input id="name" name="name" type="text" maxlength="30" required autocomplete="nickname"
            placeholder="Your explorer name" value="{{ old('name', session('guest_name')) }}"
            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
        @error('name')<p id="name-error" class="field-error">{{ $message }}</p>@enderror
    </div>
@endauth
<details class="play-options" @if($errors->hasAny(['mode', 'pace', 'player2', 'player3', 'player4']) || old('mode') === 'party' || old('pace') === 'timed') open @endif>
    <summary><span>Play options</span><small data-mode-summary>{{ old('mode') === 'party' ? 'Pass & play' : 'Solo' }} · {{ old('pace') === 'timed' ? 'Timed' : 'No timer' }}</small></summary>
    <fieldset class="mode-fieldset">
        <legend>Who’s playing?</legend>
        <div class="mode-options">
            <label class="mode-option"><input type="radio" name="mode" value="solo" @checked(old('mode', 'solo') === 'solo')><span><strong>Just me</strong></span></label>
            <label class="mode-option"><input type="radio" name="mode" value="party" @checked(old('mode') === 'party')><span><strong>With friends</strong><small>2–4 players</small></span></label>
        </div>
        @error('mode')<p class="field-error">{{ $message }}</p>@enderror
    </fieldset>
    <div id="party-fields" class="party-fields">
        <p class="field-help">Pass one device between players. The host keeps the scores and buddies.</p>
        @foreach([2, 3, 4] as $number)
            <div class="field">
                <label for="player{{ $number }}">Player {{ $number }}{{ $number > 2 ? ' (optional)' : '' }}</label>
                <input id="player{{ $number }}" name="player{{ $number }}" type="text" value="{{ old('player'.$number) }}" maxlength="30" autocomplete="off" @error('player'.$number) aria-invalid="true" aria-describedby="player-{{ $number }}-error" @enderror>
                @error('player'.$number)<p id="player-{{ $number }}-error" class="field-error">{{ $message }}</p>@enderror
            </div>
        @endforeach
    </div>
    <fieldset class="mode-fieldset">
        <legend>Your learning pace</legend>
        <div class="mode-options">
            <label class="mode-option"><input type="radio" name="pace" value="study" @checked(old('pace', 'study') === 'study')><span><strong>Learn at my pace</strong><small>No timer</small></span></label>
            <label class="mode-option"><input type="radio" name="pace" value="timed" @checked(old('pace') === 'timed')><span><strong>Timed challenge</strong><small>{{ config('poffy.solo_seconds') }}s solo · {{ config('poffy.party_seconds') }}s party</small></span></label>
        </div>
        @error('pace')<p class="field-error">{{ $message }}</p>@enderror
    </fieldset>
</details>
