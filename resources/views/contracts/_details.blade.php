{{-- $layout comes from CompanySettings::contractLayout() --}}
@if (! empty($layout['details']))
    <div class="fw-bold text-uppercase small mb-1 mt-2" style="color:#1F4E86;letter-spacing:.04em;font-size:11px;">Contract Details</div>
    <table class="table table-sm mb-2" style="font-size:12px;">
        <tbody>
            @foreach ($layout['details'] as $row)
                <tr>
                    <td style="width:38%;color:#5B6570;">{{ $row['label'] }}</td>
                    <td><strong>{{ $row['value'] ?: '—' }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
