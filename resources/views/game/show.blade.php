@extends('layouts.app')
@section('title', 'Round '.($quiz->current_question + 1))
@section('page-class', 'trail-game adventure-game')
@section('content')
    <div class="game-top"><a class="back-link" href="{{ route('home') }}">← Trail home</a><span class="muted small">{{ $quiz->mode === 'solo' ? 'Solo' : 'Pass & play' }}</span><button type="button" class="sound-toggle" data-sound-toggle aria-pressed="false" hidden>Sound off</button></div>
    <div class="game-heading">
        <div><h1>{{ $quiz->location_name }}</h1></div>
        <span class="daily-tag">Stop {{ $quiz->current_question + 1 }} of {{ count($quiz->questions) }}</span>
    </div>
    @if(($quiz->weather['today']['date'] ?? null) !== now('Asia/Manila')->toDateString())
        <p class="notice">Continuing the forecast saved on {{ $quiz->created_at->format('M j') }}. <a href="{{ $quiz->todaysWeatherUrl() }}">See today’s town forecast</a></p>
    @endif
    <div class="game-layout station-layout">
        <section @class(['panel', 'question-panel', 'answering-panel' => $quiz->status === 'answering'])>
            @if($quiz->status === 'ready')
                <div class="ready-screen">
                    <p class="eyebrow">{{ $quiz->mode === 'party' ? 'PASS THE DEVICE TO' : 'READY WHEN YOU ARE' }}</p>
                    <h2>{{ $player->name }}</h2>
                    <p>{{ $quiz->mode === 'party' ? 'Hand over the screen before opening this turn. You’ll compare replies once everyone has chosen.' : 'Read the forecast, then choose your reply.' }}</p>
                    <p>{{ $quiz->isTimed() ? config('poffy.preview_seconds').' seconds to preview, then '.$quiz->secondsPerTurn().' seconds to answer.' : 'Take your time. This turn has no timer.' }}</p>
                    <form method="post" action="{{ route('game.begin', $quiz) }}" data-busy-form>@csrf @include('game.turn-fields')<button class="button" type="submit">Start my turn <span aria-hidden="true">→</span></button></form>
                    @if($quiz->mode === 'party')<p class="small muted">Player {{ $quiz->current_player + 1 }} of {{ $quiz->players->count() }}</p>@endif
                </div>
            @elseif($quiz->status === 'answering')
                <div class="question-hud">
                    <div class="question-meta">
                        <span class="topic-tag">{{ $question['lesson']['label'] }}</span>
                        @if($quiz->isTimed())
                        <div @class(['timer', 'timer-preview' => $previewMs > 0]) id="timer" data-remaining="{{ $remainingMs }}" data-duration="{{ $quiz->secondsPerTurn() * 1000 }}" role="timer" aria-label="Question countdown">
                            <small id="timer-label">{{ $previewMs > 0 ? 'Starts in' : 'Time left' }}</small>
                            <span id="timer-value">{{ (int) ceil(($previewMs ?: $remainingMs) / 1000) }}</span>
                            <small aria-hidden="true">s</small>
                        </div>
                        @else<span class="study-label"><span class="pace-name">Learning pace · </span>no timer</span>@endif
                    </div>
                    @if($quiz->isTimed())<div class="timer-track" aria-hidden="true"><span id="timer-fill" style="transform: scaleX({{ min(1, $remainingMs / ($quiz->secondsPerTurn() * 1000)) }})"></span></div>@endif
                </div>
                @if($quiz->mode === 'party')<p class="turn-name">{{ $player->name }}’s turn</p>@endif
                <h2 id="question-title" tabindex="-1">{{ $question['title'] }}</h2>
                <p id="question-prompt" class="scenario">{{ $question['question'] }}</p>
                @include('game.evidence')
                <form id="answer-form" aria-labelledby="question-title" action="{{ route('game.answer', $quiz) }}" method="post">
                    @csrf @include('game.turn-fields')
                    <div class="reply-instruction">
                        @if($question['friend_reply'] ?? false)<img src="{{ asset('images/poffy-scout.svg') }}" width="32" height="32" alt="">@endif
                        <p>{{ ($question['friend_reply'] ?? false) ? 'Choose what Poffy should say.' : 'Choose one answer.' }}</p>
                    </div>
                    <fieldset class="answers" aria-labelledby="question-prompt" @error('choice') aria-describedby="choice-error" @enderror><legend class="sr-only">Choose one answer</legend>
                        @foreach($question['choices'] as $index => $choice)
                            <label class="answer-option"><input type="radio" name="choice" value="{{ $index }}" @required(!$quiz->isTimed())><span class="choice-letter" aria-hidden="true">{{ chr(65 + $index) }}</span><span>{{ $choice }}</span><span class="choice-check" aria-hidden="true">✓</span></label>
                        @endforeach
                    </fieldset>
                    @error('choice')<p class="field-error" id="choice-error" role="alert">{{ $message }}</p>@enderror
                    <div class="answer-footer"><span class="muted small" id="answer-status" role="status"></span><button class="button" id="answer-submit" type="submit">Lock in answer <span aria-hidden="true">→</span></button></div>
                </form>
                @if($quiz->isTimed())<noscript><p class="notice">The server still checks your time. Submit within {{ $quiz->secondsPerTurn() }} seconds; a late answer counts as timed out.</p></noscript>@endif
            @else
                @php($soloAnswer = $quiz->mode === 'solo' ? $answers->get($player->id) : null)
                <div @class(['round-celebration', 'round-success' => $soloAnswer?->is_correct]) data-round-feedback="{{ $soloAnswer?->is_correct ? 'correct' : 'complete' }}">
                    <img src="{{ asset('images/poffy-scout.svg') }}" width="56" height="56" alt="">
                    <div>
                        <p class="feedback-label">{{ $quiz->mode === 'party' ? 'Round complete' : ($soloAnswer->is_correct ? 'Correct · +10 points' : ($soloAnswer->timed_out ? 'Time ran out · 0 points' : 'Incorrect · 0 points')) }}</p>
                        <h2>{{ $quiz->mode === 'party' ? 'Let’s compare your choices.' : ($soloAnswer->is_correct ? $question['title'] : 'A little wiser for the next stop.') }}</h2>
                    </div>
                </div>

                @if($soloAnswer && !$soloAnswer->is_correct && !$soloAnswer->timed_out)
                    <div class="review-choice"><span>Your answer</span><p>{{ $question['choices'][$soloAnswer->choice] }}</p></div>
                @endif
                <div class="best-answer">
                    <span class="feedback-label">{{ ($question['friend_reply'] ?? false) ? 'Poffy’s reply' : 'Best-supported answer' }}</span>
                    <p>{{ $question['choices'][$question['correct']] }}</p>
                </div>
                <div class="explanation"><h3>Why this matters</h3><p>{{ $question['explanation'] }}</p></div>
                @if($quiz->mode === 'party')
                    <div class="round-results">
                        @foreach($quiz->players as $roundPlayer)
                            @php($answer = $answers->get($roundPlayer->id))
                            <div><strong>{{ $roundPlayer->name }}</strong><span @class(['result-correct' => $answer->is_correct])>{{ $answer->timed_out ? 'No answer in time' : $question['choices'][$answer->choice] }} · {{ $answer->is_correct ? '+10 points' : '0 points' }}</span></div>
                        @endforeach
                    </div>
                @endif
                <form class="next-form" method="post" action="{{ route('game.next', $quiz) }}" data-busy-form>
                    @csrf @include('game.turn-fields')
                    <button class="button" type="submit" data-busy-label="Moving along the trail…">{{ $quiz->current_question + 1 === count($quiz->questions) ? 'Meet your buddy' : 'On to stop '.($quiz->current_question + 2) }} <span aria-hidden="true">→</span></button>
                </form>
                <details class="review-readings"><summary>Revisit the question and readings</summary>
                    <p class="scenario">{{ $question['question'] }}</p>
                    @include('game.evidence')
                    <p>{{ $question['lesson']['fact'] }}</p>
                    <a href="{{ $question['lesson']['url'] }}" target="_blank" rel="noopener noreferrer">{{ $question['lesson']['source'] }} ↗</a>
                    @if($question['lesson']['guidance'] !== $question['lesson']['url'])
                        <a href="{{ $question['lesson']['guidance'] }}" target="_blank" rel="noopener noreferrer">Read the source guidance ↗</a>
                    @endif
                </details>
            @endif
        </section>
        <aside class="game-sidebar round-sidebar" aria-label="Trail progress and weather">
            <section class="trail-progress-card" aria-labelledby="trail-progress-title">
                <h2 id="trail-progress-title">Your trail</h2>
                <x-trail-map :stop="$quiz->current_question + 1" :total="count($quiz->questions)"
                    :results="$trailAnswers"
                    :walk="$quiz->current_question > 0 && $quiz->current_player === 0 && ($quiz->status === 'ready' || ($quiz->mode === 'solo' && $previewMs > 0))"
                    :weather="$quiz->status === 'ready' ? 'clear' : $question['topic']" />
                <div class="journey-status">
                    @if($quiz->mode === 'solo')
                        <span>{{ $trailAnswers->isEmpty() ? 'First stop' : $trailAnswers->where('is_correct', true)->count().' of '.$trailAnswers->count().' correct' }}</span>
                        <span><strong>{{ $player->score }}</strong> points @if($streak > 1)<span class="streak-pill">{{ $streak }} correct in a row</span>@endif</span>
                    @else
                        <span>{{ $quiz->players->count() }} players sharing this device</span>
                    @endif
                </div>
            </section>
            <details class="briefing-drawer">
                <summary><span><strong>Weather field notes</strong><small>{{ $quiz->location_name }} · {{ $quiz->weather['practice'] ? 'Practice weather' : 'Forecast snapshot' }}</small></span><span aria-hidden="true">+</span></summary>
                @include('game.weather')
            </details>
            <p class="sidebar-note">These readings were saved when you started. <a href="{{ $quiz->todaysWeatherUrl() }}">Check the latest weather in {{ $quiz->location_name }}</a>.</p>
            <details class="play-options"><summary>End this challenge</summary>
                <p>This keeps a history entry and uses this start. You can choose a different pace or group on your next start.</p>
                <form method="post" action="{{ route('game.end', $quiz) }}">@csrf @include('game.turn-fields')<button class="button button-outline" type="submit">End without a reward</button></form>
            </details>
        </aside>
    </div>
@endsection
