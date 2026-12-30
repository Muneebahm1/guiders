<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'student_id', 'opportunity_id', 'app_stage', 'fee_status', 'fee_date', 'tuition_status', 'ministry_status',
    'visa_stage', 'visa_submission_date', 'travel_status', 'travel_date',
])]
class Application extends Model
{
    const APP_STAGES = ['Not Applied', 'Submitted', 'Waiting for Acceptance', 'Accepted', 'Rejected'];

    const VISA_STAGES = ['Not Started', 'Documentation', 'Submitted', 'Approved', 'Rejected'];

    const TRAVEL_STATUSES = ['Not Ready', 'Cleared to Travel', 'Travelled'];

    // University tuition fee, set by hand (separate from the installment-based fee_status).
    const TUITION_STATUSES = ['Tuition Fee Due', 'Payment in Process', 'Partially Paid', 'Tuition Fee Paid', 'Payment Confirmation Pending'];

    // Tracks whose every change is recorded automatically in application_stage_changes.
    const STAGE_FIELDS = [
        'app_stage' => 'Application',
        'fee_status' => 'Fee',
        'tuition_status' => 'Tuition Fee',
        'ministry_status' => 'Ministry Docs',
        'visa_stage' => 'Visa',
        'travel_status' => 'Travel',
    ];

    const MINISTRY_STATUSES = ['Documents Required', 'Documents Prepared', 'Documents Submitted to Ministry', 'Under Process', 'Approved', 'Rejected / Corrections Required'];

