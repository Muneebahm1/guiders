<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CompanySettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DocumentLayoutController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin');
    }

    public function edit()
    {
        $company = CompanySettings::current();

        return view('document-layout.edit', compact('company'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'header_text' => ['nullable', 'string', 'max:1000'],
            'footer_text' => ['nullable', 'string', 'max:1000'],
            'office_address' => ['nullable', 'string', 'max:1000'],
            'details' => ['nullable', 'array'],
            'details.*.label' => ['nullable', 'string', 'max:100'],
            'details.*.value' => ['nullable', 'string', 'max:255'],
        ]);

        $details = collect($data['details'] ?? [])
            ->filter(fn ($row) => filled($row['label'] ?? null) || filled($row['value'] ?? null))
            ->map(fn ($row) => ['label' => trim($row['label'] ?? ''), 'value' => trim($row['value'] ?? '')])
            ->values()
            ->all();

        $company = CompanySettings::current();
        $company->update([
            'header_text' => $data['header_text'] ?? null,
            'footer_text' => $data['footer_text'] ?? null,
            'office_address' => $data['office_address'] ?? null,
            'contract_details' => $details,
            'updated_by_id' => Auth::id(),
        ]);

        ActivityLog::record('contract_settings.updated', 'Updated contract settings (header, footer, office details)');

        return redirect()->route('document-layout.edit')->with('status', 'Contract settings saved.');
    }
}
