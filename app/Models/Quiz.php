<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class Quiz extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    // Keep fractions of a second so saving the turn does not shorten its timer.
    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected function casts(): array
    {
        return [
            'weather' => 'array',
            'questions' => 'array',
            'turn_started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function players()
    {
        return $this->hasMany(QuizPlayer::class)->orderBy('position');
    }

    public function answers()
    {
        return $this->hasMany(Answer::class);
    }

    public function scopeForOwner($query, Request $request)
    {
        if ($request->user()) {
            return $query->where('user_id', $request->user()->id);
        }

        return $query->whereNull('user_id')->where('guest_id', $request->session()->get('guest_id'));
    }

    public function scopeForToday($query)
    {
        return $query->where('weather->edition', 'daily-simple')
            ->where('weather->today->date', now('Asia/Manila')->toDateString())
            ->where('weather->practice', (bool) config('poffy.offline'))
            ->whereIn('location_code', array_keys(config('poffy.locations')));
    }

    public function scopeInProgress($query)
    {
        return $query->whereIn('status', ['ready', 'answering', 'review']);
    }

    public function scopeResumable($query)
    {
        return $query->inProgress()->where('weather->edition', 'daily-simple')
            ->whereIn('location_code', array_keys(config('poffy.locations')));
    }

    public function canResume(): bool
    {
        return in_array($this->status, ['ready', 'answering', 'review'], true)
            && ($this->weather['edition'] ?? null) === 'daily-simple'
            && isset(config('poffy.locations')[$this->location_code]);
    }

    public function todaysWeatherUrl(): string
    {
        return isset(config('poffy.locations')[$this->location_code])
            ? route('weather.show', ['location' => $this->location_code])
            : route('home').'#play';
    }

    public function isTimed(): bool
    {
        return $this->pace !== 'study';
    }

    public function secondsPerTurn(): int
    {
        return $this->mode === 'party' ? config('poffy.party_seconds') : config('poffy.solo_seconds');
    }
}
