<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt {{ $payment->reference }} | MentorAI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: #eef1f8; }
        .sheet { max-width: 780px; margin: 30px auto; background: #fff; border-radius: 18px; box-shadow: 0 15px 40px rgba(15,23,42,.12); overflow: hidden; position: relative; }
        .head { background: linear-gradient(135deg, #0f172a, #1e1b4b); color: #fff; padding: 28px 34px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        .brand { font-weight: 800; font-size: 1.5rem; }
        .body { padding: 30px 34px; }
        .stamp { position: absolute; right: 40px; top: 120px; border: 4px solid #16a34a; color: #16a34a; font-weight: 800; font-size: 1.6rem; letter-spacing: 3px; padding: 4px 18px; border-radius: 10px; transform: rotate(-12deg); opacity: .85; }
        .lbl { color: #6b7280; font-size: .78rem; text-transform: uppercase; letter-spacing: .05em; }
        table { width: 100%; }
        th { font-size: .78rem; text-transform: uppercase; color: #6b7280; border-bottom: 2px solid #e5e7eb; padding: 8px 0; }
        td { padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
        .total { font-size: 1.5rem; font-weight: 800; color: #4f46e5; }
        .actions { max-width: 780px; margin: 20px auto 0; display: flex; gap: 10px; justify-content: flex-end; padding: 0 10px; }
        @media print { body { background: #fff; } .actions { display: none; } .sheet { box-shadow: none; margin: 0; border-radius: 0; } }
    </style>
</head>
<body>
@php
    $b = $payment->booking;
    $tutorName = optional($payment->tutor)->profile_name ?? optional(optional($payment->tutor)->user)->name ?? 'Tutor';
@endphp

<div class="actions">
    <a href="{{ route('student.payments') }}" class="btn btn-outline-secondary rounded-pill"><i class="bi bi-arrow-left"></i> Back</a>
    <button class="btn btn-primary rounded-pill" onclick="window.print()"><i class="bi bi-printer"></i> Print / Save as PDF</button>
</div>

<div class="sheet">
    <div class="head">
        <div><div class="brand"><i class="bi bi-braces-asterisk" style="color:#a78bfa;"></i> MentorAI</div><div class="small" style="opacity:.8;">AI-powered global tutoring platform</div></div>
        <div class="text-end"><div class="small" style="opacity:.8;">PAYMENT RECEIPT</div><div class="fw-bold">{{ $payment->reference }}</div></div>
    </div>
    <div class="stamp">PAID</div>

    <div class="body">
        <div class="row g-4 mb-4">
            <div class="col-sm-6">
                <div class="lbl">Billed to</div>
                <div class="fw-bold">{{ $payment->student->name ?? $user->name }}</div>
                <div class="text-secondary small">{{ $payment->student->email ?? $user->email }}</div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div class="lbl">Payment date</div>
                <div class="fw-bold">{{ optional($payment->paid_at)->format('F j, Y, g:i A') }}</div>
                <div class="lbl mt-2">Method</div>
                <div class="fw-bold">Safepay (card / wallet)</div>
            </div>
        </div>

        <table>
            <thead><tr><th>Description</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
                <tr>
                    <td>
                        <div class="fw-semibold">{{ optional($payment->tutor)->subject_category ?? 'Tutoring' }} sessions with {{ $tutorName }}</div>
                        <div class="small text-secondary">
                            Topic: {{ optional($b)->topic ?: 'General Session' }}<br>
                            {{ optional(optional($b)->start_date)->format('M j, Y') }} &ndash; {{ optional(optional($b)->end_date)->format('M j, Y') }}
                            ({{ optional($b)->total_days }} days)
                        </div>
                    </td>
                    <td class="text-end fw-semibold">{{ $payment->currency }} {{ number_format($payment->amount, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <span class="fw-bold">Total paid</span>
            <span class="total">{{ $payment->currency }} {{ number_format($payment->amount, 2) }}</span>
        </div>

        <hr class="my-4">
        <div class="row small text-secondary">
            <div class="col-sm-6">Receipt no: <strong class="text-dark">{{ $payment->reference }}</strong></div>
            <div class="col-sm-6 text-sm-end">Booking: <strong class="text-dark">#{{ $payment->booking_id }}</strong></div>
            @if($payment->gateway_reference)
                <div class="col-12 mt-1">Safepay reference: <strong class="text-dark">{{ $payment->gateway_reference }}</strong></div>
            @endif
        </div>
        <p class="small text-secondary mt-4 mb-0">Thank you for learning with MentorAI. This is a computer-generated receipt.</p>
    </div>
</div>
</body>
</html>