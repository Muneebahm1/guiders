<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tracks whether a user has seen the pop-up for an interview that was scheduled or updated.
 */
#[Fillable(['interview_id', 'user_id', 'kind', 'seen_at'])]
class InterviewNotice extends Model
{
    protected function casts(): array
    {
        return [
            'seen_at' => 'datetime',
        ];
    }

    public function interview()
    {
        return $this->belongsTo(Interview::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Unseen notices for a user, for interviews that have not happened yet.
     */
    public static function pendingFor(User $user)
    {
        return static::where('user_id', $user->id)
            ->whereNull('seen_at')
            ->whereHas('interview', fn ($q) => $q->where('interview_at', '>=', now()))
            ->with('interview.application.student', 'interview.application.opportunity')
            ->get()
            ->sortBy(fn ($notice) => $notice->interview->interview_at)
            ->values();
    }
}
