<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>AI Recommendations | MentorAI</title>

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

        .filter-card, .info-banner, .rec-card {
            background: #fff; border-radius: 20px; box-shadow: 0 4px 18px rgba(15,23,42,.06);
        }
        .filter-card { padding: 22px; margin-bottom: 20px; }
        .info-banner { padding: 16px 20px; margin-bottom: 22px; border-left: 5px solid #7c3aed; }

        .rec-card { padding: 22px; margin-bottom: 18px; border: 1px solid #eef0f4; transition: .2s; }
        .rec-card:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(79,70,229,.12); }
        .rec-card.top-pick { border: 2px solid #7c3aed; }

        .rank-badge {
            width: 34px; height: 34px; border-radius: 50%; background: #ede9fe; color: #6d28d9;
            display: inline-flex; align-items: center; justify-content: center; font-weight: 700;
        }
        .tutor-avatar { width: 72px; height: 72px; border-radius: 50%; object-fit: cover; }

        /* Match % ring */
        .match-ring {
            --p: 0; --c: #10b981;
            width: 92px; height: 92px; border-radius: 50%;
            background: conic-gradient(var(--c) calc(var(--p) * 1%), #e5e7eb 0);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .match-ring .inner {
            width: 74px; height: 74px; border-radius: 50%; background: #fff;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
        }
        .match-ring .pct { font-size: 1.35rem; font-weight: 800; line-height: 1; }
        .match-ring .lbl { font-size: .62rem; color: #64748b; text-transform: uppercase; letter-spacing: .05em; }

        .reason-chip {
            display: inline-flex; align-items: center; gap: 6px; background: #f1f5f9; color: #334155;
            border-radius: 999px; padding: 5px 12px; font-size: .8rem; margin: 3px 4px 3px 0;
        }
        .reason-chip i { color: #7c3aed; }

        .mini-label { font-size: .78rem; color: #64748b; display: flex; justify-content: space-between; }
        .progress { height: 8px; border-radius: 999px; background: #e5e7eb; }
        .progress-bar.content { background: #6366f1; }
        .progress-bar.collab  { background: #f59e0b; }
        .progress-bar.feat    { background: #94a3b8; }

        .formula-box {
            background: #0f172a; color: #e2e8f0; border-radius: 14px; padding: 14px 16px;
            font-family: ui-monospace, Menlo, Consolas, monospace; font-size: .85rem;
        }
        .formula-box b { color: #a78bfa; }
        .btn-book-rec {
            background: linear-gradient(135deg, #6366f1, #7c3aed); color: #fff; border: 0;
            border-radius: 999px; padding: 8px 22px; font-weight: 600;
        }
        .btn-book-rec:hover { color: #fff; opacity: .92; }
        .badge-soft { background: #ede9fe; color: #5b21b6; border-radius: 999px; padding: 4px 12px; font-size: .75rem; font-weight: 600; }
        .badge-booked { background: #fee2e2; color: #b91c1c; }
    </style>
</head>
<body>
<div class="dashboard-wrapper">

    {{-- ===== SIDEBAR ===== --}}
    @include('partials.sidebar-student')

    {{-- ===== MAIN ===== --}}
    <div class="main-content">
        <div class="mobile-top-bar" style="display:none;">
            <button class="btn btn-light" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="bi bi-list fs-3"></i></button>
        </div>

        <div class="mb-4">
            <h2 class="fw-bold mb-1"><i class="bi bi-stars" style="color:#7c3aed;"></i> AI Tutor Recommendations</h2>
            <p class="text-secondary mb-0">Hybrid ML ranking: <strong>{{ round($meta['weights']['content'] * 100) }}%</strong> content-based + <strong>{{ round($meta['weights']['collaborative'] * 100) }}%</strong> collaborative filtering</p>
        </div>

        {{-- ===== FILTER FORM ===== --}}
        <form method="GET" action="{{ route('student.recommendations') }}" class="filter-card">
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Subject</label>
                    <select name="subject" class="form-select">
                        <option value="">Auto (from my quiz / history)</option>
                        @foreach($subjects as $s)
                            <option value="{{ $s }}" {{ ($meta['prefs']['subject'] ?? '') === $s ? 'selected' : '' }}>{{ $s }}</option>
                        @endforeach
                    </select>
                    <!-- <div class="form-text">Auto = your weak quiz subjects first, then your past bookings.</div> -->
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Max budget ($/hour)</label>
                    <input type="number" min="0" step="1" name="budget" class="form-control" placeholder="{{ ($meta['prefs_source']['budget'] ?? '') === 'profile' ? 'Profile: $' . number_format($meta['prefs']['budget'], 0) . ' (blank = use profile)' : 'e.g. 30' }}" value="{{ $prefs['budget'] ?? '' }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold small">Preferred language</label>
                    <select name="language" class="form-select">
                        @php $profLang = $meta['profile_language'] ?? ''; @endphp
                        <option value="">{{ $profLang ? 'Use my profile (' . $profLang . ')' : 'Any' }}</option>
                        @if($profLang)
                            <option value="any" {{ ($prefs['language'] ?? '') === 'any' ? 'selected' : '' }}>Any (ignore profile)</option>
                        @endif
                        @foreach($languages as $lang)
                            <option value="{{ $lang }}" {{ ($prefs['language'] ?? '') === $lang ? 'selected' : '' }}>{{ $lang }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button class="btn btn-book-rec" type="submit"><i class="bi bi-magic"></i> Recommend</button>
                </div>
            </div>
        </form>

        {{-- ===== WHAT THE AI KNOWS ABOUT YOU ===== --}}
        <div class="info-banner">
            <div class="fw-semibold mb-1"><i class="bi bi-info-circle text-primary"></i> How this list was built for you</div>
            <ul class="mb-0 small text-secondary ps-3">
                <li>
                    My profile:
                    @if($meta['profile_used'])
                        <strong>{{ $meta['profile_percent'] }}%</strong> complete - budget, language, interests, goal &amp; level are used automatically
                        (<a href="{{ route('student.profile') }}">edit</a>)
                    @else
                        not created yet - <a href="{{ route('student.profile') }}">create your profile</a> for personalised results from day one
                    @endif
                </li>
                <li>
                    Subject used:
                    @if($meta['subject_source'] === 'profile')
                        <strong>your profile interests</strong> (Auto: no quiz weak subject or booking history yet, so we used your <a href="{{ route('student.profile') }}">profile</a>)
                    @elseif($meta['subject_source'] === 'search')
                        <strong>{{ $meta['prefs']['subject'] }}</strong> (your search)
                    @elseif($meta['subject_source'] === 'quiz')
                        <strong>{{ implode(', ', $meta['weak_subjects']) }}</strong> (your weak quiz subjects)
                    @elseif($meta['subject_source'] === 'history')
                        <strong>based on tutors you booked before</strong>
                    @else
                        none selected - ranking uses quality, budget, language and popularity only
                    @endif
                </li>
                <li>
                    Budget:
                    @if($meta['prefs']['budget'])
                        <strong>${{ number_format($meta['prefs']['budget'], 0) }}/hr</strong> ({{ ($meta['prefs_source']['budget'] ?? '') === 'profile' ? 'from your profile' : 'from the form' }})
                    @else not set @endif
                    &bull; Language:
                    @if($meta['prefs']['language'])
                        <strong>{{ $meta['prefs']['language'] }}</strong> ({{ ($meta['prefs_source']['language'] ?? '') === 'profile' ? 'from your profile' : 'from the form' }})
                    @else any @endif
                </li>
                <li>
                    Quiz weak topics:
                    @if(count($meta['weak_topics']))
                        <strong>{{ implode(', ', array_slice($meta['weak_topics'], 0, 6)) }}</strong>@if(count($meta['weak_topics']) > 6) &hellip;@endif
                    @else
                        none yet - <a href="{{ route('student.quiz') }}">take a quiz</a> for sharper results
                    @endif
                </li>
                <li>
                    Collaborative signal:
                    @if($meta['cf_mode'] === 'similar_students')
                        found <strong>{{ $meta['neighbors'] }}</strong> student(s) with a similar booking/rating history
                    @elseif($meta['cf_mode'] === 'history')
                        you have history, but no similar students yet - using tutor popularity + your own history
                    @else
                        no booking history yet (cold start) - using tutor popularity until you book your first session
                    @endif
                </li>
            </ul>
        </div>

        {{-- ===== RESULTS ===== --}}
        @forelse($tutors as $r)
            @php
                $t        = $r['tutor'];
                $pct      = $r['match_pct'];
                $ringCol  = $pct >= 75 ? '#10b981' : ($pct >= 50 ? '#f59e0b' : '#ef4444');
                $c        = $r['content_score'];
                $v        = $r['collab_score'];
                $name     = $t->user->name ?? $t->profile_name;
                $picture  = $t->profile_picture
                    ? asset('storage/' . $t->profile_picture)
                    : 'https://ui-avatars.com/api/?name=' . urlencode($t->profile_name) . '&background=4f46e5&color=fff&size=120&rounded=true&bold=true';
                $labels   = [
                    'subject' => 'Subject match', 'weak_topics' => 'Weak-topic coverage', 'budget' => 'Budget fit',
                    'language' => 'Language', 'rating' => 'Rating quality', 'experience' => 'Experience', 'availability' => 'Availability',
                ];
            @endphp

            <div class="rec-card {{ $r['rank'] === 1 ? 'top-pick' : '' }}">
                <div class="row g-3 align-items-center">
                    <div class="col-auto"><span class="rank-badge">#{{ $r['rank'] }}</span></div>

                    <div class="col-auto">
                        <img src="{{ $picture }}" class="tutor-avatar" alt="{{ $name }}">
                    </div>

                    <div class="col-md">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <h5 class="fw-bold mb-0">{{ $t->profile_name }}</h5>
                            @if($r['rank'] === 1)<span class="badge-soft"><i class="bi bi-trophy-fill"></i> Top pick</span>@endif
                            @if($t->is_booked === 'yes')<span class="badge-soft badge-booked">Currently booked</span>@endif
                        </div>
                        <div class="text-secondary small mb-2">
                            by {{ $name }} &bull; {{ $t->subject_category }}
                            &bull; <i class="bi bi-translate"></i> {{ $t->language }}
                            &bull; <i class="bi bi-cash-stack"></i> ${{ number_format((float) $t->hourly_rate, 2) }}/hr
                            @if($r['review_count'] > 0)
                                &bull; <i class="bi bi-star-fill text-warning"></i> {{ $r['avg_rating'] }} ({{ $r['review_count'] }})
                            @endif
                        </div>
                        <div>
                            @foreach($r['reasons'] as $reason)
                                <span class="reason-chip"><i class="bi {{ $reason['icon'] }}"></i> {{ $reason['text'] }}</span>
                            @endforeach
                        </div>
                    </div>

                    <div class="col-md-auto d-flex flex-column align-items-center gap-2">
                        <div class="match-ring" style="--p: {{ $pct }}; --c: {{ $ringCol }};">
                            <div class="inner">
                                <span class="pct" style="color: {{ $ringCol }};">{{ round($pct) }}%</span>
                                <span class="lbl">match</span>
                            </div>
                        </div>
                        <a href="{{ route('Student_find-tutors') }}" class="btn btn-book-rec btn-sm">View &amp; Book</a>
                    </div>
                </div>

                {{-- score split bars --}}
                <div class="row g-3 mt-2">
                    <div class="col-md-6">
                        <div class="mini-label"><span>Content-based ({{ round($meta['weights']['content'] * 100) }}%)</span><strong>{{ round($c * 100) }}%</strong></div>
                        <div class="progress"><div class="progress-bar content" style="width: {{ $c * 100 }}%"></div></div>
                    </div>
                    <div class="col-md-6">
                        <div class="mini-label"><span>Collaborative ({{ round($meta['weights']['collaborative'] * 100) }}%)</span><strong>{{ round($v * 100) }}%</strong></div>
                        <div class="progress"><div class="progress-bar collab" style="width: {{ $v * 100 }}%"></div></div>
                    </div>
                </div>

                <a class="small text-decoration-none d-inline-block mt-3" data-bs-toggle="collapse" href="#why-{{ $t->id }}">
                    <i class="bi bi-calculator"></i> How was this score calculated?
                </a>

                <div class="collapse mt-3" id="why-{{ $t->id }}">
                    <div class="formula-box mb-3">
                        match = <b>{{ $meta['weights']['content'] }}</b> &times; content + <b>{{ $meta['weights']['collaborative'] }}</b> &times; collaborative<br>
                        match = {{ $meta['weights']['content'] }} &times; {{ number_format($c, 3) }} + {{ $meta['weights']['collaborative'] }} &times; {{ number_format($v, 3) }}
                              = <b>{{ number_format($pct, 1) }}%</b>
                    </div>

                    <div class="row g-2">
                        @foreach($labels as $key => $label)
                            @php $val = $r['features'][$key] ?? null; @endphp
                            <div class="col-md-6">
                                <div class="mini-label"><span>{{ $label }}</span><strong>{{ $val === null ? 'not used' : round($val * 100) . '%' }}</strong></div>
                                <div class="progress"><div class="progress-bar feat" style="width: {{ ($val ?? 0) * 100 }}%"></div></div>
                            </div>
                        @endforeach
                    </div>

                    <div class="small text-secondary mt-3">
                        Collaborative source:
                        @if($r['collab_source'] === 'similar_students') students with similar history rated this tutor
                        @elseif($r['collab_source'] === 'own_history') your own past sessions with this tutor (+ similar students / popularity)
                        @else overall popularity (rating + number of bookings)
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-5 bg-white rounded-4">
                <i class="bi bi-person-x display-1 text-secondary mb-3"></i>
                <h4 class="text-secondary">No approved tutors available yet</h4>
                <p class="text-secondary">Recommendations will appear once the admin approves tutor profiles.</p>
            </div>
        @endforelse
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>