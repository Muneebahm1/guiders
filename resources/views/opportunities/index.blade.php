@extends('layouts.app')

@section('title', 'Opportunities')
@section('subtitle', 'Study abroad programs and research-publication journals, sorted by nearest deadline')

@php
    $programOptions = $opportunities->map(fn ($o) => [
        'id' => $o->id,
        'name' => $o->name,
        'country' => $o->country,
        'url' => route('opportunities.sessions.store', $o),
    ])->values();
@endphp

@section('content')
    <div class="panel">
        <div class="panel-head">
            <div><h2>Deadline Board</h2><p>Search by name, country, or requirement</p></div>
            <div class="search-wrap">
                <span class="search-icon">&#8981;</span>
                <input id="oppSearch" type="text" class="form-control form-control-sm"
                       placeholder="Search e.g. MBA, Germany..." value="{{ $term }}">
            </div>
            @if (auth()->user()->isAdmin() || auth()->user()->isProcessingTeam())
                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#sessionModal">
                    + Add Session
                </button>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#oppCreateModal">
                    + Add Opportunity
                </button>
            @endif
        </div>

        <div id="oppFlash" class="px-3 pt-2"></div>

        <div class="board" id="oppRows">
            <div class="board-row header">
                <div>Program / Journal</div><div>Requirements</div><div>Type</div><div>Country</div><div>Deadline</div>
                <div>Expenses</div>
            </div>
            @include('opportunities._rows')
        </div>
    </div>
@if (auth()->user()->isAdmin() || auth()->user()->isProcessingTeam())
    <div class="modal fade" id="oppCreateModal" tabindex="-1" aria-labelledby="oppCreateTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
            <form method="POST" action="{{ route('opportunities.store') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="oppCreateTitle">Add Opportunity</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Program / Journal name</label>
                            <input class="form-control" name="name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Country</label>
                            <input class="form-control" name="country">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Type</label>
                            <select class="form-select" name="type">
                                <option value="study_abroad">Study Abroad</option>
                                <option value="research_publication">Research Publication</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Deadline</label>
                            <input class="form-control" type="date" name="deadline" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Official website link</label>
                            <input class="form-control" name="official_link">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Application portal link</label>
                            <input class="form-control" name="application_link">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Total process cost</label>
                            <input class="form-control" type="number" step="0.01" min="0" name="cost">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Currency</label>
                            <select class="form-select" name="currency">
                                <option>USD</option><option>EUR</option><option>GBP</option><option>PKR</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Requirements</label>
                            <textarea class="form-control" name="requirements" rows="2" placeholder="e.g. IELTS 6.5, 2 references, statement of purpose"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Guidance notes for counselors</label>
                            <textarea class="form-control" name="guidance" rows="3" placeholder="Cost breakdown, steps, timeline..."></textarea>
                        </div>
                    </div>

                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div>
                            <strong>Sessions (optional)</strong>
                            <div class="form-text">Add intakes for this program now, or later with "+ Add Session".</div>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="addCreateSession">+ Add session</button>
                    </div>
                    <div id="createSessionRows" class="d-grid gap-2"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="sessionModal" tabindex="-1" aria-labelledby="sessionModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form id="sessionForm" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="sessionModalTitle">Add Session</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="sessionError" class="alert alert-danger py-2 d-none"></div>
                    <div id="sessionFindWrap" class="mb-2">
                        <label class="form-label">Find program</label>
                        <input type="text" class="form-control" id="sessionFilter" placeholder="Type a name or country to narrow the list..." autocomplete="off">
                    </div>
                    <label class="form-label">Program / Journal</label>
                    <select class="form-select mb-3" id="sessionOpportunity" required></select>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Session name</label>
                            <input class="form-control" name="session_name" placeholder="e.g. Fall 2026" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Deadline (optional)</label>
                            <input class="form-control" type="date" name="deadline">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">University (optional)</label>
                            <input class="form-control" name="university">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Country (optional)</label>
                            <input class="form-control" name="country">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="sessionSubmit">Add Session</button>
                </div>
            </form>
        </div>
    </div>
