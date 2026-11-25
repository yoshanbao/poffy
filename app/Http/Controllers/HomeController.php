<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizPlayer;
use App\Services\LocationService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request, LocationService $locations)
    {
        $owned = Quiz::forOwner($request);
        $lastTown = (clone $owned)->latest()->orderByDesc('id')->value('location_code');
        $finishedIds = (clone $owned)->where('status', 'completed')->select('id');
        $buddies = QuizPlayer::whereIn('quiz_id', $finishedIds)->where('reward', '!=', 'aaron')->distinct()->count('reward');
        $soloIds = (clone $owned)->where('status', 'completed')->where('mode', 'solo')->select('id');

        return view('home', [
            'locations' => $locations->all(),
            'lastLocation' => $request->session()->get('weather_location', $lastTown),
            'remaining' => max(0, config('poffy.daily_limit') - (clone $owned)->whereDate('created_at', today())->count()),
            'active' => (clone $owned)->resumable()->latest()->orderByDesc('id')->first(),
            'completed' => (clone $owned)->where('status', 'completed')->count(),
            'buddies' => $buddies,
            'bestScore' => QuizPlayer::whereIn('quiz_id', $soloIds)->max('score'),
        ]);
    }

    public function collection(Request $request)
    {
        $owned = Quiz::forOwner($request)->select('id');
        $players = QuizPlayer::whereIn('quiz_id', $owned)->whereNotNull('reward')->get();

        return view('collection', [
            'rewards' => config('poffy.rewards'),
            'counts' => $players->countBy('reward'),
            'total' => $players->count(),
        ]);
    }

    public function history(Request $request)
    {
        $filter = $request->validate(['show' => ['nullable', 'in:all,unfinished,completed']])['show'] ?? 'all';
        $quizzes = Quiz::forOwner($request)->with('players');
        if ($filter === 'unfinished') $quizzes->resumable();
        if ($filter === 'completed') $quizzes->where('status', 'completed');
        return view('history', [
            'filter' => $filter,
            'quizzes' => $quizzes->latest()->orderByDesc('id')->paginate(10)->withQueryString(),
        ]);
    }

    public function guide()
    {
        return view('guide', ['rewards' => config('poffy.rewards'), 'lessons' => config('weather-lessons')]);
    }
}
