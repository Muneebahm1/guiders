@extends('layouts.app')

@section('title', 'Generate Cash Receipt')
@section('subtitle', 'Printed as a student copy and an office copy')

@section('content')
    <div class="panel">
        <div class="panel-head">
            <div><h2>New Cash Receipt</h2><p>Type any name by hand — the person does not need to be in the system.</p></div>
            <a href="{{ route('receipts.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
        </div>

        <form method="POST" action="{{ route('receipts.store') }}" class="p-3" id="receiptForm">
            @csrf

            @if ($errors->any())
                <div class="alert alert-danger py-2 small">
                    @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                </div>
            @endif

            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Date</label>
                    <input class="form-control" type="date" name="receipt_date" required value="{{ old('receipt_date', now()->toDateString()) }}">
                </div>
                <div class="col-md-9">
                    <label class="form-label">Amount received from</label>
                    <input class="form-control" name="received_from" required maxlength="255" placeholder="Name of the person who paid (e.g. student, father, sponsor)" value="{{ old('received_from') }}">
                </div>

                <div class="col-md-12">
                    <label class="form-label">Client <span class="text-muted small">(optional — start typing to pick a student, or type any name)</span></label>
                    <input class="form-control" name="client_name" id="rcClient" list="rcStudents" maxlength="255" autocomplete="off" value="{{ old('client_name') }}">
                    <datalist id="rcStudents">
                        @foreach ($students as $student)
                            <option value="{{ $student->name }}" data-id="{{ $student->id }}"></option>
                        @endforeach
                    </datalist>
                    <input type="hidden" name="student_id" id="rcStudentId" value="{{ old('student_id') }}">
                    <div class="small text-muted mt-1" id="rcLinked" style="display:none">✓ Linked to student record</div>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Currency</label>
                    <select class="form-select" name="currency" required>
                        @foreach (['PKR', 'USD', 'EUR', 'GBP'] as $cur)
                            <option value="{{ $cur }}" @selected(old('currency', 'PKR') === $cur)>{{ $cur }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Amount</label>
                    <input class="form-control" type="number" step="0.01" min="0.01" name="amount" id="rcAmount" required value="{{ old('amount') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Purpose of payment</label>
                    <input class="form-control" name="purpose" required maxlength="500" placeholder="e.g. Processing fee – 1st installment" value="{{ old('purpose') }}">
                </div>

                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <div class="fw-semibold mb-2">Account <span class="text-muted small fw-normal">(leave blank if paid in full)</span></div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small">Total amount due</label>
                                <input class="form-control form-control-sm" type="number" step="0.01" min="0" name="total_due" id="rcDue" placeholder="Same as amount paid" value="{{ old('total_due') }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Amount paid <span class="text-muted">(total so far)</span></label>
                                <input class="form-control form-control-sm" type="number" step="0.01" min="0" name="amount_paid" id="rcPaid" placeholder="Same as amount" value="{{ old('amount_paid') }}">
                            </div>
                            <div class="col-12 small">Balance due: <strong id="rcBalance">—</strong></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <div class="fw-semibold mb-2">Payment made by</div>
                        @foreach (\App\Models\Receipt::PAYMENT_METHODS as $method)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="payment_method" id="pm{{ $loop->index }}" value="{{ $method }}" @checked(old('payment_method', 'Cash') === $method) required>
                                <label class="form-check-label" for="pm{{ $loop->index }}">{{ $method }}</label>
                            </div>
                        @endforeach
                        <input class="form-control form-control-sm mt-2" name="payment_reference" maxlength="255" placeholder="Reference / transaction ID / details (optional)" value="{{ old('payment_reference') }}">
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Amount received by</label>
                    <input class="form-control" name="received_by" required maxlength="255" value="{{ old('received_by', auth()->user()->name) }}">
                </div>
            </div>

            <div class="mt-3">
                <button type="submit" class="btn btn-primary">Generate Receipt</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const client = document.getElementById('rcClient');
        const sid = document.getElementById('rcStudentId');
        const linked = document.getElementById('rcLinked');
        const options = Array.from(document.querySelectorAll('#rcStudents option'));
        function link() {
            const match = options.find(o => o.value.toLowerCase() === client.value.trim().toLowerCase());
            sid.value = match ? match.dataset.id : '';
            linked.style.display = match ? '' : 'none';
        }
        client.addEventListener('input', link);
        link();

        const amount = document.getElementById('rcAmount'), due = document.getElementById('rcDue'), paid = document.getElementById('rcPaid'), bal = document.getElementById('rcBalance');
        function balance() {
            const p = paid.value !== '' ? parseFloat(paid.value) : (parseFloat(amount.value) || 0);
            const d = due.value !== '' ? parseFloat(due.value) : p;
            bal.textContent = Math.max(0, d - p).toFixed(2) + (due.value === '' ? ' (paid in full)' : '');
        }
        [amount, due, paid].forEach(el => el.addEventListener('input', balance));
        balance();
    })();
</script>
@endpush
