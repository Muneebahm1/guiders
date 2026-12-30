{{-- Counselor report body. $data (builder array). --}}
<div class="stat-row">
    @foreach ($data['numbers'] as $label => $value)
        <div class="stat-card">
            <div class="stat-num">{{ $value }}</div>
            <div class="stat-label">{{ $label }}</div>
        </div>
    @endforeach
</div>

<div class="panel">
    <div class="panel-head">
        <div><h2>Leads worked on — {{ $data['counselor'] }}</h2><p>{{ count($data['leads']) }} lead{{ count($data['leads']) === 1 ? '' : 's' }} added, updated or contacted this week</p></div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-sm mb-0">
            <thead><tr><th>Lead</th><th>Contact</th><th>Status</th><th>Stage</th><th>This week</th><th>Last update</th></tr></thead>
            <tbody>
                @forelse ($data['leads'] as $lead)
                    <tr>
                        <td class="fw-semibold">{{ $lead['name'] }}</td>
                        <td>{{ $lead['contact'] ?: '—' }}</td>
                        <td>{{ $lead['status'] }}</td>
                        <td>{{ $lead['stage'] }}</td>
                        <td>
                            @if ($lead['new'])<span class="badge bg-info text-dark">New</span>@endif
                            @if ($lead['contacted'])<span class="badge bg-success">Contacted</span>@endif
                            @if (! $lead['new'] && ! $lead['contacted'])<span class="text-muted small">Updated</span>@endif
                        </td>
                        <td class="small text-nowrap">{{ $lead['last_update'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state">No lead activity this week.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
