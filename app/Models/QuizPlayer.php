<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizPlayer extends Model
{
    protected $guarded = ['id'];

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function answers()
    {
        return $this->hasMany(Answer::class);
    }
}
