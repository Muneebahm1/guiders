<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CompanySettings;
use App\Models\Receipt;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReceiptController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin,processing_team,counselor');
        // Manual receipts (not from an invoice): finance only. Counselors get receipts through invoice confirmation.
        $this->middleware('role:admin,processing_team')->only(['create', 'store']);
    }

    public function index()
    {
        $user = Auth::user();

        $receipts = Receipt::with(['creator', 'student', 'invoice'])
            ->when(! $user->hasBackOfficeAccess(), fn ($q) => $q->where(fn ($w) => $w
                ->where('created_by_id', $user->id)
                ->orWhereHas('invoice', fn ($i) => $i->where('created_by_id', $user->id))))
            ->latest('id')
            ->get();

        return view('receipts.index', compact('receipts'));
    }

    public function create()
    {
        $students = Student::orderBy('name')->get(['id', 'name']);

        return view('receipts.create', compact('students'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'receipt_date' => ['required', 'date'],
            'received_from' => ['required', 'string', 'max:255'],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'currency' => ['required', 'string', 'max:10'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'purpose' => ['required', 'string', 'max:500'],
            'total_due' => ['nullable', 'numeric', 'min:0'],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', 'in:'.implode(',', Receipt::PAYMENT_METHODS)],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'received_by' => ['required', 'string', 'max:255'],
        ]);

        // A student picked from the list must match the client name shown, otherwise keep it as free text.
        if (! empty($data['student_id'])) {
            $student = Student::find($data['student_id']);
            if (blank($data['client_name'] ?? null)) {
                $data['client_name'] = $student->name;
            } elseif (strcasecmp(trim($data['client_name']), $student->name) !== 0) {
                $data['student_id'] = null;
            }
        }

        $receipt = Receipt::create($data + [
            'receipt_number' => Receipt::generateNumber(),
            'created_by_id' => Auth::id(),
        ]);

        ActivityLog::record('receipt.created', "Generated cash receipt {$receipt->receipt_number} from \"{$receipt->received_from}\" ({$receipt->money($receipt->amount)})");

        return redirect()->route('receipts.show', $receipt)->with('status', 'Receipt generated.');
    }

    public function show(Receipt $receipt)
    {
        $this->authorizeView($receipt);

        return view('receipts.show', ['receipt' => $receipt->load(['creator', 'student', 'invoice'])]);
    }

    public function pdf(Request $request, Receipt $receipt)
    {
        $this->authorizeView($receipt);

        $company = CompanySettings::current();
        $address = $company?->office_address ?: ($company?->address ?: Receipt::DEFAULT_ADDRESS);
        $receipt->load('invoice');
        $pdf = Pdf::loadView('receipts.pdf', compact('receipt', 'address'))->setPaper('a4');
        $filename = 'Receipt-'.$receipt->receipt_number.'.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    public function destroy(Receipt $receipt)
    {
        if (! $receipt->canBeDeletedBy(Auth::user())) {
            abort(403);
        }

        $number = $receipt->receipt_number;
        $invoice = $receipt->invoice;
        $receipt->delete();

        // Receipt removed by mistake: the invoice goes back to "Pending Confirmation" so it can be confirmed again.
        if ($invoice) {
            $invoice->update([
                'payment_status' => \App\Models\Invoice::STATUS_PENDING,
                'payment_reviewed_by_id' => null,
                'payment_reviewed_at' => null,
            ]);
        }

        ActivityLog::record('receipt.deleted', "Deleted cash receipt {$number}");

        return redirect()->route('receipts.index')->with('status', "Receipt {$number} deleted.");
    }

    private function authorizeView(Receipt $receipt): void
    {
        if (! $receipt->isViewableBy(Auth::user())) {
            abort(403);
        }
    }
}
