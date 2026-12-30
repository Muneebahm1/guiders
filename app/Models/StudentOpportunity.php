<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * An opportunity shortlisted for a student by the counselor, processing team or admin.
 * Seen only on the staff Student Detail page.
 */
#[Fillable(['student_id', 'opportunity_id', 'status', 'note', 'added_by_id', 'actioned_by_id', 'actioned_at', 'application_id'])]
class StudentOpportunity extends Model
{
    protected $table = 'student_opportunity';

    const SHORTLISTED = 'shortlisted';
    const APPLIED = 'applied';
    const REMOVED = 'removed';

    protected function casts(): array
    {
        return ['actioned_at' => 'datetime'];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function opportunity()
    {
        return $this->belongsTo(Opportunity::class);
    }

    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by_id');
    }

    public function actionedBy()
    {
        return $this->belongsTo(User::class, 'actioned_by_id');
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    /** "Ali Khan (Counselor)" for the given user, or "—". */
    public static function personLabel(?User $user): string
    {
        if (! $user) {
            return '—';
        }

        return $user->name.' ('.(User::roleLabels()[$user->role] ?? ucfirst($user->role)).')';
    }

    /**
     * Keep the shortlist in step with the student's real applications:
     * an application for the opportunity exists → Applied (linked to it); none exists → back to Shortlisted.
     * Removed rows are left alone.
     */
    public static function syncWithApplications(Student $student): void
    {
        $applicationIds = $student->applications()->whereNotNull('opportunity_id')
            ->orderBy('id')->get(['id', 'opportunity_id'])
            ->groupBy('opportunity_id')->map(fn ($apps) => $apps->first()->id);

        static::where('student_id', $student->id)->where('status', '!=', self::REMOVED)->get()
            ->each(function (self $item) use ($applicationIds) {
                $applicationId = $applicationIds->get($item->opportunity_id);

                if ($applicationId && ($item->status !== self::APPLIED || ! $item->application_id)) {
                    // Applied outside the shortlist ("+ Add Application"), or the link was lost.
                    $item->update(['status' => self::APPLIED, 'application_id' => $applicationId]);
                } elseif (! $applicationId && $item->status === self::APPLIED) {
                    // The application was deleted: the opportunity is an open option again.
                    $item->update(['status' => self::SHORTLISTED, 'application_id' => null, 'actioned_by_id' => null, 'actioned_at' => null]);
                }
            });
    }

    /** Admin, processing team and the student's assigned counselor: same rule as the Student Detail page. */
    public static function canManage(User $user, Student $student): bool
    {
        return $user->hasBackOfficeAccess()
            || ($user->isCounselor() && $student->counselor_id === $user->id);
    }
}
