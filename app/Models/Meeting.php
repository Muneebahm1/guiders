<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * An online client meeting (Zoom / Google Meet link pasted by hand).
 * Visible to everyone added to it: conducted by, creator, participants,
 * and the linked student or partner company (their own logins). Admin sees all.
 */
#[Fillable([
    'client_type', 'client_id', 'client_name', 'client_contact', 'title', 'agenda',
    'platform', 'link', 'starts_at', 'duration_minutes', 'conducted_by_id', 'created_by_id',
    'status', 'outcome_notes',
])]
class Meeting extends Model
{
    const CLIENT_TYPES = ['student' => 'Student', 'lead' => 'Lead', 'partner' => 'Partner Company', 'other' => 'Other'];

    const PLATFORMS = ['Zoom', 'Google Meet', 'Other'];

    const STATUSES = ['Scheduled', 'Completed', 'Cancelled', 'No-show', 'Rescheduled'];

    const DURATIONS = [15, 30, 45, 60, 90];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
        ];
    }

    public function conductedBy()
    {
        return $this->belongsTo(User::class, 'conducted_by_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function participants()
    {
        return $this->belongsToMany(User::class, 'meeting_participants');
    }

    public function notices()
    {
        return $this->hasMany(MeetingNotice::class);
    }

    public function clientTypeLabel(): string
    {
        return self::CLIENT_TYPES[$this->client_type] ?? ucfirst($this->client_type);
    }

    public function endsAt()
    {
        return $this->starts_at->copy()->addMinutes($this->duration_minutes);
    }

    public function isUpcoming(): bool
    {
        return $this->endsAt()->isFuture();
    }

    public function isToday(): bool
    {
        return $this->starts_at->isToday();
    }

    /**
     * Meetings the given user was added to (admin is not special here: "My Meetings" is personal).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $studentId = $user->isStudent() ? $user->studentProfile?->id : null;

        return $query->where(function (Builder $q) use ($user, $studentId) {
            $q->where('conducted_by_id', $user->id)
                ->orWhere('created_by_id', $user->id)
                ->orWhereHas('participants', fn ($p) => $p->where('users.id', $user->id))
                ->orWhere(fn ($p) => $p->where('client_type', 'partner')->where('client_id', $user->id));

            if ($studentId) {
                $q->orWhere(fn ($s) => $s->where('client_type', 'student')->where('client_id', $studentId));
            }
        });
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->isAdmin() || static::whereKey($this->id)->visibleTo($user)->exists();
    }

    /**
     * Staff who may edit details, status and outcome: creator, conducted by, or admin.
     */
    public function canBeManagedBy(User $user): bool
    {
        return $user->isAdmin() || in_array($user->id, [$this->created_by_id, $this->conducted_by_id], true);
    }

    /**
     * Everyone who should get the pop-up: conducted by, creator, participants, and the client's own login.
     */
    public function recipientIds(): array
    {
        $ids = collect([$this->conducted_by_id, $this->created_by_id])
            ->merge($this->participants()->pluck('users.id'));

        if ($this->client_type === 'partner' && $this->client_id) {
            $ids->push($this->client_id);
        }

        if ($this->client_type === 'student' && $this->client_id) {
            $ids->push(Student::whereKey($this->client_id)->value('user_id'));
        }

        return $ids->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /**
     * Replace notices with fresh unseen ones for everyone except the person who made the change.
     */
    public function notifyRecipients(string $kind, ?int $exceptUserId = null): void
    {
        $this->notices()->delete();

        foreach ($this->recipientIds() as $userId) {
            if ($userId === $exceptUserId) {
                continue;
            }
            $this->notices()->create(['user_id' => $userId, 'kind' => $kind]);
        }
    }
}
