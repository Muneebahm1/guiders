@php
    $editable = $editable ?? false;
    $locked = \App\Http\Controllers\ApplicationController::isLocked($application);
    $viewer = auth()->user();
    // Stage notes are for staff only: admin, processing team and counselors.
    $canSeeNotes = $viewer && ($viewer->isCounselor() || $viewer->hasBackOfficeAccess());
    $application->loadMissing('stageNotes.user', 'stageNotes.files', 'interviews.updatedBy');
    // Only admin and processing team schedule or change interviews.
    $canManageInterviews = $editable && $viewer && $viewer->hasBackOfficeAccess();
    if ($canSeeNotes) {
        $application->loadMissing('stageChanges.user');
    }

    $steps = [
        ['label' => 'Application Submitted'],
        ['label' => 'Waiting for Acceptance'],
        ['label' => 'Accepted'],
        ['label' => 'Fee — '.$application->fee_status, 'date' => $application->fee_date?->toDateString()],
        ['label' => 'Tuition Fee — '.$application->tuition_status],
        ['label' => 'Ministry Docs — '.$application->ministry_status],
        ['label' => 'Visa Documentation'],
        ['label' => 'Visa Submitted', 'date' => $application->visa_submission_date?->toDateString()],
        ['label' => 'Visa Approved'],
        ['label' => $application->travel_status === 'Travelled' ? 'Travelled' : 'Cleared to Travel', 'date' => $application->travel_date?->toDateString()],
    ];

    $currentIndex = match(true) {
        $application->app_stage === 'Not Applied' => -1,
        $application->app_stage === 'Submitted' => 0,
        $application->app_stage === 'Waiting for Acceptance' => 1,
        $application->app_stage === 'Rejected' => 0,
        $application->fee_status !== 'Paid' => 3,
        $application->visa_stage === 'Not Started' && ! $application->tuitionDone() => 4,
        $application->visa_stage === 'Not Started' && ! $application->ministryDone() => 5,
        $application->visa_stage === 'Not Started' => 6,
        $application->visa_stage === 'Documentation' => 6,
        $application->visa_stage === 'Submitted' => 7,
        $application->visa_stage === 'Rejected' => 7,
        $application->visa_stage === 'Approved' && $application->travel_status === 'Not Ready' => 8,
        default => 9,
    };

    $rejected = match (true) {
        $application->app_stage === 'Rejected' => 1,
        $application->visa_stage === 'Rejected' => 7,
        $currentIndex === 5 && $application->ministry_status === 'Rejected / Corrections Required' => 5,
        default => -1,
    };

    // Colour tone for each status: ok (green), progress (blue), bad (red), muted (grey).
    $tone = [
        'app' => fn ($v) => match ($v) { 'Accepted' => 'ok', 'Rejected' => 'bad', 'Not Applied' => 'muted', default => 'progress' },
        'visa' => fn ($v) => match ($v) { 'Approved' => 'ok', 'Rejected' => 'bad', 'Not Started' => 'muted', default => 'progress' },
        'travel' => fn ($v) => match ($v) { 'Travelled' => 'ok', 'Cleared to Travel' => 'progress', default => 'muted' },
        'fee' => fn ($v) => match ($v) { 'Paid' => 'ok', 'Overdue' => 'bad', 'Partially Paid' => 'progress', default => 'muted' },
        'tuition' => fn ($v) => match ($v) { 'Tuition Fee Paid' => 'ok', 'Tuition Fee Due' => 'muted', default => 'progress' },
        'ministry' => fn ($v) => match ($v) { 'Approved' => 'ok', 'Rejected / Corrections Required' => 'bad', 'Documents Required' => 'muted', default => 'progress' },
    ];
@endphp

