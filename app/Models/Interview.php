<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * An interview for one application. Created and updated by the processing team or admin.
 * Each save notifies the student's counselor, partner company and the student (pop-up).
 */
#[Fillable(['application_id', 'interview_at', 'mode', 'location', 'requirements', 'created_by_id', 'updated_by_id'])]
class Interview extends Model
{
    const MODES = ['Online', 'On Campus', 'Embassy', 'Phone'];

    protected function casts(): array
    {
        return [
            'interview_at' => 'datetime',
        ];
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    public function notices()
    {
        return $this->hasMany(InterviewNotice::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    public function isUpcoming(): bool
    {
        return $this->interview_at->isFuture();
    }

    /**
     * User ids that must see the pop-up: the student's counselor, partner company and the student's own login.
     */
    public function recipientIds(): array
    {
        $student = $this->application->student;

        return collect([$student->counselor_id, $student->partner_id, $student->user_id])
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Replace all notices with fresh unseen ones, so everyone sees the latest details.
     */
    public function notifyRecipients(string $kind): void
    {
        $this->notices()->delete();

        foreach ($this->recipientIds() as $userId) {
            $this->notices()->create(['user_id' => $userId, 'kind' => $kind]);
        }
    }
}
