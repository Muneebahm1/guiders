@extends('layouts.app')

@section('title', 'Generate Invoice')
@section('subtitle', 'Company account details are managed by admin under Company Settings')

@section('content')
    <style>
        .student-results {
            border: 1px solid var(--line);
            border-radius: 8px;
            max-height: 280px;
            overflow-y: auto;
            margin-top: 6px;
            background: #fff;
        }
        .student-results button {
            display: block;
            width: 100%;
            text-align: left;
            background: none;
            border: none;
            padding: 8px 12px;
            font-size: 13px;
            border-bottom: 1px solid var(--line);
        }
        .student-results button:hover { background: #E7EEF7; }
        .student-results .student-new { color: #1F4E86; font-weight: 600; }
        .student-results .hint { padding: 8px 12px; font-size: 11.5px; color: var(--muted); }
    </style>

    <div class="panel">
        <div class="panel-head">
            <div><h2>Student</h2><p>Type to search the database, or add a student who is not in it yet</p></div>
        </div>
        <div class="p-3">
            @if ($selectedStudent || $typedStudentName)
                <div class="d-flex justify-content-between align-items-center border rounded p-2">
                    <div>
                        <div class="small text-muted">{{ $selectedStudent ? 'From database' : 'New student (not in database)' }}</div>
                        <div class="fw-semibold">{{ $selectedStudent?->name ?? $typedStudentName }}</div>
                    </div>
                    <a href="{{ route('invoices.create') }}" class="btn btn-sm btn-outline-secondary">Change</a>
                </div>
            @else
                <input type="text" class="form-control" id="studentSearch" placeholder="Type a name to search (e.g. Ali)" autocomplete="off">
                <div id="studentResults" class="student-results d-none"></div>
            @endif
        </div>

        <form id="studentPickForm" method="GET" action="{{ route('invoices.create') }}" class="d-none">
            <input type="hidden" name="student_id" id="pickStudentId" disabled>
            <input type="hidden" name="student_name" id="pickStudentName" disabled>
        </form>
    </div>

    @if ($selectedStudent || $typedStudentName)
        <div class="panel">
            <div class="panel-head">
                <div><h2>Invoice for {{ $selectedStudent?->name ?? $typedStudentName }}</h2><p>{{ $selectedStudent ? 'From database' : 'New student (not in database)' }}</p></div>
            </div>

            <form method="POST" action="{{ route('invoices.store') }}" class="p-3" id="invoiceForm">
                @csrf
                @if ($selectedStudent)
                    <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                @else
                    <input type="hidden" name="student_name" value="{{ $typedStudentName }}">
                @endif

                <div class="row g-3 mb-3">
                    @if ($selectedStudent)
                    <div class="col-12">
                        <label class="form-label">Application (optional)</label>
                        <select class="form-select" name="application_id">
                            <option value="">General / no specific application</option>
                            @foreach ($selectedStudent->applications as $application)
                                <option value="{{ $application->id }}" {{ $selectedApplicationId == $application->id ? 'selected' : '' }}>
                                    {{ $application->opportunity->name ?? 'Application #'.$application->id }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div class="col-md-3">
                        <label class="form-label">Issued date</label>
                        <input class="form-control" type="date" name="issued_date" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Due date</label>
                        <input class="form-control" type="date" name="due_date">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Currency</label>
                        <input class="form-control" name="currency" value="PKR" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tax</label>
                        <input class="form-control" type="number" step="0.01" min="0" name="tax" value="0" id="taxInput">
                    </div>
                </div>

                <table class="table table-sm" id="itemsTable">
                    <thead><tr><th>Item</th><th style="width:110px">Currency</th><th style="width:130px">Amount</th><th style="width:130px">Exchange Rate</th><th style="width:140px">Amount</th><th></th></tr></thead>
                    <tbody>
                        <tr>
                            <td><input class="form-control" name="items[0][item]" required></td>
                            <td>
                                <select class="form-select" name="items[0][currency]" required>
                                    <option value="PKR" selected>PKR</option>
                                    <option value="USD">USD</option>
                                    <option value="EUR">EUR</option>
                                    <option value="GBP">GBP</option>
                                    <option value="AED">AED</option>
                                    <option value="CAD">CAD</option>
                                    <option value="AUD">AUD</option>
                                </select>
                            </td>
                            <td><input class="form-control foreign-amount-input" type="number" step="0.01" min="0" name="items[0][currency_value]" required></td>
                            <td><input class="form-control exchange-rate-input" type="number" step="0.01" min="0.01" name="items[0][exchange_rate]" value="1" required></td>
                            <td><span class="row-amount">0.00</span></td>
                            <td><button type="button" class="btn btn-sm btn-outline-danger remove-row">&times;</button></td>
                        </tr>
                    </tbody>
                </table>
                <button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="addRow">+ Add line item</button>

                <div class="text-end mb-3">
                    <div>Subtotal: <strong id="subtotalDisplay">0.00</strong></div>
                    <div>Total: <strong id="totalDisplay">0.00</strong></div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Notes</label>
                    <textarea class="form-control" name="notes" rows="2">{{ $company->notes ?? '' }}</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Terms</label>
                    <textarea class="form-control" name="terms" rows="2">{{ $company->terms ?? '' }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">Generate Invoice</button>
            </form>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    $(function () {
        let rowIndex = 1;

        function recalc() {
            let subtotal = 0;
            $('#itemsTable tbody tr').each(function () {
                const foreignAmount = parseFloat($(this).find('.foreign-amount-input').val()) || 0;
                const exchangeRate = parseFloat($(this).find('.exchange-rate-input').val()) || 0;
                const amount = foreignAmount * exchangeRate;
                $(this).find('.row-amount').text(amount.toFixed(2));
                subtotal += amount;
            });
            const tax = parseFloat($('#taxInput').val()) || 0;
            $('#subtotalDisplay').text(subtotal.toFixed(2));
            $('#totalDisplay').text((subtotal + tax).toFixed(2));
        }

        $(document).on('input', '.foreign-amount-input, .exchange-rate-input, #taxInput', recalc);

        $('#addRow').on('click', function () {
            const row = `<tr>
                <td><input class="form-control" name="items[${rowIndex}][item]" required></td>
                <td>
                    <select class="form-select" name="items[${rowIndex}][currency]" required>
                        <option value="PKR" selected>PKR</option>
                        <option value="USD">USD</option>
                        <option value="EUR">EUR</option>
                        <option value="GBP">GBP</option>
                        <option value="AED">AED</option>
                        <option value="CAD">CAD</option>
                        <option value="AUD">AUD</option>
                    </select>
                </td>
                <td><input class="form-control foreign-amount-input" type="number" step="0.01" min="0" name="items[${rowIndex}][currency_value]" required></td>
                <td><input class="form-control exchange-rate-input" type="number" step="0.01" min="0.01" name="items[${rowIndex}][exchange_rate]" value="1" required></td>
                <td><span class="row-amount">0.00</span></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger remove-row">&times;</button></td>
            </tr>`;
            $('#itemsTable tbody').append(row);
            rowIndex++;
        });

        $(document).on('click', '.remove-row', function () {
            if ($('#itemsTable tbody tr').length > 1) {
                $(this).closest('tr').remove();
                recalc();
            }
        });

        recalc();
    });
</script>
@endpush

@if (! $selectedStudent && ! $typedStudentName)
@push('scripts')
<script>
    const STUDENTS = @json($students);
    const MAX_RESULTS = 15;
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    $(function () {
        function renderResults() {
            const raw = $('#studentSearch').val().trim();
            const q = raw.toLowerCase();
            const box = $('#studentResults');
            if (!q) { box.addClass('d-none').empty(); return; }

            const matches = STUDENTS.filter(s => s.name.toLowerCase().includes(q));
            let html = matches.slice(0, MAX_RESULTS).map(s =>
                `<button type="button" class="student-pick" data-id="${s.id}">${esc(s.name)}</button>`).join('');
            if (matches.length > MAX_RESULTS) {
                html += `<div class="hint">Showing ${MAX_RESULTS} of ${matches.length} matches. Keep typing to narrow down.</div>`;
            }
            if (matches.length === 0) {
                html += `<div class="hint">No student in the database matches "${esc(raw)}".</div>`;
            }
            if (!STUDENTS.some(s => s.name.toLowerCase() === q)) {
                html += `<button type="button" class="student-new" data-name="${esc(raw)}">+ Add "${esc(raw)}" as a new student (not in database)</button>`;
            }
            box.html(html).removeClass('d-none');
        }
        $('#studentSearch').on('input', renderResults);

        // Picking a student reloads the page with that student so the form can load their applications.
        function pick(studentId, studentName) {
            $('#pickStudentId').prop('disabled', !studentId).val(studentId || '');
            $('#pickStudentName').prop('disabled', !studentName).val(studentName || '');
            $('#studentPickForm')[0].submit();
        }

        $(document).on('click', '.student-pick', function () {
            pick($(this).data('id'), null);
        });
        $(document).on('click', '.student-new', function () {
            pick(null, $(this).data('name'));
        });
    });
</script>
@endpush
@endif
