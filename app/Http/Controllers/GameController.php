<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Services\LocationService;
use App\Services\QuestionService;
use App\Services\RewardService;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GameController extends Controller
{
    public function store(Request $request, LocationService $locations, WeatherService $weather, QuestionService $questions)
    {
        $data = $request->validate([
            'name' => [Rule::requiredIf(! $request->user()), 'nullable', 'string', 'max:30'],
            'location' => ['required', Rule::in(array_keys(config('poffy.locations')))],
            'mode' => ['required', Rule::in(['solo', 'party'])],
            'pace' => ['nullable', Rule::in(['study', 'timed'])],
            'player2' => [Rule::requiredIf($request->input('mode') === 'party'), 'nullable', 'string', 'max:30'],
            'player3' => ['nullable', 'string', 'max:30'],
            'player4' => ['nullable', 'string', 'max:30'],
        ]);

        $active = Quiz::forOwner($request)->forToday()->where('location_code', $data['location'])->inProgress()->latest()->first();
        if ($active) {
            return redirect()->route('game.show', $active);
        }

        $name = $request->user()?->name ?? $data['name'];
        $names = [$name];
        if ($data['mode'] === 'party') {
            $extraNames = array_filter(
                [$data['player2'], $data['player3'] ?? null, $data['player4'] ?? null],
                fn ($value) => $value !== null,
            );
            $names = array_merge($names, $extraNames);
        }
        if (count(array_unique(array_map('mb_strtolower', $names))) !== count($names)) {
            throw ValidationException::withMessages(['player2' => 'Please use a different name for each player.']);
        }

        $this->checkDailyLimit($request);
        $location = $locations->find($data['location']);
        $snapshot = $weather->get($location);
        if (!$snapshot) {
            return redirect()->route('weather.show', ['location' => $data['location']])
                ->withInput()->withErrors(['weather' => 'We couldn’t get today’s weather. Please try again. Your quiz has not started.']);
        }

        $quiz = DB::transaction(function () use ($request, $data, $location, $snapshot, $questions, $names) {
            if ($user = $request->user()) {
                $user->newQuery()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            }
            $active = Quiz::forOwner($request)->forToday()->inProgress()->where('location_code', $data['location'])->latest()->first();
            if ($active) return $active;
            $this->checkDailyLimit($request);
            $recentTitles = Quiz::forOwner($request)->latest()->orderByDesc('id')->limit(5)->get(['questions'])
                ->flatMap(fn (Quiz $quiz) => array_column($quiz->questions, 'title'))->unique()->values()->all();
            $solo = $data['mode'] === 'solo';
            $timed = ($data['pace'] ?? 'timed') === 'timed';
            $quiz = Quiz::create([
                'user_id' => $request->user()?->id,
                'guest_id' => $request->session()->get('guest_id'),
                'location_code' => $data['location'],
                'location_name' => $location['name'],
                'mode' => $data['mode'],
                'pace' => $timed ? 'timed' : 'study',
                'status' => $solo ? 'answering' : 'ready',
                'turn_started_at' => $solo && $timed ? now()->addSeconds(config('poffy.preview_seconds')) : null,
                'weather' => $snapshot + ['edition' => 'daily-simple', 'location_verified' => $location['verified_online']],
                'questions' => $questions->generate($location, $snapshot, $recentTitles),
            ]);
            foreach ($names as $position => $playerName) {
                $quiz->players()->create(['name' => $playerName, 'position' => $position]);
            }

            return $quiz;
        }, 3);

        if (!$request->user()) $request->session()->put('guest_name', $name);

        return redirect()->route('game.show', $quiz);
    }

    public function show(Request $request, string $id)
    {
        $quiz = $this->ownedQuiz($request, $id);
        if ($quiz->status === 'completed') {
            return redirect()->route('game.result', $quiz);
        }

        if (!$quiz->canResume()) {
            return redirect($quiz->todaysWeatherUrl())->with('success', 'Your previous game is in History. Start a new game with today’s weather.');
        }

        $quiz->load('players');
        $question = $quiz->questions[$quiz->current_question];
        // Solo trail stamps show saved answers. Party choices stay private until review.
        $trailAnswers = $quiz->mode === 'solo'
            ? $quiz->answers()->orderBy('question_number')->get()->keyBy('question_number')
            : collect();
        $streak = 0;
        foreach ($trailAnswers->reverse() as $answer) {
            if (! $answer->is_correct) break;
            $streak++;
        }

        $remainingMs = $quiz->turn_started_at
            ? max(0, (int) now()->diffInMilliseconds($quiz->turn_started_at->copy()->addSeconds($quiz->secondsPerTurn()), false))
            : $quiz->secondsPerTurn() * 1000;

        return response()->view('game.show', [
            'quiz' => $quiz,
            'question' => $question,
            'trailAnswers' => $trailAnswers,
            'streak' => $streak,
            'player' => $quiz->players[$quiz->current_player],
            'answers' => $quiz->status === 'review'
                ? $quiz->answers()->where('question_number', $quiz->current_question)->get()->keyBy('quiz_player_id')
                : collect(),
            'remainingMs' => $remainingMs,
            'previewMs' => $quiz->isTimed() ? max(0, $remainingMs - $quiz->secondsPerTurn() * 1000) : 0,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function begin(Request $request, string $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $quiz = $this->ownedQuiz($request, $id, true);
            if ($quiz->status === 'ready' && $this->matchesTurn($request, $quiz)) {
                $quiz->update(['status' => 'answering', 'turn_started_at' => $quiz->isTimed() ? now()->addSeconds(config('poffy.preview_seconds')) : null]);
            }

            return redirect()->route('game.show', $quiz);
        });
    }

    public function answer(Request $request, string $id)
    {
        $data = $request->validate(['choice' => ['nullable', 'integer', 'between:0,3']]);

        return DB::transaction(function () use ($request, $id, $data) {
            $quiz = $this->ownedQuiz($request, $id, true);
            if ($quiz->status !== 'answering' || ! $this->matchesTurn($request, $quiz)) {
                return redirect()->route('game.show', $quiz);
            }

            $players = $quiz->players;
            $player = $players[$quiz->current_player];
            if (!$quiz->isTimed() && !isset($data['choice'])) {
                throw ValidationException::withMessages(['choice' => 'Choose an answer before continuing.']);
            }
            if (isset($data['choice']) && !array_key_exists($data['choice'], $quiz->questions[$quiz->current_question]['choices'])) {
                throw ValidationException::withMessages(['choice' => 'Choose one of the answers shown.']);
            }
            $expired = $quiz->isTimed() && now()->greaterThanOrEqualTo($quiz->turn_started_at->copy()->addSeconds($quiz->secondsPerTurn()));
            $choice = ! $expired && isset($data['choice']) ? (int) $data['choice'] : null;
            $correct = $choice !== null && $choice === $quiz->questions[$quiz->current_question]['correct'];

            $quiz->answers()->create([
                'quiz_player_id' => $player->id,
                'question_number' => $quiz->current_question,
                'choice' => $choice,
                'is_correct' => $correct,
                'timed_out' => $expired || $choice === null,
            ]);
            if ($correct) {
                $player->increment('score', 10);
            }

            $anotherPlayer = $quiz->current_player + 1 < $players->count();
            $quiz->update([
                'status' => $anotherPlayer ? 'ready' : 'review',
                'current_player' => $anotherPlayer ? $quiz->current_player + 1 : $quiz->current_player,
                'turn_started_at' => null,
            ]);

            return redirect()->route('game.show', $quiz);
        });
    }

    public function next(Request $request, string $id, RewardService $rewards)
    {
        return DB::transaction(function () use ($request, $id, $rewards) {
            $quiz = $this->ownedQuiz($request, $id, true);
            if ($quiz->status === 'review' && $this->matchesTurn($request, $quiz)) {
                if ($quiz->current_question + 1 === count($quiz->questions)) {
                    foreach ($quiz->players as $player) {
                        $player->update(['reward' => $rewards->draw()]);
                    }
                    $quiz->update(['status' => 'completed', 'completed_at' => now()]);
                } else {
                    $solo = $quiz->mode === 'solo';
                    $quiz->update([
                        'current_question' => $quiz->current_question + 1,
                        'current_player' => 0,
                        'status' => $solo ? 'answering' : 'ready',
                        'turn_started_at' => $solo && $quiz->isTimed() ? now()->addSeconds(config('poffy.preview_seconds')) : null,
                    ]);
                }
            }

            return redirect()->route($quiz->status === 'completed' ? 'game.result' : 'game.show', $quiz);
        });
    }

    public function end(Request $request, string $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $quiz = $this->ownedQuiz($request, $id, true);
            if ($this->matchesTurn($request, $quiz)) {
                $quiz->update(['status' => 'ended', 'turn_started_at' => null]);
                return redirect($quiz->todaysWeatherUrl())->with('success', 'Challenge ended. You can choose new play options.');
            }
            return redirect()->route('game.show', $quiz);
        });
    }

    public function result(Request $request, string $id)
    {
        $quiz = $this->ownedQuiz($request, $id);
        if ($quiz->status !== 'completed') {
            return redirect()->route('game.show', $quiz);
        }

        return view('game.result', [
            'quiz' => $quiz->load('players', 'answers'),
            'rewards' => config('poffy.rewards'),
            'remaining' => max(0, config('poffy.daily_limit') - Quiz::forOwner($request)->whereDate('created_at', today())->count()),
        ]);
    }

    private function ownedQuiz(Request $request, string $id, bool $lock = false): Quiz
    {
        $query = Quiz::forOwner($request)->whereKey($id);

        return ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
    }

    private function matchesTurn(Request $request, Quiz $quiz): bool
    {
        return $quiz->canResume()
            && (string) $request->input('question') === (string) $quiz->current_question
            && (string) $request->input('player') === (string) $quiz->current_player;
    }

    private function checkDailyLimit(Request $request): void
    {
        if (Quiz::forOwner($request)->whereDate('created_at', today())->count() >= config('poffy.daily_limit')) {
            throw ValidationException::withMessages(['limit' => 'You have used today’s five quizzes. Come back after midnight, Philippine time.']);
        }
    }
}
