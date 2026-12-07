@extends('layouts.app')

@section('title', 'All Leads')
@section('subtitle', auth()->user()->isAdmin() ? 'Every lead across all counselors — admins can delete' : 'Every lead across all counselors — read-only')

@section('content')
    <div class="panel">
        <div class="panel-head">
            <div><h2>Leads</h2><p>{{ $leads->count() }} total</p></div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Counselor</th>
                        <th>Contact number</th>
                        <th>Email</th>
                        <th>Source</th>
                        <th>Stage</th>
                        <th>Status</th>
                        <th>Added</th>
                        <th></th>
                        @if (auth()->user()->isAdmin())
                            <th></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leads as $lead)
                        <tr>
                            <td class="name-cell">{{ $lead->name }}</td>
                            <td>{{ $lead->counselor->name ?? '—' }}</td>
                            <td>{{ $lead->contact ?: '—' }}</td>
                            <td>{{ $lead->email ?: '—' }}</td>
                            <td>{{ $lead->source }}</td>
                            <td>{{ $lead->funnel_stage ?: '—' }}</td>
                            <td>
                                <span class="chip static {{ match($lead->status) {
                                    'Registered' => 'teal',
                                    'Visit' => 'gold',
                                    'New' => 'gray',
                                    default => 'amber',
                                } }}">{{ $lead->status }}</span>
                            </td>
                            <td>{{ $lead->created_at?->format('d M Y') ?: '—' }}</td>
                            <td>
                                @if ($lead->hasProfile())
                                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#leadProfile{{ $lead->id }}">
                                        View profile
                                    </button>
                                @else
                                    <span class="sub-cell">No profile yet</span>
                                @endif
                            </td>
                            @if (auth()->user()->isAdmin())
                                <td>
                                    <button type="button" class="btn btn-outline-danger btn-sm btn-lead-delete"
                                            data-delete-url="{{ route('leads.destroy', $lead) }}"
                                            data-name="{{ $lead->name }}">Delete</button>
                                </td>
                            @endif
                        </tr>
                        @if ($lead->hasProfile())
                            <tr class="collapse" id="leadProfile{{ $lead->id }}">
                                <td colspan="{{ auth()->user()->isAdmin() ? 10 : 9 }}" class="p-3" style="background:#FAFBFD">
                                    <div class="row g-2 small">
                                        <div class="col-md-3"><strong>Desired program:</strong> {{ $lead->desired_program ?: '—' }}</div>
                                        <div class="col-md-3"><strong>Country:</strong> {{ $lead->country ?: '—' }}</div>
                                        <div class="col-md-3"><strong>Budget:</strong> {{ $lead->budget ? 'USD '.$lead->budget : '—' }}</div>
                                        <div class="col-md-3"><strong>City:</strong> {{ $lead->city ?: '—' }}</div>
                                        <div class="col-md-3"><strong>Last qualification:</strong> {{ $lead->last_qualification ?: '—' }}</div>
                                        <div class="col-md-3"><strong>CGPA:</strong> {{ $lead->cgpa ?: '—' }}</div>
                                        <div class="col-md-3"><strong>Age:</strong> {{ $lead->age ?: '—' }}</div>
                                    </div>
                                    @if ($lead->suggestion)
                                        <div class="mt-2 small"><strong>Suggestion:</strong> {{ $lead->suggestion }}</div>
                                    @endif
                                    @if ($lead->remarks)
                                        <div class="mt-1 small"><strong>Remarks:</strong> {{ $lead->remarks }}</div>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="{{ auth()->user()->isAdmin() ? 10 : 9 }}" class="empty-state">No leads yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@if (auth()->user()->isAdmin())
@push('scripts')
<script>
    $(document).on('click', '.btn-lead-delete', function () {
        const btn = $(this);
        if (!confirm('Delete lead "' + btn.data('name') + '"? This cannot be undone.')) return;

        $.ajax({
            url: btn.data('delete-url'),
            method: 'DELETE',
            data: { _token: '{{ csrf_token() }}' },
            success: function () { location.reload(); },
            error: function () { alert('Failed to delete lead.'); }
        });
    });
</script>
@endpush
@endif
