@extends('layouts.app')
@section('title', $location['name'].' weather')
@section('page-class', 'trail-game weather-page')
@push('scripts')
    <script src="{{ asset('js/location.js') }}" defer></script>
    <script src="{{ asset('js/live-weather.js') }}" defer></script>
@endpush
@section('content')
    <header class="station-heading">
        <div>
            <p class="eyebrow">Cagayan Province · Region II</p>
            <h1>{{ $location['name'] }}</h1>
        </div>
        <div class="station-navigation">
            <a href="#weather-challenge" class="station-jump">Go to challenge ↓</a>
            <form action="{{ route('weather.show') }}" method="get" class="weather-change adventure-setup" data-busy-form>
                @include('game.location-picker')
                <button class="button button-small" type="submit" data-busy-label="Loading…">Show this town’s weather</button>
            </form>
        </div>
    </header>

    <div class="town-dashboard">
        <div class="town-readings">
            <div id="live-board" data-tag="{{ $tag }}" data-viewer="{{ $viewer }}" data-refresh="{{ $retryAfter }}" data-url="{{ route('weather.show', ['location' => $location['code']]) }}">
                @include('weather.live-board')
            </div>
            <p class="small muted" role="status" aria-atomic="true" id="refresh-status"></p>
        </div>

        <section id="weather-challenge" class="weather-challenge" tabindex="-1" aria-labelledby="challenge-title">
            <div class="challenge-entry">
                <div class="station-challenge-heading">
                    <img src="{{ asset('images/poffy-scout.svg') }}" width="48" height="48" alt="">
                    <h2 id="challenge-title">Play the forecast</h2>
                </div>
                @error('weather')<p role="alert" class="notice">{{ $message }}</p>@enderror
                @error('limit')<p role="alert" class="notice">{{ $message }}</p>@enderror

                <div data-live-resume @if(!$active) hidden @endif>
                    <h3>Pick up where you left off</h3>
                    <p data-resume-summary>{{ $saved['summary'] ?? '' }}</p>
                    <p>Your answers use the forecast saved at the start.</p>
                    <a class="button button-full" href="{{ $active ? $saved['url'] : '#' }}">Resume challenge →</a>
                </div>
                <div data-live-limit @if($remaining > 0 || $active) hidden @endif>
                    <h3>All starts used today</h3>
                    <p>More starts open at midnight, Philippine time. You can still read the forecast or practise missed questions.</p>
                    <a href="{{ route('history') }}">Open my history →</a>
                </div>
                <div data-live-wait @if($weather || $active || !$remaining) hidden @endif>
                    <h3>Waiting for town weather</h3>
                    <p>Poffy needs a current reading to start a new trail. Your remaining starts are safe.</p>
                </div>
                <form data-live-start @if(!$weather || $active || !$remaining) hidden @endif action="{{ route('game.store') }}" method="post" class="adventure-setup" data-busy-form>
                    @csrf
                    <input type="hidden" name="location" value="{{ $location['code'] }}">
                    <p class="station-invitation">A friend needs Poffy’s advice. Read the forecast and choose her reply.</p>
                    @include('weather.player-fields')
                    <button class="button button-full" type="submit" data-busy-label="Preparing your challenge…">
                        {{ config('poffy.offline') ? 'Practise with example weather' : 'Start my challenge' }} →
                    </button>
                    <p class="start-hint"><span data-remaining>{{ $remaining }}</span> of {{ $dailyLimit }} starts left today · Up to five stops</p>
                </form>
                <div class="previous-trail" data-previous-trail @if($active || !$saved) hidden @endif>
                    <p>Unfinished trail from <span data-previous-date>{{ $saved['date'] ?? '' }}</span></p>
                    <span class="small muted" data-previous-summary>{{ $saved['summary'] ?? '' }}</span>
                    <a href="{{ !$active && $saved ? $saved['url'] : '#' }}">Continue saved trail →</a>
                </div>
            </div>
        </section>
    </div>
@endsection
