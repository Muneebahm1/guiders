<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'student_id', 'student_name', 'created_by_id', 'guardian_name', 'cnic', 'phone', 'client_email', 'country',
    'university', 'university_tbd', 'course', 'service_type', 'service_detail',
    'intake', 'total_fee', 'currency', 'clauses', 'custom_terms', 'requirements', 'additional_notes', 'updated_by_id',
])]
class Contract extends Model
{
    public const STANDARD_CLAUSES = [
        ['id' => 'scope', 'title' => 'Scope of Services', 'text' => "The Guiders will provide counselling, university/program selection, application, and visa processing support as described in this agreement, based on the information provided by the student."],
        ['id' => 'payment', 'title' => 'Payment Terms', 'text' => "The total contract fee is payable according to the installment schedule below. Delays in payment may delay processing of the student's application."],
        ['id' => 'refund', 'title' => 'Refund & Cancellation Policy', 'text' => "Refunds, where applicable, will be processed as per The Guiders' standard refund policy, minus any non-recoverable costs already incurred on the student's behalf."],
        ['id' => 'confidentiality', 'title' => 'Confidentiality', 'text' => "All personal and academic documents shared by the student will be used solely for the purpose of this engagement and kept confidential."],
        ['id' => 'responsibility', 'title' => 'Client Responsibilities', 'text' => "The student agrees to provide accurate documents and respond to requests in a timely manner, as delays may affect application outcomes."],
        ['id' => 'liability', 'title' => 'Limitation of Liability', 'text' => "The Guiders facilitates the application and visa process but is not responsible for final admission or visa decisions, which rest solely with the relevant institution or authority."],
        ['id' => 'fakedocs', 'title' => 'Authenticity of Documents', 'text' => "The student is solely responsible for the authenticity of all documents provided. If any document submitted by the student is found to be fake, forged, or fraudulent, The Guiders bears no liability for the consequences, and no amount paid under this agreement will be refunded or returned."],
        ['id' => 'law', 'title' => 'Governing Law', 'text' => "This agreement is governed by the laws of Pakistan."],
    ];

    protected function casts(): array
    {
        return [
            'university_tbd' => 'boolean',
            'total_fee' => 'decimal:2',
            'clauses' => 'array',
            'requirements' => 'array',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Name shown on the contract: the linked student, or the typed-in name
     * when the student is not in the database.
     */
    public function displayName(): string
    {
        return $this->student?->name ?? $this->student_name ?? '—';
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function installments()
    {
        return $this->hasMany(ContractInstallment::class);
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    public function revisions()
    {
        return $this->hasMany(ContractRevision::class)->latest();
    }

    /**
     * Edit and delete: admin, or the counselor who created it. Processing team can only view.
     */
    public function canBeManagedBy(User $user): bool
    {
        return $user->isAdmin() || $this->created_by_id === $user->id;
    }

    /**
     * Requirement texts (every listed requirement is required; the old "optional" flag is ignored).
     */
    public function requirementTexts(): array
    {
        return collect($this->requirements ?? [])->pluck('text')->filter()->values()->all();
    }

    /**
     * Readable values of the fields tracked in the change history.
     */
    public function historySnapshot(): array
    {
        $this->loadMissing('installments', 'student');

        return [
            'Student' => $this->displayName(),
            'Father / Guardian' => $this->guardian_name,
            'CNIC / Passport' => $this->cnic,
            'Contact number' => $this->phone,
            'Client email' => $this->client_email,
            'Country' => $this->country,
            'University' => $this->university_tbd ? 'To be finalized by The Guiders' : $this->university,
            'Program / Course' => $this->course,
            'Service type' => $this->service_type,
            'Intake' => $this->intake,
            'Service details' => $this->service_detail,
            'Total fee' => $this->total_fee !== null ? number_format((float) $this->total_fee, 2).' '.$this->currency : null,
            'Currency' => $this->currency,
            'Clauses' => collect($this->selectedClauses())->pluck('title')->join(', '),
            'Additional terms' => $this->custom_terms,
            'Requirements' => implode('; ', $this->requirementTexts()),
            'Installments' => $this->installments->map(fn ($i) => trim(($i->description ?: 'Installment').' – '.number_format((float) $i->amount, 2).($i->due_date ? ' due '.$i->due_date->format('M j, Y') : '')))->join('; '),
            'Additional notes' => $this->additional_notes,
        ];
    }

    public function selectedClauses(): array
    {
        $ids = $this->clauses ?? [];

        return array_values(array_filter(self::STANDARD_CLAUSES, fn ($clause) => in_array($clause['id'], $ids)));
    }
}
