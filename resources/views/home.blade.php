@extends('layouts.app')
@section('title', 'Weather Trail')
@section('page-class', 'trail-home')
@push('scripts')
    <script src="{{ asset('js/location.js') }}" defer></script>
@endpush
@section('content')
<section class="trail-hero station-landing" data-weather="clear" aria-labelledby="trail-title">
    <div class="trail-scenery" aria-hidden="true"></div>
    <div class="trail-weather-wash" aria-hidden="true"></div>
    <div class="trail-rain" aria-hidden="true"></div>
    <div class="landing-shell">
        <div class="landing-landscape">
            <p class="region-label">Cagayan province · Region II</p>
            <h1 id="trail-title">Weather<br><span>Trail</span></h1>
            <p class="landing-intro">Help Poffy and her friends plan their day with your town’s forecast.</p>
            <div class="landing-cat">
                <p id="cat-speech" class="scout-speech" role="status"></p>
                <button type="button" class="scout-button" data-pet-cat aria-label="Pet Poffy" hidden>
                    <img src="{{ asset('images/poffy-tabby.png') }}" width="150" height="150" alt="">
                </button>
                <noscript><img src="{{ asset('images/poffy-tabby.png') }}" width="130" height="130" alt="Poffy the tabby"></noscript>
            </div>
        </div>
        <section id="play" class="station-card" tabindex="-1" aria-labelledby="setup-title" @if($errors->any()) data-setup-errors @endif>
            <div class="station-cap"><span class="station-lamp" aria-hidden="true"></span> Poffy’s weather station</div>
            <div class="station-content">
                <h2 id="setup-title">{{ $active ? 'Welcome back' : 'Pick your town' }}</h2>
                @if($active)
                    <p>{{ $active->location_name }} · Stop {{ $active->current_question + 1 }} of {{ count($active->questions) }} · {{ $active->created_at->format('M j') }}</p>
                    <a class="button button-full" href="{{ route('game.show', $active) }}">Resume challenge <span aria-hidden="true">→</span></a>
                @endif
                @error('limit')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                @if($active)<details class="station-other"><summary>Check a town’s forecast</summary>@endif
                <form class="station-form" action="{{ route('weather.show') }}" method="get" data-busy-form>
                    @include('game.location-picker', ['inline' => true])
                    <button class="button button-full" type="submit" data-busy-label="Getting the forecast…">See my weather <span aria-hidden="true">→</span></button>
                </form>
                @if($active)</details>@endif
                <p class="station-footnote">Checking the weather is free. @guest You can play as a guest. @endguest</p>
            </div>
        </section>
        <details class="sky-console" data-weather-preview hidden>
            <summary>Preview the sky</summary>
            <div class="sky-controls" role="group" aria-label="Scenery preview">
                <button type="button" data-sky="clear" aria-pressed="true">Clear</button>
                <button type="button" data-sky="rain" aria-pressed="false">Rain</button>
                <button type="button" data-sky="storm" aria-pressed="false">Storm</button>
            </div>
        </details>
    </div>
</section>

<section class="trail-journal" aria-labelledby="journal-title">
    <div class="journal-head"><h2 id="journal-title">Your trail journal</h2><span>{{ $remaining }} of {{ config('poffy.daily_limit') }} quizzes left today</span></div>
    <div class="journal-entries">
        <a href="{{ route('history') }}">
            <strong>{{ $completed }}</strong><span>Trails completed</span><i aria-hidden="true">↗</i>
        </a>
        <a href="{{ route('collection') }}">
            <strong>{{ $buddies }} <small>/ {{ count(config('poffy.rewards')) - 1 }}</small></strong><span>Cats discovered</span><i aria-hidden="true">↗</i>
        </a>
        <a href="{{ route('history') }}">
            <strong>{{ $bestScore === null ? '—' : $bestScore.' pts' }}</strong><span>Personal solo best</span><i aria-hidden="true">↗</i>
        </a>
    </div>
</section>
@endsection
