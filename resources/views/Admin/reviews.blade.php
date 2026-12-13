<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews | MentorAI Admin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        :root {
            --ink: #0f172a; --muted: #64748b; --line: #e8ecf4; --card: #ffffff;
            --brand: #ef4444; --brand2: #dc2626;
            --c-positive: #10b981; --c-neutral: #f59e0b; --c-negative: #ef4444;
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
        .cardx .head { padding: 1rem 1.25rem .25rem; font-weight: 700; display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; }
        .cardx .body { padding: .5rem 1.25rem 1.25rem; }
        .sub { color: var(--muted); font-size: .8rem; }
        .explain { background: #fff7f7; border: 1px dashed #fecaca; border-radius: 14px; padding: .7rem .9rem; font-size: .83rem; color: #475569; margin-top: .75rem; }
        .explain b { color: #b91c1c; }
        .chart-box { position: relative; height: 290px; }
        @media (max-width: 576px) { .chart-box { height: 250px; } .hero { padding: 1.2rem !important; } .kpi .num { font-size: 1.5rem !important; } }

        /* ---------- hero ---------- */
        .hero { border-radius: 26px; padding: 1.6rem 1.8rem; color: #fff; position: relative; overflow: hidden;
            background: radial-gradient(900px 300px at 95% -30%, rgba(248,113,113,.45), transparent 60%), linear-gradient(135deg, #0c1427 0%, #7f1d1d 50%, #ef4444 100%);
            box-shadow: 0 20px 45px rgba(239,68,68,.25); }
        .hero h2 { font-weight: 800; letter-spacing: -.3px; }
        .hero .pill { background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.2); border-radius: 999px; padding: .35rem .9rem; font-size: .85rem; display: inline-flex; align-items: center; gap: .4rem; }
        .stars { color: #fbbf24; letter-spacing: 1px; white-space: nowrap; }
        .stars .off { color: #d8dee9; }

        /* ---------- KPI ---------- */
        .kpi { display: block; text-decoration: none; color: inherit; padding: 1rem 1.1rem; border-radius: 18px; background: #fff; border: 1px solid var(--line); box-shadow: 0 6px 18px rgba(15,23,42,.04); transition: .2s; height: 100%; position: relative; overflow: hidden; }
        a.kpi:hover { transform: translateY(-3px); box-shadow: 0 14px 28px rgba(15,23,42,.1); color: inherit; }
        .kpi::after { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; background: var(--kc); }
        .kpi .ic { width: 40px; height: 40px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; background: color-mix(in srgb, var(--kc) 14%, white); color: var(--kc); }
        .kpi .num { font-size: 1.8rem; font-weight: 800; line-height: 1; }
        .kpi .lbl { color: var(--muted); font-size: .8rem; font-weight: 600; }
        .k-total { --kc: #6366f1; } .k-avg { --kc: #f59e0b; }
        .k-positive, .s-positive { --kc: var(--c-positive); } .k-neutral, .s-neutral { --kc: var(--c-neutral); } .k-negative, .s-negative { --kc: var(--c-negative); }

        /* ---------- period / tutor tables ---------- */
        .ptable th { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); font-weight: 700; white-space: nowrap; border-bottom: 1px solid var(--line); }
        .ptable td { vertical-align: middle; white-space: nowrap; }
        .ptable td.num { font-weight: 700; text-align: center; }
        .ptable td.zero { color: #cbd5e1; font-weight: 500; }
        .ptable tr.hl { background: #fff7f7; }
        .splitbar { display: flex; height: 9px; border-radius: 999px; overflow: hidden; background: #eef2f7; min-width: 120px; }
        .splitbar i { display: block; height: 100%; }
        .bdg { display: inline-flex; align-items: center; gap: .35rem; padding: .28rem .7rem; border-radius: 999px; font-size: .74rem; font-weight: 700; color: var(--kc); background: color-mix(in srgb, var(--kc) 13%, white); white-space: nowrap; }
        .bdg::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: var(--kc); }
        .warn { background: #fee2e2; color: #b91c1c; font-size: .7rem; font-weight: 700; padding: .12rem .5rem; border-radius: 8px; }

        /* ---------- filters ---------- */
        .form-control, .form-select { border-radius: 12px; border-color: var(--line); }
        .form-control:focus, .form-select:focus { border-color: #fca5a5; box-shadow: 0 0 0 .2rem rgba(239,68,68,.12); }
        .btn-brand { background: linear-gradient(135deg, var(--brand), var(--brand2)); color: #fff; border: 0; border-radius: 999px; font-weight: 600; padding: 8px 20px; }
        .btn-brand:hover { color: #fff; opacity: .92; }
        .range-pills .btn { border-radius: 999px; font-size: .78rem; font-weight: 600; }
        .range-pills .btn.active { background: linear-gradient(135deg, var(--brand), var(--brand2)); color: #fff; border-color: transparent; }
        .jump { display: flex; gap: .5rem; flex-wrap: wrap; }
        .jump a { text-decoration: none; font-weight: 700; font-size: .82rem; padding: .4rem .9rem; border-radius: 999px; color: var(--kc); background: color-mix(in srgb, var(--kc) 12%, white); }
        .jump a:hover { background: var(--kc); color: #fff; }

        /* ---------- sections ---------- */
        .sec-head { border-radius: 20px; padding: 1rem 1.3rem; color: #fff; display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem; }
        .sec-head.positive { background: linear-gradient(135deg, #059669, #10b981); }
        .sec-head.neutral  { background: linear-gradient(135deg, #d97706, #f59e0b); }
        .sec-head.negative { background: linear-gradient(135deg, #b91c1c, #ef4444); }
        .sec-head .big { width: 48px; height: 48px; border-radius: 16px; background: rgba(255,255,255,.2); display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        .sec-head .chipw { background: rgba(255,255,255,.2); border-radius: 999px; padding: .25rem .75rem; font-size: .8rem; font-weight: 600; }

        .rv { border: 1px solid var(--line); border-radius: 20px; padding: 1.1rem 1.2rem; background: #fff; height: 100%; border-top: 5px solid var(--kc); display: flex; flex-direction: column; gap: .7rem; transition: .2s; }
        .rv:hover { box-shadow: 0 12px 26px rgba(15,23,42,.08); transform: translateY(-2px); }
        .rv .quote { background: #f8fafc; border-radius: 14px; padding: .75rem .9rem; font-size: .9rem; color: #334155; position: relative; word-break: break-word; }
        .rv .quote.none { color: #94a3b8; font-style: italic; }
        .rv .foot { margin-top: auto; border-top: 1px dashed #e5e9f2; padding-top: .6rem; font-size: .78rem; color: var(--muted); display: flex; flex-wrap: wrap; gap: .3rem 1rem; }
        .who { display: flex; align-items: center; gap: .55rem; min-width: 0; }
        .av { width: 36px; height: 36px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; color: #fff; flex: 0 0 36px; font-size: .82rem; }
        .av.stu { background: linear-gradient(135deg, #6366f1, #8b5cf6); } .av.tut { background: linear-gradient(135deg, #ef4444, #f97316); }
        .ellip { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; min-width: 0; }
        .arrow { color: #cbd5e1; font-size: 1.1rem; }
        .rv .pair { display: grid; grid-template-columns: 1fr auto 1fr; gap: .5rem; align-items: center; }
        @media (max-width: 420px) { .rv .pair { grid-template-columns: 1fr; } .rv .pair .arrow { display: none; } }
        .empty { text-align: center; padding: 2rem 1rem; color: var(--muted); border: 2px dashed var(--line); border-radius: 18px; }
        .empty i { font-size: 2.2rem; color: #cbd5e1; }
        .tag { font-size: .68rem; font-weight: 700; padding: .1rem .45rem; border-radius: 6px; background: #eef2ff; color: #4338ca; }
    </style>
</head>
<body>

@php
    $initials = fn ($n) => strtoupper(mb_substr(trim((string) $n) ?: '?', 0, 1));
    $starsHtml = function (int $n) {
        $h = '';
        for ($i = 1; $i <= 5; $i++) {
            $h .= $i <= $n ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star-fill off"></i>';
        }
        return $h;
    };
    $sIcon = ['positive' => 'bi-emoji-smile-fill', 'neutral' => 'bi-emoji-neutral-fill', 'negative' => 'bi-emoji-frown-fill'];
    $sRule = ['positive' => '4 – 5 stars', 'neutral' => '3 stars', 'negative' => '1 – 2 stars'];
    $m = $periods['month'];
    $baseQuery = ['q' => $q ?: null, 'from' => $from, 'to' => $to, 'tutor' => $tutorFilter !== 'all' ? $tutorFilter : null,
                  'rating' => $ratingFilter !== 'all' ? $ratingFilter : null, 'sort' => $sort !== 'newest' ? $sort : null];
    $filtersOn = ($q !== '' || $from || $to || $tutorFilter !== 'all' || $ratingFilter !== 'all');
@endphp

<div class="overlay" id="overlay" onclick="toggleSidebar()"></div>
<div class="wrap">

    {{-- ================= SIDEBAR ================= --}}
    @include('partials.sidebar-admin')

    {{-- ================= MAIN ================= --}}
    <div class="main">
        <div class="mobile-bar">
            <button class="btn btn-light border-0 shadow-sm" onclick="toggleSidebar()"><i class="bi bi-list fs-4"></i></button>
            <span class="fw-bold">Reviews</span>
        </div>

        {{-- ===== HERO ===== --}}
        <div class="hero mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h2 class="mb-1"><i class="bi bi-star-half me-2"></i>Reviews &amp; Ratings</h2>
                    <div style="opacity:.85;">See which student reviewed which tutor — split into positive, neutral and negative.</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="pill"><i class="bi bi-chat-square-text"></i> {{ $summary['total'] }} reviews</span>
                    <span class="pill"><i class="bi bi-star-fill" style="color:#fbbf24;"></i> {{ number_format($summary['avg'], 2) }} average</span>
                    @if($insights['recent_negative'])
                        <span class="pill" style="background:rgba(255,255,255,.28);"><i class="bi bi-exclamation-triangle-fill"></i> {{ $insights['recent_negative'] }} negative in last 7 days</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- ===== KPI cards ===== --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-xl">
                <div class="kpi k-total">
                    <div class="d-flex justify-content-between align-items-center mb-2"><div class="ic"><i class="bi bi-chat-square-text-fill"></i></div><div class="num">{{ $summary['total'] }}</div></div>
                    <div class="lbl">Total reviews</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <div class="kpi k-avg">
                    <div class="d-flex justify-content-between align-items-center mb-2"><div class="ic"><i class="bi bi-star-fill"></i></div><div class="num">{{ number_format($summary['avg'], 1) }}</div></div>
                    <div class="lbl">Average rating <span class="stars" style="font-size:.7rem;">{!! $starsHtml((int) round($summary['avg'])) !!}</span></div>
                </div>
            </div>
            @foreach($labels as $key => $label)
                <div class="col-6 col-md-4 col-xl">
                    <a href="#{{ $key }}" class="kpi k-{{ $key }}">
                        <div class="d-flex justify-content-between align-items-center mb-2"><div class="ic"><i class="bi {{ $sIcon[$key] }}"></i></div><div class="num">{{ $summary[$key]['count'] }}</div></div>
                        <div class="lbl">{{ $label }} · {{ $summary[$key]['percent'] }}%</div>
                    </a>
                </div>
            @endforeach
        </div>

        {{-- ===== PERIOD TABLE ===== --}}
        <div class="cardx mb-4">
            <div class="head"><i class="bi bi-table text-danger"></i> Reviews by period</div>
            <div class="body">
                <div class="table-responsive">
                    <table class="table ptable align-middle mb-0">
                        <thead><tr>
                            <th>Period</th><th class="text-center">Total</th>
                            @foreach($labels as $key => $label)<th class="text-center"><span class="bdg s-{{ $key }}" style="padding:.15rem .55rem;">{{ $label }}</span></th>@endforeach
                            <th class="text-center">Average ★</th>
                        </tr></thead>
                        <tbody>
                        @foreach($periods as $pk => $p)
                            <tr class="{{ $pk === 'month' ? 'hl' : '' }}">
                                <td class="fw-bold">{{ $p['label'] }}</td>
                                <td class="num">{{ $p['total'] }}</td>
                                @foreach($labels as $key => $label)<td class="num {{ $p[$key] ? '' : 'zero' }}">{{ $p[$key] }}</td>@endforeach
                                <td class="num">{!! $p['avg'] !== null ? number_format($p['avg'], 2) . ' <i class="bi bi-star-fill" style="color:#fbbf24;font-size:.8rem;"></i>' : '<span class="text-muted">-</span>' !!}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="explain">
                    <b>How to read:</b> each row counts the reviews written in that period (week = Monday to Sunday).
                    <b>Positive</b> = 4–5 stars, <b>Neutral</b> = 3 stars, <b>Negative</b> = 1–2 stars.
                    @if($insights['change'] !== null)
                        This month <b>{{ $insights['this_month'] }}</b> review{{ $insights['this_month'] == 1 ? '' : 's' }} came in vs <b>{{ $insights['last_month'] }}</b> last month
                        ({{ $insights['change'] >= 0 ? '▲' : '▼' }} {{ abs($insights['change']) }}%).
                    @endif
                    @if($insights['avg_this'] !== null && $insights['avg_last'] !== null)
                        Average rating this month: <b>{{ $insights['avg_this'] }}</b> (last month {{ $insights['avg_last'] }}).
                    @endif
                </div>
            </div>
        </div>

        {{-- ===== GRAPHS ===== --}}
        <div class="row g-4 mb-4">
            <div class="col-12 col-lg-5">
                <div class="cardx h-100">
                    <div class="head"><i class="bi bi-pie-chart-fill text-danger"></i> Positive vs Neutral vs Negative</div>
                    <div class="body">
                        <div class="chart-box"><canvas id="chDonut"></canvas></div>
                        <div class="explain">
                            <b>What it shows:</b> the overall mood of all {{ $summary['total'] }} reviews.
                            <b>{{ $summary['positive']['percent'] }}%</b> are positive, <b>{{ $summary['neutral']['percent'] }}%</b> neutral and
                            <b>{{ $summary['negative']['percent'] }}%</b> negative. A large green slice means students are happy; a growing red slice needs attention.
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-7">
                <div class="cardx h-100">
                    <div class="head"><i class="bi bi-bar-chart-fill text-danger"></i> Star rating breakdown</div>
                    <div class="body">
                        <div class="chart-box"><canvas id="chDist"></canvas></div>
                        <div class="explain">
                            <b>What it shows:</b> how many reviews gave exactly 1, 2, 3, 4 or 5 stars. Bars on the right (4–5★) are the happy students,
                            the middle bar is neutral and bars on the left (1–2★) are unhappy ones.
                            Average rating is <b>{{ number_format($summary['avg'], 2) }} / 5</b>
                            (positive reviews average {{ $summary['positive']['avg'] ?: '-' }}★, negative {{ $summary['negative']['avg'] ?: '-' }}★).
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="cardx">
                    <div class="head"><i class="bi bi-graph-up-arrow text-danger"></i> Reviews over time
                        <div class="ms-auto btn-group range-pills" role="group">
                            @foreach([7 => '7D', 30 => '30D', 90 => '90D', 365 => '12M'] as $d => $lbl)
                                <a class="btn btn-sm btn-outline-secondary {{ $range === $d ? 'active' : '' }}" href="{{ route('admin.reviews', array_merge($baseQuery, ['range' => $d])) }}#trend">{{ $lbl }}</a>
                            @endforeach
                        </div>
                    </div>
                    <div class="body" id="trend">
                        <div class="chart-box" style="height:320px;"><canvas id="chTrend"></canvas></div>
                        <div class="explain">
                            <b>What it shows:</b> bars = number of reviews per {{ $range === 365 ? 'month' : 'day' }}, stacked green (positive) / amber (neutral) / red (negative).
                            The purple line (right axis) is the <b>average star rating</b> of that {{ $range === 365 ? 'month' : 'day' }} — if the line dips while red grows, quality is dropping.
                            Gaps in the line mean no review was written that {{ $range === 365 ? 'month' : 'day' }}.
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="cardx h-100">
                    <div class="head"><i class="bi bi-people-fill text-danger"></i> Reviews per tutor (top 8)</div>
                    <div class="body">
                        <div class="chart-box"><canvas id="chTutors"></canvas></div>
                        <div class="explain">
                            <b>What it shows:</b> the 8 tutors with the most reviews, with each bar split into positive / neutral / negative.
                            A mostly green bar = a tutor students love; a bar with lots of red = a tutor to look into.
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="cardx h-100">
                    <div class="head"><i class="bi bi-trophy-fill text-warning"></i> Tutor ratings</div>
                    <div class="body">
                        @if(count($insights['tutor_table']))
                            <div class="table-responsive">
                                <table class="table ptable align-middle mb-0">
                                    <thead><tr><th>Tutor</th><th class="text-center">Reviews</th><th class="text-center">Avg ★</th><th>Split</th></tr></thead>
                                    <tbody>
                                    @foreach($insights['tutor_table'] as $tt)
                                        @php $tot = max(1, $tt['total']); @endphp
                                        <tr>
                                            <td><div class="who"><span class="av tut">{{ $initials($tt['name']) }}</span>
                                                <div class="ellip" style="max-width:150px;"><div class="fw-semibold ellip">{{ $tt['name'] }}</div><div class="sub ellip">{{ $tt['subject'] }}</div></div></div></td>
                                            <td class="num">{{ $tt['total'] }}</td>
                                            <td class="num">{{ number_format($tt['avg'], 1) }} @if($tt['avg'] < 3)<span class="warn">low</span>@endif</td>
                                            <td><div class="splitbar" title="{{ $tt['positive'] }} positive · {{ $tt['neutral'] }} neutral · {{ $tt['negative'] }} negative">
                                                <i style="width:{{ $tt['positive'] / $tot * 100 }}%;background:var(--c-positive)"></i><i style="width:{{ $tt['neutral'] / $tot * 100 }}%;background:var(--c-neutral)"></i><i style="width:{{ $tt['negative'] / $tot * 100 }}%;background:var(--c-negative)"></i></div></td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="explain">
                                <b>What it shows:</b> average star rating per tutor and the green/amber/red split of their reviews.
                                @if($insights['best_tutor'])Best rated: <b>{{ $insights['best_tutor']['name'] }}</b> ({{ number_format($insights['best_tutor']['avg'], 1) }}★, {{ $insights['best_tutor']['total'] }} review{{ $insights['best_tutor']['total'] == 1 ? '' : 's' }}).@endif
                                @if(count($insights['attention']))
                                    Needs attention (average below 3★): <b>{{ collect($insights['attention'])->pluck('name')->implode(', ') }}</b>.
                                @else
                                    No tutor has an average below 3★.
                                @endif
                            </div>
                        @else
                            <div class="empty"><i class="bi bi-inbox"></i><div class="mt-2">No reviews yet.</div></div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== FILTERS (teeno sections par lagte hain) ===== --}}
        <div class="cardx mb-4" id="filters">
            <div class="head"><i class="bi bi-funnel-fill text-danger"></i> Find reviews
                <span class="ms-auto sub">{{ $shown }} of {{ $totalRows }} review{{ $totalRows == 1 ? '' : 's' }} {{ $filtersOn ? '(filtered)' : '' }} · filters apply to the 3 lists below</span></div>
            <div class="body">
                <form method="GET" action="{{ route('admin.reviews') }}#positive" class="row g-2">
                    <input type="hidden" name="range" value="{{ $range }}">
                    <div class="col-12 col-md-4"><input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Search student, tutor, subject or review text"></div>
                    <div class="col-12 col-md-3">
                        <select name="tutor" class="form-select">
                            <option value="all">All tutors</option>
                            @foreach($tutorOptions as $tid => $tname)<option value="{{ $tid }}" {{ (string) $tutorFilter === (string) $tid ? 'selected' : '' }}>{{ $tname }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="rating" class="form-select">
                            <option value="all">Any stars</option>
                            @foreach([5, 4, 3, 2, 1] as $st)<option value="{{ $st }}" {{ (string) $ratingFilter === (string) $st ? 'selected' : '' }}>{{ $st }} star{{ $st == 1 ? '' : 's' }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="sort" class="form-select">
                            @foreach(['newest' => 'Newest first', 'oldest' => 'Oldest first', 'high' => 'Highest rating', 'low' => 'Lowest rating'] as $sv => $sl)
                                <option value="{{ $sv }}" {{ $sort === $sv ? 'selected' : '' }}>{{ $sl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3"><input type="date" name="from" value="{{ $from }}" class="form-control" title="From date"></div>
                    <div class="col-6 col-md-3"><input type="date" name="to" value="{{ $to }}" class="form-control" title="To date"></div>
                    <div class="col-12 col-md-6 d-flex gap-2">
                        <button class="btn-brand flex-grow-1"><i class="bi bi-search"></i> Apply</button>
                        <a href="{{ route('admin.reviews') }}" class="btn btn-light border rounded-pill" title="Reset"><i class="bi bi-arrow-counterclockwise"></i> Reset</a>
                    </div>
                </form>
                <div class="jump mt-3">
                    @foreach($labels as $key => $label)
                        <a href="#{{ $key }}" class="s-{{ $key }}"><i class="bi {{ $sIcon[$key] }}"></i> {{ $label }} ({{ $sections[$key]->total() }})</a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- ===== TEEN ALAG SECTIONS ===== --}}
        @foreach($labels as $key => $label)
            @php $pg = $sections[$key]; @endphp
            <div class="mb-5 s-{{ $key }}" id="{{ $key }}">
                <div class="sec-head {{ $key }}">
                    <div class="big"><i class="bi {{ $sIcon[$key] }}"></i></div>
                    <div>
                        <h4 class="mb-0 fw-bold">{{ $label }} reviews</h4>
                        <div style="opacity:.9;font-size:.85rem;">{{ $sRule[$key] }} · students who were {{ $key === 'positive' ? 'happy' : ($key === 'neutral' ? 'okay with the lesson' : 'not satisfied') }}</div>
                    </div>
                    <div class="ms-auto d-flex flex-wrap gap-2">
                        <span class="chipw"><i class="bi bi-chat-square-text"></i> {{ $pg->total() }} shown</span>
                        <span class="chipw">{{ $summary[$key]['count'] }} total · {{ $summary[$key]['percent'] }}%</span>
                        @if($summary[$key]['avg'])<span class="chipw"><i class="bi bi-star-fill"></i> avg {{ $summary[$key]['avg'] }}</span>@endif
                    </div>
                </div>

                @if($pg->count())
                    <div class="row g-3">
                        @foreach($pg as $r)
                            <div class="col-12 col-xl-6">
                                <div class="rv s-{{ $key }}">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="stars fs-6">{!! $starsHtml($r['rating']) !!}</span>
                                            <b>{{ $r['rating'] }}.0</b>
                                            <span class="bdg">{{ $label }}</span>
                                        </div>
                                        <div class="sub text-end" title="{{ $r['created_at'] }}">{{ $r['created_at'] }} · {{ $r['ago'] }}@if($r['edited']) <span class="tag">edited</span>@endif</div>
                                    </div>

                                    <div class="pair">
                                        <div class="who"><span class="av stu">{{ $initials($r['student']['name']) }}</span>
                                            <div class="ellip"><div class="fw-bold ellip">{{ $r['student']['name'] }}</div><div class="sub ellip">Student · {{ $r['student']['email'] }}</div></div></div>
                                        <i class="bi bi-arrow-right arrow"></i>
                                        <div class="who"><span class="av tut">{{ $initials($r['tutor']['name']) }}</span>
                                            <div class="ellip"><div class="fw-bold ellip">{{ $r['tutor']['name'] }}</div><div class="sub ellip">Tutor · {{ $r['tutor']['subject'] }}</div></div></div>
                                    </div>

                                    @if($r['has_text'])
                                        <div class="quote"><i class="bi bi-quote" style="color:var(--kc);font-size:1.2rem;"></i> {{ $r['text'] }}</div>
                                    @else
                                        <div class="quote none">No written comment — star rating only.</div>
                                    @endif

                                    <div class="foot">
                                        <span><i class="bi bi-hash"></i>Review {{ $r['id'] }}</span>
                                        @if($r['booking']['id'])
                                            <span><i class="bi bi-calendar-check"></i> Booking #{{ $r['booking']['id'] }} · {{ $r['booking']['topic'] }}</span>
                                            @if($r['booking']['start'])<span><i class="bi bi-calendar3"></i> {{ $r['booking']['start'] }} → {{ $r['booking']['end'] }}</span>@endif
                                            @if($r['booking']['amount'] !== null)<span><i class="bi bi-cash"></i> ${{ number_format($r['booking']['amount'], 2) }}</span>@endif
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-center mt-3">{{ $pg->links('pagination::bootstrap-5') }}</div>
                @else
                    <div class="empty"><i class="bi {{ $sIcon[$key] }}"></i>
                        <div class="mt-2 fw-semibold">No {{ strtolower($label) }} reviews {{ $filtersOn ? 'match these filters' : 'yet' }}.</div></div>
                @endif
            </div>
        @endforeach
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
        document.getElementById('overlay').classList.toggle('active');
    }

    var C = @json($charts);
    var POS = '#10b981', NEU = '#f59e0b', NEG = '#ef4444', LINE = '#6366f1';
    Chart.defaults.font.family = 'Inter, sans-serif';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;

    // 1) sentiment doughnut
    new Chart(document.getElementById('chDonut'), {
        type: 'doughnut',
        data: { labels: ['Positive (4-5★)', 'Neutral (3★)', 'Negative (1-2★)'], datasets: [{ data: C.doughnut, backgroundColor: [POS, NEU, NEG], borderWidth: 3, borderColor: '#fff' }] },
        options: { maintainAspectRatio: false, cutout: '64%', plugins: { legend: { position: 'bottom' } } }
    });

    // 2) 1..5 star distribution
    new Chart(document.getElementById('chDist'), {
        type: 'bar',
        data: { labels: ['1 ★', '2 ★', '3 ★', '4 ★', '5 ★'], datasets: [{ label: 'Reviews', data: C.dist, backgroundColor: [NEG, NEG, NEU, POS, POS], borderRadius: 10 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } }
    });

    // 3) trend: stacked bars + average line
    new Chart(document.getElementById('chTrend'), {
        data: {
            labels: C.trend.labels,
            datasets: [
                { type: 'line', label: 'Average rating', data: C.trend.avg, borderColor: LINE, backgroundColor: LINE, yAxisID: 'y2', tension: .3, spanGaps: true, pointRadius: 3, borderWidth: 2.5, order: 0 },
                { type: 'bar', label: 'Positive', data: C.trend.positive, backgroundColor: POS, stack: 's', borderRadius: 3, order: 1 },
                { type: 'bar', label: 'Neutral', data: C.trend.neutral, backgroundColor: NEU, stack: 's', borderRadius: 3, order: 1 },
                { type: 'bar', label: 'Negative', data: C.trend.negative, backgroundColor: NEG, stack: 's', borderRadius: 3, order: 1 }
            ]
        },
        options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            scales: {
                x: { stacked: true, grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true } },
                y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Reviews' } },
                y2: { position: 'right', min: 0, max: 5, grid: { drawOnChartArea: false }, title: { display: true, text: 'Avg ★' } }
            },
            plugins: { legend: { position: 'bottom' } } }
    });

    // 4) tutor-wise stacked horizontal bars
    new Chart(document.getElementById('chTutors'), {
        type: 'bar',
        data: { labels: C.tutors.labels, datasets: [
            { label: 'Positive', data: C.tutors.positive, backgroundColor: POS },
            { label: 'Neutral',  data: C.tutors.neutral,  backgroundColor: NEU },
            { label: 'Negative', data: C.tutors.negative, backgroundColor: NEG }
        ] },
        options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } },
            scales: { x: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }, y: { stacked: true, grid: { display: false } } } }
    });

    // #positive / #trend jaisa link ho to wahin scroll
    if (location.hash) { setTimeout(function () { var el = document.querySelector(location.hash); if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 200); }
</script>
</body>
</html>