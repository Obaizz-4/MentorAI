<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Field Recommendation | MentorAI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%); }

        .dashboard-wrapper { display: flex; min-height: 100vh; }

        .sidebar {
            width: 280px; background: linear-gradient(180deg, #0f172a 0%, #0c1427 100%);
            border-right: 1px solid rgba(255,255,255,0.08);
            position: fixed; top: 0; left: 0; height: 100vh; overflow-y: auto; z-index: 1000;
        }
        .sidebar .nav-link {
            color: #cbd5e1; padding: 12px 16px; border-radius: 12px; margin-bottom: 4px; font-weight: 500;
        }
        .sidebar .nav-link i { color: #94a3b8; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { background: rgba(124,58,237,0.18); color: #fff; }
        .sidebar .nav-link.active i, .sidebar .nav-link:hover i { color: #a78bfa; }

        .main-content { margin-left: 280px; padding: 32px; width: calc(100% - 280px); }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); transition: .3s; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 18px; }
            .mobile-top-bar { display: block !important; margin-bottom: 12px; }
        }

        .p-card, .hero-card, .field-card {
            background: #fff; border-radius: 20px; box-shadow: 0 4px 18px rgba(15,23,42,.06);
        }
        .p-card { padding: 22px; margin-bottom: 20px; }

        .hero-card { padding: 28px; margin-bottom: 26px; border: 2px solid #7c3aed; position: relative; overflow: hidden; }
        .hero-card::before {
            content: ''; position: absolute; top: -60px; right: -60px; width: 220px; height: 220px;
            background: radial-gradient(circle, rgba(124,58,237,.14), transparent 70%);
        }
        .hero-icon {
            width: 64px; height: 64px; border-radius: 18px; background: linear-gradient(135deg, #6366f1, #7c3aed);
            color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 1.9rem; flex-shrink: 0;
        }
        .explain-box {
            background: #f5f3ff; border-left: 4px solid #7c3aed; border-radius: 12px; padding: 16px 18px;
            color: #334155; line-height: 1.65;
        }
        .ai-badge { background: #ede9fe; color: #5b21b6; border-radius: 999px; padding: 3px 10px; font-size: .7rem; font-weight: 700; }
        .watch-box { background: #fff7ed; border-left: 4px solid #f59e0b; border-radius: 12px; padding: 12px 16px; color: #7c2d12; font-size: .9rem; }

        .field-card { padding: 18px 20px; margin-bottom: 14px; border: 1px solid #eef0f4; transition: .2s; }
        .field-card:hover { box-shadow: 0 10px 28px rgba(79,70,229,.10); }
        .field-card.is-top { border: 2px solid #7c3aed; }

        .rank-badge {
            width: 34px; height: 34px; border-radius: 50%; background: #ede9fe; color: #6d28d9;
            display: inline-flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0;
        }
        .field-icon { color: #7c3aed; font-size: 1.4rem; }

        .match-ring {
            --p: 0; --c: #10b981;
            width: 104px; height: 104px; border-radius: 50%;
            background: conic-gradient(var(--c) calc(var(--p) * 1%), #e5e7eb 0);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .match-ring .inner {
            width: 84px; height: 84px; border-radius: 50%; background: #fff;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
        }
        .match-ring .pct { font-size: 1.5rem; font-weight: 800; line-height: 1; }
        .match-ring .lbl { font-size: .62rem; color: #64748b; text-transform: uppercase; letter-spacing: .05em; }

        .progress { height: 10px; border-radius: 999px; background: #e5e7eb; }
        .progress.thin { height: 7px; }
        .progress-bar.main { background: linear-gradient(90deg, #6366f1, #7c3aed); }
        .progress-bar.feat { background: #94a3b8; }
        .mini-label { font-size: .78rem; color: #64748b; display: flex; justify-content: space-between; }

        .reason-chip {
            display: inline-flex; align-items: center; gap: 6px; background: #f1f5f9; color: #334155;
            border-radius: 999px; padding: 5px 12px; font-size: .8rem; margin: 3px 4px 3px 0;
        }
        .reason-chip i { color: #7c3aed; }
        .job-chip { background: #ecfdf5; color: #047857; border-radius: 999px; padding: 4px 12px; font-size: .8rem; font-weight: 600; margin: 3px 4px 3px 0; display: inline-block; }

        .btn-book-rec {
            background: linear-gradient(135deg, #6366f1, #7c3aed); color: #fff; border: 0;
            border-radius: 999px; padding: 8px 22px; font-weight: 600;
        }
        .btn-book-rec:hover { color: #fff; opacity: .92; }
        .badge-soft { background: #ede9fe; color: #5b21b6; border-radius: 999px; padding: 4px 12px; font-size: .75rem; font-weight: 600; }

        .tutor-mini { background: #fafafe; border: 1px solid #e9e7fb; border-radius: 16px; padding: 16px; }
        .tutor-mini-avatar { width: 52px; height: 52px; border-radius: 50%; object-fit: cover; }
        .tutor-pct { border: 2px solid; border-radius: 999px; padding: 3px 10px; font-weight: 800; font-size: .85rem; }

        /* form chips */
        .btn-check:checked + .btn-outline-primary { background: #7c3aed; border-color: #7c3aed; color: #fff; }
        .btn-outline-primary { color: #6d28d9; border-color: #c4b5fd; }
        .btn-outline-primary:hover { background: #ede9fe; color: #5b21b6; border-color: #a78bfa; }
        .style-card {
            display: block; border: 2px solid #e5e7eb; border-radius: 14px; padding: 12px 14px; cursor: pointer; transition: .15s; height: 100%;
        }
        .style-card i { font-size: 1.4rem; color: #7c3aed; }
        .btn-check:checked + .style-card { border-color: #7c3aed; background: #f5f3ff; }
        .section-title { font-weight: 700; font-size: .95rem; margin-bottom: 2px; }
        .step-no { background: #7c3aed; color: #fff; width: 24px; height: 24px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: .75rem; margin-right: 6px; }

        .signal-pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; padding: 4px 12px; font-size: .78rem; font-weight: 600; margin: 3px 4px 3px 0; }
        .signal-pill.on { background: #ecfdf5; color: #047857; }
        .signal-pill.off { background: #f1f5f9; color: #94a3b8; }
    </style>
</head>
<body>
@php
    $signalLabels = [
        'academic'  => 'Marks',
        'quiz'      => 'Quiz results',
        'interests' => 'Interests',
        'career'    => 'Career goal',
        'style'     => 'Learning style',
    ];
    $confLabel   = ['none' => 'No data', 'low' => 'Low', 'medium' => 'Medium', 'high' => 'High'][$meta['confidence']] ?? '-';
    $confColor   = ['none' => '#94a3b8', 'low' => '#ef4444', 'medium' => '#f59e0b', 'high' => '#10b981'][$meta['confidence']] ?? '#94a3b8';
@endphp

<div class="dashboard-wrapper">

    {{-- ===== SIDEBAR ===== --}}
    @include('partials.sidebar-student')

    {{-- ===== MAIN ===== --}}
    <div class="main-content">
        <div class="mobile-top-bar" style="display:none;">
            <button class="btn btn-light" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="bi bi-list fs-3"></i></button>
        </div>

        <div class="mb-4">
            <h2 class="fw-bold mb-1"><i class="bi bi-compass" style="color:#7c3aed;"></i> AI Field Recommendation</h2>
            <p class="text-secondary mb-0">Using the information in your profile, AI will rank the best fields of study for you and suggest tutors for them.</p>
        </div>

        @if(session('success'))
            <div class="alert alert-success rounded-4">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger rounded-4">
                <ul class="mb-0 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        {{-- ===================== YOUR PROFILE DATA (profile se aata hai) ===================== --}}
        <div class="p-card">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <div>
                    <div class="fw-bold"><i class="bi bi-person-lines-fill text-primary"></i> Information taken from your profile</div>
                    <div class="small text-secondary">To change anything, update it in <strong>My Profile</strong> - this page updates automatically.</div>
                </div>
                <a href="{{ route('student.profile') }}" class="btn btn-outline-primary btn-sm rounded-pill"><i class="bi bi-pencil"></i> Edit in My Profile</a>
            </div>

            @php
                $scoresCur   = $profile->academic_scores ?? [];
                $interestsC  = $profile->interests ?? [];
                $goalsC      = $profile->career_goals ?? [];
                $styleC      = $profile->learning_style;
            @endphp

            <div class="row g-3 small">
                <div class="col-md-6">
                    <div class="fw-semibold text-secondary mb-1">Marks</div>
                    @forelse($scoresCur as $sub => $v)
                        <span class="reason-chip"><i class="bi bi-mortarboard"></i> {{ $sub }}: <strong>{{ round($v) }}%</strong></span>
                    @empty
                        <span class="text-secondary">not added</span>
                    @endforelse
                </div>
                <div class="col-md-6">
                    <div class="fw-semibold text-secondary mb-1">Quiz results (automatic)</div>
                    @forelse($meta['quiz_summary'] as $qf => $qi)
                        <span class="reason-chip"><i class="bi bi-pencil-square"></i> {{ $qf }}: <strong>{{ round($qi['avg']) }}%</strong> ({{ $qi['count'] }})</span>
                    @empty
                        <span class="text-secondary">no quiz yet - <a href="{{ route('student.quiz') }}">take a quiz</a></span>
                    @endforelse
                </div>
                <div class="col-md-6">
                    <div class="fw-semibold text-secondary mb-1">Interests</div>
                    @forelse($interestsC as $i)
                        <span class="reason-chip"><i class="bi bi-heart"></i> {{ $i }}</span>
                    @empty
                        <span class="text-secondary">not added</span>
                    @endforelse
                </div>
                <div class="col-md-3">
                    <div class="fw-semibold text-secondary mb-1">Learning style</div>
                    @if($styleC && isset($cfg['learning_styles'][$styleC]))
                        <span class="reason-chip"><i class="bi {{ $cfg['learning_styles'][$styleC]['icon'] }}"></i> {{ $cfg['learning_styles'][$styleC]['label'] }}</span>
                    @else
                        <span class="text-secondary">not added</span>
                    @endif
                </div>
                <div class="col-md-3">
                    <div class="fw-semibold text-secondary mb-1">Career goals</div>
                    @forelse($goalsC as $g)
                        <span class="reason-chip"><i class="bi bi-briefcase"></i> {{ $cfg['career_goals'][$g] ?? $g }}</span>
                    @empty
                        <span class="text-secondary">not added</span>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- ===================== RESULTS ===================== --}}
        @if($top === null)
            <div class="text-center py-5 bg-white rounded-4">
                <i class="bi bi-compass display-1 mb-3" style="color:#c4b5fd;"></i>
                <h4 class="text-secondary">Your recommendation will appear here</h4>
                <p class="text-secondary mb-3">Add your marks, interests, learning style and career goals (even a few) in your profile.</p>
                <a href="{{ route('student.profile') }}" class="btn btn-book-rec"><i class="bi bi-person-circle"></i> Complete my profile</a>
            </div>
        @else
            @php
                $pct     = $top['match_pct'];
                $ringCol = $pct >= 75 ? '#10b981' : ($pct >= 50 ? '#f59e0b' : '#ef4444');
            @endphp

            {{-- signals used --}}
            <div class="p-card py-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <span class="small fw-semibold text-secondary me-1">Data used:</span>
                        @foreach($signalLabels as $k => $label)
                            @if($meta['signals'][$k])
                                <span class="signal-pill on"><i class="bi bi-check-circle-fill"></i> {{ $label }}</span>
                            @else
                                <span class="signal-pill off"><i class="bi bi-dash-circle"></i> {{ $label }}</span>
                            @endif
                        @endforeach
                    </div>
                    <div class="small">Confidence: <strong style="color: {{ $confColor }};">{{ $confLabel }}</strong></div>
                </div>
                @if(in_array($meta['confidence'], ['low']))
                    <div class="small text-secondary mt-2"><i class="bi bi-info-circle"></i> Only {{ $meta['signals_count'] }} of 5 information types were provided, so this result may not be very accurate. Add more details in <a href="{{ route('student.profile') }}">My Profile</a> for a better recommendation.</div>
                @endif
            </div>

            {{-- ===== TOP RECOMMENDATION ===== --}}
            <div class="hero-card">
                <div class="row g-4 align-items-center">
                    <div class="col-md">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="hero-icon"><i class="bi {{ $top['icon'] }}"></i></span>
                            <div>
                                <span class="badge-soft"><i class="bi bi-trophy-fill"></i> Best field for you</span>
                                <h3 class="fw-bold mb-0 mt-1">{{ $top['field'] }}</h3>
                                <div class="small text-secondary">{{ $top['summary'] }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-auto d-flex justify-content-center">
                        <div class="match-ring" style="--p: {{ $pct }}; --c: {{ $ringCol }};">
                            <div class="inner">
                                <span class="pct" style="color: {{ $ringCol }};">{{ round($pct) }}%</span>
                                <span class="lbl">match</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="fw-semibold mt-2 mb-2">
                    <i class="bi bi-chat-quote text-primary"></i> Why this field?
                    <span class="ai-badge ms-2" id="aiBadge" style="display:none;"><i class="bi bi-stars"></i> AI explanation</span>
                    <span class="small text-secondary ms-2" id="aiLoading"><span class="spinner-border spinner-border-sm"></span> polishing with AI...</span>
                </div>
                <div class="explain-box mb-3" id="aiExplain">{{ $top['explanation'] }}</div>

                <div class="mb-2">
                    @foreach($top['reasons'] as $reason)
                        <span class="reason-chip"><i class="bi {{ $reason['icon'] }}"></i> {{ $reason['text'] }}</span>
                    @endforeach
                </div>

                @foreach($top['watch'] as $w)
                    <div class="watch-box mt-2"><i class="bi bi-exclamation-triangle"></i> {{ $w }}</div>
                @endforeach

                <div class="mt-3">
                    <span class="small fw-semibold text-secondary me-1">Careers:</span>
                    @foreach($top['jobs'] as $job)
                        <span class="job-chip">{{ $job }}</span>
                    @endforeach
                </div>

                <hr class="my-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-person-video3" style="color:#7c3aed;"></i> Best tutors for {{ $top['field'] }}</h5>
                @include('Student.partials.field-tutors', ['tutors' => $top['tutors'], 'field' => $top['field']])
            </div>

            {{-- ===== RANKED LIST ===== --}}
            <h5 class="fw-bold mb-3"><i class="bi bi-list-ol" style="color:#7c3aed;"></i> All fields, ranked for you</h5>

            @foreach($fields as $r)
                @php
                    $p   = $r['match_pct'];
                    $col = $p >= 75 ? '#10b981' : ($p >= 50 ? '#f59e0b' : '#ef4444');
                    $id  = 'fld' . $r['rank'];
                @endphp
                <div class="field-card {{ $r['rank'] === 1 ? 'is-top' : '' }}">
                    <div class="d-flex align-items-center gap-3">
                        <span class="rank-badge">#{{ $r['rank'] }}</span>
                        <i class="bi {{ $r['icon'] }} field-icon"></i>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center flex-wrap">
                                <span class="fw-bold">{{ $r['field'] }}
                                    @if($r['rank'] === 1)<span class="badge-soft ms-1">Top pick</span>@endif
                                </span>
                                <span class="fw-bold" style="color: {{ $col }};">{{ round($p) }}% match</span>
                            </div>
                            <div class="progress mt-1"><div class="progress-bar main" style="width: {{ $p }}%"></div></div>
                        </div>
                    </div>

                    <a class="small text-decoration-none d-inline-block mt-3" data-bs-toggle="collapse" href="#{{ $id }}">
                        <i class="bi bi-chevron-down"></i> Why this score &amp; tutors
                    </a>

                    <div class="collapse mt-3" id="{{ $id }}">
                        <div class="explain-box mb-3">{{ $r['explanation'] }}</div>

                        <div class="row g-2 mb-3">
                            @foreach($signalLabels as $k => $label)
                                @php $val = $r['features'][$k] ?? null; @endphp
                                <div class="col-md-6">
                                    <div class="mini-label"><span>{{ $label }}</span><strong>{{ $val === null ? 'not provided' : round($val * 100) . '%' }}</strong></div>
                                    <div class="progress thin"><div class="progress-bar feat" style="width: {{ ($val ?? 0) * 100 }}%"></div></div>
                                </div>
                            @endforeach
                        </div>

                        @foreach($r['watch'] as $w)
                            <div class="watch-box mb-3"><i class="bi bi-exclamation-triangle"></i> {{ $w }}</div>
                        @endforeach

                        @if($r['rank'] > 1)
                            <div class="mb-3">
                                <span class="small fw-semibold text-secondary me-1">Careers:</span>
                                @foreach($r['jobs'] as $job)
                                    <span class="job-chip">{{ $job }}</span>
                                @endforeach
                            </div>
                        @endif

                        <div class="fw-semibold mb-2"><i class="bi bi-person-video3" style="color:#7c3aed;"></i> Tutors for {{ $r['field'] }}</div>
                        @if($r['rank'] <= $cfg['tutor_fields_count'])
                            @include('Student.partials.field-tutors', ['tutors' => $r['tutors'], 'field' => $r['field']])
                        @else
                            <a href="{{ route('student.recommendations', ['subject' => $r['field']]) }}" class="btn btn-outline-primary btn-sm rounded-pill">
                                <i class="bi bi-search"></i> Find {{ $r['field'] }} tutors
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach

            {{-- how it works --}}
            <div class="p-card mt-4">
                <div class="fw-semibold mb-2"><i class="bi bi-calculator text-primary"></i> How is the match calculated?</div>
                <div class="small text-secondary">
                    Each field gets a score from your marks (<strong>{{ round($meta['weights']['academic'] * 100) }}%</strong>),
                    quiz results (<strong>{{ round($meta['weights']['quiz'] * 100) }}%</strong>),
                    interests (<strong>{{ round($meta['weights']['interests'] * 100) }}%</strong>),
                    career goal (<strong>{{ round($meta['weights']['career'] * 100) }}%</strong>) and
                    learning style (<strong>{{ round($meta['weights']['style'] * 100) }}%</strong>).
                    Information you did not provide is simply left out, and the rest is re-balanced. Tutors are then picked with MentorAI's hybrid tutor recommendation model.
                </div>
            </div>
        @endif
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    @if($top !== null)
    // Top field ki explanation ko AI se natural banao (fail ho to rule-based text rehta hai)
    (function () {
        var box = document.getElementById('aiExplain');
        var badge = document.getElementById('aiBadge');
        var loading = document.getElementById('aiLoading');
        var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        fetch(@json(route('student.field.recommendation.explain')), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (d && d.success && d.text) {
                box.textContent = d.text;
                badge.style.display = 'inline-block';
            }
        })
        .catch(function () { /* ignore */ })
        .finally(function () { loading.style.display = 'none'; });
    })();
    @endif
</script>
</body>
</html>