<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>My Profile | MentorAI</title>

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

                .p-card { background:#fff; border-radius:20px; box-shadow:0 4px 18px rgba(15,23,42,.06); padding:22px; }
        .btn-book-rec { background: linear-gradient(135deg,#6366f1,#7c3aed); color:#fff; border:0; border-radius:999px; padding:8px 22px; font-weight:600; }
        .btn-book-rec:hover { color:#fff; opacity:.92; }
        .progress { height:8px; border-radius:999px; background:#e5e7eb; }

        .style-card { display:block; border:2px solid #e5e7eb; border-radius:14px; padding:12px 14px; cursor:pointer; transition:.15s; height:100%; }
        .style-card i { font-size:1.4rem; color:#7c3aed; }
        .btn-check:checked + .style-card { border-color:#7c3aed; background:#f5f3ff; }
        .btn-check:checked + .btn-outline-primary { background:#7c3aed; border-color:#7c3aed; color:#fff; }
        .btn-outline-primary { color:#6d28d9; border-color:#c4b5fd; }
        .btn-outline-primary:hover { background:#ede9fe; color:#5b21b6; border-color:#a78bfa; }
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
            <h2 class="fw-bold mb-1"><i class="bi bi-person-circle" style="color:#7c3aed;"></i> My Profile</h2>
            <p class="text-secondary mb-0">Fill it out once, and AI tutor recommendations and field recommendations will personalize themselves for you automatically.</p>
        </div>

        @if(session('success'))
            <div class="alert alert-success rounded-4">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger rounded-4">
                <ul class="mb-0 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        @php $pct = $profile->exists ? $profile->completeness() : 0; @endphp
        <div class="p-card mb-4">
            <div class="d-flex justify-content-between small fw-semibold mb-1">
                <span>Profile completeness</span><span>{{ $pct }}%</span>
            </div>
            <div class="progress"><div class="progress-bar" style="width: {{ $pct }}%; background:#7c3aed;"></div></div>
        </div>

        <form method="POST" action="{{ route('student.profile.update') }}" class="p-card">
            @csrf

            {{-- Interests --}}
            <h6 class="fw-bold mb-1">Interests / Subjects</h6>
            <p class="small text-secondary">Subjects you want a tutor in (max 10).</p>
            @php $chosen = old('interests', $profile->interests ?? []); @endphp
            <div class="mb-2">
                @foreach($subjectOptions as $i => $s)
                    <input type="checkbox" class="btn-check" name="interests[]" id="int{{ $i }}" value="{{ $s }}" {{ in_array($s, $chosen) ? 'checked' : '' }}>
                    <label class="btn btn-outline-primary btn-sm rounded-pill me-1 mb-2" for="int{{ $i }}">{{ $s }}</label>
                @endforeach
            </div>
            @php
                $custom = collect($chosen)->reject(fn($c) => $subjectOptions->contains($c))->implode(', ');
            @endphp
            <input type="text" name="custom_interests" class="form-control mb-4" placeholder="Aur interests (comma se alag): e.g. Machine Learning, Flutter" value="{{ old('custom_interests', $custom) }}">

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Academic level</label>
                    <select name="academic_level" class="form-select">
                        <option value="">Select</option>
                        @foreach($levels as $k => $label)
                            <option value="{{ $k }}" {{ old('academic_level', $profile->academic_level) === $k ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Preferred language</label>
                    <select name="preferred_language" class="form-select">
                        <option value="">Any</option>
                        @foreach($languages as $l)
                            <option value="{{ $l }}" {{ old('preferred_language', $profile->preferred_language) === $l ? 'selected' : '' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Max budget ($/hour)</label>
                    <input type="number" min="0" step="1" name="budget_max" class="form-control" placeholder="e.g. 30" value="{{ old('budget_max', $profile->budget_max) }}">
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Learning goal</label>
                    <select name="learning_goal" class="form-select">
                        <option value="">Select</option>
                        @foreach($goals as $k => $label)
                            <option value="{{ $k }}" {{ old('learning_goal', $profile->learning_goal) === $k ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label fw-semibold small">Goal details (optional)</label>
                    <input type="text" name="goal_details" maxlength="500" class="form-control" placeholder="e.g. OOP final exam preparation, Python for data analysis" value="{{ old('goal_details', $profile->goal_details) }}">
                    <div class="form-text">The more specific you are, the better your tutor match will be.</div>
                </div>
            </div>

            {{-- ===== AI Field Recommendation data ===== --}}
            <hr class="my-4">
            <h6 class="fw-bold mb-1"><i class="bi bi-compass" style="color:#7c3aed;"></i> For AI Field Recommendation</h6>
            <p class="small text-secondary">This information is used to suggest the best field of study for you.</p>

            @php
                $cfgF        = config('field_recommendation');
                $scoresCur   = $profile->academic_scores ?? [];
                $styleCur    = old('learning_style', $profile->learning_style);
                $chosenGoals = old('career_goals', $profile->career_goals ?? []);
                $chosenGoals = is_array($chosenGoals) ? $chosenGoals : [];
            @endphp

            <div class="fw-semibold small mb-1">Academic marks (%)</div>
            <p class="small text-secondary mb-2">Your marks in the subjects you have already studied. Leave a subject empty if you have not studied it yet.</p>
            <div class="row g-3 mb-4">
                @foreach($cfgF['academic_subjects'] as $key => $label)
                    <div class="col-6 col-md-4 col-xl-3">
                        <label class="form-label small mb-1">{{ $label }}</label>
                        <div class="input-group">
                            <input type="number" min="0" max="100" step="0.1" class="form-control"
                                   name="academic_scores[{{ $key }}]" placeholder="e.g. 80"
                                   value="{{ old('academic_scores.' . $key, $scoresCur[$key] ?? '') }}">
                            <span class="input-group-text">%</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="fw-semibold small mb-1">Learning style</div>
            <p class="small text-secondary mb-2">How do you learn best?</p>
            <div class="row g-3 mb-4">
                @foreach($cfgF['learning_styles'] as $key => $st)
                    <div class="col-6 col-md-3">
                        <input type="radio" class="btn-check" name="learning_style" id="ls_{{ $key }}" value="{{ $key }}" {{ $styleCur === $key ? 'checked' : '' }}>
                        <label class="style-card" for="ls_{{ $key }}">
                            <i class="bi {{ $st['icon'] }}"></i>
                            <div class="fw-semibold">{{ $st['label'] }}</div>
                            <div class="small text-secondary">{{ $st['hint'] }}</div>
                        </label>
                    </div>
                @endforeach
            </div>

            <div class="fw-semibold small mb-1">Career goals</div>
            <p class="small text-secondary mb-2">What do you want to become? (choose up to 3)</p>
            <div class="mb-2">
                @foreach($cfgF['career_goals'] as $key => $label)
                    <input type="checkbox" class="btn-check goal-check" name="career_goals[]" id="cg_{{ $key }}" value="{{ $key }}" {{ in_array($key, $chosenGoals) ? 'checked' : '' }}>
                    <label class="btn btn-outline-primary btn-sm rounded-pill me-1 mb-2" for="cg_{{ $key }}">{{ $label }}</label>
                @endforeach
            </div>
            <div class="small text-danger mb-2" id="goalWarn" style="display:none;">You can choose at most 3 career goals.</div>
            <input type="text" name="career_details" maxlength="300" class="form-control mb-4"
                   placeholder="Anything else about your future plans? (optional) e.g. I want to build mobile apps"
                   value="{{ old('career_details', $profile->career_details) }}">

            <button class="btn btn-book-rec px-4" type="submit"><i class="bi bi-check2-circle"></i> Save Profile</button>
            <a href="{{ route('student.recommendations') }}" class="btn btn-link">See my recommendations &rarr;</a>
            <a href="{{ route('student.field.recommendation') }}" class="btn btn-link">See my field recommendation &rarr;</a>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.querySelectorAll('.goal-check').forEach(function (b) {
        b.addEventListener('change', function () {
            if (document.querySelectorAll('.goal-check:checked').length > 3) {
                b.checked = false;
                var w = document.getElementById('goalWarn');
                w.style.display = 'block';
                setTimeout(function () { w.style.display = 'none'; }, 2500);
            }
        });
    });
</script>
</body>
</html>