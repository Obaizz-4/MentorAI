<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout | MentorAI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%); min-height: 100vh; }
        .topbar { padding: 16px 28px; display: flex; align-items: center; justify-content: space-between; }
        .brand { font-weight: 800; font-size: 1.3rem; background: linear-gradient(135deg, #fff, #a78bfa); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
        .back { color: #cbd5e1; text-decoration: none; border: 1px solid rgba(255,255,255,.2); padding: 6px 16px; border-radius: 999px; font-size: .85rem; }
        .back:hover { background: rgba(255,255,255,.08); color: #fff; }

        .shell { max-width: 980px; margin: 10px auto 40px; padding: 0 16px; }
        .card-x { background: #fff; border-radius: 24px; box-shadow: 0 25px 60px rgba(0,0,0,.35); overflow: hidden; }
        .summary { padding: 28px; }
        .pay-side { background: linear-gradient(160deg, #4f46e5, #7c3aed); color: #fff; padding: 28px; height: 100%; display: flex; flex-direction: column; }

        .row-line { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px dashed #e5e7eb; font-size: .92rem; }
        .row-line:last-child { border-bottom: 0; }
        .row-line span:first-child { color: #6b7280; }
        .row-line span:last-child { font-weight: 600; text-align: right; }

        .timer-box { background: rgba(255,255,255,.14); border-radius: 18px; padding: 14px; text-align: center; margin-bottom: 18px; }
        .timer { font-family: 'Courier New', monospace; font-size: 2rem; font-weight: 800; letter-spacing: 2px; }
        .timer.late { color: #fecaca; }
        .amount { font-size: 2.4rem; font-weight: 800; line-height: 1; }

        .btn-pay { background: #fff; color: #4f46e5; font-weight: 800; border: 0; border-radius: 999px; padding: 14px 20px; font-size: 1.05rem; width: 100%; transition: .2s; }
        .btn-pay:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(0,0,0,.25); }
        .btn-pay:disabled { opacity: .6; transform: none; }
        .secure { font-size: .78rem; opacity: .85; }
        .ribbon { background: #fef3c7; color: #92400e; font-size: .78rem; font-weight: 700; padding: 6px 12px; border-radius: 10px; display: inline-block; }
        .avatar { width: 54px; height: 54px; border-radius: 50%; object-fit: cover; }
    </style>
</head>
<body>
@php
    $tutorName = $tutor->profile_name ?? ($tutor->user->name ?? 'Tutor');
    $picture = $tutor->profile_picture
        ? asset('storage/' . $tutor->profile_picture)
        : 'https://ui-avatars.com/api/?background=4f46e5&color=fff&bold=true&name=' . urlencode($tutorName);
@endphp

<div class="topbar">
    <span class="brand"><i class="bi bi-braces-asterisk" style="color:#a78bfa;"></i> MentorAI</span>
    <a href="{{ route('Student_my-sessions') }}#awaiting" class="back"><i class="bi bi-arrow-left"></i> Back to My Sessions</a>
</div>

<div class="shell">

    @if(session('error'))
        <div class="alert alert-danger rounded-4">{{ session('error') }}</div>
    @endif
    @if($cancelled)
        <div class="alert alert-warning rounded-4"><i class="bi bi-info-circle"></i> You cancelled the payment. Your request is still reserved, you can pay any time before the timer ends.</div>
    @endif
    @if(!$configured)
        <div class="alert alert-danger rounded-4"><i class="bi bi-exclamation-triangle"></i> Payment gateway keys are not configured yet (admin must set SAFEPAY keys in <code>.env</code>).</div>
    @endif

    <div class="card-x">
        <div class="row g-0">
            {{-- ===== booking summary ===== --}}
            <div class="col-lg-7">
                <div class="summary">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <img src="{{ $picture }}" class="avatar" alt="">
                        <div>
                            <div class="small text-secondary">Your tutor accepted your request</div>
                            <h4 class="fw-bold mb-0">{{ $tutorName }}</h4>
                            <span class="badge rounded-pill" style="background:#eef2ff;color:#4f46e5;">{{ $tutor->subject_category ?? 'General' }}</span>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-2">Booking summary</h6>
                    <div class="row-line"><span>Booking</span><span>#{{ $booking->id }}</span></div>
                    <div class="row-line"><span>Topic</span><span>{{ $booking->topic ?: 'General Session' }}</span></div>
                    <div class="row-line"><span>Dates</span><span>{{ $booking->start_date->format('M j, Y') }} &ndash; {{ $booking->end_date->format('M j, Y') }}</span></div>
                    <div class="row-line"><span>Duration</span><span>{{ $booking->duration_display ?: $booking->total_days . ' days' }}</span></div>
                    <div class="row-line"><span>Class time</span><span>
                        @if($tutor->available_from && $tutor->available_until)
                            {{ \Carbon\Carbon::parse($tutor->available_from)->format('g:i A') }} &ndash; {{ \Carbon\Carbon::parse($tutor->available_until)->format('g:i A') }}
                        @else Not specified @endif
                    </span></div>
                    <div class="row-line"><span>Rate</span><span>${{ number_format((float) $tutor->hourly_rate, 2) }} / hour</span></div>
                    <div class="row-line"><span>Total days</span><span>{{ $booking->total_days }}</span></div>
                    <div class="row-line"><span class="fw-bold text-dark">Total to pay</span><span class="fs-5" style="color:#4f46e5;">{{ $currency }} {{ number_format($amount, 2) }}</span></div>

                    <div class="small text-secondary mt-3">
                        <i class="bi bi-info-circle"></i> If the payment is not completed before the timer ends, this request is cancelled automatically and the tutor's schedule is released.
                    </div>
                </div>
            </div>

            {{-- ===== pay panel ===== --}}
            <div class="col-lg-5">
                <div class="pay-side">
                    <div class="timer-box">
                        <div class="small" style="opacity:.85;">Complete payment within</div>
                        <div class="timer" id="timer" data-due="{{ $booking->payment_due_at->timestamp }}">--:--:--</div>
                        <div class="small" style="opacity:.8;">Deadline: {{ $booking->payment_due_at->format('M j, g:i A') }}</div>
                    </div>

                    <div class="mb-1 small" style="opacity:.85;">Amount</div>
                    <div class="amount mb-4">{{ $currency }} {{ number_format($amount, 2) }}</div>

                    @if($sandbox)
                        <div class="mb-3"><span class="ribbon"><i class="bi bi-bug"></i> TEST MODE - no real money is charged</span></div>
                    @endif

                    <form method="POST" action="{{ route('student.pay.start', $booking->id) }}" onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').innerHTML = 'Redirecting to Safepay...';">
                        @csrf
                        <button type="submit" class="btn-pay" id="payBtn" {{ $configured ? '' : 'disabled' }}>
                            <i class="bi bi-lock-fill"></i> Pay securely with Safepay
                        </button>
                    </form>

                    <div class="secure mt-3">
                        <i class="bi bi-shield-check"></i> You will be taken to Safepay's secure page to pay by card or wallet. MentorAI never sees your card details.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Server clock se countdown (laptop ki ghari ghalat ho to bhi sahi)
    var OFFSET = {{ (int) $serverNow }} - Math.floor(Date.now() / 1000);
    function pad(n) { return n < 10 ? '0' + n : '' + n; }
    function tick() {
        var el = document.getElementById('timer');
        var left = parseInt(el.dataset.due, 10) - (Math.floor(Date.now() / 1000) + OFFSET);
        if (left <= 0) {
            el.textContent = '00:00:00';
            el.classList.add('late');
            var b = document.getElementById('payBtn');
            if (b) { b.disabled = true; b.dataset.over = '1'; b.textContent = 'Payment time is over'; }
            return;
        }
        el.textContent = pad(Math.floor(left / 3600)) + ':' + pad(Math.floor((left % 3600) / 60)) + ':' + pad(left % 60);
    }
    tick(); setInterval(tick, 1000);

    // Safepay se Back button dabane par page cache se aata hai: button "Redirecting..." par atka na rahe,
    // aur agar payment ho chuki ho to student ko payments page par bhej do.
    (function () {
        var SYNC_URL = "{{ route('student.payments.sync') }}";
        var BASE = "{{ app(\App\Services\PaymentService::class)->pollSummary((int) $user->id)['state'] }}";
        var PAY_LABEL = '<i class="bi bi-lock-fill"></i> Pay securely with Safepay';
        var busy = false;

        function resetButton() {
            var b = document.getElementById('payBtn');
            if (b && !b.dataset.over) { b.disabled = false; b.innerHTML = PAY_LABEL; }
        }
        function check() {
            if (busy) { return; }
            busy = true;
            fetch(SYNC_URL, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store', credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (d) {
                    busy = false;
                    if (d && d.state && d.state !== BASE) { window.location.reload(); }   // controller paid ho to payments page par redirect karta hai
                })
                .catch(function () { busy = false; });
        }
        window.addEventListener('pageshow', function (e) {
            if (e.persisted) { resetButton(); check(); }
        });
        setInterval(function () { if (!document.hidden) { check(); } }, 6000);
    })();
</script>
</body>
</html>