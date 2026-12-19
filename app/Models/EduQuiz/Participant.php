<?php

namespace App\Models\EduQuiz;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Participant extends Model
{
    protected $table = 'eduquiz_participants';

    protected $fillable = [
        'name', 'email', 'phone', 'job_title', 'company', 'consent_accepted_at',
        'feedback_rating', 'feedback_comment', 'feedback_submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'consent_accepted_at' => 'immutable_datetime',
            'feedback_rating' => 'integer',
            'feedback_submitted_at' => 'immutable_datetime',
        ];
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }
}