@endif

@if (auth()->user()->hasBackOfficeAccess())
    <div class="modal fade" id="feeUploadModal" tabindex="-1" aria-labelledby="feeUploadTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="feeUploadForm" enctype="multipart/form-data" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="feeUploadTitle">Upload fee file</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Program: <strong id="feeUploadName"></strong></p>
                    <label class="form-label">Choose file</label>
                    <input class="form-control" type="file" name="fee_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg" required>
                    <div class="form-text">PDF, Word, Excel or image, up to 10 MB. Uploading again replaces the current file.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Upload</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="oppEditModal" tabindex="-1" aria-labelledby="oppEditTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
            <form method="POST" id="oppEditForm" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title" id="oppEditTitle">Edit Opportunity</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Program / Journal name</label>
                            <input class="form-control" name="name" id="edit-name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Country</label>
                            <input class="form-control" name="country" id="edit-country">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Type</label>
                            <select class="form-select" name="type" id="edit-type">
                                <option value="study_abroad">Study Abroad</option>
                                <option value="research_publication">Research Publication</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Deadline</label>
                            <input class="form-control" type="date" name="deadline" id="edit-deadline" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Official website link</label>
                            <input class="form-control" name="official_link" id="edit-official">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Application portal link</label>
                            <input class="form-control" name="application_link" id="edit-application">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Total process cost</label>
                            <input class="form-control" type="number" step="0.01" min="0" name="cost" id="edit-cost">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Currency</label>
                            <input class="form-control" name="currency" id="edit-currency" maxlength="3">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Requirements</label>
                            <textarea class="form-control" name="requirements" id="edit-requirements" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Guidance notes for counselors</label>
                            <textarea class="form-control" name="guidance" id="edit-guidance" rows="4"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="oppDeleteModal" tabindex="-1" aria-labelledby="oppDeleteTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="oppDeleteForm" class="modal-content">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h5 class="modal-title" id="oppDeleteTitle">Delete opportunity?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    You are about to delete <strong id="oppDeleteName"></strong>. This cannot be undone.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    $(function () {
        function refreshRows() {
            $.get('{{ route('opportunities.index') }}', { q: $('#oppSearch').val() }, function (html) {
                $('#oppRows > .board-row.header').nextAll().remove();
                $('#oppRows').append(html);
            });
        }

        function flash(message) {
            $('#oppFlash').html('<div class="alert alert-success py-2 mb-0">' + $('<div>').text(message).html() + '</div>');
            setTimeout(function () { $('#oppFlash').empty(); }, 4000);
        }

        let timer = null;
        $('#oppSearch').on('input', function () {
            clearTimeout(timer);
            timer = setTimeout(refreshRows, 250);
        });

        // ----- Add Session modal: searchable program picker, saved without a page reload -----
        const OPPS = @json($programOptions);

        // Fills the program dropdown; the row that was clicked becomes the default choice.
        function renderSessionOptions(selectedId) {
            const q = ($('#sessionFilter').val() || '').toLowerCase().trim();
            const $select = $('#sessionOpportunity').empty();
            OPPS.filter(function (o) {
                return (o.name + ' ' + (o.country || '')).toLowerCase().includes(q);
            }).forEach(function (o) {
                $select.append($('<option>').val(o.url).attr('data-id', o.id)
                    .text(o.name + (o.country ? ' — ' + o.country : '')));
            });
            const $match = selectedId ? $select.find('option[data-id="' + selectedId + '"]') : $();
            if ($match.length) {
                $match.prop('selected', true);
            } else {
                $select.find('option').first().prop('selected', true);
            }
        }

        $('#sessionFilter').on('input', function () {
            const selected = $('#sessionOpportunity option:selected').attr('data-id');
            renderSessionOptions(selected);
        });

        $('#sessionModal').on('show.bs.modal', function (event) {
            const preselect = $(event.relatedTarget).data('opportunityId');
            // Find box only for the universal button; a row already knows its program.
            $('#sessionFindWrap').toggle(!preselect);
            $('#sessionForm')[0].reset();
            $('#sessionFilter').val('');
            $('#sessionError').addClass('d-none').empty();
            renderSessionOptions(preselect);
        });

        $('#sessionForm').on('submit', function (e) {
            e.preventDefault();
            const url = $('#sessionOpportunity').val();
            if (!url) {
                $('#sessionError').removeClass('d-none').text('Pick a program first.');
                return;
            }

            const $submit = $('#sessionSubmit').prop('disabled', true);

            $.ajax({
                url: url,
                method: 'POST',
                data: $(this).serialize(),
                dataType: 'json',
            }).done(function (res) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('sessionModal')).hide();
                flash(res.message || 'Session added.');
                refreshRows();
            }).fail(function (xhr) {
                const errors = xhr.responseJSON && xhr.responseJSON.errors;
                const text = errors
                    ? Object.values(errors).map(function (list) { return list.join(' '); }).join(' ')
                    : 'Could not add the session. Please try again.';
                $('#sessionError').removeClass('d-none').text(text);
            }).always(function () {
                $submit.prop('disabled', false);
            });
        });

        // ----- Add Opportunity modal: optional session rows -----
        let sessionRowIndex = 0;

        $('#addCreateSession').on('click', function () {
            const i = sessionRowIndex++;
            $('#createSessionRows').append(
                '<div class="row g-2 align-items-end session-row">' +
                    '<div class="col-md-4"><label class="form-label small mb-1">Session name</label>' +
                    '<input class="form-control form-control-sm" name="sessions[' + i + '][session_name]" placeholder="e.g. Fall 2026"></div>' +
                    '<div class="col-md-3"><label class="form-label small mb-1">University</label>' +
                    '<input class="form-control form-control-sm" name="sessions[' + i + '][university]"></div>' +
                    '<div class="col-md-2"><label class="form-label small mb-1">Country</label>' +
                    '<input class="form-control form-control-sm" name="sessions[' + i + '][country]"></div>' +
                    '<div class="col-md-2"><label class="form-label small mb-1">Deadline</label>' +
                    '<input class="form-control form-control-sm" type="date" name="sessions[' + i + '][deadline]"></div>' +
                    '<div class="col-md-1"><button type="button" class="btn btn-outline-danger btn-sm w-100 remove-session-row">&times;</button></div>' +
                '</div>'
            );
        });

        $(document).on('click', '.remove-session-row', function () {
            $(this).closest('.session-row').remove();
        });

        $(document).on('click', '.btn-opp-edit', function () {
            const d = this.dataset;
            $('#oppEditForm').attr('action', d.updateUrl);
            $('#edit-name').val(d.name);
            $('#edit-country').val(d.country);
            $('#edit-type').val(d.type);
            $('#edit-deadline').val(d.deadline);
            $('#edit-official').val(d.official);
            $('#edit-application').val(d.application);
            $('#edit-cost').val(d.cost);
            $('#edit-currency').val(d.currency);
            $('#edit-requirements').val(d.requirements);
            $('#edit-guidance').val(d.guidance);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('oppEditModal')).show();
        });

        $(document).on('click', '.btn-fee-upload', function () {
            const d = this.dataset;
            $('#feeUploadForm').attr('action', d.uploadUrl);
            $('#feeUploadName').text(d.name);
            $('#feeUploadTitle').text(d.hasFile === '1' ? 'Replace fee file' : 'Upload fee file');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('feeUploadModal')).show();
        });

        $(document).on('click', '.btn-opp-delete', function () {
            const d = this.dataset;
            $('#oppDeleteForm').attr('action', d.deleteUrl);
            $('#oppDeleteName').text(d.name);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('oppDeleteModal')).show();
        });

    });
</script>
@endpush
