{{-- Finance payment confirmation (full payment). Not printed. --}}
@php
    $me = auth()->user();
    $status = $invoice->payment_status ?? \App\Models\Invoice::STATUS_UNPAID;
@endphp

<div class="panel no-print mt-3">
    <div class="panel-head">
        <div>
            <h2>Payment Confirmation</h2>
            <p>Full payment of {{ $invoice->currency }} {{ number_format($invoice->total, 2) }} · checked and confirmed by Admin / Processing Team</p>
        </div>
        <span class="badge text-bg-{{ $invoice->statusBadge() }} fs-6">{{ $status }}</span>
    </div>

    <div class="p-3">
        @if ($errors->any())
            <div class="alert alert-danger py-2 small">
                @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif

        @if ($status === \App\Models\Invoice::STATUS_REJECTED)
            <div class="alert alert-danger">
                <div class="fw-semibold">Payment rejected by {{ $invoice->paymentReviewedBy->name ?? '—' }} on {{ $invoice->payment_reviewed_at?->format('M j, Y, h:i A') }}</div>
                <div style="white-space: pre-wrap;">{{ $invoice->rejection_note }}</div>
                <div class="small mt-1">Correct it and submit the proof again below.</div>
            </div>
        @endif

        {{-- Submitted details (pending / confirmed / rejected) --}}
        @if ($invoice->payment_submitted_at)
            <div class="row g-2 small mb-3">
                <div class="col-md-3"><span class="text-muted">Payment date</span><div>{{ $invoice->payment_date?->format('M j, Y') }}</div></div>
                <div class="col-md-3"><span class="text-muted">Received from</span><div>{{ $invoice->payment_received_from }}</div></div>
                <div class="col-md-3"><span class="text-muted">Method</span><div>{{ $invoice->payment_method }}@if ($invoice->payment_reference) · {{ $invoice->payment_reference }}@endif</div></div>
                <div class="col-md-3"><span class="text-muted">Proof</span><div>
                    @if ($invoice->proof_path)
                        <a href="{{ route('invoices.payment.proof', $invoice) }}">📎 {{ $invoice->proof_name }}</a>
                    @else — @endif
                </div></div>
                @if ($invoice->payment_note)
                    <div class="col-12"><span class="text-muted">Note</span><div style="white-space: pre-wrap;">{{ $invoice->payment_note }}</div></div>
                @endif
                <div class="col-12 text-muted">Submitted by {{ $invoice->paymentSubmittedBy->name ?? '—' }} on {{ $invoice->payment_submitted_at->format('M j, Y, h:i A') }}</div>
            </div>
        @endif

        @if ($status === \App\Models\Invoice::STATUS_CONFIRMED)
            <div class="alert alert-success d-flex justify-content-between align-items-center mb-0">
                <div>
                    ✓ Payment confirmed by {{ $invoice->paymentReviewedBy->name ?? '—' }} on {{ $invoice->payment_reviewed_at?->format('M j, Y, h:i A') }}
                    @if ($invoice->receipt) · Receipt <strong>{{ $invoice->receipt->receipt_number }}</strong>@endif
                </div>
                @if ($invoice->receipt)
                    <div class="d-flex gap-2">
                        <a href="{{ route('receipts.show', $invoice->receipt) }}" class="btn btn-sm btn-success">View receipt</a>
                        <a href="{{ route('receipts.pdf', $invoice->receipt) }}" target="_blank" class="btn btn-sm btn-outline-success">Print</a>
                    </div>
                @endif
            </div>
        @elseif ($status === \App\Models\Invoice::STATUS_PENDING)
            @if ($invoice->canReviewPaymentBy($me))
                <div class="row g-3">
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('invoices.payment.confirm', $invoice) }}" class="border rounded p-3 h-100" onsubmit="return confirm('Confirm this payment and generate the receipt?');">
                            @csrf
                            <div class="fw-semibold mb-2 text-success">Confirm payment</div>
                            <label class="form-label small">Amount received by (printed on the receipt)</label>
                            <input class="form-control form-control-sm mb-2" name="received_by" required maxlength="255" value="{{ old('received_by', $me->name) }}">
                            <button type="submit" class="btn btn-success btn-sm">✓ Confirm &amp; generate receipt</button>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('invoices.payment.reject', $invoice) }}" class="border rounded p-3 h-100">
                            @csrf
                            <div class="fw-semibold mb-2 text-danger">Reject</div>
                            <textarea class="form-control form-control-sm mb-2" name="rejection_note" rows="2" required maxlength="2000" placeholder="Reason (e.g. amount not received in bank account)">{{ old('rejection_note') }}</textarea>
                            <button type="submit" class="btn btn-outline-danger btn-sm">✗ Reject with note</button>
                        </form>
                    </div>
                </div>
            @else
                <div class="alert alert-warning mb-0">Waiting for Admin / Processing Team to check and confirm the payment.</div>
            @endif
        @endif

        @if ($invoice->canSubmitPaymentBy($me))
            <form method="POST" action="{{ route('invoices.payment.submit', $invoice) }}" enctype="multipart/form-data" class="border rounded p-3">
                @csrf
                <div class="fw-semibold mb-2">{{ $status === \App\Models\Invoice::STATUS_REJECTED ? 'Submit payment proof again' : 'Submit payment proof' }}</div>
                <div class="row g-2">
                    <div class="col-md-3">
                        <label class="form-label small">Payment date</label>
                        <input class="form-control form-control-sm" type="date" name="payment_date" required value="{{ old('payment_date', $invoice->payment_date?->toDateString() ?? now()->toDateString()) }}">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small">Amount received from</label>
                        <input class="form-control form-control-sm" name="payment_received_from" required maxlength="255" value="{{ old('payment_received_from', $invoice->payment_received_from ?? $invoice->displayName()) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Payment made by</label>
                        <select class="form-select form-select-sm" name="payment_method" required>
                            @foreach (\App\Models\Receipt::PAYMENT_METHODS as $method)
                                <option value="{{ $method }}" @selected(old('payment_method', $invoice->payment_method ?? 'Online Transfer') === $method)>{{ $method }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Reference / transaction ID <span class="text-muted">(optional)</span></label>
                        <input class="form-control form-control-sm" name="payment_reference" maxlength="255" value="{{ old('payment_reference', $invoice->payment_reference) }}">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small">Proof of payment <span class="text-muted">(bank slip / screenshot – PDF, JPG, PNG, max 10 MB)</span></label>
                        <input class="form-control form-control-sm" type="file" name="proof" required accept=".pdf,.jpg,.jpeg,.png,.webp">
                    </div>
                    <div class="col-12">
                        <label class="form-label small">Note <span class="text-muted">(optional)</span></label>
                        <textarea class="form-control form-control-sm" name="payment_note" rows="2" maxlength="2000">{{ old('payment_note') }}</textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm mt-2">Submit for confirmation</button>
            </form>
        @elseif ($status === \App\Models\Invoice::STATUS_UNPAID)
            <div class="text-muted small">No payment submitted yet.</div>
        @endif
    </div>
</div>
