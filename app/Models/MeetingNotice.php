<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tracks whether a user has seen the pop-up for a meeting that was scheduled or changed.
 */
#[Fillable(['meeting_id', 'user_id', 'kind', 'seen_at'])]
class MeetingNotice extends Model
{
    protected function casts(): array
    {
        return [
            'seen_at' => 'datetime',
        ];
    }

    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }

    /**
     * Unseen notices for a user, for meetings that have not finished yet.
     */
    public static function pendingFor(User $user)
    {
        return static::where('user_id', $user->id)
            ->whereNull('seen_at')
            ->whereHas('meeting', fn ($q) => $q->where('starts_at', '>=', now()->subHours(2)))
            ->with('meeting.conductedBy')
            ->get()
            ->filter(fn ($notice) => $notice->meeting->isUpcoming())
            ->sortBy(fn ($notice) => $notice->meeting->starts_at)
            ->values();
    }
}
