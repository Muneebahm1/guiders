<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'invoice_number', 'student_id', 'student_name', 'application_id', 'created_by_id',
    'issued_date', 'due_date', 'subtotal', 'tax', 'total', 'currency', 'notes', 'terms',
    'payment_status', 'payment_date', 'payment_received_from', 'payment_method', 'payment_reference',
    'payment_note', 'proof_path', 'proof_name', 'payment_submitted_by_id', 'payment_submitted_at',
    'payment_reviewed_by_id', 'payment_reviewed_at', 'rejection_note',
])]
class Invoice extends Model
{
    public const STATUS_UNPAID = 'Unpaid';
    public const STATUS_PENDING = 'Pending Confirmation';
    public const STATUS_CONFIRMED = 'Confirmed';
    public const STATUS_REJECTED = 'Rejected';

    public const STATUS_BADGES = [
        self::STATUS_UNPAID => 'secondary',
        self::STATUS_PENDING => 'warning',
        self::STATUS_CONFIRMED => 'success',
        self::STATUS_REJECTED => 'danger',
    ];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'due_date' => 'date',
            'payment_date' => 'date',
            'payment_submitted_at' => 'datetime',
            'payment_reviewed_at' => 'datetime',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function displayName(): string
    {
        return $this->student?->name ?? $this->student_name ?? '—';
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function canBeDeletedBy(User $user): bool
    {
        // A confirmed invoice has a receipt: only admin may remove it (the receipt goes with it).
        if ($this->payment_status === self::STATUS_CONFIRMED) {
            return $user->isAdmin();
        }

        return $user->isAdmin() || $this->created_by_id === $user->id;
    }

    public function isViewableBy(User $user): bool
    {
        return $user->hasBackOfficeAccess() || $this->created_by_id === $user->id;
    }

    /** Proof can be submitted (or re-submitted after a rejection) by anyone who can see the invoice. */
    public function canSubmitPaymentBy(User $user): bool
    {
        return in_array($this->payment_status, [self::STATUS_UNPAID, self::STATUS_REJECTED], true) && $this->isViewableBy($user);
    }

    /** Finance check: admin and processing team only. */
    public function canReviewPaymentBy(User $user): bool
    {
        return $this->payment_status === self::STATUS_PENDING && $user->hasBackOfficeAccess();
    }

    public function statusBadge(): string
    {
        return self::STATUS_BADGES[$this->payment_status] ?? 'secondary';
    }

    public function paymentSubmittedBy()
    {
        return $this->belongsTo(User::class, 'payment_submitted_by_id');
    }

    public function paymentReviewedBy()
    {
        return $this->belongsTo(User::class, 'payment_reviewed_by_id');
    }

    public function receipt()
    {
        return $this->hasOne(Receipt::class);
    }

    public static function generateNumber(): string
    {
        $prefix = strtoupper(now()->format('M')).'/'.now()->format('Y');

        $count = static::where('invoice_number', 'like', '%/'.$prefix)->count();

        return sprintf('%03d/%s', $count + 1, $prefix);
    }
}
