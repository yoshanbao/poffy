@extends('layouts.app')
@section('title', 'How to play')
@section('page-class', 'field-guide')
@section('content')
    <div class="page-heading">
        <div><h1>How to play</h1><p>Choose a Cagayan town, read its forecast, and help Poffy reply to a friend.</p></div>
        <a class="button button-small" href="{{ route('home') }}#play">Choose a town →</a>
    </div>
    <div class="guide-layout">
        <section class="panel guide-start"><x-cat kind="orange" />
            <h2>Your first trail</h2>
            <ol>
                <li>Pick a town or use your location. Looking at the forecast is free.</li>
                <li>Enter a guest name or log in. Start solo, or open the play options to add friends.</li>
                <li>Read the weather clues and pick a reply. After the last stop, meet your buddy and practise any missed questions.</li>
            </ol>
        </section>
        <section class="guide-questions" aria-label="Game rules and weather sources">
            <details><summary>How do I plan with the forecast?</summary><p>On your town’s weather board, open the activity card and choose from Daily routines, Outside time or Around home. Pick two hours and tap “Compare these hours.” Your activity’s main weather clue appears first. Compare the other readings too. Each option covers one hour, so check later hours for longer plans.</p></details>
            <details><summary>What does a weather term mean?</summary><p>Tap a weather label with a question mark to read a short definition. The same help is available beside the question clues. Tap the label again to close it.</p></details>
            <details><summary>How do I decide what to do?</summary><p>Read “What should I do?” after comparing your hours. Poffy suggests an action for your activity, explains the forecast clues and highlights trade-offs. Open “How Poffy chooses” to see the planning rules. Use official local warnings and your schedule when making the final decision.</p></details>
            <details open><summary>How much time do I have?</summary><p>Solo and party games start with no timer. In timed mode, you get {{ config('poffy.preview_seconds') }} seconds to preview, then {{ config('poffy.solo_seconds') }} seconds solo or {{ config('poffy.party_seconds') }} seconds per player in a party. Refreshing keeps the original deadline.</p></details>
            <details><summary>How does pass &amp; play work?</summary><p>Two to four players share one device. Hand it to the named player, then tap “Start my turn.” Everyone answers before the group sees the feedback. Scores and buddies are saved with the host.</p></details>
            <details><summary>How are points and buddies awarded?</summary><p>Each correct reply earns 10 points. A full trail has five stops. When some forecast readings are missing, the trail can be shorter. Every finisher gets a random buddy. <a href="{{ route('collection') }}">View buddies and draw chances</a>.</p></details>
            <details><summary>Can I leave and come back?</summary><p>Open <a href="{{ route('history', ['show' => 'unfinished']) }}">trails you can resume</a> to pick up a saved game. Starting uses one of your {{ config('poffy.daily_limit') }} daily plays. The allowance resets at midnight Philippine time. An active timed turn keeps counting down while you’re away.</p></details>
            <details><summary>How do I keep my guest games?</summary><p>Use the same browser to log in or create an account. Open “Save guest games to this account” and select your trails before submitting. Clearing your browser’s session can remove access to unsaved guest games.</p></details>
            <details><summary>What if I forget my password?</summary><p>While signed in, open Account recovery and save a one-time code somewhere private. If you forget your password, choose “Forgot password” on the login screen and enter your email and saved code.</p></details>
            <details><summary>Where do the readings come from?</summary>
                <p>Open-Meteo estimates weather near the town’s forecast point. The board refreshes during the day. Each game saves the readings it started with so all players answer from the same clues. A classroom practice game uses labelled sample readings.</p>
                <p><a href="https://open-meteo.com/en/docs">Open-Meteo definitions</a> · <a href="{{ $lessons['uv']['url'] }}">UV guidance</a> · <a href="https://bagong.pagasa.dost.gov.ph/">Official PAGASA warnings</a></p>
                <p>Weather data from <a href="https://open-meteo.com/">Open-Meteo</a> (CC BY 4.0). Town codes from <a href="https://psgc.gitlab.io/">PSGC</a>. Boundaries from NAMRIA and PSA via <a href="https://github.com/faeldon/philippines-json-maps">Philippines JSON Maps</a>.</p>
            </details>
        </section>
    </div>
@endsection
