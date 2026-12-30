<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Receipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Finance payment confirmation (full payment):
 * proof submitted (admin / processing team / counselor) -> confirmed or rejected (admin / processing team).
 * Confirming generates the payment confirmation receipt for the invoice.
 */
class InvoicePaymentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin,processing_team,counselor');
        $this->middleware('role:admin,processing_team')->only(['confirm', 'reject']);
    }

    public function submit(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->canSubmitPaymentBy(Auth::user()), 403);

        $data = $request->validate([
            'payment_date' => ['required', 'date'],
            'payment_received_from' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', 'in:'.implode(',', Receipt::PAYMENT_METHODS)],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'payment_note' => ['nullable', 'string', 'max:2000'],
            'proof' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp'],
        ]);

        $file = $request->file('proof');
        $oldProof = $invoice->proof_path;

        $invoice->update([
            'payment_status' => Invoice::STATUS_PENDING,
            'payment_date' => $data['payment_date'],
            'payment_received_from' => $data['payment_received_from'],
            'payment_method' => $data['payment_method'],
            'payment_reference' => $data['payment_reference'] ?? null,
            'payment_note' => $data['payment_note'] ?? null,
            'proof_path' => $file->store('invoice_payments/'.$invoice->id, 'local'),
            'proof_name' => $file->getClientOriginalName(),
            'payment_submitted_by_id' => Auth::id(),
            'payment_submitted_at' => now(),
            'payment_reviewed_by_id' => null,
            'payment_reviewed_at' => null,
        ]);

        if ($oldProof && $oldProof !== $invoice->proof_path) {
            Storage::disk('local')->delete($oldProof);
        }

        ActivityLog::record('invoice.payment_submitted', "Submitted payment proof for invoice {$invoice->invoice_number} (\"{$invoice->displayName()}\")");

        return redirect()->route('invoices.show', $invoice)->with('status', 'Payment proof submitted. Admin / processing team will check and confirm it.');
    }

    public function proof(Invoice $invoice)
    {
        abort_unless($invoice->isViewableBy(Auth::user()), 403);
        abort_unless($invoice->proof_path && Storage::disk('local')->exists($invoice->proof_path), 404);

        return Storage::disk('local')->download($invoice->proof_path, $invoice->proof_name);
    }

    public function confirm(Request $request, Invoice $invoice)
    {
        $user = Auth::user();
        abort_unless($invoice->canReviewPaymentBy($user), 403);

        $data = $request->validate([
            'received_by' => ['required', 'string', 'max:255'],
        ]);

        $invoice->load('items', 'application.opportunity');

        $receipt = DB::transaction(function () use ($invoice, $user, $data) {
            $purpose = $invoice->items->pluck('item')->filter()->implode(', ');
            if ($invoice->application?->opportunity) {
                $purpose .= ' – '.$invoice->application->opportunity->name;
            }

            $receipt = Receipt::create([
                'invoice_id' => $invoice->id,
                'receipt_number' => Receipt::generateNumber(),
                'receipt_date' => $invoice->payment_date ?? now(),
                'received_from' => $invoice->payment_received_from ?: $invoice->displayName(),
                'student_id' => $invoice->student_id,
                'client_name' => $invoice->displayName(),
                'currency' => $invoice->currency,
                'amount' => $invoice->total,
                'purpose' => mb_substr($purpose ?: 'Invoice '.$invoice->invoice_number, 0, 500),
                'total_due' => $invoice->total,
                'amount_paid' => $invoice->total,
                'payment_method' => $invoice->payment_method ?: 'Cash',
                'payment_reference' => $invoice->payment_reference,
                'received_by' => $data['received_by'],
                'created_by_id' => $user->id,
            ]);

            $invoice->update([
                'payment_status' => Invoice::STATUS_CONFIRMED,
                'payment_reviewed_by_id' => $user->id,
                'payment_reviewed_at' => now(),
                'rejection_note' => null,
            ]);

            return $receipt;
        });

        ActivityLog::record('invoice.payment_confirmed', "Confirmed payment for invoice {$invoice->invoice_number} – receipt {$receipt->receipt_number}");

        return redirect()->route('receipts.show', $receipt)->with('status', 'Payment confirmed. Payment confirmation receipt generated.');
    }

    public function reject(Request $request, Invoice $invoice)
    {
        $user = Auth::user();
        abort_unless($invoice->canReviewPaymentBy($user), 403);

        $data = $request->validate([
            'rejection_note' => ['required', 'string', 'max:2000'],
        ]);

        $invoice->update([
            'payment_status' => Invoice::STATUS_REJECTED,
            'payment_reviewed_by_id' => $user->id,
            'payment_reviewed_at' => now(),
            'rejection_note' => $data['rejection_note'],
        ]);

        ActivityLog::record('invoice.payment_rejected', "Rejected payment for invoice {$invoice->invoice_number}: {$data['rejection_note']}");

        return redirect()->route('invoices.show', $invoice)->with('status', 'Payment rejected. The note is shown on the invoice.');
    }
}
