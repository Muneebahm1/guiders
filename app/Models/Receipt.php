<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Cash receipt, printed as a student copy and an office copy on one A4 page.
 */
#[Fillable([
    'invoice_id', 'receipt_number', 'receipt_date', 'received_from', 'student_id', 'client_name', 'currency',
    'amount', 'purpose', 'total_due', 'amount_paid', 'payment_method', 'payment_reference',
    'received_by', 'created_by_id',
])]
class Receipt extends Model
{
    public const PAYMENT_METHODS = ['Cash', 'Online Transfer', 'Others'];

    public const LEGAL_NAME = 'THE GUIDERS OVERSEAS EDUCATIONAL SERVICES PVT LTD';

    public const DEFAULT_ADDRESS = 'Office# 12, 4th Floor Trade Center B Block Gulberg Green Islamabad';

    protected function casts(): array
    {
        return [
            'receipt_date' => 'date',
            'amount' => 'decimal:2',
            'total_due' => 'decimal:2',
            'amount_paid' => 'decimal:2',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function clientDisplay(): string
    {
        return $this->client_name ?: ($this->student?->name ?? '');
    }

    /** Total paid so far: the figure entered, else this receipt's amount. */
    public function paidAmount(): float
    {
        return (float) ($this->amount_paid ?? $this->amount);
    }

    /** Total due: the figure entered, else the amount paid (i.e. fully paid). */
    public function totalDue(): float
    {
        return $this->total_due !== null ? (float) $this->total_due : $this->paidAmount();
    }

    public function balanceDue(): float
    {
        return max(0, $this->totalDue() - $this->paidAmount());
    }

    public function money($value): string
    {
        return $value === null ? '' : $this->currency.' '.number_format((float) $value, 2);
    }

    /**
     * Back office sees all receipts. A counselor sees receipts they made, and the confirmed receipt of their own invoices.
     */
    public function isViewableBy(User $user): bool
    {
        return $user->hasBackOfficeAccess()
            || $this->created_by_id === $user->id
            || ($this->invoice && $this->invoice->created_by_id === $user->id);
    }

    /** Receipt of a confirmed invoice: admin only. Manual receipt: admin, or the person who made it. */
    public function canBeDeletedBy(User $user): bool
    {
        if ($this->invoice_id) {
            return $user->isAdmin();
        }

        return $user->isAdmin() || $this->created_by_id === $user->id;
    }

    public static function generateNumber(): string
    {
        $prefix = 'RCPT-'.now()->format('Y').'-';
        $last = static::where('receipt_number', 'like', $prefix.'%')->orderByDesc('id')->value('receipt_number');
        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
