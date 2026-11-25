@extends('layouts.app')
@section('title', 'My adventures')
@section('content')
    <div class="page-heading">
        <div>
            
            <h1>Trail history</h1>
            <p>Continue a saved trail or revisit the questions you played.</p>
        </div>
        <a class="button button-small" href="{{ route('home') }}#play">Play a quiz →</a>
    </div>

    <nav class="history-filters" aria-label="Filter trails">
        @foreach(['all' => 'All trails', 'unfinished' => 'Can resume', 'completed' => 'Completed'] as $key => $label)
            <a href="{{ route('history', $key === 'all' ? [] : ['show' => $key]) }}" @if($filter === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <div class="history-list">
        @forelse($quizzes as $quiz)
            <article class="panel history-row">
                <div class="history-date">
                    <strong>{{ $quiz->created_at->format('d') }}</strong>
                    <span>{{ $quiz->created_at->format('M Y') }}</span>
                    <span>{{ $quiz->created_at->format('g:i A') }}</span>
                </div>
                <div class="history-description">
                    <span class="eyebrow">{{ $quiz->mode === 'solo' ? 'SOLO ADVENTURE' : 'PASS & PLAY' }}</span>
                    <h2>{{ $quiz->location_name }}</h2>
                    <p>
                        @foreach($quiz->players as $player)
                            <span class="history-score">
                                {{ $player->name }}
                                @if($quiz->status === 'completed') · {{ $player->score }}/{{ count($quiz->questions) * 10 }} @endif
                            </span>
                        @endforeach
                    </p>
                    @if($quiz->canResume())
                        <p class="small muted">Scores appear here when the quiz finishes.</p>
                    @endif
                </div>
                <div class="history-action">
                    <span class="small muted">{{ $quiz->status === 'completed' ? 'Completed' : ($quiz->canResume() ? 'Round '.($quiz->current_question + 1).' of '.count($quiz->questions) : ($quiz->status === 'ended' ? 'Ended early' : 'Previous forecast')) }}</span>
                    <a class="button button-small button-outline" href="{{ $quiz->status === 'completed' ? route('game.result', $quiz) : ($quiz->canResume() ? route('game.show', $quiz) : $quiz->todaysWeatherUrl()) }}">
                        {{ $quiz->status === 'completed' ? 'See results' : ($quiz->canResume() ? 'Continue' : 'Open today’s weather') }} →
                    </a>
                </div>
            </article>
        @empty
            <div class="panel empty-state">
                <x-cat kind="orange" />
                @if($filter === 'all')
                    <h2>Your first trail is waiting</h2><p>Pick a town and play to start your journal.</p>
                    <a class="button" href="{{ route('home') }}#play">Choose a town →</a>
                @else
                    <h2>{{ $filter === 'unfinished' ? 'No trails to resume' : 'No completed trails yet' }}</h2>
                    <a href="{{ route('history') }}">Show all trails</a>
                @endif
            </div>
        @endforelse
    </div>

    @if($quizzes->hasPages())
        <nav class="pagination" aria-label="History pages">
            @if($quizzes->previousPageUrl())
                <a class="button button-small button-outline" href="{{ $quizzes->previousPageUrl() }}">← Newer</a>
            @endif
            <span>Page {{ $quizzes->currentPage() }} of {{ $quizzes->lastPage() }}</span>
            @if($quizzes->nextPageUrl())
                <a class="button button-small button-outline" href="{{ $quizzes->nextPageUrl() }}">Older →</a>
            @endif
        </nav>
    @endif
@endsection
