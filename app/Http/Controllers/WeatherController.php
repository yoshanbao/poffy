<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Services\LocationService;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WeatherController extends Controller
{
    public function show(Request $request, LocationService $locations, WeatherService $weather)
    {
        $data = $request->validate(['location' => ['required', Rule::in(array_keys(config('poffy.locations')))]]);
        $location = $locations->find($data['location']);
        $snapshot = $weather->get($location);
        $owned = Quiz::forOwner($request);
        $dailyLimit = config('poffy.daily_limit');
        $remaining = max(0, $dailyLimit - (clone $owned)->whereDate('created_at', today())->count());
        $townRuns = $owned->inProgress()->where('location_code', $location['code']);
        $active = (clone $townRuns)->forToday()->latest()->first();
        $previous = $active ? null : $townRuns->where('weather->edition', 'daily-simple')
            ->where('weather->today->date', '<', now('Asia/Manila')->toDateString())->latest()->first();

        $resume = $active ? route('game.show', $active) : null;
        $run = $active ?? $previous;
        $saved = $run ? [
            'url' => route('game.show', $run),
            'summary' => 'Stop '.($run->current_question + 1).' of '.count($run->questions).' · '
                .($run->mode === 'party' ? 'Pass & play' : 'Solo').' · '.($run->isTimed() ? 'Timed' : 'No timer')
                .(($run->weather['practice'] ?? false) ? ' · Example weather' : ''),
            'date' => $run->created_at->format('M j, Y'),
        ] : null;
        $day = now('Asia/Manila')->toDateString();
        // An account change in another tab also changes the form name and CSRF token.
        $viewer = hash('sha256', ($request->user()?->getAuthIdentifier() ?? 'guest').'|'.$request->session()->get('guest_id'));
        $tag = '"'.hash('sha256', json_encode([$snapshot, $day, $remaining, $resume, $saved, $viewer, $location['code']])).'"';
        $retryAfter = $snapshot ? 901 - (now()->timestamp % 900) : 50;

        if ($request->wantsJson()) {
            $headers = ['Cache-Control' => 'private, no-cache', 'ETag' => $tag, 'X-Refresh-After' => $retryAfter, 'Vary' => 'Accept, Cookie'];
            if (in_array($tag, $request->getETags(), true)) return response('', 304, $headers);
            return response()->json([
                'available' => $snapshot !== null, 'remaining' => $remaining, 'resume' => $resume,
                'saved' => $saved, 'viewer' => $viewer,
                'board' => view('weather.live-board', ['weather' => $snapshot, 'location' => $location])->render(),
            ], 200, $headers);
        }

        $request->session()->put('weather_location', $data['location']);
        return response()->view('weather.show', [
            'weather' => $snapshot, 'location' => $location, 'dailyLimit' => $dailyLimit,
            'locations' => $locations->all(), 'lastLocation' => $data['location'],
            'remaining' => $remaining, 'active' => $active, 'saved' => $saved,
            'tag' => $tag, 'viewer' => $viewer, 'retryAfter' => $retryAfter,
        ])->header('Cache-Control', 'no-store, private');
    }
}
