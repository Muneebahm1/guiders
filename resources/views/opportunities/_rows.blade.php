@forelse ($opportunities as $opportunity)
    <div class="board-row">
        <div data-label="Program">
            <div class="board-prog">{{ $opportunity->name }}</div>
            <div class="board-meta">
                @if (!auth()->user()->isCounselor())
                    @if ($opportunity->official_link)
                        <a href="{{ $opportunity->official_link }}" target="_blank" rel="noopener" class="board-link">Official &#8599;</a>
                    @endif
                    @if ($opportunity->application_link)
                        <a href="{{ $opportunity->application_link }}" target="_blank" rel="noopener" class="board-link">Apply &#8599;</a>
                    @endif
                @endif
            </div>
            @if (auth()->user()->isAdmin() || auth()->user()->isProcessingTeam())
                <div class="sessions-section" style="margin-top: 8px; padding-top: 8px; border-top: 1px solid var(--line);">
                    <div style="font-size: 11px; color: var(--muted); margin-bottom: 4px;">Sessions:</div>
                    @if ($opportunity->sessions->isNotEmpty())
                        @foreach ($opportunity->sessions as $session)
                            <div class="session-item" style="font-size: 11px; padding: 2px 0;">
                                <span>{{ $session->session_name }}</span>
                                @if ($session->university) <span style="color: var(--muted);">· {{ $session->university }}</span> @endif
                                @if ($session->country) <span style="color: var(--muted);">· {{ $session->country }}</span> @endif
                                @if ($session->deadline) <span style="color: var(--muted);">· {{ $session->deadline->toDateString() }}</span> @endif
                                <form method="POST" action="{{ route('opportunities.sessions.destroy', $session) }}" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" style="background: none; border: none; color: #dc3545; cursor: pointer; font-size: 10px; margin-left: 4px;">✕</button>
                                </form>
                            </div>
                        @endforeach
                    @else
                        <div style="font-size: 11px; color: var(--muted);">No sessions added</div>
                    @endif
                    <button type="button" class="btn btn-outline-secondary btn-sm" style="font-size: 10px; padding: 2px 6px; margin-top: 4px;"
                            data-bs-toggle="modal" data-bs-target="#sessionModal"
                            data-opportunity-id="{{ $opportunity->id }}">+ Add Session</button>
                </div>
            @endif
        </div>
        <div class="board-req" data-label="Requirements">{{ $opportunity->requirements ?: '—' }}</div>
        <div data-label="Type">
            <span class="type-tag {{ $opportunity->type === 'study_abroad' ? 'sa' : 'rp' }}">
                {{ $opportunity->type === 'study_abroad' ? 'STUDY' : 'PAPER' }}
            </span>
        </div>
        <div class="board-country" data-label="Country">{{ $opportunity->country }}</div>
        <div class="flap" data-label="Deadline">{{ $opportunity->deadline->toDateString() }}</div>
        <div class="board-expense" data-label="Expenses">
            <div class="cost-tag">
                {{ $opportunity->cost !== null ? $opportunity->currency.' '.number_format($opportunity->cost, 2) : '—' }}
            </div>
            @if ($opportunity->fee_file_path)
                <a href="{{ route('opportunities.fee-file.download', $opportunity) }}" class="board-link">&#11015; Download</a>
            @else
                <span class="board-muted">No fee file</span>
            @endif
            @if (auth()->user()->hasBackOfficeAccess())
                <button type="button" class="btn btn-outline-primary btn-sm btn-fee-upload"
                        data-upload-url="{{ route('opportunities.fee-file.upload', $opportunity) }}"
                        data-name="{{ $opportunity->name }}"
                        data-has-file="{{ $opportunity->fee_file_path ? '1' : '0' }}">
                    {{ $opportunity->fee_file_path ? 'Replace file' : 'Upload file' }}
                </button>
            @endif
        </div>
    </div>
    @if (auth()->user()->hasBackOfficeAccess())
        <div class="board-admin-bar">
            <button type="button" class="btn btn-outline-secondary btn-sm btn-opp-edit"
                    data-update-url="{{ route('opportunities.update', $opportunity) }}"
                    data-name="{{ $opportunity->name }}"
                    data-country="{{ $opportunity->country }}"
                    data-type="{{ $opportunity->type }}"
                    data-deadline="{{ $opportunity->deadline->toDateString() }}"
                    data-official="{{ $opportunity->official_link }}"
                    data-application="{{ $opportunity->application_link }}"
                    data-cost="{{ $opportunity->cost }}"
                    data-currency="{{ $opportunity->currency }}"
                    data-requirements="{{ $opportunity->requirements }}"
                    data-guidance="{{ $opportunity->guidance }}">Edit</button>
            <button type="button" class="btn btn-outline-danger btn-sm btn-opp-delete"
                    data-delete-url="{{ route('opportunities.destroy', $opportunity) }}"
                    data-name="{{ $opportunity->name }}">Delete</button>
        </div>
    @endif
@empty
    <div class="board-empty">No opportunities match your search.</div>
@endforelse
