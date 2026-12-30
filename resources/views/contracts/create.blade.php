@extends('layouts.app')

@php
    // Shared by create and edit. $contract is set only when editing.
    $contract = $contract ?? null;
    $editing = (bool) $contract;
    $val = fn ($field, $default = null) => old($field, $contract?->{$field} ?? $default);
    $countries = ['New Zealand', 'Finland', 'Netherlands', 'Georgia', 'Malaysia', 'Cyprus', 'Other'];
    $serviceTypes = ['University Admission & Visa Processing', 'Vocational Program Placement', 'PhD / Research Placement', 'Teacher Training Placement', 'IELTS / PTE Coaching'];
    $requirementRows = $editing
        ? $contract->requirementTexts()
        : ['Valid passport (minimum 6 months validity)', 'Academic transcripts and certificates (attested)', 'IELTS / PTE / language test result', 'Bank statement / proof of funds', 'Statement of Purpose (SOP)'];
    $installmentRows = $editing && $contract->installments->isNotEmpty()
        ? $contract->installments->map(fn ($i) => ['description' => $i->description, 'amount' => $i->amount, 'due_date' => $i->due_date?->format('Y-m-d')])->all()
        : [['description' => $editing ? '' : 'Registration Fee', 'amount' => null, 'due_date' => null]];
    $selectedClauses = $editing ? ($contract->clauses ?? []) : collect(\App\Models\Contract::STANDARD_CLAUSES)->pluck('id')->all();
    $initialChosen = $selectedStudent
        ? ['type' => 'db', 'id' => $selectedStudent->id, 'name' => $selectedStudent->name]
        : ($editing && $contract->student_name ? ['type' => 'new', 'name' => $contract->student_name] : null);
@endphp

@section('title', $editing ? 'Edit Contract' : 'Generate Contract')
@section('subtitle', $editing ? 'Changes are saved with date and editor in the contract history' : 'Standard student service agreement')

