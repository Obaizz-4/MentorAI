<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments & Revenue | MentorAI Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        :root {
            --ink: #0f172a; --muted: #64748b; --line: #e8ecf4; --card: #ffffff; --bg: #f3f5fb;
            --brand: #4f46e5; --brand2: #7c3aed; --green: #10b981; --amber: #f59e0b; --red: #ef4444; --cyan: #06b6d4;
        }
        * { font-family: 'Inter', sans-serif; }
        body { background: var(--bg); color: var(--ink); overflow-x: hidden; }

        /* ---------- layout ---------- */
        .wrap { display: flex; min-height: 100vh; }
        .sidebar { width: 270px; background: linear-gradient(180deg, #0f172a 0%, #0c1427 100%); position: fixed; inset: 0 auto 0 0; overflow-y: auto; z-index: 1000; border-right: 1px solid rgba(255,255,255,.07); }
        .sidebar .nav-link { color: #cbd5e1; font-weight: 500; padding: .7rem 1.3rem; border-radius: 12px; margin: .25rem .9rem; transition: .2s; }
        .sidebar .nav-link i { width: 26px; font-size: 1.1rem; color: #a78bfa; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(124,58,237,.2); color: #fff; }
        .sidebar-brand { background: linear-gradient(135deg, #fff, #f9a8d4); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
        .main { margin-left: 280px; width: calc(100% - 280px); padding: 1.6rem 2rem 3rem; }
        .mobile-bar { display: none; }
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); transition: transform .25s; z-index: 1050; }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0; width: 100%; padding: 1rem; }
            .mobile-bar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
            .overlay { position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1040; display: none; }
            .overlay.active { display: block; }
        }

        /* ---------- hero ---------- */
        .hero {
            background: radial-gradient(1200px 400px at 90% -20%, rgba(244,114,182,.35), transparent 60%),
                        linear-gradient(135deg, #1e1b4b 0%, #312e81 45%, #6d28d9 100%);
            border-radius: 26px; color: #fff; padding: 28px 30px; position: relative; overflow: hidden;
            box-shadow: 0 20px 45px rgba(79,70,229,.3);
        }
        .hero::after { content: ''; position: absolute; right: -60px; bottom: -60px; width: 220px; height: 220px; border-radius: 50%; border: 36px solid rgba(255,255,255,.06); }
        .hero .big { font-size: 2.9rem; font-weight: 800; line-height: 1; letter-spacing: -1px; }
        .hero .chip { background: rgba(255,255,255,.14); border-radius: 999px; padding: 5px 13px; font-size: .78rem; font-weight: 600; display: inline-flex; gap: 6px; align-items: center; }
        .hero .mini { background: rgba(255,255,255,.1); border-radius: 16px; padding: 12px 16px; }
        .hero .mini .v { font-size: 1.25rem; font-weight: 700; }
        .hero .mini .l { font-size: .72rem; opacity: .8; text-transform: uppercase; letter-spacing: .05em; }

        /* ---------- cards ---------- */
        .p-card { background: var(--card); border-radius: 22px; box-shadow: 0 6px 22px rgba(15,23,42,.06); padding: 20px 22px; height: 100%; border: 1px solid rgba(255,255,255,.6); }
        .kpi { display: flex; gap: 14px; align-items: center; }
        .kpi .ic { width: 50px; height: 50px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0; }
        .kpi .v { font-size: 1.45rem; font-weight: 800; line-height: 1.1; }
        .kpi .l { font-size: .78rem; color: var(--muted); font-weight: 500; }
        .ic-purple { background: #ede9fe; color: #6d28d9; } .ic-green { background: #d1fae5; color: #047857; }
        .ic-amber { background: #fef3c7; color: #b45309; }  .ic-cyan { background: #cffafe; color: #0e7490; }
        .ic-red { background: #fee2e2; color: #b91c1c; }    .ic-blue { background: #dbeafe; color: #1d4ed8; }

        .sec-title { font-weight: 700; font-size: 1.02rem; margin: 0; }
        .sec-sub { color: var(--muted); font-size: .8rem; }
        .chart-box { position: relative; height: 290px; }
        .chart-box.sm { height: 250px; }

        .range-pills .btn { border-radius: 999px; font-size: .8rem; font-weight: 600; padding: 5px 14px; border: 1px solid var(--line); background: #fff; color: var(--muted); }
        .range-pills .btn.active { background: linear-gradient(135deg, var(--brand), var(--brand2)); color: #fff; border-color: transparent; }

        /* ---------- table ---------- */
        .pay-table th { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); font-weight: 700; border-bottom: 2px solid var(--line); white-space: nowrap; background: #fafbff; }
        .pay-table td { vertical-align: middle; font-size: .85rem; border-bottom: 1px solid #f1f4fa; }
        .pay-table tbody tr:hover { background: #fafaff; }
        .badge-s { border-radius: 999px; padding: 4px 11px; font-size: .7rem; font-weight: 700; display: inline-block; white-space: nowrap; }
        .s-paid { background: #d1fae5; color: #047857; } .s-initiated { background: #fef3c7; color: #b45309; }
        .s-failed { background: #fee2e2; color: #b91c1c; } .s-cancelled { background: #e5e7eb; color: #4b5563; }
        .warn-pill { background: #fee2e2; color: #b91c1c; border-radius: 8px; padding: 3px 8px; font-size: .68rem; font-weight: 700; display: inline-block; margin-top: 3px; }
        .mono { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: .78rem; }
        .sub { color: var(--muted); font-size: .75rem; }

        .due { font-family: ui-monospace, Menlo, Consolas, monospace; font-weight: 700; color: #b45309; }
        .due.late { color: #b91c1c; }

        .settings-card { background: linear-gradient(160deg, #fff7ed, #fff); border: 1px solid #fed7aa; }
        .form-control, .form-select { border-radius: 12px; border-color: var(--line); }
        .btn-brand { background: linear-gradient(135deg, var(--brand), var(--brand2)); color: #fff; border: 0; border-radius: 999px; font-weight: 600; padding: 8px 20px; }
        .btn-brand:hover { color: #fff; opacity: .92; }
        .empty { text-align: center; color: var(--muted); padding: 28px 10px; }
    </style>
</head>
<body>
@php
    $money = fn ($v) => $currency . ' ' . number_format((float) $v, 2);
@endphp

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>
<div class="wrap">

    {{-- ================= SIDEBAR ================= --}}
    @include('partials.sidebar-admin')

    {{-- ================= MAIN ================= --}}
    <div class="main">
        <div class="mobile-bar">
            <button class="btn btn-light border-0 shadow-sm" onclick="toggleSidebar()"><i class="bi bi-list fs-4"></i></button>
            <span class="fw-bold">Payments &amp; Revenue</span>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h2 class="fw-bold mb-1">💳 Payments &amp; Revenue</h2>
                <div class="text-secondary">Every payment, every commission, in one place.</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.payments.export', $filters) }}" class="btn btn-outline-secondary rounded-pill"><i class="bi bi-download"></i> Export CSV</a>
            </div>
        </div>

        @if(session('success'))<div class="alert alert-success rounded-4">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger rounded-4">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger rounded-4">{{ $errors->first() }}</div>@endif

        {{-- ===== HERO: platform revenue ===== --}}
        <div class="hero mb-4">
            <div class="row g-4 align-items-center">
                <div class="col-lg-5">
                    <div class="chip mb-3"><i class="bi bi-graph-up-arrow"></i> Platform revenue &middot; {{ rtrim(rtrim(number_format($commission, 2), '0'), '.') }}% commission</div>
                    <div class="big">{{ $money($revenue) }}</div>
                    <div class="mt-2" style="opacity:.85;">earned from {{ $paidCount }} paid {{ \Illuminate\Support\Str::plural('payment', $paidCount) }}</div>
                </div>
                <div class="col-lg-7">
                    <div class="row g-3">
                        <div class="col-6 col-md-3"><div class="mini"><div class="v">{{ $money($todayRev) }}</div><div class="l">Revenue today</div></div></div>
                        <div class="col-6 col-md-3"><div class="mini"><div class="v">{{ $money($monthRev) }}</div><div class="l">This month</div></div></div>
                        <div class="col-6 col-md-3"><div class="mini"><div class="v">{{ $money($gross) }}</div><div class="l">Gross volume</div></div></div>
                        <div class="col-6 col-md-3"><div class="mini"><div class="v">{{ $money($payouts) }}</div><div class="l">Owed to tutors</div></div></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== KPI tiles ===== --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3"><div class="p-card kpi"><div class="ic ic-green"><i class="bi bi-check2-circle"></i></div><div><div class="v">{{ $paidCount }}</div><div class="l">Successful payments</div></div></div></div>
            <div class="col-6 col-xl-3"><div class="p-card kpi"><div class="ic ic-amber"><i class="bi bi-hourglass-split"></i></div><div><div class="v">{{ $awaiting->count() }} <span class="fs-6 text-secondary fw-semibold">({{ $money($awaitingAmount) }})</span></div><div class="l">Awaiting payment</div></div></div></div>
            <div class="col-6 col-xl-3"><div class="p-card kpi"><div class="ic ic-red"><i class="bi bi-x-octagon"></i></div><div><div class="v">{{ $expiredCount }}</div><div class="l">Auto-cancelled (unpaid)</div></div></div></div>
            <div class="col-6 col-xl-3"><div class="p-card kpi"><div class="ic ic-blue"><i class="bi bi-percent"></i></div><div><div class="v">{{ $conversion === null ? '-' : $conversion . '%' }}</div><div class="l">Accepted &rarr; paid &middot; avg {{ $money($avgOrder) }}</div></div></div></div>
        </div>

        {{-- ===== charts row 1 ===== --}}
        <div class="row g-3 mb-3">
            <div class="col-xl-8">
                <div class="p-card">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div><h6 class="sec-title">Revenue over time</h6><div class="sec-sub">Gross payments vs platform commission</div></div>
                        <div class="range-pills btn-group">
                            @foreach([7 => '7D', 30 => '30D', 90 => '90D', 365 => '12M'] as $r => $lbl)
                                <a href="{{ route('admin.payments', array_merge($filters, ['range' => $r])) }}" class="btn {{ $range === $r ? 'active' : '' }}">{{ $lbl }}</a>
                            @endforeach
                        </div>
                    </div>
                    <div class="chart-box"><canvas id="trendChart"></canvas></div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="p-card">
                    <h6 class="sec-title">Payment outcomes</h6>
                    <div class="sec-sub mb-2">Where accepted requests end up</div>
                    <div class="chart-box"><canvas id="statusChart"></canvas></div>
                </div>
            </div>
        </div>

        {{-- ===== charts row 2 ===== --}}
        <div class="row g-3 mb-4">
            <div class="col-xl-6">
                <div class="p-card">
                    <h6 class="sec-title">Top earning tutors</h6>
                    <div class="sec-sub mb-2">After platform commission (all time)</div>
                    <div class="chart-box sm"><canvas id="tutorChart"></canvas></div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="p-card">
                    <h6 class="sec-title">Revenue by subject</h6>
                    <div class="sec-sub mb-2">Platform commission per subject (all time)</div>
                    <div class="chart-box sm"><canvas id="subjectChart"></canvas></div>
                </div>
            </div>
        </div>

        {{-- ===== awaiting + settings ===== --}}
        <div class="row g-3 mb-4">
            <div class="col-xl-8">
                <div class="p-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div><h6 class="sec-title">⏳ Awaiting payment</h6><div class="sec-sub">Accepted by the tutor, student has not paid yet. Auto-cancels when the timer ends.</div></div>
                    </div>
                    @if($awaiting->count())
                        <div class="table-responsive">
                            <table class="table pay-table mb-0">
                                <thead><tr><th>Booking</th><th>Student</th><th>Tutor</th><th>Dates</th><th class="text-end">Amount</th><th>Time left</th></tr></thead>
                                <tbody>
                                @foreach($awaiting as $a)
                                    <tr>
                                        <td class="mono">#{{ $a->id }}</td>
                                        <td>{{ optional($a->student)->name }}</td>
                                        <td>{{ optional(optional($a->tutor)->user)->name ?: optional($a->tutor)->profile_name }}<div class="sub">{{ optional($a->tutor)->subject_category }}</div></td>
                                        <td>{{ $a->start_date->format('M j') }} &ndash; {{ $a->end_date->format('M j') }}<div class="sub">{{ $a->total_days }} days</div></td>
                                        <td class="text-end fw-semibold">{{ $money($a->total_amount) }}</td>
                                        <td><span class="due" data-due="{{ optional($a->payment_due_at)->timestamp }}">--:--:--</span></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty"><i class="bi bi-emoji-smile fs-2 d-block mb-1"></i>No payments pending right now.</div>
                    @endif
                </div>
            </div>
            <div class="col-xl-4">
                <div class="p-card settings-card">
                    <h6 class="sec-title"><i class="bi bi-sliders text-warning"></i> Commission settings</h6>
                    <div class="sec-sub mb-3">Applies to future payments. Past payments keep the rate they were paid at.</div>
                    <form method="POST" action="{{ route('admin.payments.settings') }}">
                        @csrf
                        <label class="form-label small fw-semibold mb-1">Platform commission (%)</label>
                        <div class="input-group mb-3">
                            <input type="number" step="0.1" min="0" max="50" name="commission_percent" class="form-control" value="{{ rtrim(rtrim(number_format($commission, 2, '.', ''), '0'), '.') }}" required>
                            <span class="input-group-text">%</span>
                        </div>
                        <label class="form-label small fw-semibold mb-1">Payment window (hours)</label>
                        <div class="input-group mb-3">
                            <input type="number" min="1" max="168" name="payment_window_hours" class="form-control" value="{{ $windowHours }}" required>
                            <span class="input-group-text">hours</span>
                        </div>
                        <div class="sub mb-3">Example: on a {{ $currency }} 100 booking the platform keeps <strong id="exCommission">{{ number_format(100 * $commission / 100, 2) }}</strong> and the tutor receives <strong id="exTutor">{{ number_format(100 - 100 * $commission / 100, 2) }}</strong>.</div>
                        <button class="btn-brand w-100"><i class="bi bi-check2"></i> Save settings</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- ===== all payments ===== --}}
        <div class="p-card">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div><h6 class="sec-title">All payments</h6><div class="sec-sub">{{ $payments->total() }} record{{ $payments->total() === 1 ? '' : 's' }} found</div></div>
            </div>

            <form method="GET" action="{{ route('admin.payments') }}" class="row g-2 mb-3">
                <input type="hidden" name="range" value="{{ $range }}">
                <div class="col-md-4"><input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Search student, tutor, subject, reference..."></div>
                <div class="col-6 col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All status</option>
                        @foreach(['paid' => 'Paid', 'initiated' => 'Initiated', 'failed' => 'Failed', 'cancelled' => 'Cancelled'] as $k => $lbl)
                            <option value="{{ $k }}" {{ ($filters['status'] ?? '') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2"><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control"></div>
                <div class="col-6 col-md-2"><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control"></div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button class="btn-brand flex-grow-1">Filter</button>
                    <a href="{{ route('admin.payments') }}" class="btn btn-outline-secondary rounded-pill">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table pay-table mb-0">
                    <thead>
                        <tr>
                            <th>Reference</th><th>Student</th><th>Tutor booked</th><th>Class timing</th><th class="text-center">Days</th>
                            <th class="text-end">Amount</th><th class="text-end">Commission</th><th class="text-end">Tutor gets</th><th>Status</th><th>Paid at</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($payments as $p)
                        @php
                            $b = $p->booking;
                            $t = $p->tutor;
                            $tName = optional(optional($t)->user)->name ?: optional($t)->profile_name;
                            $from = optional($t)->available_from ? \Carbon\Carbon::parse($t->available_from)->format('g:i A') : null;
                            $until = optional($t)->available_until ? \Carbon\Carbon::parse($t->available_until)->format('g:i A') : null;
                            $needsReview = $p->status === 'paid' && $b && in_array($b->status, ['cancelled', 'rejected'], true);
                        @endphp
                        <tr>
                            <td><div class="mono fw-semibold">{{ $p->reference }}</div><div class="sub">{{ $p->created_at->format('M j, Y g:i A') }}</div></td>
                            <td><div class="fw-semibold">{{ optional($p->student)->name }}</div><div class="sub">{{ optional($p->student)->email }}</div></td>
                            <td><div class="fw-semibold">{{ $tName }}</div><div class="sub">{{ optional($t)->subject_category }}@if(optional($t)->profile_name) &middot; {{ $t->profile_name }}@endif</div></td>
                            <td>
                                @if($b)
                                    {{ $b->start_date->format('M j') }} &ndash; {{ $b->end_date->format('M j, Y') }}
                                    <div class="sub">@if($from && $until) {{ $from }} &ndash; {{ $until }} daily @else {{ $b->duration_display }} @endif</div>
                                @else - @endif
                            </td>
                            <td class="text-center fw-semibold">{{ optional($b)->total_days ?? '-' }}</td>
                            <td class="text-end fw-semibold">{{ $p->currency }} {{ number_format($p->amount, 2) }}</td>
                            <td class="text-end" style="color:#6d28d9;">{{ number_format($p->commission_amount, 2) }}<div class="sub">{{ rtrim(rtrim(number_format($p->commission_percent, 2), '0'), '.') }}%</div></td>
                            <td class="text-end" style="color:#047857;">{{ number_format($p->tutor_amount, 2) }}</td>
                            <td>
                                <span class="badge-s s-{{ $p->status }}">{{ ucfirst($p->status) }}</span>
                                @if($needsReview)<div class="warn-pill"><i class="bi bi-exclamation-triangle"></i> Paid but booking {{ $b->status }}, refund needed</div>@endif
                                @if($p->failure_reason && $p->status !== 'paid')<div class="sub" title="{{ $p->failure_reason }}">{{ \Illuminate\Support\Str::limit($p->failure_reason, 28) }}</div>@endif
                            </td>
                            <td>{{ $p->paid_at ? $p->paid_at->format('M j, Y g:i A') : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10"><div class="empty"><i class="bi bi-receipt fs-2 d-block mb-1"></i>No payments match these filters yet.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3 d-flex justify-content-center">{{ $payments->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>
</div>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
        document.getElementById('overlay').classList.toggle('active');
    }

    // ---- awaiting countdowns (server clock) ----
    var OFFSET = {{ (int) $serverNow }} - Math.floor(Date.now() / 1000);
    function pad(n) { return n < 10 ? '0' + n : '' + n; }
    function tick() {
        document.querySelectorAll('.due').forEach(function (el) {
            var left = parseInt(el.dataset.due, 10) - (Math.floor(Date.now() / 1000) + OFFSET);
            if (isNaN(left)) { el.textContent = '-'; return; }
            if (left <= 0) { el.textContent = 'expiring...'; el.classList.add('late'); return; }
            var d = Math.floor(left / 86400), h = Math.floor((left % 86400) / 3600);
            el.textContent = (d > 0 ? d + 'd ' : '') + pad(h) + ':' + pad(Math.floor((left % 3600) / 60)) + ':' + pad(left % 60);
        });
    }
    tick(); setInterval(tick, 1000);

    // ---- live example under commission input ----
    var cIn = document.querySelector('input[name="commission_percent"]');
    if (cIn) cIn.addEventListener('input', function () {
        var p = Math.max(0, Math.min(50, parseFloat(cIn.value) || 0));
        document.getElementById('exCommission').textContent = (100 * p / 100).toFixed(2);
        document.getElementById('exTutor').textContent = (100 - p).toFixed(2);
    });

    // ---- charts ----
    var CUR = @json($currency);
    var trend = @json($trend);
    var statusMix = @json($statusMix);
    var topTutors = @json($topTutors);
    var subjects = @json($subjects);

    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.color = '#64748b';
    var palette = ['#4f46e5', '#7c3aed', '#06b6d4', '#10b981', '#f59e0b', '#ef4444', '#ec4899', '#84cc16'];

    function noData(canvasId, text) {
        var c = document.getElementById(canvasId);
        c.parentNode.innerHTML = '<div class="empty h-100 d-flex flex-column justify-content-center"><i class="bi bi-bar-chart fs-2"></i>' + text + '</div>';
    }

    // revenue trend (bars = gross, line = commission)
    new Chart(document.getElementById('trendChart'), {
        data: {
            labels: trend.labels,
            datasets: [
                { type: 'bar', label: 'Gross', data: trend.gross, backgroundColor: 'rgba(99,102,241,.25)', borderRadius: 8, order: 2 },
                { type: 'line', label: 'Commission', data: trend.rev, borderColor: '#7c3aed', backgroundColor: 'rgba(124,58,237,.12)', fill: true, tension: .4, pointRadius: 2, borderWidth: 3, order: 1 }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true } }, tooltip: { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + CUR + ' ' + Number(c.parsed.y).toFixed(2); } } } },
            scales: { y: { beginAtZero: true, grid: { color: '#eef1f8' }, ticks: { callback: function (v) { return v; } } }, x: { grid: { display: false }, ticks: { maxTicksLimit: 10 } } }
        }
    });

    // outcomes
    var sTotal = Object.values(statusMix).reduce(function (a, b) { return a + b; }, 0);
    if (sTotal === 0) { noData('statusChart', 'No payment activity yet'); }
    else {
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: { labels: Object.keys(statusMix), datasets: [{ data: Object.values(statusMix), backgroundColor: ['#10b981', '#f59e0b', '#ef4444', '#f97316', '#94a3b8'], borderWidth: 3, borderColor: '#fff' }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '66%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true } } } }
        });
    }

    // top tutors
    var tNames = Object.keys(topTutors);
    if (!tNames.length) { noData('tutorChart', 'No paid sessions yet'); }
    else {
        new Chart(document.getElementById('tutorChart'), {
            type: 'bar',
            data: { labels: tNames, datasets: [{ label: 'Tutor earnings', data: Object.values(topTutors), backgroundColor: tNames.map(function (_, i) { return palette[i % palette.length]; }), borderRadius: 10 }] },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ' ' + CUR + ' ' + Number(c.parsed.x).toFixed(2); } } } }, scales: { x: { beginAtZero: true, grid: { color: '#eef1f8' } }, y: { grid: { display: false } } } }
        });
    }

    // subjects
    var sNames = Object.keys(subjects);
    if (!sNames.length) { noData('subjectChart', 'No paid sessions yet'); }
    else {
        new Chart(document.getElementById('subjectChart'), {
            type: 'polarArea',
            data: { labels: sNames, datasets: [{ data: Object.values(subjects), backgroundColor: sNames.map(function (_, i) { return palette[i % palette.length] + 'cc'; }), borderWidth: 2, borderColor: '#fff' }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right', labels: { usePointStyle: true, boxWidth: 8 } } }, scales: { r: { grid: { color: '#eef1f8' }, ticks: { display: false } } } }
        });
    }
</script>
</body>
</html>