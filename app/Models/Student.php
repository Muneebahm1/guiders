<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'user_id', 'counselor_id', 'partner_id', 'name',
    'contact', 'email', 'age', 'city', 'last_qualification', 'cgpa', 'english_test', 'english_score',
    'budget', 'desired_program', 'country', 'remarks', 'source',
])]
class Student extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function counselor()
    {
        return $this->belongsTo(User::class, 'counselor_id');
    }

    public function partner()
    {
        return $this->belongsTo(User::class, 'partner_id');
    }

    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    public function documents()
    {
        return $this->hasMany(StudentDocument::class)->latest();
    }

    public function contracts()
    {
        return $this->hasMany(Contract::class)->latest();
    }

    /**
     * The key details always shown on the profile box, as label => value (null when not on file).
     * Falls back to the login account and the latest contract when the student record itself is empty.
     */
    public function keyDetails(): array
    {
        $contract = $this->contracts->first();

        return [
            'Name' => $this->name ?: $contract?->student_name,
            'Email' => $this->email ?: ($this->user?->email ?: $contract?->client_email),
            'Passport / CNIC No.' => $contract?->cnic,
            'Budget' => $this->budget !== null ? number_format((float) $this->budget, 0) : null,
            'CGPA' => $this->cgpa,
            'Desired program' => $this->desired_program ?: $contract?->course,
        ];
    }

    /**
     * Profile fields that have a value, as label => value, for display.
     */
    public function profileDetails(): array
    {
        return array_filter([
            'Contact' => $this->contact,
            'Email' => $this->email,
            'Age' => $this->age,
            'City' => $this->city,
            'Last qualification' => $this->last_qualification,
            'CGPA' => $this->cgpa,
            'English test' => trim(($this->english_test ?? '').' '.($this->english_score ?? '')) ?: null,
            'Budget' => $this->budget !== null ? number_format((float) $this->budget, 0) : null,
            'Desired program' => $this->desired_program,
            'Desired country' => $this->country,
            'Remarks' => $this->remarks,
            'Source' => $this->source,
        ], fn ($v) => filled($v));
    }

    /**
     * Who may see this student's profile and documents: back office, the counselor, the partner who registered them.
     */
    public function isAccessibleBy(User $user): bool
    {
        return $user->hasBackOfficeAccess()
            || ($this->counselor_id && $this->counselor_id === $user->id)
            || ($this->partner_id && $this->partner_id === $user->id);
    }
}