@push('styles')
<style>
    .doc-preview {
        background: #fff;
        border: 1px solid var(--line, #DEDCD3);
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        padding: 28px;
        position: sticky;
        top: 24px;
        max-height: calc(100vh - 48px);
        overflow-y: auto;
        border-radius: 12px;
        font-size: 13px;
    }
    .doc-preview .doc-letterhead { border-bottom: 2px solid #1F4E86; padding-bottom: 14px; }
    .doc-preview .doc-grid .col { padding: 4px 0; }
    .doc-preview .doc-section-title {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #1F4E86;
        margin: 20px 0 8px;
    }
    .doc-preview .doc-inst-table th {
        background: #E7EEF7;
        font-size: 10.5px;
        text-transform: uppercase;
    }
    .doc-preview .doc-inst-table td, .doc-preview .doc-inst-table th { padding: 6px 8px; }
    .doc-preview .doc-sign-line {
        border-top: 1px solid #1B1F22;
        margin-top: 36px;
        padding-top: 6px;
        font-size: 11px;
        color: #5B6570;
    }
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
    @media (max-width: 991px) {
        .doc-preview { position: static; max-height: none; }
    }
</style>
@endpush

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>{{ $editing ? 'The contract was not saved:' : 'The contract was not generated:' }}</strong>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="panel">
        <div class="panel-head">
            <div><h2>Student</h2><p>Type to search the database, or add a student who is not in it yet</p></div>
        </div>
        <div class="p-3">
            <div id="pickArea">
                <input type="text" class="form-control" id="studentSearch" placeholder="Type a name to search (e.g. Ali)" autocomplete="off">
                <div id="studentResults" class="student-results d-none"></div>
            </div>

            <div id="chosenArea" class="d-none">
                <div class="d-flex justify-content-between align-items-center border rounded p-2">
                    <div>
                        <div class="small text-muted" id="chosenSource"></div>
                        <div class="fw-semibold" id="chosenName"></div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="clearStudent">Change</button>
                </div>
                <div class="mt-2 d-none" id="newNameWrap">
                    <label class="form-label small mb-1">Full name of the new student</label>
                    <input class="form-control" id="newStudentName" placeholder="e.g. Ali Raza" maxlength="255">
                </div>
            </div>

            <div class="text-danger small mt-2 d-none" id="pickError"></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
        <form method="POST" action="{{ $editing ? route('contracts.update', $contract) : route('contracts.store') }}" id="contractForm">
            @csrf
            @if ($editing) @method('PATCH') @endif
            <input type="hidden" name="student_id" id="studentIdInput" value="{{ $selectedStudent?->id }}">
            <input type="hidden" name="student_name" id="studentNameInput" value="" disabled>

            <div class="panel">
                <div class="panel-head">
                    <div><h2>Student &amp; Guardian Details</h2><p>&nbsp;</p></div>
                </div>
                <div class="row g-3 p-3">
                    <div class="col-md-4">
                        <label class="form-label">Father / guardian name</label>
                        <input class="form-control" name="guardian_name" placeholder="e.g. Ishfaq Ahmed" value="{{ $val('guardian_name') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">CNIC / Passport #</label>
                        <input class="form-control" name="cnic" placeholder="e.g. 37405-XXXXXXX-1" value="{{ $val('cnic') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Contact number</label>
                        <input class="form-control" name="phone" placeholder="03XX XXXXXXX" value="{{ $val('phone') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Client email</label>
                        <input class="form-control" type="email" name="client_email" placeholder="client@example.com" value="{{ $val('client_email') }}">
                        <div class="form-text">A copy of the contract summary is emailed here, and to you as the creator.</div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div><h2>Program Details</h2><p>&nbsp;</p></div>
                </div>
                <div class="row g-3 p-3">
                    <div class="col-md-4">
                        <label class="form-label">Destination country</label>
                        <select class="form-select" name="country">
                            @php $currentCountry = $val('country'); @endphp
                            @if ($currentCountry && ! in_array($currentCountry, $countries, true))
                                <option selected>{{ $currentCountry }}</option>
                            @endif
                            @foreach ($countries as $country)
                                <option @selected($currentCountry === $country)>{{ $country }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">University / institution</label>
                        <input class="form-control" name="university" id="universityInput" placeholder="e.g. University of Helsinki" value="{{ $val('university') }}" @disabled(old('university_tbd', $contract?->university_tbd))>
                        <div class="form-check mt-2">
                            <input type="checkbox" class="form-check-input" name="university_tbd" value="1" id="universityTbd" @checked(old('university_tbd', $contract?->university_tbd))>
                            <label class="form-check-label small text-muted" for="universityTbd">University/institute to be finalized by The Guiders</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Program / course</label>
                        <input class="form-control" name="course" placeholder="e.g. BSc Nursing" value="{{ $val('course') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Service type</label>
                        <select class="form-select" name="service_type">
                            @php $currentService = $val('service_type'); @endphp
                            @if ($currentService && ! in_array($currentService, $serviceTypes, true))
                                <option selected>{{ $currentService }}</option>
                            @endif
                            @foreach ($serviceTypes as $serviceType)
                                <option @selected($currentService === $serviceType)>{{ $serviceType }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Intake / session</label>
                        <input class="form-control" name="intake" placeholder="e.g. Fall 2026" value="{{ $val('intake') }}">
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div><h2>Service Details for This Student <span class="text-danger">*</span></h2><p>&nbsp;</p></div>
                </div>
                <div class="p-3">
                    <textarea class="form-control" name="service_detail" rows="3" required placeholder="e.g. Shortlist 3 vocational institutes in Finland, prepare and submit application, arrange language test booking, handle full visa filing and interview prep.">{{ $val('service_detail') }}</textarea>
                    <div class="form-text">Required — describe the specific services being delivered to this student.</div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div><h2>Student Requirements to Fulfill</h2><p>&nbsp;</p></div>
                </div>
                <div class="p-3">
                    <div class="form-text mb-2">Every document listed here is required.</div>
                    <div id="reqList">
                        @foreach ($requirementRows as $i => $reqText)
                            <div class="d-flex align-items-center gap-2 mb-2 req-row">
                                <input type="text" class="form-control" name="requirements[{{ $i }}][text]" value="{{ $reqText }}" placeholder="e.g. Attested academic transcripts">
                                <button type="button" class="btn btn-sm btn-outline-danger remove-req">&times;</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="addReq">+ Add requirement</button>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div><h2>Fee &amp; Payment Installment Schedule</h2><p>&nbsp;</p></div>
                </div>
                <div class="p-3">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Total contract fee</label>
                            <input class="form-control" type="number" step="0.01" min="0" name="total_fee" id="totalFeeInput" placeholder="e.g. 250000" value="{{ $val('total_fee') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Currency</label>
                            <select class="form-select" name="currency">
                                @foreach (['PKR', 'USD', 'EUR'] as $currency)
                                    <option value="{{ $currency }}" @selected($val('currency', 'PKR') === $currency)>{{ $currency }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <table class="table table-sm" id="instTable">
                        <thead><tr><th>Payment Remarks</th><th style="width:140px">Amount</th><th style="width:170px">Due date</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($installmentRows as $i => $row)
                                <tr>
                                    <td><input class="form-control" name="installments[{{ $i }}][description]" value="{{ $row['description'] }}" placeholder="e.g. Registration Fee, 1st installment"></td>
                                    <td><input class="form-control inst-amount" type="number" step="0.01" min="0" name="installments[{{ $i }}][amount]" value="{{ $row['amount'] }}"></td>
                                    <td><input class="form-control" type="date" name="installments[{{ $i }}][due_date]" value="{{ $row['due_date'] }}"></td>
                                    <td><button type="button" class="btn btn-sm btn-outline-danger remove-inst">&times;</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-2" id="addInst">+ Add installment</button>

                    <div class="text-end">
                        <div>Scheduled: <strong id="instScheduled">0.00</strong></div>
                        <div id="instBalance" class="small"></div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div><h2>Standard Clauses</h2><p>&nbsp;</p></div>
                </div>
                <div class="p-3">
                    @foreach (\App\Models\Contract::STANDARD_CLAUSES as $clause)
                        <div class="d-flex align-items-start gap-2 py-2 border-top">
                            <input type="checkbox" class="form-check-input mt-1" name="clauses[]" value="{{ $clause['id'] }}" id="clause_{{ $clause['id'] }}" @checked(in_array($clause['id'], $selectedClauses, true))>
                            <div>
                                <label class="fw-semibold small mb-0" for="clause_{{ $clause['id'] }}">{{ $clause['title'] }}</label>
                                <div class="text-muted small">{{ $clause['text'] }}</div>
                            </div>
                        </div>
                    @endforeach

                    <div class="mt-3">
                        <label class="form-label">Additional / custom terms</label>
                        <textarea class="form-control" name="custom_terms" rows="2" placeholder="Add any extra terms specific to this student's case...">{{ $val('custom_terms') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div><h2>Additional Notes <span class="text-muted small fw-normal">(optional)</span></h2><p>Printed in the contract only when filled in</p></div>
                </div>
                <div class="p-3">
                    <textarea class="form-control" name="additional_notes" rows="3" maxlength="5000" placeholder="Any extra note for this contract...">{{ $val('additional_notes') }}</textarea>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary" id="generateBtn">{{ $editing ? 'Save Changes' : 'Generate Contract' }}</button>
                @if ($editing)
                    <a href="{{ route('contracts.show', $contract) }}" class="btn btn-outline-secondary">Cancel</a>
                @endif
            </div>
        </form>
        </div>

        <div class="col-lg-5">
            <div class="doc-preview" id="docPreview"></div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const STUDENTS = @json($students);
    const STANDARD_CLAUSES = @json(\App\Models\Contract::STANDARD_CLAUSES);
    const LAYOUT = @json($layout);
    const AGREEMENT_DATE = @json($contract?->created_at->format('M j, Y'));
    const MAX_RESULTS = 15;

    // chosen = { type: 'db', id, name } | { type: 'new', name } | null
    let chosen = @json($initialChosen);

    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const nl2br = s => esc(s).replace(/\n/g, '<br>');

    $(function () {
        let reqIndex = {{ count($requirementRows) }};
        let instIndex = {{ count($installmentRows) }};

        // ---------- Student picker ----------
        function renderResults() {
            const raw = $('#studentSearch').val().trim();
            const q = raw.toLowerCase();
            const box = $('#studentResults');
            if (!q) { box.addClass('d-none').empty(); return; }

            const matches = STUDENTS.filter(s => s.name.toLowerCase().includes(q));
            let html = matches.slice(0, MAX_RESULTS).map(s =>
                `<button type="button" class="student-pick" data-id="${s.id}" data-name="${esc(s.name)}">${esc(s.name)}</button>`).join('');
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

        $(document).on('click', '.student-pick', function () {
            setChosen({ type: 'db', id: $(this).data('id'), name: $(this).data('name') });
        });
        $(document).on('click', '.student-new', function () {
            setChosen({ type: 'new', name: $(this).data('name') });
        });

        $('#clearStudent').on('click', function () {
            setChosen(null);
            $('#studentSearch').val('').trigger('focus');
        });

        $('#newStudentName').on('input', function () {
            if (chosen && chosen.type === 'new') {
                chosen.name = $(this).val().trim();
                syncHidden();
                renderPreview();
            }
        });

        function setChosen(c) {
            chosen = c;
            $('#pickError').addClass('d-none');
            $('#studentResults').addClass('d-none').empty();
            $('#studentSearch').val('');
            syncHidden();
            renderChosen();
            renderPreview();
        }

        function syncHidden() {
            const isNew = chosen && chosen.type === 'new';
            $('#studentIdInput').val(chosen && chosen.type === 'db' ? chosen.id : '');
            $('#studentNameInput').prop('disabled', !isNew).val(isNew ? chosen.name : '');
        }

        function renderChosen() {
            if (!chosen) {
                $('#chosenArea').addClass('d-none');
                $('#pickArea').removeClass('d-none');
                return;
            }
            $('#pickArea').addClass('d-none');
            $('#chosenArea').removeClass('d-none');
            $('#chosenName').text(chosen.name || '(enter name below)');
            $('#chosenSource').text(chosen.type === 'db' ? 'From database' : 'New student (not in database)');
            $('#newStudentName').val(chosen.type === 'new' ? chosen.name : '');
            $('#newNameWrap').toggleClass('d-none', chosen.type !== 'new');
        }

        // ---------- Dynamic rows ----------
        $('#universityTbd').on('change', function () {
            $('#universityInput').prop('disabled', this.checked);
            if (this.checked) { $('#universityInput').val(''); }
            renderPreview();
        });

        $('#addReq').on('click', function () {
            $('#reqList').append(`<div class="d-flex align-items-center gap-2 mb-2 req-row">
                <input type="text" class="form-control" name="requirements[${reqIndex}][text]" placeholder="e.g. Attested academic transcripts">
                <button type="button" class="btn btn-sm btn-outline-danger remove-req">&times;</button>
            </div>`);
            reqIndex++;
        });
        $(document).on('click', '.remove-req', function () { $(this).closest('.req-row').remove(); renderPreview(); });

        function recalcInst() {
            let sum = 0;
            $('#instTable .inst-amount').each(function () { sum += parseFloat($(this).val()) || 0; });
            $('#instScheduled').text(sum.toFixed(2));
            const total = parseFloat($('#totalFeeInput').val()) || 0;
            const balEl = $('#instBalance');
            if (!total) { balEl.text(''); return; }
            const remaining = total - sum;
            if (Math.abs(remaining) < 0.01) { balEl.html('<span class="text-success fw-semibold">Fully scheduled</span>'); }
            else if (remaining > 0) { balEl.html('<span class="text-danger">Unscheduled: ' + remaining.toFixed(2) + '</span>'); }
            else { balEl.html('<span class="text-danger">Over total by ' + Math.abs(remaining).toFixed(2) + '</span>'); }
        }
        $(document).on('input', '.inst-amount, #totalFeeInput', recalcInst);

        $('#addInst').on('click', function () {
            $('#instTable tbody').append(`<tr>
                <td><input class="form-control" name="installments[${instIndex}][description]" placeholder="e.g. Registration Fee, 1st installment"></td>
                <td><input class="form-control inst-amount" type="number" step="0.01" min="0" name="installments[${instIndex}][amount]"></td>
                <td><input class="form-control" type="date" name="installments[${instIndex}][due_date]"></td>
                <td><button type="button" class="btn btn-sm btn-outline-danger remove-inst">&times;</button></td>
            </tr>`);
            instIndex++;
        });
        $(document).on('click', '.remove-inst', function () {
            if ($('#instTable tbody tr').length > 1) { $(this).closest('tr').remove(); recalcInst(); renderPreview(); }
        });

        // ---------- Submit guard ----------
        $('#contractForm').on('submit', function (e) {
            let msg = '';
            if (!chosen) { msg = 'Pick a student from the list, or add a new student, before generating the contract.'; }
            else if (chosen.type === 'new' && !chosen.name) { msg = "Enter the new student's full name."; }
            if (msg) {
                e.preventDefault();
                $('#pickError').text(msg).removeClass('d-none');
                $('html, body').animate({ scrollTop: 0 }, 200);
                $('#studentSearch').trigger('focus');
            }
        });

        // ---------- Live preview (always visible beside the form) ----------
        function renderPreview() {
            const studentName = chosen ? chosen.name : '';
            const guardianName = $('[name=guardian_name]').val() || '—';
            const cnic = $('[name=cnic]').val() || '—';
            const phone = $('[name=phone]').val() || '—';
            const country = $('[name=country]').val() || '—';
            const universityTbd = $('#universityTbd').is(':checked');
            const university = universityTbd ? 'To be finalized by The Guiders' : ($('#universityInput').val() || '—');
            const course = $('[name=course]').val() || '—';
            const serviceType = $('[name=service_type]').val() || '—';
            const intake = $('[name=intake]').val() || '—';
            const serviceDetail = $('[name=service_detail]').val();
            const totalFee = parseFloat($('#totalFeeInput').val());
            const currency = $('[name=currency]').val();
            const totalFeeText = totalFee ? totalFee.toLocaleString() + ' ' + currency : '—';
            const customTerms = $('[name=custom_terms]').val();
            const additionalNotes = $('[name=additional_notes]').val();
            const today = new Date().toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

            const checkedClauseIds = $('input[name="clauses[]"]:checked').map(function () { return this.value; }).get();
            const clausesHtml = STANDARD_CLAUSES.filter(c => checkedClauseIds.includes(c.id))
                .map(c => `<li class="mb-2"><strong>${c.title}.</strong> ${c.text}</li>`).join('');

            const installments = [];
            $('#instTable tbody tr').each(function () {
                installments.push({
                    desc: $(this).find('td:eq(0) input').val(),
                    amount: parseFloat($(this).find('.inst-amount').val()),
                    date: $(this).find('td:eq(2) input').val(),
                });
            });
            const instHtml = installments.length ? `
                <table class="table table-sm doc-inst-table">
                    <thead><tr><th>#</th><th>Payment Remarks</th><th>Amount (${currency})</th><th>Due date</th></tr></thead>
                    <tbody>${installments.map((i, idx) => `<tr><td>${idx + 1}</td><td>${esc(i.desc) || '—'}</td><td>${i.amount ? i.amount.toLocaleString() : '—'}</td><td>${i.date || '—'}</td></tr>`).join('')}</tbody>
                </table>` : '<p class="text-muted small">No installments added.</p>';

            const requirements = [];
            $('#reqList .req-row').each(function () {
                const text = $(this).find('input[type=text]').val();
                if (text && text.trim() !== '') {
                    requirements.push({ text: text });
                }
            });
            const reqHtml = requirements.length ? `
                <ul class="mb-0">
                    ${requirements.map(r => `<li class="mb-1">${esc(r.text)}</li>`).join('')}
                </ul>` : '<p class="text-muted small">No specific requirements listed.</p>';

            const detailsHtml = LAYOUT.details.length ? `
                <div class="doc-section-title">Contract Details</div>
                <table class="table table-sm doc-inst-table"><tbody>
                    ${LAYOUT.details.map(d => `<tr><td style="width:38%;color:#5B6570;">${esc(d.label)}</td><td><strong>${esc(d.value) || '—'}</strong></td></tr>`).join('')}
                </tbody></table>` : '';

            $('#docPreview').html(`
                <div class="d-flex align-items-center gap-3 mb-4 doc-letterhead">
                    <img src="${esc(LAYOUT.logoUrl)}" alt="logo" style="height:64px;width:auto;">
                    <div>
                        <div class="fw-bold" style="font-size:18px;">${esc(LAYOUT.companyName)}</div>
                        <div class="text-muted small fst-italic">${nl2br(LAYOUT.header)}</div>
                    </div>
                </div>
                <h2 class="text-center mb-4" style="font-size:17px;letter-spacing:1px;">STUDENT SERVICE AGREEMENT</h2>
                <div class="row row-cols-2 g-2 mb-4 doc-grid">
                    <div class="col"><span class="text-muted">Student Name</span><br><strong>${studentName ? esc(studentName) : '<span class="text-danger">Not selected</span>'}</strong></div>
                    <div class="col"><span class="text-muted">Father / Guardian</span><br><strong>${esc(guardianName)}</strong></div>
                    <div class="col"><span class="text-muted">CNIC / Passport #</span><br><strong>${esc(cnic)}</strong></div>
                    <div class="col"><span class="text-muted">Contact Number</span><br><strong>${esc(phone)}</strong></div>
                    <div class="col"><span class="text-muted">Destination Country</span><br><strong>${esc(country)}</strong></div>
                    <div class="col"><span class="text-muted">University / Institution</span><br><strong>${esc(university)}</strong></div>
                    <div class="col"><span class="text-muted">Program / Course</span><br><strong>${esc(course)}</strong></div>
                    <div class="col"><span class="text-muted">Intake / Session</span><br><strong>${esc(intake)}</strong></div>
                    <div class="col"><span class="text-muted">Service Type</span><br><strong>${esc(serviceType)}</strong></div>
                    <div class="col"><span class="text-muted">Agreement Date</span><br><strong>${AGREEMENT_DATE || today}</strong></div>
                    <div class="col"><span class="text-muted">Total Contract Fee</span><br><strong>${totalFeeText}</strong></div>
                </div>

                <div class="doc-section-title">Service Details for This Student</div>
                <div class="mb-3" style="font-size:13px;white-space:pre-wrap;">${serviceDetail ? esc(serviceDetail) : '<span class="text-danger">Not yet filled in — required before this contract is finalized.</span>'}</div>

                <div class="doc-section-title">Terms &amp; Conditions</div>
                <ol style="font-size:13px;">${clausesHtml || '<li class="text-muted">No standard clauses selected.</li>'}</ol>

                ${customTerms ? `<div class="doc-section-title">Additional Terms</div><div class="mb-3" style="font-size:13px;white-space:pre-wrap;">${esc(customTerms)}</div>` : ''}

                <div class="doc-section-title">Payment Installment Schedule</div>
                ${instHtml}

                <div class="doc-section-title">Requirements to be Fulfilled by Student</div>
                ${reqHtml}

                ${additionalNotes ? `<div class="doc-section-title">Additional Notes</div><div class="mb-3" style="font-size:13px;white-space:pre-wrap;">${esc(additionalNotes)}</div>` : ''}

                ${detailsHtml}

                <div class="row g-4 mt-4">
                    <div class="col-6"><div class="doc-sign-line">Signature — The Guiders Representative</div></div>
                    <div class="col-6"><div class="doc-sign-line">Signature — Student / Guardian</div></div>
                </div>

                <div class="doc-footer mt-4 pt-2 text-center" style="border-top:1px solid #1F4E86;font-size:11px;color:#5B6570;">
                    ${LAYOUT.officeAddress ? `<div><strong>Office:</strong> ${nl2br(LAYOUT.officeAddress)}</div>` : ''}
                    ${LAYOUT.footer ? `<div class="mt-1">${nl2br(LAYOUT.footer)}</div>` : ''}
                </div>
            `);
        }

        $('#contractForm').on('input change', renderPreview);

        renderChosen();
        recalcInst();
        renderPreview();
        if (!chosen) { $('#studentSearch').trigger('focus'); }
    });
</script>
@endpush