    protected function casts(): array
    {
        return [
            'fee_date' => 'date',
            'visa_submission_date' => 'date',
            'travel_date' => 'date',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function opportunity()
    {
        return $this->belongsTo(Opportunity::class);
    }

    public function installments()
    {
        return $this->hasMany(Installment::class);
    }

    public function clearance()
    {
        return $this->hasOne(Clearance::class);
    }

    public function interviews()
    {
        return $this->hasMany(Interview::class)->orderBy('interview_at');
    }

    /**
     * Record every stage change (from any button, dropdown or automatic fee update).
     */
    protected static function booted(): void
    {
        static::updated(function (Application $application) {
            foreach (array_keys(self::STAGE_FIELDS) as $field) {
                if ($application->wasChanged($field)) {
                    ApplicationStageChange::create([
                        'application_id' => $application->id,
                        'user_id' => \Illuminate\Support\Facades\Auth::id(),
                        'field' => $field,
                        'old_value' => $application->getOriginal($field),
                        'new_value' => $application->getAttribute($field),
                    ]);
                }
            }
        });
    }

    public function stageChanges()
    {
        return $this->hasMany(ApplicationStageChange::class)->latest('id');
    }

    public function stageNotes()
    {
        return $this->hasMany(ApplicationStageNote::class)->latest();
    }

    public function tuitionDone(): bool
    {
        return in_array($this->tuition_status, ['Tuition Fee Paid', 'Payment Confirmation Pending'], true);
    }

    public function ministryDone(): bool
    {
        return $this->ministry_status === 'Approved';
    }

    /**
     * The next tuition / ministry status in the normal flow (Rejected is never suggested).
     */
    public function nextTuitionStatus(): string
    {
        return match ($this->tuition_status) {
            'Tuition Fee Due' => 'Payment in Process',
            'Payment in Process', 'Partially Paid' => 'Tuition Fee Paid',
            default => 'Tuition Fee Paid',
        };
    }

    public function nextMinistryStatus(): string
    {
        return match ($this->ministry_status) {
            'Documents Required' => 'Documents Prepared',
            'Documents Prepared' => 'Documents Submitted to Ministry',
            'Documents Submitted to Ministry' => 'Under Process',
            'Rejected / Corrections Required' => 'Documents Submitted to Ministry',
            default => 'Approved',
        };
    }

    public function nextAppStage(): string
    {
        $i = array_search($this->app_stage, self::APP_STAGES);

        return self::APP_STAGES[($i + 1) % count(self::APP_STAGES)];
    }

    public function nextVisaStage(): string
    {
        $i = array_search($this->visa_stage, self::VISA_STAGES);

        return self::VISA_STAGES[($i + 1) % count(self::VISA_STAGES)];
    }

    public function nextTravelStatus(): string
    {
        $i = array_search($this->travel_status, self::TRAVEL_STATUSES);

        return self::TRAVEL_STATUSES[($i + 1) % count(self::TRAVEL_STATUSES)];
    }

    public function recalculateFeeStatus(): static
    {
        $installments = $this->installments()->get();

        if ($installments->isEmpty()) {
            $this->fee_status = 'Not Set';
        } elseif ($installments->contains(fn ($i) => ! $i->paid_date && $i->due_date->isPast())) {
            $this->fee_status = 'Overdue';
        } elseif ($installments->contains(fn ($i) => ! $i->paid_date)) {
            $this->fee_status = 'Partially Paid';
        } else {
            $this->fee_status = 'Paid';
        }

        return $this;
    }

    public function canTravel(): bool
    {
        return (bool) $this->clearance?->signed_off;
    }

    /**
     * What the counselor should do next, in process order:
     * application -> fee -> tuition fee -> ministry documentation -> visa -> travel.
     *
     * type: action (one click), link (go to a section), blocked (needs something first), done.
     */
    public function nextStep(): array
    {
        if ($this->travel_status === 'Travelled') {
            return ['type' => 'done', 'label' => 'Travelled. Stages are locked.'];
        }

        if ($this->app_stage === 'Rejected') {
            return ['type' => 'done', 'label' => 'Application rejected. Nothing more to do.'];
        }

        if ($this->visa_stage === 'Rejected') {
            return ['type' => 'done', 'label' => 'Visa rejected. Travel not possible.'];
        }

        if ($this->app_stage !== 'Accepted') {
            $next = $this->nextAppStage();

            return ['type' => 'action', 'label' => "Move to {$next}", 'field' => 'app_stage', 'value' => $next];
        }

        if ($this->fee_status !== 'Paid') {
            return ['type' => 'link', 'label' => 'Record fee payments', 'reason' => "Fee is {$this->fee_status}."];
        }

        // Tuition and ministry steps only guide cases that have not started the visa yet,
        // so applications already in the visa process are not pulled back.
        if ($this->visa_stage === 'Not Started' && ! $this->tuitionDone()) {
            $next = $this->nextTuitionStatus();

            return ['type' => 'action', 'label' => "Tuition fee: {$next}", 'field' => 'tuition_status', 'value' => $next];
        }

        if ($this->visa_stage === 'Not Started' && ! $this->ministryDone()) {
            $next = $this->nextMinistryStatus();

            return ['type' => 'action', 'label' => "Ministry docs: {$next}", 'field' => 'ministry_status', 'value' => $next];
        }

        if ($this->visa_stage !== 'Approved') {
            $next = $this->nextVisaStage();

            return ['type' => 'action', 'label' => "Visa: move to {$next}", 'field' => 'visa_stage', 'value' => $next];
        }

        if ($this->travel_status === 'Not Ready') {
            if (! $this->canTravel()) {
                return ['type' => 'blocked', 'label' => 'Sign off dues clearance', 'reason' => 'Needed before the student can be cleared to travel.'];
            }

            return ['type' => 'action', 'label' => 'Clear to travel', 'field' => 'travel_status', 'value' => 'Cleared to Travel'];
        }

        if ($this->travel_status === 'Cleared to Travel') {
            return ['type' => 'action', 'label' => 'Mark as Travelled', 'field' => 'travel_status', 'value' => 'Travelled', 'confirm' => 'Mark this student as travelled? Stages will be locked after this.'];
        }

        return ['type' => 'done', 'label' => 'All steps complete.'];
    }

    public static function pendingTravelClearance()
    {
        return static::where('visa_stage', 'Approved')
            ->where('travel_status', 'Not Ready')
            ->whereDoesntHave('clearance', fn ($q) => $q->where('signed_off', true));
    }

    public function reminderLine(): string
    {
        return "Clearance pending: {$this->student->name} — visa approved, awaiting dues clearance sign-off before travel.";
    }
}
