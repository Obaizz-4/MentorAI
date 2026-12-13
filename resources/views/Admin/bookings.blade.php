<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings | MentorAI Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        :root {
            --ink: #0f172a; --muted: #64748b; --line: #e8ecf4; --card: #ffffff;
            --brand: #ef4444; --brand2: #dc2626;
            --c-requested: #f59e0b; --c-awaiting_payment: #8b5cf6; --c-active: #3b82f6;
            --c-completed: #10b981; --c-cancelled: #ef4444; --c-rejected: #94a3b8;
        }
        * { font-family: 'Inter', sans-serif; }
        body { color: var(--ink); overflow-x: hidden; }

        /* ---------- layout ---------- */
        .wrap { display: flex; min-height: 100vh; }
        .sidebar { position: fixed; top: 0; left: 0; bottom: 0; overflow-y: auto; z-index: 1000; }
        .main { margin-left: 280px; width: calc(100% - 280px); padding: 1.6rem 2rem 3rem; min-width: 0; }
        .mobile-bar { display: none; }
        .overlay { display: none; }
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); transition: transform .25s; z-index: 1050; }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0; width: 100%; padding: 1rem; }
            .mobile-bar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
            .overlay { position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1040; display: none; }
            .overlay.active { display: block; }
        }

        /* ---------- common ---------- */
        .cardx { background: var(--card); border: 1px solid var(--line); border-radius: 20px; box-shadow: 0 6px 22px rgba(15,23,42,.05); }
        .cardx .head { padding: 1rem 1.25rem .25rem; font-weight: 700; display: flex; align-items: center; gap: .5rem; }
        .cardx .body { padding: .5rem 1.25rem 1.25rem; }
        .sub { color: var(--muted); font-size: .8rem; }
        .explain { background: #fff7f7; border: 1px dashed #fecaca; border-radius: 14px; padding: .7rem .9rem; font-size: .83rem; color: #475569; margin-top: .75rem; }
        .explain b { color: #b91c1c; }

        /* ---------- hero ---------- */
        .hero { border-radius: 26px; padding: 1.6rem 1.8rem; color: #fff; position: relative; overflow: hidden;
            background: radial-gradient(900px 300px at 95% -30%, rgba(248,113,113,.45), transparent 60%), linear-gradient(135deg, #0c1427 0%, #7f1d1d 50%, #ef4444 100%);
            box-shadow: 0 20px 45px rgba(239,68,68,.25); }
        .hero h2 { font-weight: 800; letter-spacing: -.3px; }
        .hero .pill { background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.2); border-radius: 999px; padding: .35rem .9rem; font-size: .85rem; display: inline-flex; align-items: center; gap: .4rem; }
        .pulse { width: 9px; height: 9px; border-radius: 50%; background: #4ade80; box-shadow: 0 0 0 0 rgba(74,222,128,.7); animation: pulse 1.6s infinite; display: inline-block; }
        @keyframes pulse { 70% { box-shadow: 0 0 0 9px rgba(74,222,128,0); } 100% { box-shadow: 0 0 0 0 rgba(74,222,128,0); } }

        /* ---------- KPI ---------- */
        .kpi { display: block; text-decoration: none; color: inherit; padding: 1rem 1.1rem; border-radius: 18px; background: #fff; border: 1px solid var(--line); box-shadow: 0 6px 18px rgba(15,23,42,.04); transition: .2s; height: 100%; position: relative; overflow: hidden; }
        .kpi:hover { transform: translateY(-3px); box-shadow: 0 14px 28px rgba(15,23,42,.1); color: inherit; }
        .kpi.on { outline: 2px solid var(--kc); }
        .kpi::after { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; background: var(--kc); }
        .kpi .ic { width: 40px; height: 40px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; background: color-mix(in srgb, var(--kc) 14%, white); color: var(--kc); }
        .kpi .num { font-size: 1.8rem; font-weight: 800; line-height: 1; }
        .kpi .lbl { color: var(--muted); font-size: .8rem; font-weight: 600; }

        /* ---------- status badge ---------- */
        .bdg { display: inline-flex; align-items: center; gap: .35rem; padding: .28rem .7rem; border-radius: 999px; font-size: .74rem; font-weight: 700; color: var(--kc); background: color-mix(in srgb, var(--kc) 13%, white); white-space: nowrap; }
        .bdg::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: var(--kc); }
        .s-requested { --kc: var(--c-requested); } .s-awaiting_payment { --kc: var(--c-awaiting_payment); } .s-active { --kc: var(--c-active); }
        .s-completed { --kc: var(--c-completed); } .s-cancelled { --kc: var(--c-cancelled); } .s-rejected { --kc: var(--c-rejected); }
        .pay { font-size: .72rem; font-weight: 700; padding: .15rem .55rem; border-radius: 8px; }
        .pay-paid { background: #d1fae5; color: #047857; } .pay-pending { background: #fef3c7; color: #b45309; }
        .pay-unpaid { background: #e2e8f0; color: #475569; } .pay-expired { background: #fee2e2; color: #b91c1c; }

        /* ---------- running today ---------- */
        .run { border: 1px solid var(--line); border-radius: 20px; background: #fff; padding: 1rem 1.1rem; height: 100%; position: relative; overflow: hidden; }
        .run.live { border-color: #86efac; box-shadow: 0 0 0 3px rgba(34,197,94,.12); }
        .run .who { display: flex; align-items: center; gap: .6rem; min-width: 0; }
        .av { width: 38px; height: 38px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; color: #fff; flex: 0 0 38px; font-size: .85rem; }
        .av.stu { background: linear-gradient(135deg, #6366f1, #8b5cf6); } .av.tut { background: linear-gradient(135deg, #ef4444, #f97316); }
        .ellip { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }
        .chip { display: inline-flex; align-items: center; gap: .35rem; font-size: .75rem; font-weight: 700; padding: .25rem .65rem; border-radius: 999px; }
        .chip.live { background: #dcfce7; color: #15803d; } .chip.up { background: #dbeafe; color: #1d4ed8; } .chip.done { background: #e2e8f0; color: #475569; }
        .progress-slim { height: 7px; border-radius: 999px; background: #eef2f7; overflow: hidden; }
        .progress-slim > div { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #3b82f6, #6366f1); }
        .daydots { display: flex; gap: 3px; flex-wrap: wrap; }
        .daydots i { width: 14px; height: 6px; border-radius: 4px; background: #e2e8f0; display: block; }
        .daydots i.d { background: #3b82f6; } .daydots i.n { background: #22c55e; }

        /* ---------- period table ---------- */
        .ptable th { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); font-weight: 700; white-space: nowrap; border-bottom: 1px solid var(--line); }
        .ptable td { vertical-align: middle; white-space: nowrap; }
        .ptable td.num { font-weight: 700; text-align: center; }
        .ptable td.zero { color: #cbd5e1; font-weight: 500; }
        .ptable tr.hl { background: #fff7f7; }

        /* ---------- filters / tabs ---------- */
        .tabs { display: flex; gap: .4rem; overflow-x: auto; padding-bottom: .4rem; scrollbar-width: thin; }
        .tabs a { text-decoration: none; white-space: nowrap; padding: .45rem .9rem; border-radius: 999px; font-size: .82rem; font-weight: 700; color: var(--muted); background: #f1f5f9; display: inline-flex; gap: .4rem; align-items: center; }
        .tabs a .n { background: #fff; border-radius: 999px; padding: 0 .45rem; font-size: .72rem; color: var(--ink); }
        .tabs a.on { background: var(--kc, var(--brand)); color: #fff; } .tabs a.on .n { color: var(--kc, var(--brand)); }
        .range-pills .btn { border-radius: 999px; font-size: .78rem; font-weight: 600; }
        .range-pills .btn.active { background: linear-gradient(135deg, var(--brand), var(--brand2)); color: #fff; border-color: transparent; }
        .form-control, .form-select { border-radius: 12px; border-color: var(--line); }
        .form-control:focus, .form-select:focus { border-color: #fca5a5; box-shadow: 0 0 0 .2rem rgba(239,68,68,.12); }
        .btn-brand { background: linear-gradient(135deg, var(--brand), var(--brand2)); color: #fff; border: 0; border-radius: 999px; font-weight: 600; padding: 8px 20px; }
        .btn-brand:hover { color: #fff; opacity: .92; }

        /* ---------- table / cards ---------- */
        .btable thead th { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); border-bottom: 1px solid var(--line); background: #fafbfe; white-space: nowrap; }
        .btable td { vertical-align: middle; border-color: #f1f4f9; }
        .btable tbody tr:hover { background: #fffafa; }
        .bcard { border: 1px solid var(--line); border-radius: 18px; padding: 1rem; background: #fff; margin-bottom: .8rem; border-left: 5px solid var(--kc); }
        .kv { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem .8rem; font-size: .83rem; }
        .kv .k { color: var(--muted); font-size: .7rem; text-transform: uppercase; letter-spacing: .04em; font-weight: 700; }

        /* ---------- modal ---------- */
        .modal-content { border-radius: 24px; border: 0; overflow: hidden; }
        .modal-hero { padding: 1.2rem 1.4rem; color: #fff; background: linear-gradient(135deg, #0c1427, #7f1d1d 60%, #ef4444); }
        .sec { border: 1px solid var(--line); border-radius: 16px; padding: .9rem 1rem; height: 100%; }
        .sec h6 { font-weight: 800; font-size: .85rem; margin-bottom: .6rem; display: flex; gap: .4rem; align-items: center; }
        .row-kv { display: flex; justify-content: space-between; gap: 1rem; padding: .32rem 0; border-bottom: 1px dashed #eef2f7; font-size: .84rem; }
        .row-kv:last-child { border-bottom: 0; } .row-kv .k { color: var(--muted); } .row-kv .v { font-weight: 600; text-align: right; word-break: break-word; }
        .tl { position: relative; padding-left: 1.3rem; } .tl::before { content: ''; position: absolute; left: 6px; top: 4px; bottom: 4px; width: 2px; background: #e2e8f0; }
        .tl .it { position: relative; padding-bottom: .7rem; font-size: .83rem; } .tl .it::before { content: ''; position: absolute; left: -1.3rem; top: 4px; width: 14px; height: 14px; border-radius: 50%; background: #fff; border: 3px solid #cbd5e1; }
        .tl .it.ok::before { border-color: #10b981; } .tl .it.bad::before { border-color: #ef4444; } .tl .it.now::before { border-color: #3b82f6; }
        .sch { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: .5rem; max-height: 260px; overflow: auto; }
        .sch div { border: 1px solid var(--line); border-radius: 12px; padding: .45rem .6rem; font-size: .76rem; background: #fff; }
        .sch .done { background: #f0fdf4; border-color: #bbf7d0; } .sch .today { background: #eff6ff; border-color: #93c5fd; } .sch .live { background: #dcfce7; border-color: #4ade80; }
        .sch b { display: block; font-size: .78rem; }

        .empty { text-align: center; padding: 2.5rem 1rem; color: var(--muted); }
        .empty i { font-size: 2.4rem; color: #cbd5e1; }
        .chart-box { position: relative; height: 290px; }
        @media (max-width: 576px) { .chart-box { height: 250px; } .hero { padding: 1.2rem; } .kpi .num { font-size: 1.5rem; } }
    </style>
</head>
<body>

@php
    $statusIcons = [
        'requested' => 'bi-hourglass-split', 'awaiting_payment' => 'bi-credit-card', 'active' => 'bi-play-circle-fill',
        'completed' => 'bi-check2-circle', 'cancelled' => 'bi-x-circle', 'rejected' => 'bi-slash-circle',
    ];
    $initials = fn ($n) => strtoupper(mb_substr(trim((string) $n) ?: '?', 0, 1));
    $m = $periods['month']; $w = $periods['week']; $t = $periods['today']; $y = $periods['year']; $all = $periods['all'];
    $runningLive = collect($running)->where('live.state', 'live')->count();
    $baseQuery = ['q' => $q ?: null, 'from' => $from, 'to' => $to, 'payment' => $payment !== 'all' ? $payment : null, 'basis' => $basis, 'range' => $range];
@endphp

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>
<div class="wrap">

    {{-- ================= SIDEBAR ================= --}}
    @include('partials.sidebar-admin')

    {{-- ================= MAIN ================= --}}
    <div class="main">
        <div class="mobile-bar">
            <button class="btn btn-light border-0 shadow-sm" onclick="toggleSidebar()"><i class="bi bi-list fs-4"></i></button>
            <span class="fw-bold">Bookings</span>
        </div>

        {{-- ===== HERO ===== --}}
        <div class="hero mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h2 class="mb-1"><i class="bi bi-calendar-check me-2"></i>Bookings Control Center</h2>
                    <div style="opacity:.85;">Every booking, every class, every student &amp; tutor in one place.</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="pill"><i class="bi bi-collection"></i> {{ $totalRows }} total bookings</span>
                    <span class="pill"><span class="pulse"></span> {{ $runningLive }} class{{ $runningLive == 1 ? '' : 'es' }} live right now</span>
                    <span class="pill"><i class="bi bi-clock"></i> <span id="clock">--:--:--</span></span>
                </div>
            </div>
        </div>

        {{-- ===== KPI cards (click = us status ki list) ===== --}}
        <div class="row g-3 mb-4">
            @foreach($labels as $key => $label)
                <div class="col-6 col-md-4 col-xl">
                    <a href="{{ route('admin.bookings', array_merge($baseQuery, ['status' => $key]) ) }}#list" class="kpi s-{{ $key }} {{ $tab === $key ? 'on' : '' }}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="ic"><i class="bi {{ $statusIcons[$key] }}"></i></div>
                            <div class="num">{{ $all[$key] }}</div>
                        </div>
                        <div class="lbl">{{ $label }}</div>
                    </a>
                </div>
            @endforeach
        </div>

        {{-- ===== RUNNING TODAY ===== --}}
        <div class="cardx mb-4">
            <div class="head"><i class="bi bi-broadcast text-danger"></i> Classes running today
                <span class="ms-auto sub">{{ now()->format('l, d M Y') }}</span></div>
            <div class="body">
                @if(count($running))
                    <div class="row g-3">
                        @foreach($running as $r)
                            @php $lv = $r['live']; @endphp
                            <div class="col-12 col-md-6 col-xl-4">
                                <div class="run {{ $lv['state'] === 'live' ? 'live' : '' }}" data-start="{{ $lv['win_start_ts'] }}" data-end="{{ $lv['win_end_ts'] }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <span class="chip" data-chip>…</span>
                                        <a href="#" class="small fw-bold text-decoration-none" onclick="openBooking({{ $r['id'] }});return false;">#{{ $r['id'] }} <i class="bi bi-box-arrow-up-right"></i></a>
                                    </div>
                                    <div class="who mb-1"><span class="av stu">{{ $initials($r['student']['name']) }}</span>
                                        <div class="ellip"><div class="fw-bold ellip">{{ $r['student']['name'] }}</div><div class="sub ellip">Student</div></div></div>
                                    <div class="who mb-2"><span class="av tut">{{ $initials($r['tutor']['name']) }}</span>
                                        <div class="ellip"><div class="fw-bold ellip">{{ $r['tutor']['name'] }}</div><div class="sub ellip">{{ $r['tutor']['subject'] }} · Tutor</div></div></div>
                                    <div class="fw-semibold ellip mb-1" title="{{ $r['topic'] }}"><i class="bi bi-book text-muted"></i> {{ $r['topic'] }}</div>
                                    <div class="small mb-2"><b>{{ $lv['weekday'] }}</b>, {{ $lv['today_date'] }} ·
                                        <i class="bi bi-clock"></i> {{ $lv['today_from'] }} – {{ $lv['today_to'] }}</div>
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span><b>Day {{ $lv['day_number'] }}</b> of {{ $lv['total_days'] }}</span>
                                        <span class="text-muted">{{ $lv['days_left'] }} day{{ $lv['days_left'] == 1 ? '' : 's' }} left after today</span>
                                    </div>
                                    <div class="progress-slim"><div style="width: {{ $lv['percent'] }}%"></div></div>
                                    @if($lv['video_live'])<div class="small text-success fw-bold mt-2"><i class="bi bi-camera-video-fill"></i> Tutor has started the video session</div>@endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="empty"><i class="bi bi-moon-stars"></i><div class="mt-2 fw-semibold">No class is scheduled for today.</div>
                        <div class="sub">Active bookings whose class days include today will show up here with a live timer.</div></div>
                @endif
            </div>
        </div>

        {{-- ===== PERIOD STATS ===== --}}
        <div class="cardx mb-4">
            <div class="head"><i class="bi bi-table text-danger"></i> Bookings by period
                <form method="GET" class="ms-auto d-flex gap-2 align-items-center" action="{{ route('admin.bookings') }}">
                    @foreach(['q','from','to'] as $keep)@if(request($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif @endforeach
                    <input type="hidden" name="range" value="{{ $range }}">
                    <label class="sub mb-0 d-none d-sm-block">Count by</label>
                    <select name="basis" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                        <option value="created" {{ $basis === 'created' ? 'selected' : '' }}>Booking created date</option>
                        <option value="start" {{ $basis === 'start' ? 'selected' : '' }}>Class start date</option>
                    </select>
                </form>
            </div>
            <div class="body">
                <div class="table-responsive">
                    <table class="table ptable align-middle mb-0">
                        <thead><tr>
                            <th>Period</th><th class="text-center">Total</th>
                            @foreach($labels as $key => $label)<th class="text-center"><span class="bdg s-{{ $key }}" style="padding:.15rem .55rem;">{{ $label }}</span></th>@endforeach
                            <th class="text-end">Paid value</th>
                        </tr></thead>
                        <tbody>
                        @foreach(['today' => $t, 'week' => $w, 'month' => $m, 'year' => $y, 'all' => $all] as $pk => $p)
                            <tr class="{{ $pk === 'month' ? 'hl' : '' }}">
                                <td class="fw-bold">{{ $p['label'] }}</td>
                                <td class="num">{{ $p['total'] }}</td>
                                @foreach($labels as $key => $label)<td class="num {{ $p[$key] ? '' : 'zero' }}">{{ $p[$key] }}</td>@endforeach
                                <td class="text-end fw-bold">${{ number_format($p['value'], 2) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="explain mt-3">
                    <b>How to read:</b> each row counts the bookings whose
                    <b>{{ $basis === 'start' ? 'class start date' : 'creation date' }}</b> falls in that period, split by their current status.
                    <b>Week</b> = Monday to Sunday. "Paid value" is the total of bookings that are already paid.
                    @if($insights['change'] !== null)
                        This month has <b>{{ $insights['this_month'] }}</b> new booking{{ $insights['this_month'] == 1 ? '' : 's' }} vs <b>{{ $insights['last_month'] }}</b> last month
                        ({{ $insights['change'] >= 0 ? '▲' : '▼' }} {{ abs($insights['change']) }}%).
                    @endif
                </div>
            </div>
        </div>

        {{-- ===== GRAPHS ===== --}}
        <div class="row g-4 mb-4">
            <div class="col-12 col-xl-4">
                <div class="cardx h-100">
                    <div class="head"><i class="bi bi-pie-chart-fill text-danger"></i> Status mix (all time)</div>
                    <div class="body">
                        <div class="chart-box"><canvas id="chDonut"></canvas></div>
                        <div class="explain">
                            <b>What it shows:</b> how all {{ $totalRows }} bookings are split across statuses. A big <b>Completed</b> slice = healthy platform;
                            big <b>Cancelled/Rejected</b> slices mean students or tutors are dropping out.
                            @if($insights['completion_rate'] !== null)
                                Completion rate: <b>{{ $insights['completion_rate'] }}%</b>, cancel/reject rate: <b>{{ $insights['cancel_rate'] }}%</b> (of finished bookings).
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-xl-8">
                <div class="cardx h-100">
                    <div class="head"><i class="bi bi-bar-chart-fill text-danger"></i> Booking trend
                        <div class="ms-auto btn-group range-pills" role="group">
                            @foreach([7 => '7D', 30 => '30D', 90 => '90D', 365 => '12M'] as $d => $lbl)
                                <a class="btn btn-sm btn-outline-secondary {{ $range === $d ? 'active' : '' }}" href="{{ route('admin.bookings', array_merge($baseQuery, ['status' => $tab !== 'all' ? $tab : null, 'range' => $d])) }}#trend">{{ $lbl }}</a>
                            @endforeach
                        </div>
                    </div>
                    <div class="body" id="trend">
                        <div class="chart-box"><canvas id="chTrend"></canvas></div>
                        <div class="explain">
                            <b>What it shows:</b> number of bookings per {{ $range === 365 ? 'month' : 'day' }} (by <b>{{ $basis === 'start' ? 'class start date' : 'booking created date' }}</b>),
                            stacked by status. Tall bars = busy days. Look at the colour inside a bar: green = completed, blue = active, amber = still waiting for the tutor,
                            red = cancelled.
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-7">
                <div class="cardx h-100">
                    <div class="head"><i class="bi bi-bar-chart-steps text-danger"></i> Today vs Week vs Month vs Year</div>
                    <div class="body">
                        <div class="chart-box"><canvas id="chCompare"></canvas></div>
                        <div class="explain">
                            <b>What it shows:</b> for each period, how many bookings are in each status. Compare the groups to see how a short period (today) stacks up against a long one (year).
                            This month: <b>{{ $m['total'] }}</b> total · <b>{{ $m['completed'] }}</b> completed · <b>{{ $m['active'] }}</b> active ·
                            <b>{{ $m['requested'] }}</b> requested · <b>{{ $m['cancelled'] }}</b> cancelled.
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-5">
                <div class="cardx h-100">
                    <div class="head"><i class="bi bi-mortarboard-fill text-danger"></i> Most booked subjects</div>
                    <div class="body">
                        <div class="chart-box"><canvas id="chSubjects"></canvas></div>
                        <div class="explain">
                            <b>What it shows:</b> the subjects (tutor categories) students book most. Use it to decide which kind of tutors to approve and promote.
                            Average booking value: <b>${{ number_format($insights['avg_value'], 2) }}</b>.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== TOP TUTORS ===== --}}
        @if(count($insights['top_tutors']))
        <div class="cardx mb-4">
            <div class="head"><i class="bi bi-trophy-fill text-warning"></i> Most booked tutors</div>
            <div class="body">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr class="sub"><th>Tutor</th><th>Subject</th><th class="text-center">Bookings</th><th class="text-center">Active</th><th class="text-center">Completed</th><th class="text-end">Earned (paid)</th></tr></thead>
                        <tbody>
                        @foreach($insights['top_tutors'] as $tt)
                            <tr>
                                <td><div class="d-flex align-items-center gap-2"><span class="av tut">{{ $initials($tt['name']) }}</span><b>{{ $tt['name'] }}</b></div></td>
                                <td>{{ $tt['subject'] }}</td>
                                <td class="text-center fw-bold">{{ $tt['total'] }}</td>
                                <td class="text-center">{{ $tt['active'] }}</td>
                                <td class="text-center">{{ $tt['completed'] }}</td>
                                <td class="text-end fw-bold">${{ number_format($tt['earned'], 2) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        {{-- ===== ALL BOOKINGS ===== --}}
        <div class="cardx mb-4" id="list">
            <div class="head"><i class="bi bi-list-ul text-danger"></i> All bookings
                <span class="ms-auto sub">{{ $rows->total() }} result{{ $rows->total() == 1 ? '' : 's' }}</span></div>
            <div class="body">
                <div class="tabs mb-3">
                    <a href="{{ route('admin.bookings', array_merge($baseQuery, ['status' => 'all'])) }}#list" class="{{ $tab === 'all' ? 'on' : '' }}">All <span class="n">{{ $tabCounts['all'] }}</span></a>
                    @foreach($labels as $key => $label)
                        <a href="{{ route('admin.bookings', array_merge($baseQuery, ['status' => $key])) }}#list" class="s-{{ $key }} {{ $tab === $key ? 'on' : '' }}">{{ $label }} <span class="n">{{ $tabCounts[$key] }}</span></a>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('admin.bookings') }}#list" class="row g-2 mb-3">
                    <input type="hidden" name="status" value="{{ $tab }}">
                    <input type="hidden" name="basis" value="{{ $basis }}">
                    <input type="hidden" name="range" value="{{ $range }}">
                    <div class="col-12 col-md-4"><input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search student, tutor, topic, booking #"></div>
                    <div class="col-6 col-md-2"><input type="date" name="from" value="{{ $from }}" class="form-control" title="Created from"></div>
                    <div class="col-6 col-md-2"><input type="date" name="to" value="{{ $to }}" class="form-control" title="Created to"></div>
                    <div class="col-6 col-md-2">
                        <select name="payment" class="form-select">
                            <option value="all">Any payment</option>
                            @foreach(['paid' => 'Paid', 'pending' => 'Payment pending', 'unpaid' => 'Unpaid', 'expired' => 'Expired'] as $pv => $pl)
                                <option value="{{ $pv }}" {{ $payment === $pv ? 'selected' : '' }}>{{ $pl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2 d-flex gap-2">
                        <button class="btn-brand flex-grow-1"><i class="bi bi-funnel"></i> Filter</button>
                        <a href="{{ route('admin.bookings') }}#list" class="btn btn-light border rounded-pill" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </form>

                @if($rows->count())
                    {{-- Desktop table --}}
                    <div class="table-responsive d-none d-lg-block">
                        <table class="table btable align-middle mb-0">
                            <thead><tr>
                                <th>#</th><th>Student</th><th>Tutor</th><th>Topic &amp; dates</th><th>Class progress</th><th>Amount</th><th>Status</th><th></th>
                            </tr></thead>
                            <tbody>
                            @foreach($rows as $r)
                                @php $lv = $r['live']; @endphp
                                <tr>
                                    <td class="fw-bold">#{{ $r['id'] }}<div class="sub">{{ $r['created_at'] }}</div></td>
                                    <td><div class="d-flex align-items-center gap-2"><span class="av stu">{{ $initials($r['student']['name']) }}</span>
                                        <div class="ellip" style="max-width:170px;"><div class="fw-semibold ellip">{{ $r['student']['name'] }}</div><div class="sub ellip">{{ $r['student']['email'] }}</div></div></div></td>
                                    <td><div class="d-flex align-items-center gap-2"><span class="av tut">{{ $initials($r['tutor']['name']) }}</span>
                                        <div class="ellip" style="max-width:170px;"><div class="fw-semibold ellip">{{ $r['tutor']['name'] }}</div><div class="sub ellip">{{ $r['tutor']['subject'] }}</div></div></div></td>
                                    <td style="min-width:190px;"><div class="fw-semibold ellip" style="max-width:200px;" title="{{ $r['topic'] }}">{{ $r['topic'] }}</div>
                                        <div class="sub">{{ $r['start_date'] }} → {{ $r['end_date'] }} · {{ $r['total_days'] }} day{{ $r['total_days'] == 1 ? '' : 's' }}</div></td>
                                    <td style="min-width:190px;">
                                        <div class="small"><i class="bi bi-clock"></i> {{ $r['class_from'] }} – {{ $r['class_until'] }}</div>
                                        @if($lv)
                                            @if($lv['phase'] === 'running')
                                                <div class="small"><b>Day {{ $lv['day_number'] }}</b>/{{ $lv['total_days'] }}@if($lv['weekday']) · {{ $lv['weekday'] }}@endif</div>
                                                <div class="progress-slim mt-1"><div style="width: {{ $lv['percent'] }}%"></div></div>
                                            @else
                                                <div class="small text-primary fw-semibold">Starts in {{ $lv['starts_in'] }} day{{ $lv['starts_in'] == 1 ? '' : 's' }}</div>
                                            @endif
                                        @endif
                                    </td>
                                    <td><div class="fw-bold">${{ number_format($r['amount'], 2) }}</div><span class="pay pay-{{ $r['payment_status'] }}">{{ ucfirst($r['payment_status']) }}</span></td>
                                    <td><span class="bdg s-{{ $r['status'] }}">{{ $r['status_label'] }}</span></td>
                                    <td class="text-end"><button class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="openBooking({{ $r['id'] }})"><i class="bi bi-eye"></i> View</button></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile / tablet cards --}}
                    <div class="d-lg-none">
                        @foreach($rows as $r)
                            @php $lv = $r['live']; @endphp
                            <div class="bcard s-{{ $r['status'] }}">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <b>#{{ $r['id'] }}</b><span class="bdg s-{{ $r['status'] }}">{{ $r['status_label'] }}</span>
                                </div>
                                <div class="fw-semibold mb-2">{{ $r['topic'] }}</div>
                                <div class="kv mb-2">
                                    <div><div class="k">Student</div>{{ $r['student']['name'] }}</div>
                                    <div><div class="k">Tutor</div>{{ $r['tutor']['name'] }}</div>
                                    <div><div class="k">Dates</div>{{ $r['start_date'] }} → {{ $r['end_date'] }}</div>
                                    <div><div class="k">Class time</div>{{ $r['class_from'] }} – {{ $r['class_until'] }}</div>
                                    <div><div class="k">Amount</div>${{ number_format($r['amount'], 2) }} <span class="pay pay-{{ $r['payment_status'] }}">{{ ucfirst($r['payment_status']) }}</span></div>
                                    <div><div class="k">Days</div>{{ $r['total_days'] }}</div>
                                </div>
                                @if($lv && $lv['phase'] === 'running')
                                    <div class="small mb-1"><b>Day {{ $lv['day_number'] }}</b> of {{ $lv['total_days'] }}@if($lv['weekday']) · {{ $lv['weekday'] }}@endif</div>
                                    <div class="progress-slim mb-2"><div style="width: {{ $lv['percent'] }}%"></div></div>
                                @endif
                                <button class="btn btn-sm btn-outline-danger rounded-pill w-100" onclick="openBooking({{ $r['id'] }})"><i class="bi bi-eye"></i> View full details</button>
                            </div>
                        @endforeach
                    </div>

                    <div class="d-flex justify-content-center mt-3">{{ $rows->links('pagination::bootstrap-5') }}</div>
                @else
                    <div class="empty"><i class="bi bi-inbox"></i><div class="mt-2 fw-semibold">No bookings found.</div><div class="sub">Try another tab or clear the filters.</div></div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- ================= DETAIL MODAL ================= --}}
<div class="modal fade" id="bModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-hero d-flex justify-content-between align-items-start gap-3">
                <div><div class="small" style="opacity:.8;">Booking</div><h4 class="mb-1 fw-bold" id="mTitle">Loading…</h4><div id="mBadge"></div></div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body bg-white" id="mBody"><div class="empty"><div class="spinner-border text-danger"></div></div></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
        document.getElementById('overlay').classList.toggle('active');
    }

    // ---------- server clock + live chips ----------
    var OFFSET = {{ (int) $serverNow }} - Math.floor(Date.now() / 1000);
    function pad(n) { return n < 10 ? '0' + n : '' + n; }
    function hms(s) { s = Math.max(0, s); return pad(Math.floor(s / 3600)) + ':' + pad(Math.floor(s % 3600 / 60)) + ':' + pad(s % 60); }
    function tick() {
        var now = Math.floor(Date.now() / 1000) + OFFSET, d = new Date(now * 1000);
        document.getElementById('clock').textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
        document.querySelectorAll('.run').forEach(function (el) {
            var s = +el.dataset.start, e = +el.dataset.end, chip = el.querySelector('[data-chip]');
            if (now < s)       { chip.className = 'chip up';   chip.innerHTML = '<i class="bi bi-hourglass-split"></i> Starts in ' + hms(s - now); el.classList.remove('live'); }
            else if (now <= e) { chip.className = 'chip live'; chip.innerHTML = '<span class="pulse"></span> LIVE · ends in ' + hms(e - now); el.classList.add('live'); }
            else               { chip.className = 'chip done'; chip.innerHTML = '<i class="bi bi-check2"></i> Finished for today'; el.classList.remove('live'); }
        });
    }
    tick(); setInterval(tick, 1000);

    // ---------- charts ----------
    var C = @json($charts);
    var COLORS = { requested: '#f59e0b', awaiting_payment: '#8b5cf6', active: '#3b82f6', completed: '#10b981', cancelled: '#ef4444', rejected: '#94a3b8' };
    Chart.defaults.font.family = 'Inter, sans-serif';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;

    new Chart(document.getElementById('chDonut'), {
        type: 'doughnut',
        data: { labels: C.statuses, datasets: [{ data: C.doughnut, backgroundColor: C.keys.map(function (k) { return COLORS[k]; }), borderWidth: 3, borderColor: '#fff' }] },
        options: { maintainAspectRatio: false, cutout: '64%', plugins: { legend: { position: 'bottom' } } }
    });

    function stacked(canvas, labels, series, stack) {
        return new Chart(document.getElementById(canvas), {
            type: 'bar',
            data: { labels: labels, datasets: C.keys.map(function (k, i) { return { label: C.statuses[i], data: series[k], backgroundColor: COLORS[k], borderRadius: 4, stack: stack ? 's' : undefined }; }) },
            options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                scales: { x: { stacked: !!stack, grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true } }, y: { stacked: !!stack, beginAtZero: true, ticks: { precision: 0 } } },
                plugins: { legend: { position: 'bottom' } } }
        });
    }
    stacked('chTrend', C.trend.labels, C.trend.series, true);
    stacked('chCompare', C.compare.labels, C.compare.series, false);

    new Chart(document.getElementById('chSubjects'), {
        type: 'bar',
        data: { labels: C.subjects.labels, datasets: [{ label: 'Bookings', data: C.subjects.data, backgroundColor: '#ef4444', borderRadius: 8 }] },
        options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } } }
    });

    // ---------- booking detail modal ----------
    var SHOW_URL = "{{ url('/admin/bookings') }}";
    var STATUS_COLORS = COLORS;
    function esc(v) { return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
    function money(v) { return v === null || v === undefined ? '-' : '$' + Number(v).toFixed(2); }
    function kv(k, v) { return '<div class="row-kv"><span class="k">' + k + '</span><span class="v">' + (v === null || v === '' || v === undefined ? '<span class="text-muted">-</span>' : v) + '</span></div>'; }

    function openBooking(id) {
        var modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('bModal'));
        document.getElementById('mTitle').textContent = 'Booking #' + id;
        document.getElementById('mBadge').innerHTML = '';
        document.getElementById('mBody').innerHTML = '<div class="empty"><div class="spinner-border text-danger"></div></div>';
        modal.show();
        fetch(SHOW_URL + '/' + id, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || 'Error'); return j; }); })
            .then(renderBooking)
            .catch(function (e) { document.getElementById('mBody').innerHTML = '<div class="alert alert-danger rounded-4">' + esc(e.message) + '</div>'; });
    }

    function renderBooking(b) {
        document.getElementById('mTitle').textContent = 'Booking #' + b.id + ' · ' + b.topic;
        document.getElementById('mBadge').innerHTML = '<span class="bdg" style="--kc:' + STATUS_COLORS[b.status] + ';background:#fff;">' + esc(b.status_label) + '</span>' +
            ' <span class="pay pay-' + b.payment_status + ' ms-1">Payment: ' + esc(b.payment_status) + '</span>' + (b.auto_completed ? ' <span class="small ms-2" style="opacity:.85;">(auto-completed: last class time has passed)</span>' : '');

        var h = '', lv = b.live;

        // ---- live class box ----
        if (lv) {
            h += '<div class="sec mb-3" style="background:#eff6ff;border-color:#bfdbfe;"><h6><i class="bi bi-broadcast text-primary"></i> Class running status</h6>';
            if (lv.phase === 'running') {
                h += '<div class="row g-3 align-items-center"><div class="col-12 col-md-4"><div class="fs-2 fw-bold">Day ' + lv.day_number + ' <span class="fs-6 text-muted">of ' + lv.total_days + '</span></div>' +
                     '<div class="progress-slim mt-1"><div style="width:' + lv.percent + '%"></div></div><div class="sub mt-1">' + lv.days_left + ' day(s) left after today</div></div>';
                h += '<div class="col-12 col-md-4"><div class="sub">Today</div><div class="fw-bold">' + esc(lv.weekday || '-') + (lv.today_date ? ', ' + esc(lv.today_date) : '') + '</div>' +
                     (lv.today_class ? '<div><i class="bi bi-clock"></i> ' + esc(lv.today_from) + ' – ' + esc(lv.today_to) + '</div>' : '<div class="text-muted">No class today</div>') + '</div>';
                var st = { live: ['live', 'LIVE now'], upcoming_today: ['up', 'Later today'], done_today: ['done', 'Finished for today'], none: ['done', '-'] }[lv.state] || ['done', '-'];
                h += '<div class="col-12 col-md-4"><span class="chip ' + st[0] + '">' + st[1] + '</span>' + (lv.video_live ? '<div class="small text-success fw-bold mt-2"><i class="bi bi-camera-video-fill"></i> Video session started</div>' : '') + '</div></div>';
            } else {
                h += '<div class="fw-semibold">Class has not started yet — starts in ' + lv.starts_in + ' day(s).</div>';
            }
            if (lv.next_class) {
                h += '<div class="mt-2 small"><b>Next class:</b> ' + (lv.next_class.is_today ? 'Today' : lv.next_class.is_tomorrow ? 'Tomorrow' : esc(lv.next_class.weekday)) + ', ' + esc(lv.next_class.date) +
                     ' · ' + esc(lv.next_class.from) + ' – ' + esc(lv.next_class.to) + ' (Day ' + lv.next_class.day_no + ')</div>';
            }
            h += '</div>';
        }

        h += '<div class="row g-3">';

        // ---- student ----
        h += '<div class="col-12 col-md-6"><div class="sec"><h6><i class="bi bi-person-fill text-primary"></i> Student</h6>' +
            kv('Name', esc(b.student.name)) + kv('Email', esc(b.student.email)) + kv('Academic level', esc(b.student.level)) +
            kv('Learning goal', esc(b.student.goal)) + kv('Preferred language', esc(b.student.language)) + kv('Joined', esc(b.student.joined)) + '</div></div>';

        // ---- tutor ----
        h += '<div class="col-12 col-md-6"><div class="sec"><h6><i class="bi bi-person-badge-fill text-danger"></i> Tutor</h6>' +
            kv('Name', esc(b.tutor.name)) + kv('Email', esc(b.tutor.email)) + kv('Profile', esc(b.tutor.profile_name)) + kv('Subject', esc(b.tutor.subject)) +
            kv('Specialization', esc(b.tutor.specialization)) + kv('Qualification', esc(b.tutor.qualification)) +
            kv('Experience', b.tutor.experience !== null ? esc(b.tutor.experience) + ' yr' : null) + kv('Hourly rate', money(b.tutor.rate)) + '</div></div>';

        // ---- booking info ----
        h += '<div class="col-12 col-md-6"><div class="sec"><h6><i class="bi bi-journal-text text-success"></i> Booking information</h6>' +
            kv('Topic', esc(b.topic)) + kv('Student message', esc(b.message)) + kv('Dates', esc(b.start_date) + ' → ' + esc(b.end_date)) +
            kv('Duration', esc(b.duration_display) + ' (' + b.total_days + ' day' + (b.total_days == 1 ? '' : 's') + ')') +
            kv('Daily class time', esc(b.class_from) + ' – ' + esc(b.class_until) + (b.overnight ? ' (overnight)' : '') + (b.class_time_set ? '' : ' <span class="text-muted">(tutor has not set a time: all day)</span>')) +
            '</div></div>';

        // ---- payment ----
        h += '<div class="col-12 col-md-6"><div class="sec"><h6><i class="bi bi-wallet2 text-warning"></i> Payment</h6>' +
            kv('Amount', '<b>' + money(b.amount) + '</b>') + kv('Payment status', '<span class="pay pay-' + b.payment_status + '">' + esc(b.payment_status) + '</span>') +
            kv('Commission', b.commission !== null ? money(b.commission) + (b.commission_pct !== null ? ' (' + b.commission_pct + '%)' : '') : null) +
            kv('Tutor payout', money(b.tutor_amount)) + kv('Pay before', esc(b.payment_due_at)) + kv('Paid at', esc(b.paid_at));
        if (b.payments && b.payments.length) {
            h += '<div class="sub mt-2 mb-1 fw-bold">Payment attempts</div>';
            b.payments.forEach(function (p) {
                h += '<div class="row-kv"><span class="k">' + esc(p.created) + '</span><span class="v">' + esc(p.currency) + ' ' + esc(p.amount) + ' · ' + esc(p.status) + (p.reason ? ' <span class="text-muted">(' + esc(p.reason) + ')</span>' : '') + '</span></div>';
            });
        }
        h += '</div></div>';

        // ---- timeline ----
        var tl = [['Requested by student', b.created_at, 'ok'], ['Accepted by tutor', b.approved_at, 'ok'], ['Rejected by tutor', b.rejected_at, 'bad'],
                  ['Paid', b.paid_at, 'ok'], ['Video session started', b.session_started_at, 'now'], ['Video session ended', b.session_ended_at, 'ok'],
                  ['Cancelled' + (b.cancelled_by ? ' by ' + b.cancelled_by : ''), b.cancelled_at, 'bad'], ['Completed', b.completed_at, 'ok']];
        h += '<div class="col-12"><div class="sec"><h6><i class="bi bi-clock-history text-secondary"></i> Timeline</h6><div class="tl">';
        tl.forEach(function (t) { if (t[1]) h += '<div class="it ' + t[2] + '"><b>' + esc(t[0]) + '</b> <span class="text-muted">· ' + esc(t[1]) + '</span></div>'; });
        h += '</div>' + (b.cancel_reason ? '<div class="alert alert-danger rounded-3 py-2 mb-0 mt-2 small"><b>Reason:</b> ' + esc(b.cancel_reason) + '</div>' : '') + '</div></div>';

        // ---- day by day schedule ----
        if (b.schedule && b.schedule.length) {
            h += '<div class="col-12"><div class="sec"><h6><i class="bi bi-calendar3 text-primary"></i> Day-by-day class schedule</h6><div class="sch">';
            b.schedule.forEach(function (d) {
                var tag = { done: '✔ Done', live: '● LIVE now', today: 'Today', upcoming: 'Upcoming' }[d.state];
                h += '<div class="' + d.state + '"><b>Day ' + d.day + ' · ' + esc(d.weekday) + '</b>' + esc(d.date) + '<br>' + esc(d.from) + ' – ' + esc(d.to) + '<br><span class="text-muted">' + tag + '</span></div>';
            });
            h += '</div></div></div>';
        }

        h += '</div>';
        document.getElementById('mBody').innerHTML = h;
    }

    // URL mein #list hone par wahin scroll
    if (location.hash === '#list' || location.hash === '#trend') { setTimeout(function () { var el = document.querySelector(location.hash); if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 150); }
</script>
</body>
</html>