<?php

namespace App\Http\Controllers;

use App\Mail\ContractGeneratedMail;
use App\Models\ActivityLog;
use App\Models\CompanySettings;
use App\Models\Contract;
use App\Models\Student;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ContractController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin,processing_team,counselor');
    }

    public function index()
    {
        $user = Auth::user();

        $contracts = $user->hasBackOfficeAccess()
            ? Contract::with(['student', 'creator'])->latest()->get()
            : Contract::with(['student', 'creator'])->where('created_by_id', $user->id)->latest()->get();

        return view('contracts.index', compact('contracts'));
    }

    public function create(Request $request)
    {
        $students = Student::orderBy('name')->get(['id', 'name']);
        $selectedStudent = $request->filled('student_id')
            ? $students->firstWhere('id', (int) $request->student_id)
            : null;
        $layout = CompanySettings::current()->contractLayout();

        return view('contracts.create', compact('students', 'selectedStudent', 'layout'));
    }

    public function store(Request $request)
    {
        [$attributes, $installments] = $this->validated($request);

        $contract = Contract::create($attributes + ['created_by_id' => Auth::id()]);
        $this->syncInstallments($contract, $installments);

        ActivityLog::record('contract.created', "Created contract for \"{$contract->displayName()}\"");

        $this->sendContractEmails($contract);

        return redirect()->route('contracts.show', $contract)->with('status', 'Contract generated.');
    }

    public function edit(Contract $contract)
    {
        $this->authorizeManage($contract);

        $contract->load(['installments', 'student']);
        $students = Student::orderBy('name')->get(['id', 'name']);
        $selectedStudent = $contract->student ? $students->firstWhere('id', $contract->student_id) : null;
        $layout = CompanySettings::current()->contractLayout();

        return view('contracts.create', compact('students', 'selectedStudent', 'layout', 'contract'));
    }

    public function update(Request $request, Contract $contract)
    {
        $this->authorizeManage($contract);

        [$attributes, $installments] = $this->validated($request);
        $before = $contract->historySnapshot();

        DB::transaction(function () use ($contract, $attributes, $installments) {
            $contract->update($attributes + ['updated_by_id' => Auth::id()]);
            $this->syncInstallments($contract, $installments);
        });

        $contract->refresh()->load(['installments', 'student']);
        $after = $contract->historySnapshot();

        $changes = [];
        foreach ($after as $label => $value) {
            $old = (string) ($before[$label] ?? '');
            $new = (string) ($value ?? '');
            if ($old !== $new) {
                $changes[] = ['field' => $label, 'old' => $old, 'new' => $new];
            }
        }

        if ($changes) {
            $contract->revisions()->create(['user_id' => Auth::id(), 'changes' => $changes]);
        }

        ActivityLog::record('contract.updated', "Edited contract for \"{$contract->displayName()}\" (".count($changes).' change'.(count($changes) === 1 ? '' : 's').')');

        return redirect()->route('contracts.show', $contract)->with('status', $changes ? 'Contract updated.' : 'No changes to save.');
    }

    public function destroy(Contract $contract)
    {
        $this->authorizeManage($contract);

        $name = $contract->displayName();
        $contract->delete();

        ActivityLog::record('contract.deleted', "Deleted contract for \"{$name}\"");

        return redirect()->route('contracts.index')->with('status', 'Contract deleted.');
    }

    private function authorizeManage(Contract $contract): void
    {
        if (! $contract->canBeManagedBy(Auth::user())) {
            abort(403);
        }
    }

    /**
     * @return array{0: array, 1: array} contract attributes, installment rows
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'student_id' => ['nullable', 'exists:students,id'],
            'student_name' => ['required_without:student_id', 'nullable', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'cnic' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'client_email' => ['nullable', 'email', 'max:255'],
            'country' => ['nullable', 'string', 'max:100'],
            'university' => ['nullable', 'string', 'max:255'],
            'course' => ['nullable', 'string', 'max:255'],
            'service_type' => ['nullable', 'string', 'max:255'],
            'service_detail' => ['required', 'string'],
            'intake' => ['nullable', 'string', 'max:100'],
            'total_fee' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:10'],
            'clauses' => ['nullable', 'array'],
            'clauses.*' => ['string'],
            'custom_terms' => ['nullable', 'string'],
            'additional_notes' => ['nullable', 'string', 'max:5000'],
            'requirements' => ['nullable', 'array'],
            'requirements.*.text' => ['nullable', 'string', 'max:255'],
            'installments' => ['nullable', 'array'],
            'installments.*.description' => ['nullable', 'string', 'max:255'],
            'installments.*.amount' => ['nullable', 'numeric', 'min:0'],
            'installments.*.due_date' => ['nullable', 'date'],
        ]);

        // Every listed requirement is required (no "optional" flag any more).
        $requirements = collect($data['requirements'] ?? [])
            ->filter(fn ($row) => filled($row['text'] ?? null))
            ->map(fn ($row) => ['text' => trim($row['text']), 'required' => true])
            ->values()
            ->all();

        $attributes = [
            'student_id' => $data['student_id'] ?? null,
            'student_name' => blank($data['student_id'] ?? null) ? trim($data['student_name'] ?? '') : null,
            'guardian_name' => $data['guardian_name'] ?? null,
            'cnic' => $data['cnic'] ?? null,
            'phone' => $data['phone'] ?? null,
            'client_email' => $data['client_email'] ?? null,
            'country' => $data['country'] ?? null,
            'university' => $request->boolean('university_tbd') ? null : ($data['university'] ?? null),
            'university_tbd' => $request->boolean('university_tbd'),
            'course' => $data['course'] ?? null,
            'service_type' => $data['service_type'] ?? null,
            'service_detail' => $data['service_detail'],
            'intake' => $data['intake'] ?? null,
            'total_fee' => $data['total_fee'] ?? null,
            'currency' => $data['currency'],
            'clauses' => $data['clauses'] ?? [],
            'custom_terms' => $data['custom_terms'] ?? null,
            'additional_notes' => filled($data['additional_notes'] ?? null) ? trim($data['additional_notes']) : null,
            'requirements' => $requirements,
        ];

        $installments = collect($data['installments'] ?? [])
            ->reject(fn ($row) => blank($row['description'] ?? null) && blank($row['amount'] ?? null) && blank($row['due_date'] ?? null))
            ->values()
            ->all();

        return [$attributes, $installments];
    }

    private function syncInstallments(Contract $contract, array $rows): void
    {
        $contract->installments()->delete();

        foreach ($rows as $i => $row) {
            $contract->installments()->create([
                'description' => $row['description'] ?? null,
                'amount' => $row['amount'] ?? 0,
                'due_date' => $row['due_date'] ?? null,
                'sort_order' => $i,
            ]);
        }
    }

    public function show(Contract $contract)
    {
        $user = Auth::user();

        if (! $user->hasBackOfficeAccess() && $contract->created_by_id !== $user->id) {
            abort(403);
        }

        $contract->load(['installments', 'student', 'creator', 'updatedBy', 'revisions.user']);
        $layout = CompanySettings::current()->contractLayout();

        return view('contracts.show', compact('contract', 'layout'));
    }

    public function pdf(Contract $contract)
    {
        $user = Auth::user();

        if (! $user->hasBackOfficeAccess() && $contract->created_by_id !== $user->id) {
            abort(403);
        }

        $contract->load(['installments', 'student', 'creator', 'updatedBy']);
        $layout = CompanySettings::current()->contractLayout();
        $logoData = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('img/logo/logoguidr.png')));

        $filename = 'Contract-'.Str::slug($contract->displayName()).'.pdf';

        return Pdf::loadView('contracts.pdf', compact('contract', 'layout', 'logoData'))
            ->setPaper('a4')
            ->download($filename);
    }

    private function sendContractEmails(Contract $contract): void
    {
        $contract->loadMissing(['student', 'creator']);

        if ($contract->client_email) {
            try {
                Mail::to($contract->client_email)->send(new ContractGeneratedMail($contract, forClient: true));
            } catch (\Throwable $e) {
                Log::warning("Failed to send contract email to client: {$e->getMessage()}");
            }
        }

        if ($contract->creator?->email) {
            try {
                Mail::to($contract->creator->email)->send(new ContractGeneratedMail($contract, forClient: false));
            } catch (\Throwable $e) {
                Log::warning("Failed to send contract email to counselor: {$e->getMessage()}");
            }
        }
    }
}
