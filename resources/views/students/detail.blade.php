@extends('layouts.app')

@section('title', $student->name)
@section('subtitle', 'All applications for this student')

@section('content')
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>{{ $student->name }}</h2>
                <p>Counselor: {{ $student->counselor->name ?? ($student->partner ? 'Partner: '.$student->partner->name : 'Unassigned') }}</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('invoices.create', ['student_id' => $student->id]) }}" class="btn btn-primary btn-sm">Generate Invoice</a>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#addApplication">
                    + Add Application
                </button>
            </div>
        </div>

        <div class="collapse" id="addApplication">
            <form method="POST" action="{{ route('applications.store', $student) }}" class="form-row p-3 border-top">
                @csrf
                {{-- Opportunities this student already applied for are left out. --}}
                @include('partials._opportunity_search_select', ['opportunities' => $opportunities->whereNotIn('id', $student->applications->pluck('opportunity_id')->filter()->all())->values()])
                <button class="btn btn-primary" type="submit">Add</button>
            </form>
        </div>
    </div>

    @include('students._profile_documents', ['student' => $student])

    @include('students._shortlist', ['student' => $student, 'opportunities' => $opportunities])

    @forelse ($student->applications as $application)
        @include('students._application_timeline', ['application' => $application, 'editable' => true])
    @empty
        <div class="panel"><p class="empty-state">No applications yet — add one above.</p></div>
    @endforelse

    <div class="panel">
        <div class="panel-head">
            <div><h2>Meetings</h2><p>Online meetings with this student</p></div>
            <a href="{{ route('meetings.index') }}" class="btn btn-outline-secondary btn-sm">+ Schedule in My Meetings</a>
        </div>
        @include('meetings._list', ['meetings' => $meetings ?? collect()])
    </div>
{{-- Note box for stage changes. Shown only on this staff-only page. --}}
<div id="stageModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.4); align-items:center; justify-content:center; z-index:1050;">
    <div style="background:#fff; border-radius:12px; padding:20px; width:min(560px, 94vw); max-height:92vh; overflow-y:auto;">
        <h3 id="stageModalTitle" class="h5 mb-1"></h3>
        <p id="stageModalMsg" class="small text-muted mb-2"></p>
        <label class="form-label small mb-1">Note <span class="text-muted">(optional)</span></label>
        <textarea id="stageModalNote" class="form-control" rows="2" maxlength="1000"
                  placeholder="Add a note for the team."></textarea>
        <label class="form-label small mb-1 mt-2">&#128196; Missing documents <span class="text-muted">(optional)</span></label>
        <textarea id="stageModalMissing" class="form-control" rows="2" maxlength="2000"
                  placeholder="e.g. Bank statement (last 6 months), Police certificate"></textarea>
        <label class="form-label small mb-1 mt-2">&#128172; Remarks <span class="text-muted">(optional)</span></label>
        <textarea id="stageModalRemarks" class="form-control" rows="2" maxlength="2000"
                  placeholder="e.g. University changed intake, new requirements apply"></textarea>
        <label class="form-label small mb-1 mt-2">&#128206; Attach documents <span class="text-muted">(optional — PDF, JPG, PNG, DOC, DOCX, max 10 MB each)</span></label>
        <input type="file" id="stageModalFiles" class="form-control" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
        <div class="small text-muted mt-2">Only admin, processing team and counselors can see these.</div>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <button type="button" class="btn btn-outline-secondary" id="stageModalCancel">Cancel</button>
            <button type="button" class="btn btn-primary" id="stageModalSave">Save</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<style>.stage-bar .next-step { min-width: 220px; }</style>
<script>
    $(function () {
        // Opens the note box for one stage change. Nothing is saved until the user clicks Save.
        let pendingStage = null;

        function openStageModal(p) {
            pendingStage = p;
            $('#stageModalTitle').text(p.title);
            $('#stageModalMsg').text(p.message || '');
            $('#stageModalNote, #stageModalMissing, #stageModalRemarks, #stageModalFiles').val('');
            $('#stageModal').css('display', 'flex');
            $('#stageModalNote').trigger('focus');
        }

        function closeStageModal() {
            $('#stageModal').hide();
            // A cancelled dropdown change must be reset to the saved value.
            if (pendingStage && pendingStage.fromSelect) { window.location.reload(); }
            pendingStage = null;
        }

        $(document).on('click', '.next-step-btn', function () {
            const $btn = $(this);
            openStageModal({
                title: $btn.data('label'),
                message: $btn.data('confirm') || 'Add a note for the team (optional).',
                url: $btn.data('url'), field: $btn.data('field'), value: $btn.data('value'),
            });
        });

        $(document).on('change', '.stage-select', function () {
            const $select = $(this);
            openStageModal({
                title: 'Change ' + $select.closest('label').find('.box-label').text().toLowerCase() + ' stage',
                message: 'Set to "' + $select.val() + '". Add a note for the team (optional).',
                url: $select.closest('.stage-bar').data('url'), field: $select.data('field'), value: $select.val(),
                fromSelect: true,
            });
        });

        // "+ Add note": same box, no stage change.
        $(document).on('click', '.add-note-btn', function () {
            openStageModal({
                title: 'Add note',
                message: 'Add a note, missing documents, remarks or files without changing any stage.',
                url: $(this).data('url'), noteOnly: true,
            });
        });

        $('#stageModalCancel').on('click', closeStageModal);

        $('#stageModalSave').on('click', function () {
            if (!pendingStage) { return; }
            const $save = $(this).prop('disabled', true);
            const form = new FormData();
            if (!pendingStage.noteOnly) {
                form.append('_method', 'PATCH');
                form.append('field', pendingStage.field);
                form.append('value', pendingStage.value);
            }
            form.append('note', $('#stageModalNote').val());
            form.append('missing_documents', $('#stageModalMissing').val());
            form.append('remarks', $('#stageModalRemarks').val());
            Array.from(document.getElementById('stageModalFiles').files).forEach(function (f) { form.append('files[]', f); });
            $.ajax({
                url: pendingStage.url, method: 'POST',
                data: form, processData: false, contentType: false,
                success: function () { window.location.reload(); },
                error: function (xhr) {
                    $save.prop('disabled', false);
                    const errors = xhr.responseJSON?.errors ? Object.values(xhr.responseJSON.errors).flat().join('\n') : null;
                    alert(xhr.responseJSON?.error || errors || xhr.responseJSON?.message || 'Could not save.');
                },
            });
        });
    });
</script>
@endpush