<style>
    .app-card { border: 1px solid #e3e8ef; border-radius: 14px; overflow: hidden; background: #fff; margin-bottom: 16px; }
    .app-card-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; padding: 16px 18px; background: linear-gradient(135deg, #f8fafc, #eef4fb); border-bottom: 1px solid #e3e8ef; }
    .app-card-head h2 { font-size: 1.15rem; margin: 0 0 2px; }
    .app-card-head .app-meta { color: #5b6675; font-size: .85rem; }
    .app-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; padding: 14px 18px; }
    .app-tile { border-radius: 10px; padding: 10px 12px; border: 1px solid transparent; }
    .app-tile .tile-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; opacity: .8; }
    .app-tile .tile-value { font-weight: 700; font-size: .95rem; }
    .tone-ok { background: #e7f7f0; border-color: #b9e6d1; color: #106b4b; }
    .tone-progress { background: #e8f0fd; border-color: #bcd3f7; color: #1d4f9c; }
    .tone-bad { background: #fdecec; border-color: #f5bcbc; color: #a32020; }
    .tone-muted { background: #f2f4f7; border-color: #dde2ea; color: #4b5563; }
    .next-card { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin: 0 18px 14px; padding: 16px 18px; border-radius: 12px; background: #fff8e6; border: 1px solid #f3d98b; }
    .next-card .next-kicker { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: #8a6100; font-weight: 700; }
    .next-card .next-title { font-size: 1.05rem; font-weight: 700; color: #3b2a00; }
    .next-card .next-reason { font-size: .85rem; color: #6b5a2a; margin-top: 2px; }
    .next-card.done { background: #f2f4f7; border-color: #dde2ea; }
    .next-card.done .next-kicker { color: #4b5563; }
    .next-card.done .next-title { color: #374151; }
    .next-card .btn-primary { padding: 10px 18px; font-weight: 600; }
    .stage-selects { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; margin: 0 18px 14px; }
    .stage-select-box { border: 1px solid #e3e8ef; border-radius: 10px; padding: 10px 12px; background: #fbfcfe; }
    .stage-select-box .box-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; color: #5b6675; font-weight: 600; margin-bottom: 4px; }
    .stage-hint { margin: 0 18px 14px; font-size: .8rem; color: #6b7280; }
    .locked-card { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin: 0 18px 14px; padding: 14px 18px; border-radius: 12px; background: #e7f7f0; border: 1px solid #b9e6d1; color: #106b4b; }
    .stage-notes-box { margin: 0 18px 14px; border: 1px solid #c7d7f5; border-radius: 12px; overflow: hidden; background: #f7faff; }
    .stage-notes-banner { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 14px; background: #1d4f9c; color: #fff; font-weight: 700; font-size: .95rem; }
    .stage-notes-banner .banner-tag { font-size: .72rem; font-weight: 600; background: rgba(255,255,255,.2); border-radius: 999px; padding: 2px 10px; }
    .stage-note { padding: 12px 14px; border-top: 1px solid #dfe8f7; background: #fff; }
    .stage-note .note-head { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px; }
    .stage-note .note-when { font-size: .78rem; color: #5b6675; }
    .stage-note .note-who { font-size: .85rem; font-weight: 700; color: #1f2937; }
    .stage-note .note-change { font-size: .75rem; font-weight: 700; background: #e8f0fd; color: #1d4f9c; border: 1px solid #bcd3f7; border-radius: 999px; padding: 2px 10px; }
    .stage-note .note-text { font-size: .9rem; color: #1f2937; white-space: pre-wrap; }
    .stage-note .note-line { font-size: .88rem; white-space: pre-wrap; margin-top: 4px; border-radius: 8px; padding: 6px 10px; }
    .stage-note .note-missing { background: #fff4e5; border: 1px solid #f5c98b; color: #7a4100; }
    .stage-note .note-remarks { background: #f2f4f7; border: 1px solid #dde2ea; color: #1f2937; }
    .stage-note .note-files { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
    .stage-note .note-file { display: inline-flex; align-items: center; gap: 4px; font-size: .8rem; border: 1px solid #bcd3f7; background: #e8f0fd; border-radius: 999px; padding: 2px 4px 2px 10px; }
    .stage-note .note-file a { color: #1d4f9c; text-decoration: none; font-weight: 600; }
    .stage-note .note-file button { border: 0; background: transparent; color: #a32020; font-size: .85rem; line-height: 1; padding: 0 4px; }
    .interview-box { margin: 0 18px 14px; border: 1px solid #e9d5ff; border-radius: 12px; overflow: hidden; background: #faf5ff; }
    .interview-banner { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 14px; background: #6b21a8; color: #fff; font-weight: 700; font-size: .95rem; }
    .interview-item { padding: 12px 14px; border-top: 1px solid #ede4f7; background: #fff; }
    .interview-item.past { opacity: .6; }
    .interview-item .iv-when { font-weight: 700; color: #3b0764; }
    .interview-item .iv-meta { font-size: .85rem; color: #5b6675; }
    .interview-item .iv-req { font-size: .9rem; color: #1f2937; white-space: pre-wrap; margin-top: 4px; }
    .interview-form { display: grid; grid-template-columns: repeat(4, minmax(120px, 1fr)); gap: 8px; padding: 12px 14px; border-top: 1px solid #ede4f7; background: #fdfbff; }
    .interview-form textarea { grid-column: 1 / -1; }
    .interview-form .iv-actions { grid-column: 1 / -1; display: flex; gap: 8px; }
    .app-section-title { font-size: .78rem; text-transform: uppercase; letter-spacing: .05em; color: #5b6675; font-weight: 700; padding: 0 18px; margin: 8px 0 6px; }
</style>

<div class="app-card application-panel" data-application-id="{{ $application->id }}">
    <div class="app-card-head">
        <div>
            <h2>{{ $application->opportunity->name ?? 'No program assigned yet' }}</h2>
            <div class="app-meta">
                @if ($application->opportunity)
                    {{ $application->opportunity->country }} &middot;
                @endif
                Application #{{ $application->id }}
            </div>
            @if ($editable && ! $application->opportunity)
                {{-- No program (its opportunity was deleted, or it was added without one): let staff assign one. --}}
                @php
                    $assignChoices = ($opportunities ?? \App\Models\Opportunity::orderBy('name')->get())
                        ->whereNotIn('id', $application->student->applications->pluck('opportunity_id')->filter()->all())->values();
                @endphp
                <form method="POST" action="{{ route('applications.assign-opportunity', $application) }}" class="d-flex gap-2 align-items-start mt-2 flex-wrap">
                    @csrf @method('PATCH')
                    <div style="min-width:260px;">
                        @include('partials._opportunity_search_select', ['opportunities' => $assignChoices, 'small' => true, 'showCount' => false, 'placeholder' => 'Assign a program…'])
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary">Assign program</button>
                </form>
            @endif
        </div>
        @if ($editable)
            <div class="d-flex gap-2 flex-wrap">
                @if ($canSeeNotes)
                    <button type="button" class="btn btn-sm btn-outline-primary add-note-btn" data-url="{{ route('applications.notes.store', $application) }}">+ Add note</button>
                @endif
                <a href="{{ route('clearance.show', $application) }}" class="btn btn-sm btn-outline-secondary">Clearance report</a>
                <form method="POST" action="{{ route('applications.destroy', $application) }}" onsubmit="return confirm('Remove this application?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                </form>
            </div>
        @endif
    </div>

    <div class="app-tiles">
        <div class="app-tile tone-{{ $tone['app']($application->app_stage) }}">
            <div class="tile-label">Application</div>
            <div class="tile-value">{{ $application->app_stage }}</div>
        </div>
        <div class="app-tile tone-{{ $tone['fee']($application->fee_status) }}">
            <div class="tile-label">Fee</div>
            <div class="tile-value">{{ $application->fee_status }}</div>
        </div>
        <div class="app-tile tone-{{ $tone['tuition']($application->tuition_status) }}">
            <div class="tile-label">Tuition Fee</div>
            <div class="tile-value">{{ $application->tuition_status }}</div>
        </div>
        <div class="app-tile tone-{{ $tone['ministry']($application->ministry_status) }}">
            <div class="tile-label">Ministry Docs</div>
            <div class="tile-value">{{ $application->ministry_status }}</div>
        </div>
        <div class="app-tile tone-{{ $tone['visa']($application->visa_stage) }}">
            <div class="tile-label">Visa</div>
            <div class="tile-value">{{ $application->visa_stage }}</div>
        </div>
        <div class="app-tile tone-{{ $tone['travel']($application->travel_status) }}">
            <div class="tile-label">Travel</div>
            <div class="tile-value">{{ $application->travel_status }}</div>
        </div>
    </div>

    @if ($editable)
        @php $next = $application->nextStep(); @endphp
        <div class="stage-bar" data-url="{{ route('applications.set-stage', $application) }}">
            @if ($locked)
                <div class="locked-card">
                    <span class="fs-5">&#128274;</span>
                    <div>
                        <div class="fw-bold">Travelled {{ $application->travel_date?->toDateString() }}</div>
                        <div class="small">Stages are locked. Ask an admin to correct a mistake.</div>
                    </div>
                </div>
            @else
                <div class="next-card {{ $next['type'] === 'done' ? 'done' : '' }}">
                    <div>
                        <div class="next-kicker">Next step</div>
                        @if ($next['type'] === 'done')
                            <div class="next-title">{{ $next['label'] }}</div>
                        @elseif ($next['type'] === 'action')
                            <div class="next-title">{{ $next['label'] }}</div>
                        @elseif ($next['type'] === 'link')
                            <div class="next-title">{{ $next['label'] }}</div>
                            <div class="next-reason">{{ $next['reason'] }}</div>
                        @elseif ($next['type'] === 'blocked')
                            <div class="next-title">{{ $next['label'] }}</div>
                            <div class="next-reason">{{ $next['reason'] }}</div>
                        @endif
                    </div>

                    @if ($next['type'] === 'action')
                        <button type="button" class="btn btn-primary next-step-btn"
                                data-url="{{ route('applications.set-stage', $application) }}"
                                data-field="{{ $next['field'] }}" data-value="{{ $next['value'] }}"
                                data-label="{{ $next['label'] }}"
                                @if (! empty($next['confirm'])) data-confirm="{{ $next['confirm'] }}" @endif>
                            Do this step &rarr;
                        </button>
                    @elseif ($next['type'] === 'link')
                        <a href="#installments-form-{{ $application->id }}" class="btn btn-primary">Go to payments &darr;</a>
                    @elseif ($next['type'] === 'blocked')
                        <a href="{{ route('clearance.show', $application) }}" class="btn btn-warning">Open clearance report</a>
                    @endif
                </div>

                <div class="app-section-title">Change a stage (corrections)</div>
                <div class="stage-selects">
                    <label class="stage-select-box">
                        <div class="box-label">Application</div>
                        <select class="form-select form-select-sm stage-select" data-field="app_stage">
                            @foreach (\App\Models\Application::APP_STAGES as $value)
                                <option value="{{ $value }}" @selected($application->app_stage === $value)>{{ $value }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="stage-select-box">
                        <div class="box-label">Tuition Fee</div>
                        <select class="form-select form-select-sm stage-select" data-field="tuition_status">
                            @foreach (\App\Models\Application::TUITION_STATUSES as $value)
                                <option value="{{ $value }}" @selected($application->tuition_status === $value)>{{ $value }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="stage-select-box">
                        <div class="box-label">Ministry Documentation</div>
                        <select class="form-select form-select-sm stage-select" data-field="ministry_status">
                            @foreach (\App\Models\Application::MINISTRY_STATUSES as $value)
                                <option value="{{ $value }}" @selected($application->ministry_status === $value)>{{ $value }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="stage-select-box">
                        <div class="box-label">Visa</div>
                        <select class="form-select form-select-sm stage-select" data-field="visa_stage">
                            @foreach (\App\Models\Application::VISA_STAGES as $value)
                                <option value="{{ $value }}" @selected($application->visa_stage === $value)>{{ $value }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="stage-select-box">
                        <div class="box-label">Travel</div>
                        <select class="form-select form-select-sm stage-select" data-field="travel_status">
                            @foreach (\App\Models\Application::TRAVEL_STATUSES as $value)
                                <option value="{{ $value }}" @selected($application->travel_status === $value)>{{ $value }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="stage-hint">Use the big button for the normal flow. Use these only to fix a mistake. Each change can carry a note, missing documents, remarks and files. Use "+ Add note" to add them without changing a stage.</div>
            @endif
        </div>
    @endif

    @if ($application->interviews->isNotEmpty() || $canManageInterviews)
        <div class="interview-box">
            <div class="interview-banner">
                <span>&#128197; Interview</span>
                @if ($canManageInterviews)
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="collapse" data-bs-target="#interview-new-{{ $application->id }}">+ Schedule interview</button>
                @endif
            </div>

            @foreach ($application->interviews as $interview)
                <div class="interview-item {{ $interview->isUpcoming() ? '' : 'past' }}">
                    <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                        <div>
                            <div class="iv-when">
                                {{ $interview->interview_at->format('D, d M Y · h:i A') }}
                                @if (! $interview->isUpcoming()) <span class="badge bg-secondary ms-1">Done</span> @endif
                            </div>
                            <div class="iv-meta">
                                {{ $interview->mode ?? 'Mode not set' }}@if ($interview->location) &middot; {{ $interview->location }}@endif
                            </div>
                        </div>
                        @if ($canManageInterviews)
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#interview-edit-{{ $interview->id }}">Edit</button>
                                <form method="POST" action="{{ route('interviews.destroy', $interview) }}" onsubmit="return confirm('Delete this interview?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </div>
                        @endif
                    </div>
                    @if ($interview->requirements)
                        <div class="iv-req"><strong>Requirements:</strong> {{ $interview->requirements }}</div>
                    @endif
                    <div class="iv-meta mt-1 small">Last updated {{ $interview->updated_at->format('d M Y, h:i A') }}@if ($interview->updatedBy) by {{ $interview->updatedBy->name }}@endif</div>
                </div>

                @if ($canManageInterviews)
                    <form method="POST" action="{{ route('interviews.update', $interview) }}" class="interview-form collapse" id="interview-edit-{{ $interview->id }}">
                        @csrf @method('PATCH')
                        @include('students._interview_fields', ['interview' => $interview])
                        <div class="iv-actions">
                            <button class="btn btn-primary btn-sm" type="submit">Save changes &amp; notify</button>
                        </div>
                    </form>
                @endif
            @endforeach

            @if ($application->interviews->isEmpty())
                <div class="interview-item text-muted small">No interview scheduled yet.</div>
            @endif

            @if ($canManageInterviews)
                <form method="POST" action="{{ route('interviews.store', $application) }}" class="interview-form collapse" id="interview-new-{{ $application->id }}">
                    @csrf
                    @include('students._interview_fields', ['interview' => null])
                    <div class="iv-actions">
                        <button class="btn btn-primary btn-sm" type="submit">Schedule &amp; notify</button>
                    </div>
                </form>
            @endif
        </div>
    @endif

    @if ($canSeeNotes && $application->stageNotes->isNotEmpty())
        <div class="stage-notes-box">
            <div class="stage-notes-banner">
                <span>&#128221; Stage notes</span>
                <span class="banner-tag">{{ $application->stageNotes->count() }} · staff only</span>
            </div>
            @foreach ($application->stageNotes as $stageNote)
                <div class="stage-note">
                    <div class="note-head">
                        <span class="note-when">{{ $stageNote->created_at->format('d M Y, H:i') }}</span>
                        <span class="note-who">{{ $stageNote->user->name ?? 'Unknown' }}</span>
                        @if ($stageNote->field)
                            <span class="note-change">{{ $stageNote->fieldLabel() }} &rarr; {{ $stageNote->value }}</span>
                        @else
                            <span class="note-change" style="background:#f2f4f7;color:#4b5563;border-color:#dde2ea;">Note only</span>
                        @endif
                    </div>
                    @if ($stageNote->note)
                        <div class="note-text">{{ $stageNote->note }}</div>
                    @endif
                    @if ($stageNote->missing_documents)
                        <div class="note-line note-missing"><strong>&#128196; Missing documents:</strong> {{ $stageNote->missing_documents }}</div>
                    @endif
                    @if ($stageNote->remarks)
                        <div class="note-line note-remarks"><strong>&#128172; Remarks:</strong> {{ $stageNote->remarks }}</div>
                    @endif
                    @if ($stageNote->files->isNotEmpty())
                        <div class="note-files">
                            @foreach ($stageNote->files as $noteFile)
                                <span class="note-file">
                                    &#128206; <a href="{{ route('applications.note-files.download', $noteFile) }}">{{ $noteFile->file_name }}</a>
                                    <span class="text-muted">({{ $noteFile->sizeLabel() }})</span>
                                    @if ($viewer->isAdmin() || $noteFile->uploaded_by_id === $viewer->id)
                                        <form method="POST" action="{{ route('applications.note-files.destroy', $noteFile) }}" class="d-inline" onsubmit="return confirm('Delete this file?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" title="Delete file">&times;</button>
                                        </form>
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if ($canSeeNotes && $application->stageChanges->isNotEmpty())
        <div class="stage-notes-box" style="border-color:#dde2ea;background:#fbfcfe;">
            <button type="button" class="stage-notes-banner w-100 border-0 text-start" style="background:#4b5563;" data-bs-toggle="collapse" data-bs-target="#stage-history-{{ $application->id }}">
                <span>&#128338; Stage history</span>
                <span class="banner-tag">{{ $application->stageChanges->count() }} change{{ $application->stageChanges->count() === 1 ? '' : 's' }} · click to show</span>
            </button>
            <div class="collapse" id="stage-history-{{ $application->id }}">
                <table class="table table-sm mb-0" style="font-size:.82rem;">
                    <thead><tr><th style="width:150px;">When</th><th>Who</th><th>Track</th><th>Change</th></tr></thead>
                    <tbody>
                        @foreach ($application->stageChanges as $change)
                            <tr>
                                <td class="text-nowrap">{{ $change->created_at?->format('d M Y, H:i') }}</td>
                                <td>{{ $change->user->name ?? 'System' }}</td>
                                <td>{{ $change->fieldLabel() }}</td>
                                <td>{{ $change->old_value ?? '—' }} &rarr; <strong>{{ $change->new_value }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="app-section-title">Progress</div>
    <div class="timeline" style="padding: 0 18px 8px;">
        @foreach ($steps as $i => $step)
            @php
                $state = $rejected === $i ? 'rejected' : ($i < $currentIndex ? 'done' : ($i === $currentIndex ? 'current' : ''));
            @endphp
            <div class="tl-step {{ $state }}">
                <div class="tl-line"></div>
                <div class="tl-dot">{{ $state === 'done' ? '✓' : ($state === 'rejected' ? '✕' : $i + 1) }}</div>
                <div class="tl-body">
                    <div class="tl-title">{{ $step['label'] }}</div>
                    @if (!empty($step['date']))
                        <div class="tl-date">{{ $step['date'] }}</div>
                    @endif
                    @if ($state === 'current')
                        <div class="tl-note">In progress</div>
                    @endif
                    @if ($state === 'rejected')
                        <div class="tl-note">Not moving forward at this stage</div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    @if ($application->installments->isNotEmpty())
        <div class="app-section-title">Payments</div>
        <div class="table-responsive" id="installments-{{ $application->id }}" style="padding: 0 18px;">
            <table class="table table-sm mb-2">
                <thead><tr><th>Installment</th><th>Amount</th><th>Due</th><th>Paid</th>@if($editable)<th></th>@endif</tr></thead>
                <tbody>
                    @foreach ($application->installments as $installment)
                        @php $overdue = ! $installment->paid_date && $installment->due_date->isPast(); @endphp
                        <tr>
                            <td>{{ $installment->title }}</td>
                            <td>{{ $installment->currency }} {{ number_format($installment->amount, 2) }}</td>
                            <td>
                                <span class="{{ $overdue ? 'text-danger fw-bold' : '' }}">{{ $installment->due_date->toDateString() }}</span>
                                @if ($overdue) <span class="badge bg-danger ms-1">Overdue</span> @endif
                            </td>
                            <td>
                                @if ($installment->paid_date)
                                    <span class="badge bg-success">{{ $installment->paid_date->toDateString() }}</span>
                                @else
                                    <span class="text-muted">&mdash;</span>
                                @endif
                            </td>
                            @if ($editable)
                                <td>
                                    @if (! $installment->paid_date)
                                        <form method="POST" action="{{ route('installments.mark-paid', $installment) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-success">Mark paid</button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($editable)
        <form method="POST" action="{{ route('installments.store', $application) }}" class="form-row p-3 border-top" id="installments-form-{{ $application->id }}">
            @csrf
            <input class="form-control" name="title" placeholder="Installment title" required>
            <input class="form-control" name="amount" type="number" step="0.01" min="0" placeholder="Amount" required>
            <input class="form-control" name="currency" placeholder="Currency" value="USD" style="max-width:100px" required>
            <input class="form-control" name="due_date" type="date" required>
            <button class="btn btn-outline-primary" type="submit">+ Add installment</button>
        </form>
    @endif
</div>
