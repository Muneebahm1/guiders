<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'company_name', 'address', 'bank_name', 'account_number', 'branch_code',
    'iban', 'notes', 'terms', 'updated_by_id',
    'header_text', 'footer_text', 'office_address', 'contract_details',
])]
class CompanySettings extends Model
{
    // Dummy placeholders shown prefilled in Contract Settings. Admin overwrites them.
    public const DEFAULT_HEADER_TEXT = 'Overseas Educational Services';
    public const DEFAULT_FOOTER_TEXT = 'Phone: +92 300 0000000 · Email: info@example.com · www.example.com';
    public const DEFAULT_CONTRACT_DETAILS = [
        ['label' => 'Office phone', 'value' => '+92 300 0000000'],
        ['label' => 'Email', 'value' => 'info@example.com'],
        ['label' => 'Website', 'value' => 'www.example.com'],
        ['label' => 'Registration / NTN', 'value' => 'NTN-0000000-0'],
        ['label' => 'Authorized signatory', 'value' => 'Name, Designation'],
    ];

    protected function casts(): array
    {
        return [
            'contract_details' => 'array',
        ];
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    public static function current(): self
    {
        return static::first();
    }

    /**
     * Everything the contract needs, with dummy fallbacks when a field was never saved.
     */
    public function contractLayout(): array
    {
        $details = $this->contract_details ?? self::DEFAULT_CONTRACT_DETAILS;

        return [
            'companyName' => $this->company_name ?: 'THE GUIDERS',
            'logoUrl' => asset('img/logo/logoguidr.png'),
            'header' => $this->header_text ?: self::DEFAULT_HEADER_TEXT,
            'officeAddress' => $this->office_address ?: $this->address,
            'footer' => $this->footer_text ?: self::DEFAULT_FOOTER_TEXT,
            'details' => array_values(array_filter($details, fn ($row) => filled($row['label'] ?? null) || filled($row['value'] ?? null))),
        ];
    }
}
