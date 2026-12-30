@extends('layouts.app')

@section('title', 'Receipt '.$receipt->receipt_number)
@section('subtitle', $receipt->received_from)

@section('content')
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Cash Receipt {{ $receipt->receipt_number }}</h2>
                <p>
                    @if ($receipt->invoice)
                        Payment confirmation for invoice <a href="{{ route('invoices.show', $receipt->invoice) }}">{{ $receipt->invoice->invoice_number }}</a> ·
                        confirmed by {{ $receipt->creator->name ?? '—' }} on {{ $receipt->created_at->format('M j, Y, h:i A') }}
                    @else
                        Manual receipt by {{ $receipt->creator->name ?? '—' }} on {{ $receipt->created_at->format('M j, Y, h:i A') }}
                    @endif
                </p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('receipts.pdf', ['receipt' => $receipt, 'download' => 1]) }}" class="btn btn-primary btn-sm">Download PDF</a>
                <a href="{{ route('receipts.pdf', $receipt) }}" target="_blank" class="btn btn-outline-secondary btn-sm">Open / Print</a>
                @if ($receipt->canBeDeletedBy(auth()->user()))
                    <form method="POST" action="{{ route('receipts.destroy', $receipt) }}" onsubmit="return confirm('Delete receipt {{ $receipt->receipt_number }}?{{ $receipt->invoice ? ' The invoice goes back to Pending Confirmation.' : '' }} This cannot be undone.');">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                    </form>
                @endif
                <a href="{{ route('receipts.index') }}" class="btn btn-outline-secondary btn-sm">Back</a>
            </div>
        </div>

        <iframe src="{{ route('receipts.pdf', $receipt) }}" title="Receipt preview" style="width:100%; height:80vh; border:0;"></iframe>
    </div>
@endsection
