@extends('layouts.app')
@section('title', 'Your results')
@section('page-class', 'trail-game adventure-results')
@section('content')
    @php
        $totalStops = count($quiz->questions);
        $answersByStop = $quiz->answers->groupBy('question_number');
        $missedStops = $quiz->answers->where('is_correct', false)->pluck('question_number')->unique()->sort()->values();
    @endphp
    <header class="result-heading results-banner">
        <div>
            <p class="result-place">{{ $quiz->location_name }} · {{ $quiz->mode === 'party' ? 'Pass & play' : 'Solo' }}</p>
            <h1>Adventure complete!</h1>
            <p>{{ $totalStops }} {{ Str::plural('stop', $totalStops) }} completed · {{ $quiz->completed_at->format('M j, Y') }} @if($quiz->weather['practice'] ?? false) · Sample weather @endif</p>
            @if(isset($quiz->weather['today']['date']) && $quiz->weather['today']['date'] !== $quiz->completed_at->toDateString())
                <p class="small muted">Forecast saved {{ \Carbon\Carbon::parse($quiz->weather['today']['date'])->format('M j, Y') }} PHT</p>
            @endif
            @if($missedStops->isNotEmpty())
                <a class="button button-small" href="#recap-prompt-{{ $missedStops->first() }}">Revisit {{ $missedStops->count() }} missed {{ Str::plural('stop', $missedStops->count()) }} <span aria-hidden="true">↓</span></a>
            @else
                <a class="button button-small button-outline" href="#recap-title">Review your answers <span aria-hidden="true">↓</span></a>
            @endif
        </div>
        <x-trail-map :stop="$totalStops" :total="$totalStops" :finished="true" />
    </header>

    @if($quiz->mode === 'party')
        @php
            $topScore = $quiz->players->max('score');
        @endphp
        <p class="winner-note">{{ $topScore === 0 ? 'Everyone has a weather stop to practise.' : $quiz->players->where('score', $topScore)->pluck('name')->join(' & ').' earned the top score with '.$topScore.' points.' }}</p>
    @endif
    <div class="result-grid">
        @foreach($quiz->players->sortByDesc('score') as $player)
            @php
                $reward = $rewards[$player->reward];
            @endphp
            <article class="panel result-card">
                <div class="result-player">
                    <h2>{{ $player->name }}</h2>
                    <span class="score-pill">{{ $player->score }} / {{ $totalStops * 10 }} points</span>
                </div>
                <p class="small muted">{{ $player->score / 10 }} of {{ $totalStops }} correct answers</p>
                <div class="buddy-reveal" data-buddy-reveal data-reveal-key="{{ $quiz->id }}-{{ $player->id }}">
                    <button type="button" class="reveal-button" data-reveal-button hidden aria-expanded="false" aria-controls="buddy-{{ $player->id }}">
                        <img src="{{ asset('images/poffy-scout.svg') }}" width="60" height="60" alt="">
                        <strong>Meet your buddy <span aria-hidden="true">→</span></strong>
                    </button>
                    <div class="reward-identity" id="buddy-{{ $player->id }}" data-reveal-content tabindex="-1">
                        <div class="reward-art"><x-cat :kind="$player->reward" /></div>
                        <div>
                            <p class="small muted">{{ $player->reward === 'aaron' ? 'Bonus guest' : 'Cat buddy' }}</p>
                            <h3>{{ $reward['name'] }}</h3>
                            <p class="small">{{ $reward['rarity'] }} · {{ $reward['chance'] }} chance per draw</p>
                        </div>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <p class="reward-rule">Each player earns a random buddy for finishing.</p>

    <section class="trail-recap" aria-labelledby="recap-title">
        <div class="recap-heading">
            <h2 id="recap-title" tabindex="-1">Your weather lessons</h2>
            @if($missedStops->isNotEmpty())<span class="small muted">Practice is free. Your original scores stay saved.</span>@endif
        </div>
        @foreach($quiz->questions as $index => $question)
            @php
                $roundAnswers = $answersByStop->get($index, collect());
                $missed = $missedStops->contains($index);
                $nextMiss = $missedStops->first(fn ($stop) => $stop > $index);
            @endphp
            <details @class(['recap-stop', 'missed-stop' => $missed])>
                <summary>
                    <span class="recap-number">{{ $index + 1 }}</span><strong>{{ $question['title'] }}</strong>
                    <span class="recap-score">{{ $roundAnswers->where('is_correct', true)->count() }}/{{ $quiz->players->count() }} correct</span><span class="disclosure-sign" aria-hidden="true">+</span>
                </summary>
                <div class="recap-content">
                    <p class="recap-prompt" id="recap-prompt-{{ $index }}" tabindex="-1">{{ $question['question'] }}</p>
                    @include('game.evidence')
                    @if($missed)
                        <form class="retry-question" data-retry="{{ $question['correct'] }}" hidden>
                            <fieldset aria-labelledby="recap-prompt-{{ $index }}"><legend>Try this stop again</legend>
                                @foreach($question['choices'] as $i => $choice)
                                    <label><input type="radio" name="practice-choice" value="{{ $i }}" required> <span>{{ $choice }}</span></label>
                                @endforeach
                            </fieldset>
                            <button class="button button-small" type="submit">Check practice answer</button>
                            <p role="status" data-practice-feedback></p>
                        </form>
                        <noscript>
                            <p>Choose a reply, then open the explanation to check it.</p>
                            <ol type="A">@foreach($question['choices'] as $choice)<li>{{ $choice }}</li>@endforeach</ol>
                        </noscript>
                    @endif
                    <details class="recap-explanation" @if(!$missed) open @endif>
                        <summary>Answers and explanation</summary>
                        <p class="recap-answer"><strong>{{ ($question['friend_reply'] ?? false) ? 'Poffy’s reply' : 'Best-supported answer' }}</strong><br>{{ $question['choices'][$question['correct']] }}</p>
                        <p>{{ $question['explanation'] }}</p>
                        @foreach($quiz->players as $participant)
                            @php
                                $attempt = $roundAnswers->firstWhere('quiz_player_id', $participant->id);
                            @endphp
                            @if($attempt && ($quiz->mode === 'party' || !$attempt->is_correct))
                                <p class="small muted"><strong>{{ $participant->name }}</strong> · {{ $attempt->choice === null ? 'Time ran out' : $question['choices'][$attempt->choice] }}</p>
                            @endif
                        @endforeach
                        <a href="{{ $question['lesson']['guidance'] }}" target="_blank" rel="noopener noreferrer">Read the source guidance ↗</a>
                    </details>
                    @if($missed && $nextMiss !== null)
                        <a class="recap-next" href="#recap-prompt-{{ $nextMiss }}">Next missed stop <span aria-hidden="true">→</span></a>
                    @endif
                </div>
            </details>
        @endforeach
    </section>

    <div class="result-actions">
        @if($remaining > 0)
            <a class="button" href="{{ route('home') }}#play">Explore another town <span aria-hidden="true">→</span></a>
        @else
            <p class="muted">New challenges open at midnight, Philippine time.</p>
        @endif
        <a class="button button-outline" href="{{ $quiz->todaysWeatherUrl() }}">Check the latest town weather</a>
        <a class="button button-outline" href="{{ route('collection') }}">Visit my buddies</a>
    </div>
    @guest
        <div class="save-banner">
            <strong>Keep this adventure</strong>
            <span><a href="{{ route('register') }}">Create an account</a> or <a href="{{ route('login') }}">log in</a>, then select this game to save it.</span>
        </div>
    @endguest
@endsection
