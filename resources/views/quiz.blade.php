<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MentorAI | Quiz & Analysis</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        * { font-family: 'Inter', sans-serif; }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%);
            overflow-x: hidden;
        }

        .dashboard-wrapper { display: flex; min-height: 100vh; }

        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #0f172a 0%, #0c1427 100%);
            border-right: 1px solid rgba(255,255,255,0.08);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.1);
        }

        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-track { background: #1e293b; }
        .sidebar::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 10px;
        }

        .sidebar .nav-link {
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            margin: 0.3rem 1rem;
            color: #cbd5e1;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
            font-size: 0.95rem;
        }

        .sidebar .nav-link::before {
            content: '';
            position: absolute;
            left: 0; top: 0;
            height: 100%; width: 0;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            transition: width 0.3s;
            opacity: 0.1;
            z-index: -1;
        }

        .sidebar .nav-link:hover::before { width: 100%; }
        .sidebar .nav-link i { width: 28px; font-size: 1.2rem; color: #a78bfa; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover {
            background: rgba(79, 70, 229, 0.15);
            color: white;
            transform: translateX(5px);
        }
        .sidebar .nav-link.active i, .sidebar .nav-link:hover i { color: white; }

        .sidebar-brand {
            color: white !important;
            background: linear-gradient(135deg, #fff, #a78bfa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 1.25rem;
            font-weight: 800;
        }

        .profile-sidebar-card {
            background: rgba(255,255,255,0.05);
            border-radius: 24px;
        }

        .assistant-card-sidebar {
            background: rgba(79,70,229,0.12);
            border-radius: 20px;
        }

        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 1.8rem 2rem 2rem 2rem;
            width: calc(100% - 280px);
        }

        .mobile-top-bar {
            display: none;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            padding: 12px 20px;
            border-bottom: 1px solid rgba(79,70,229,0.1);
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                transition: transform 0.3s ease;
                z-index: 1050;
            }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 1rem; }
            .mobile-top-bar {
                display: flex;
                align-items: center;
                justify-content: space-between;
            }
            .overlay {
                position: fixed;
                top:0;left:0;width:100%;height:100%;
                background: rgba(0,0,0,0.5);
                backdrop-filter: blur(4px);
                z-index: 1040;
                display: none;
            }
            .overlay.active { display: block; }
        }

        .quiz-card {
            background: white;
            border-radius: 24px;
            border: none;
            box-shadow: 0 20px 35px -12px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .quiz-card-header {
            padding: 18px 22px 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 14px;
        }

        .quiz-card-header h6 {
            font-weight: 700;
            color: #1e2b48;
            margin: 0;
            font-size: 0.95rem;
        }

        .quiz-card-body { padding: 18px 22px; }

        .stat-card {
            background: white;
            border-radius: 20px;
            border: none;
            box-shadow: 0 20px 35px -12px rgba(0,0,0,0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            overflow: hidden;
            padding: 1.5rem;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 40px -12px rgba(79,70,229,0.2);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            background: #eef2ff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: #4f46e5;
        }

        .stat-label {
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #8492a6;
        }

        .stat-value {
            font-size: 1.85rem;
            font-weight: 800;
            color: #1e2b48;
            line-height: 1.1;
        }

        .quiz-option {
            display: block;
            padding: 14px 18px;
            border: 2px solid #e2e8f0;
            border-radius: 14px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.9rem;
        }

        .quiz-option:hover {
            border-color: #4f46e5;
            background: #f8faff;
        }

        .quiz-option.selected {
            border-color: #4f46e5;
            background: #eef2ff;
        }

        .quiz-progress {
            height: 6px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 20px;
        }

        .quiz-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #4f46e5, #7c3aed);
            border-radius: 10px;
            transition: width 0.3s;
        }

        .timer-badge {
            font-size: 1.2rem;
            font-weight: 700;
            padding: 8px 20px;
            border-radius: 30px;
            background: #eef2ff;
            color: #4f46e5;
        }

        .timer-badge.warning {
            background: #fef9c3;
            color: #ca8a04;
            animation: pulse 1s infinite;
        }

        .timer-badge.danger {
            background: #fee2e2;
            color: #dc2626;
            animation: pulse 0.5s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }

        .score-circle {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            position: relative;
        }

        .score-circle.excellent { background: linear-gradient(135deg, #dcfce7, #16a34a); }
        .score-circle.good { background: linear-gradient(135deg, #dbeafe, #2563eb); }
        .score-circle.average { background: linear-gradient(135deg, #fef9c3, #ca8a04); }
        .score-circle.poor { background: linear-gradient(135deg, #fee2e2, #dc2626); }

        .score-circle .score-value {
            font-size: 2.5rem;
            font-weight: 800;
            color: #1e2b48;
        }

        .score-circle .score-label {
            font-size: 0.8rem;
            color: #64748b;
        }

        /* ✅ FIXED TUTOR CARD - no overflow */
        .tutor-card {
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 16px;
            margin-bottom: 12px;
            transition: all 0.2s;
            background: white;
            width: 100%;
            max-width: 100%;
            overflow: hidden;
            box-sizing: border-box;
        }

        .tutor-card:hover {
            border-color: #4f46e5;
            box-shadow: 0 8px 25px rgba(79,70,229,0.1);
        }

        .tutor-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        /* ✅ Tutor row: avatar + content side by side */
        .tutor-card .tutor-row {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            width: 100%;
        }

        .tutor-card .tutor-content {
            flex: 1;
            min-width: 0;
            overflow: hidden;
        }

        .tutor-card .tutor-name {
            margin: 0;
            color: #1e2b48;
            font-weight: 700;
            font-size: 0.92rem;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 100%;
        }

        .tutor-card .tutor-subject {
            font-size: 0.75rem;
            color: #94a3b8;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: block;
        }

        .tutor-card .tutor-desc {
            font-size: 0.78rem;
            line-height: 1.5;
            color: #64748b;
            margin: 6px 0;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            word-break: break-word;
        }

        .rating-stars { color: #f59e0b; }

        .badge-booked {
            background: #fee2e2;
            color: #dc2626;
            font-size: 0.7rem;
            padding: 4px 10px;
            border-radius: 20px;
            white-space: nowrap;
        }

        .badge-available {
            background: #dcfce7;
            color: #16a34a;
            font-size: 0.7rem;
            padding: 4px 10px;
            border-radius: 20px;
            white-space: nowrap;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #94a3b8;
        }

        .empty-state i {
            font-size: 2.5rem;
            display: block;
            margin-bottom: 10px;
        }

        .chart-container {
            position: relative;
            height: 250px;
        }

        .attempt-row {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .attempt-row:last-child { border-bottom: none; }

        .attempt-score {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        .attempt-score.excellent { background: #dcfce7; color: #16a34a; }
        .attempt-score.good { background: #dbeafe; color: #2563eb; }
        .attempt-score.average { background: #fef9c3; color: #ca8a04; }
        .attempt-score.poor { background: #fee2e2; color: #dc2626; }

        .nav-tabs .nav-link {
            border: none;
            color: #64748b;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 12px;
            margin-right: 8px;
        }

        .nav-tabs .nav-link.active {
            background: #eef2ff;
            color: #4f46e5;
        }

        .nav-tabs .nav-link:hover {
            border: none;
            background: #f1f5f9;
        }

        /* ✅ Modal dialog sizes */
        .modal-quiz .modal-dialog {
            max-width: 720px;
            margin: 1.75rem auto;
        }

        #resultModal .modal-dialog {
            max-width: 900px;
            width: calc(100% - 40px);
        }

        .modal-quiz .modal-content { border-radius: 24px; border: none; }
        .modal-quiz .modal-header { border-bottom: 1px solid #f1f5f9; padding: 20px 24px; }
        .modal-quiz .modal-body {
            padding: 24px;
            overflow-x: hidden;
        }

        #resultContent {
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        .grand-quiz-form .form-select,
        .grand-quiz-form .form-control {
            border-radius: 12px;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            font-size: 0.9rem;
        }

        .grand-quiz-form .form-select:focus,
        .grand-quiz-form .form-control:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border: none;
            border-radius: 12px;
            padding: 12px 28px;
            font-weight: 600;
            color: white;
            transition: all 0.3s;
        }

        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(79,70,229,0.35);
            color: white;
        }

        .btn-outline-custom {
            border: 2px solid #4f46e5;
            border-radius: 12px;
            padding: 10px 24px;
            font-weight: 600;
            color: #4f46e5;
            background: transparent;
            transition: all 0.3s;
        }

        .btn-outline-custom:hover {
            background: #4f46e5;
            color: white;
        }

        .result-summary {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 20px;
            max-width: 100%;
            overflow: hidden;
        }

        .result-item {
            text-align: center;
            padding: 16px;
            border-radius: 16px;
            background: #f8fafc;
        }

        .result-item .value {
            font-size: 1.5rem;
            font-weight: 800;
            color: #1e2b48;
        }

        .result-item .label {
            font-size: 0.72rem;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 600;
        }

        .result-item.correct { background: #dcfce7; }
        .result-item.correct .value { color: #16a34a; }
        .result-item.wrong { background: #fee2e2; }
        .result-item.wrong .value { color: #dc2626; }
        .result-item.unanswered { background: #fef9c3; }
        .result-item.unanswered .value { color: #ca8a04; }
        .result-item.total { background: #eef2ff; }
        .result-item.total .value { color: #4f46e5; }

        @media (max-width: 768px) {
            .result-summary { grid-template-columns: repeat(2, 1fr); }
        }

        /* ✅ FIXED LOADING OVERLAY - BLUR not white */
        .loading-overlay {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.25);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            transition: opacity 0.2s ease;
        }

        .loading-overlay.active { display: flex; }

        .loading-overlay .loading-box {
            background: white;
            padding: 28px 40px;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            text-align: center;
            min-width: 200px;
        }

        .loading-overlay .loading-text {
            color: #4f46e5;
            font-weight: 600;
            font-size: 0.9rem;
            margin: 0;
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid #e2e8f0;
            border-top-color: #4f46e5;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .weak-topic-badge {
            display: inline-block;
            background: #fef9c3;
            color: #ca8a04;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            margin: 4px;
        }

        .subj-perf-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .subj-perf-row:last-child { border-bottom: none; }

        .subj-perf-name {
            font-weight: 600;
            color: #1e2b48;
            font-size: 0.85rem;
            min-width: 140px;
        }

        .subj-perf-bar {
            flex: 1;
            height: 8px;
            background: #f1f5f9;
            border-radius: 10px;
            overflow: hidden;
        }

        .subj-perf-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.5s;
        }

        .subj-perf-fill.strong { background: linear-gradient(90deg, #16a34a, #22c55e); }
        .subj-perf-fill.mid { background: linear-gradient(90deg, #ca8a04, #eab308); }
        .subj-perf-fill.weak { background: linear-gradient(90deg, #dc2626, #f87171); }

        .subj-perf-score {
            font-weight: 700;
            font-size: 0.85rem;
            min-width: 45px;
            text-align: right;
        }

        .analysis-card {
            border-radius: 14px;
            padding: 14px 18px;
            margin-bottom: 12px;
        }

        .analysis-card.strong {
            background: linear-gradient(135deg, #f0fdf4, #dcfce7);
            border-left: 4px solid #16a34a;
        }

        .analysis-card.weak {
            background: linear-gradient(135deg, #fef2f2, #fee2e2);
            border-left: 4px solid #dc2626;
        }

        .analysis-card h6 {
            margin: 0 0 4px 0;
            font-size: 0.85rem;
            font-weight: 700;
            color: #1e2b48;
        }

        .analysis-card p {
            margin: 0;
            font-size: 0.8rem;
            color: #475569;
        }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>

    @include('partials.sidebar-student')

    <div class="main-content">
        <div class="mobile-top-bar">
            <button class="btn btn-light border-0 shadow-sm" id="menuToggle" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <div class="d-flex gap-2">
                <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($user->name ?? 'Student') }}" class="rounded-circle" width="36" height="36">
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0" style="color: #1e293b;">Quiz & Analysis</h4>
                <p class="text-muted mt-1 mb-0">Test your knowledge and track your progress</p>
            </div>
            <div class="d-flex gap-3 align-items-center">
                <span class="text-secondary small">{{ now()->format('l, d M Y') }}</span>
                <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($user->name ?? 'Student') }}" class="rounded-circle" width="40" height="40">
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="stat-card d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-label">Total Quizzes</div>
                        <div class="stat-value">{{ $attempts->count() }}</div>
                    </div>
                    <div class="stat-icon"><i class="bi bi-journal-check"></i></div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-card d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-label">Average Score</div>
                        <div class="stat-value">{{ $attempts->count() > 0 ? round($attempts->avg('score_percentage'), 1) : 0 }}%</div>
                    </div>
                    <div class="stat-icon" style="background:#dcfce7; color:#16a34a;"><i class="bi bi-graph-up"></i></div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-card d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-label">Best Score</div>
                        <div class="stat-value">{{ $attempts->count() > 0 ? round($attempts->max('score_percentage'), 1) : 0 }}%</div>
                    </div>
                    <div class="stat-icon" style="background:#fef9c3; color:#ca8a04;"><i class="bi bi-trophy"></i></div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-card d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-label">Subjects Attempted</div>
                        <div class="stat-value">{{ $attempts->unique('subject')->count() }}</div>
                    </div>
                    <div class="stat-icon" style="background:#e0e7ff; color:#4f46e5;"><i class="bi bi-book"></i></div>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs mb-4" id="quizTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab">
                    <i class="bi bi-grid me-2"></i>Overview
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button" role="tab">
                    <i class="bi bi-clock-history me-2"></i>History
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="performance-tab" data-bs-toggle="tab" data-bs-target="#performance" type="button" role="tab">
                    <i class="bi bi-bar-chart me-2"></i>Performance
                </button>
            </li>
        </ul>

        <div class="tab-content" id="quizTabsContent">
            <div class="tab-pane fade show active" id="overview" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="quiz-card h-100">
                            <div class="quiz-card-header">
                                <h6><i class="bi bi-plus-circle me-2 text-primary"></i>Start New Quiz</h6>
                            </div>
                            <div class="quiz-card-body">
                                <div class="text-center py-4">
                                    <div style="font-size: 3rem; color: #4f46e5; margin-bottom: 16px;">
                                        <i class="bi bi-pencil-square"></i>
                                    </div>
                                    <h5 style="color: #1e2b48; font-weight: 700;">Practice Quiz</h5>
                                    <p class="text-muted mb-4">10 minutes • 20 questions • MCQ based</p>
                                    <button class="btn btn-primary-custom" onclick="showQuizSetup()">
                                        <i class="bi bi-play-fill me-2"></i>Start Practice Quiz
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="quiz-card h-100">
                            <div class="quiz-card-header">
                                <h6><i class="bi bi-trophy me-2 text-warning"></i>Grand Quiz</h6>
                            </div>
                            <div class="quiz-card-body">
                                <div class="text-center py-4">
                                    <div style="font-size: 3rem; color: #f59e0b; margin-bottom: 16px;">
                                        <i class="bi bi-award"></i>
                                    </div>
                                    <h5 style="color: #1e2b48; font-weight: 700;">Grand Quiz</h5>
                                    <p class="text-muted mb-4">Mixed subjects • AI analysis • Best field & tutor recommendations</p>
                                    <button class="btn btn-outline-custom" onclick="showGrandQuizSetup()">
                                        <i class="bi bi-gear me-2"></i>Setup Grand Quiz
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="quiz-card">
                            <div class="quiz-card-header">
                                <h6><i class="bi bi-clock-history me-2 text-primary"></i>Recent Attempts</h6>
                                <a href="#" onclick="switchTab('history-tab')" class="small text-primary" style="text-decoration:none;">View all <i class="bi bi-arrow-right"></i></a>
                            </div>
                            <div class="quiz-card-body">
                                @if($attempts->count() > 0)
                                    @foreach($attempts->take(5) as $attempt)
                                    <div class="attempt-row">
                                        <div class="attempt-score {{ $attempt->score_percentage >= 80 ? 'excellent' : ($attempt->score_percentage >= 60 ? 'good' : ($attempt->score_percentage >= 40 ? 'average' : 'poor')) }}">
                                            {{ round($attempt->score_percentage) }}%
                                        </div>
                                        <div class="flex-grow-1">
                                            <div style="font-weight:600; color:#1e2b48; font-size:0.9rem;">{{ $attempt->subject }}</div>
                                            <small class="text-muted">{{ $attempt->created_at->format('d M Y, h:i A') }}</small>
                                        </div>
                                        <div class="text-end">
                                            <div style="font-size:0.8rem; color:#64748b;">{{ $attempt->correct_answers }}/{{ $attempt->total_questions }} correct</div>
                                            @if($attempt->quiz_type === 'grand')
                                                <span class="badge" style="background:#fef9c3; color:#ca8a04; font-size:0.65rem;">Grand</span>
                                            @endif
                                        </div>
                                    </div>
                                    @endforeach
                                @else
                                    <div class="empty-state">
                                        <i class="bi bi-inbox"></i>
                                        <div>No quiz attempts yet</div>
                                        <p class="text-muted small">Start your first quiz to see your progress here</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="history" role="tabpanel">
                <div class="quiz-card">
                    <div class="quiz-card-header">
                        <h6><i class="bi bi-clock-history me-2 text-primary"></i>Quiz History</h6>
                        <button class="btn btn-sm btn-outline-danger" onclick="clearHistory()">
                            <i class="bi bi-trash me-1"></i>Clear History
                        </button>
                    </div>
                    <div class="quiz-card-body">
                        @if($attempts->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-hover" style="font-size:0.85rem;">
                                    <thead style="background:#f8fafc;">
                                        <tr style="color:#8492a6; font-weight:600; text-transform:uppercase; font-size:0.7rem;">
                                            <th class="ps-3 py-3">Subject</th>
                                            <th class="py-3">Date</th>
                                            <th class="py-3">Score</th>
                                            <th class="py-3">Correct</th>
                                            <th class="py-3">Wrong</th>
                                            <th class="py-3">Time</th>
                                            <th class="py-3">Type</th>
                                            <th class="py-3 pe-3">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($attempts as $attempt)
                                        <tr>
                                            <td class="ps-3 py-2 fw-semibold" style="color:#1e2b48;">{{ $attempt->subject }}</td>
                                            <td class="py-2 text-muted">{{ $attempt->created_at->format('d M Y') }}</td>
                                            <td class="py-2">
                                                <span class="badge" style="background: {{ $attempt->score_percentage >= 80 ? '#dcfce7' : ($attempt->score_percentage >= 60 ? '#dbeafe' : ($attempt->score_percentage >= 40 ? '#fef9c3' : '#fee2e2')) }}; color: {{ $attempt->score_percentage >= 80 ? '#16a34a' : ($attempt->score_percentage >= 60 ? '#2563eb' : ($attempt->score_percentage >= 40 ? '#ca8a04' : '#dc2626')) }}; font-size:0.8rem;">
                                                    {{ round($attempt->score_percentage) }}%
                                                </span>
                                            </td>
                                            <td class="py-2 text-success">{{ $attempt->correct_answers }}</td>
                                            <td class="py-2 text-danger">{{ $attempt->wrong_answers }}</td>
                                            <td class="py-2 text-muted">{{ gmdate('i:s', $attempt->time_taken_seconds) }}</td>
                                            <td class="py-2">
                                                @if($attempt->quiz_type === 'grand')
                                                    <span class="badge" style="background:#fef9c3; color:#ca8a04;">Grand</span>
                                                @else
                                                    <span class="badge" style="background:#e0e7ff; color:#4f46e5;">Practice</span>
                                                @endif
                                            </td>
                                            <td class="py-2 pe-3">
                                                <button class="btn btn-sm btn-outline-primary" onclick="viewAttempt({{ $attempt->id }})" style="font-size:0.75rem;">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="empty-state">
                                <i class="bi bi-inbox"></i>
                                <div>No quiz history</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="performance" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="quiz-card h-100">
                            <div class="quiz-card-header">
                                <h6><i class="bi bi-graph-up me-2 text-primary"></i>Performance Trend</h6>
                            </div>
                            <div class="quiz-card-body">
                                <div class="chart-container">
                                    <canvas id="performanceChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="quiz-card h-100">
                            <div class="quiz-card-header">
                                <h6><i class="bi bi-pie-chart me-2 text-primary"></i>Subject Performance</h6>
                            </div>
                            <div class="quiz-card-body">
                                <div class="chart-container">
                                    <canvas id="subjectChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quiz Setup Modal -->
<div class="modal fade modal-quiz" id="quizSetupModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" style="color:#1e2b48;">Start Practice Quiz</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="grand-quiz-form">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Select Subject</label>
                        <select class="form-select" id="quizSubject">
                            <option value="">Choose a subject...</option>
                            <optgroup label="Computer Science">
                                <option value="Artificial Intelligence">Artificial Intelligence (AI)</option>
                                <option value="Data Structures & Algorithms">Data Structures & Algorithms (DSA)</option>
                                <option value="Data Science">Data Science</option>
                                <option value="Machine Learning">Machine Learning</option>
                                <option value="Web Development">Web Development</option>
                                <option value="Programming Fundamentals">Programming Fundamentals</option>
                                <option value="Database Systems">Database Systems</option>
                                <option value="Computer Networks">Computer Networks</option>
                                <option value="Operating Systems">Operating Systems</option>
                                <option value="Computer Science">Computer Science (General)</option>
                            </optgroup>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Time Limit</label>
                        <select class="form-select" id="quizTimeLimit">
                            <option value="5">5 minutes</option>
                            <option value="10" selected>10 minutes</option>
                            <option value="15">15 minutes</option>
                            <option value="20">20 minutes</option>
                            <option value="30">30 minutes</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Number of Questions</label>
                        <select class="form-select" id="quizQuestionCount">
                            <option value="10">10 questions</option>
                            <option value="20" selected>20 questions</option>
                            <option value="30">30 questions</option>
                            <option value="50">50 questions</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary-custom" onclick="startQuiz()">
                    <i class="bi bi-play-fill me-2"></i>Start Quiz
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Grand Quiz Setup Modal -->
<div class="modal fade modal-quiz" id="grandQuizModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" style="color:#1e2b48;">
                    <i class="bi bi-trophy me-2 text-warning"></i>Grand Quiz Setup
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="grand-quiz-form">
                    <div class="alert" style="border-radius: 12px; background: #eef2ff; border: none; color: #4f46e5; font-size:0.85rem;">
                        <i class="bi bi-stars me-2"></i>
                        <strong>Grand Quiz Features:</strong><br>
                        ✓ Questions from multiple subjects<br>
                        ✓ AI analyzes your strengths & weaknesses<br>
                        ✓ Tells you which field is BEST for you<br>
                        ✓ Recommends available tutors for weak areas
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Quiz Mode</label>
                        <select class="form-select" id="grandQuizMode" onchange="toggleGrandSubjectSelect()">
                            <option value="all" selected>🎯 Mixed (All Subjects) - Recommended</option>
                            <option value="single">📚 Single Subject</option>
                        </select>
                    </div>

                    <div class="mb-3" id="grandSubjectWrapper" style="display:none;">
                        <label class="form-label fw-semibold">Select Subject</label>
                        <select class="form-select" id="grandSubject">
                            <optgroup label="Computer Science">
                                <option value="Artificial Intelligence">Artificial Intelligence (AI)</option>
                                <option value="Data Structures & Algorithms">Data Structures & Algorithms (DSA)</option>
                                <option value="Data Science">Data Science</option>
                                <option value="Machine Learning">Machine Learning</option>
                                <option value="Web Development">Web Development</option>
                                <option value="Programming Fundamentals">Programming Fundamentals</option>
                                <option value="Database Systems">Database Systems</option>
                                <option value="Computer Networks">Computer Networks</option>
                                <option value="Operating Systems">Operating Systems</option>
                                <option value="Computer Science">Computer Science (General)</option>
                            </optgroup>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Time Limit (minutes)</label>
                            <input type="number" class="form-control" id="grandTimeLimit" value="20" min="5" max="120">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Number of Questions</label>
                            <input type="number" class="form-control" id="grandQuestionCount" value="40" min="10" max="100">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary-custom" onclick="startGrandQuiz()">
                    <i class="bi bi-trophy me-2"></i>Start Grand Quiz
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Quiz Taking Modal -->
<div class="modal fade modal-quiz" id="quizModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" style="color:#1e2b48;" id="quizModalTitle">Quiz</h5>
                    <small class="text-muted" id="quizModalSubject"></small>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="timer-badge" id="quizTimer">10:00</div>
                </div>
            </div>
            <div class="modal-body" style="max-height: 60vh; overflow-y: auto;">
                <div class="quiz-progress">
                    <div class="quiz-progress-fill" id="quizProgress" style="width: 0%;"></div>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <small class="text-muted">Question <span id="currentQuestionNum">1</span> of <span id="totalQuestions">20</span></small>
                    <small class="text-muted">Answered: <span id="answeredCount">0</span></small>
                </div>
                <div id="questionContainer"></div>
            </div>
            <div class="modal-footer border-0 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary" id="prevBtn" onclick="prevQuestion()" disabled>
                    <i class="bi bi-arrow-left me-1"></i>Previous
                </button>
                <button type="button" class="btn btn-primary-custom" id="nextBtn" onclick="nextQuestion()">
                    Next<i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Results Modal -->
<div class="modal fade modal-quiz" id="resultModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" style="color:#1e2b48;">
                    <i class="bi bi-clipboard-check me-2 text-success"></i>Quiz Results
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="max-height: 70vh; overflow-y: auto; overflow-x: hidden;">
                <div id="resultContent"></div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" onclick="closeResultAndReload()">Close</button>
                <button type="button" class="btn btn-primary-custom" onclick="startNewQuizAfterResult()">
                    <i class="bi bi-plus-circle me-2"></i>New Quiz
                </button>
            </div>
        </div>
    </div>
</div>

<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-box">
        <div class="loading-spinner mx-auto mb-3"></div>
        <p class="loading-text">Processing...</p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

let currentQuiz = null;
let currentQuestionIndex = 0;
let answers = {};
let timerInterval = null;
let timeRemaining = 0;
let quizStartTime = null;
let currentAttemptId = null;
let shouldReloadOnResultClose = false;

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobileOverlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
}

function switchTab(tabId) {
    const tab = document.getElementById(tabId);
    if (tab) new bootstrap.Tab(tab).show();
}

function showQuizSetup() {
    if (shouldReloadOnResultClose) { location.reload(); return; }
    const modal = new bootstrap.Modal(document.getElementById('quizSetupModal'));
    modal.show();
}

function showGrandQuizSetup() {
    const modal = new bootstrap.Modal(document.getElementById('grandQuizModal'));
    modal.show();
}

function toggleGrandSubjectSelect() {
    const mode = document.getElementById('grandQuizMode').value;
    const wrapper = document.getElementById('grandSubjectWrapper');
    wrapper.style.display = mode === 'single' ? 'block' : 'none';
}

async function startQuiz() {
    const subject = document.getElementById('quizSubject').value;
    const timeLimit = document.getElementById('quizTimeLimit').value;
    const questionCount = document.getElementById('quizQuestionCount').value;

    if (!subject) {
        alert('Please select a subject');
        return;
    }

    bootstrap.Modal.getInstance(document.getElementById('quizSetupModal'))?.hide();
    await initiateQuiz(subject, timeLimit, questionCount, 'practice');
}

async function startGrandQuiz() {
    const mode = document.getElementById('grandQuizMode').value;
    const subject = mode === 'all' ? 'all' : document.getElementById('grandSubject').value;
    const timeLimit = document.getElementById('grandTimeLimit').value;
    const questionCount = document.getElementById('grandQuestionCount').value;

    if (mode === 'single' && !subject) {
        alert('Please select a subject');
        return;
    }

    bootstrap.Modal.getInstance(document.getElementById('grandQuizModal'))?.hide();
    await initiateQuiz(subject, timeLimit, questionCount, 'grand');
}

async function initiateQuiz(subject, timeLimit, questionCount, quizType) {
    showLoading();

    try {
        const response = await fetch('/quiz/start', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                subject: subject,
                time_limit: parseInt(timeLimit),
                question_count: parseInt(questionCount),
                quiz_type: quizType,
            }),
        });

        const data = await response.json();
        hideLoading();

        if (!data.success) {
            alert(data.message || 'Failed to start quiz');
            return;
        }

        currentQuiz = data.quiz;
        currentQuiz.is_mixed = data.quiz.is_mixed || false;
        currentQuestionIndex = 0;
        answers = {};
        timeRemaining = currentQuiz.time_limit * 60;
        quizStartTime = Date.now();

        document.getElementById('quizModalTitle').textContent = quizType === 'grand' ? 'Grand Quiz' : 'Practice Quiz';
        document.getElementById('quizModalSubject').textContent = currentQuiz.subject;
        document.getElementById('totalQuestions').textContent = currentQuiz.total_questions;

        renderQuestion();

        const modal = new bootstrap.Modal(document.getElementById('quizModal'));
        modal.show();

        startTimer();

    } catch (error) {
        hideLoading();
        console.error('Error starting quiz:', error);
        alert('Failed to start quiz. Please try again.');
    }
}

function renderQuestion() {
    const question = currentQuiz.questions[currentQuestionIndex];
    const container = document.getElementById('questionContainer');
    const selectedAnswer = answers[question.id] || '';

    const subjectBadge = currentQuiz.is_mixed && question.subject
        ? `<span class="badge" style="background:#eef2ff; color:#4f46e5; font-size:0.7rem; padding:4px 10px; border-radius:10px; margin-left:8px;">${escapeHtml(question.subject)}</span>`
        : '';

    let html = `
        <div class="mb-4">
            <h6 style="color:#1e2b48; font-weight:600; line-height:1.6;">
                ${escapeHtml(question.question)}${subjectBadge}
            </h6>
            <small class="text-muted">Topic: ${escapeHtml(question.topic || 'General')}</small>
        </div>
        <div class="options">
    `;

    const optionLabels = { a: 'A', b: 'B', c: 'C', d: 'D' };
    for (const [key, value] of Object.entries(question.options)) {
        const isSelected = selectedAnswer === key;
        html += `
            <label class="quiz-option ${isSelected ? 'selected' : ''}" onclick="selectAnswer('${question.id}', '${key}')">
                <div class="d-flex align-items-center">
                    <span style="width:28px; height:28px; border-radius:8px; background:${isSelected ? '#4f46e5' : '#e2e8f0'}; color:${isSelected ? 'white' : '#64748b'}; display:flex; align-items:center; justify-content:center; font-weight:600; font-size:0.8rem; margin-right:12px; flex-shrink:0;">${optionLabels[key]}</span>
                    <span>${escapeHtml(value)}</span>
                </div>
            </label>
        `;
    }

    html += '</div>';
    container.innerHTML = html;

    const progress = ((currentQuestionIndex + 1) / currentQuiz.total_questions) * 100;
    document.getElementById('quizProgress').style.width = progress + '%';
    document.getElementById('currentQuestionNum').textContent = currentQuestionIndex + 1;
    document.getElementById('answeredCount').textContent = Object.keys(answers).length;

    document.getElementById('prevBtn').disabled = currentQuestionIndex === 0;

    const nextBtn = document.getElementById('nextBtn');
    if (currentQuestionIndex === currentQuiz.total_questions - 1) {
        nextBtn.innerHTML = '<i class="bi bi-check-circle me-1"></i>Submit';
        nextBtn.onclick = submitQuiz;
    } else {
        nextBtn.innerHTML = 'Next<i class="bi bi-arrow-right ms-1"></i>';
        nextBtn.onclick = nextQuestion;
    }
}

function selectAnswer(questionId, answer) {
    answers[questionId] = answer;
    renderQuestion();
}

function nextQuestion() {
    if (currentQuestionIndex < currentQuiz.total_questions - 1) {
        currentQuestionIndex++;
        renderQuestion();
    }
}

function prevQuestion() {
    if (currentQuestionIndex > 0) {
        currentQuestionIndex--;
        renderQuestion();
    }
}

function startTimer() {
    if (timerInterval) clearInterval(timerInterval);
    updateTimerDisplay();

    timerInterval = setInterval(() => {
        timeRemaining--;
        updateTimerDisplay();

        if (timeRemaining <= 0) {
            clearInterval(timerInterval);
            submitQuiz(true);
        }
    }, 1000);
}

function updateTimerDisplay() {
    const minutes = Math.floor(timeRemaining / 60);
    const seconds = timeRemaining % 60;
    const display = `${minutes}:${seconds.toString().padStart(2, '0')}`;
    const timerEl = document.getElementById('quizTimer');
    timerEl.textContent = display;

    timerEl.classList.remove('warning', 'danger');
    if (timeRemaining <= 60) {
        timerEl.classList.add('danger');
    } else if (timeRemaining <= 180) {
        timerEl.classList.add('warning');
    }
}

async function submitQuiz(autoSubmit = false) {
    if (timerInterval) clearInterval(timerInterval);

    if (!autoSubmit && Object.keys(answers).length < currentQuiz.total_questions) {
        const unanswered = currentQuiz.total_questions - Object.keys(answers).length;
        if (!confirm(`You have ${unanswered} unanswered question(s). Are you sure you want to submit?`)) {
            startTimer();
            return;
        }
    }

    const timeTaken = Math.round((Date.now() - quizStartTime) / 1000);

    bootstrap.Modal.getInstance(document.getElementById('quizModal'))?.hide();
    showLoading();

    try {
        const response = await fetch('/quiz/submit', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                answers: answers,
                time_taken: timeTaken,
            }),
        });

        const data = await response.json();
        hideLoading();

        if (!data.success) {
            alert(data.message || 'Failed to submit quiz');
            return;
        }

        shouldReloadOnResultClose = true;
        showResults(data.result);

    } catch (error) {
        hideLoading();
        console.error('Error submitting quiz:', error);
        alert('Failed to submit quiz. Please try again.');
    }
}

function showResults(result) {
    currentAttemptId = result.attempt_id;

    const scoreClass = result.score_percentage >= 80 ? 'excellent' :
                       (result.score_percentage >= 60 ? 'good' :
                       (result.score_percentage >= 40 ? 'average' : 'poor'));

    const aiBadge = result.analysis.ai_used
        ? `<span class="badge" style="background:linear-gradient(135deg,#4f46e5,#7c3aed); color:white; font-size:0.7rem; padding:5px 12px; border-radius:20px;">
              <i class="bi bi-stars me-1"></i>AI Powered Analysis
           </span>`
        : `<span class="badge" style="background:#f1f5f9; color:#64748b; font-size:0.7rem; padding:5px 12px; border-radius:20px;">
              <i class="bi bi-cpu me-1"></i>Smart Analysis
           </span>`;

    let html = `
        <div class="text-center mb-3">${aiBadge}</div>
        <div class="text-center mb-4">
            <div class="score-circle ${scoreClass}">
                <div class="score-value">${Math.round(result.score_percentage)}%</div>
                <div class="score-label">Score</div>
            </div>
            <h5 style="color:#1e2b48; font-weight:700; line-height:1.5;">${escapeHtml(result.analysis.message)}</h5>
        </div>

        <div class="result-summary">
            <div class="result-item total">
                <div class="value">${result.total}</div>
                <div class="label">Total</div>
            </div>
            <div class="result-item correct">
                <div class="value">${result.correct}</div>
                <div class="label">Correct</div>
            </div>
            <div class="result-item wrong">
                <div class="value">${result.wrong}</div>
                <div class="label">Wrong</div>
            </div>
            <div class="result-item unanswered">
                <div class="value">${result.unanswered}</div>
                <div class="label">Skipped</div>
            </div>
        </div>
    `;

    if (result.is_mixed && result.subject_performance && result.subject_performance.length > 0) {
        const strongSubjects = result.subject_performance.filter(s => s.score_percentage >= 60);
        const weakSubjects = result.subject_performance.filter(s => s.score_percentage < 60);

        html += `
            <div class="mb-4">
                <h6 style="color:#1e2b48; font-weight:700;">
                    <i class="bi bi-bar-chart-line me-2 text-primary"></i>Subject-wise Performance
                </h6>
                <div style="background:#f8fafc; border-radius:14px; padding:16px;">
        `;

        result.subject_performance.forEach(sp => {
            const cls = sp.score_percentage >= 70 ? 'strong' : (sp.score_percentage >= 40 ? 'mid' : 'weak');
            const color = sp.score_percentage >= 70 ? '#16a34a' : (sp.score_percentage >= 40 ? '#ca8a04' : '#dc2626');
            html += `
                <div class="subj-perf-row">
                    <div class="subj-perf-name">${escapeHtml(sp.subject)}</div>
                    <div class="subj-perf-bar">
                        <div class="subj-perf-fill ${cls}" style="width: ${sp.score_percentage}%;"></div>
                    </div>
                    <div class="subj-perf-score" style="color:${color};">${sp.score_percentage}%</div>
                </div>
            `;
        });

        html += `</div></div>`;

        if (strongSubjects.length > 0) {
            html += `
                <div class="analysis-card strong">
                    <h6><i class="bi bi-trophy-fill me-2"></i>Your Strong Areas</h6>
                    <p>You're doing great in: <strong>${strongSubjects.map(s => escapeHtml(s.subject)).join(', ')}</strong></p>
                </div>
            `;
        }

        if (weakSubjects.length > 0) {
            html += `
                <div class="analysis-card weak">
                    <h6><i class="bi bi-exclamation-triangle-fill me-2"></i>Areas Needing Improvement</h6>
                    <p>Focus on: <strong>${weakSubjects.map(s => escapeHtml(s.subject)).join(', ')}</strong></p>
                </div>
            `;
        }

        if (result.analysis.best_subject) {
            html += `
                <div class="alert" style="background:linear-gradient(135deg,#eef2ff,#e0e7ff); border:none; border-radius:14px; color:#4f46e5; margin-bottom:16px;">
                    <h6 style="font-weight:700; margin-bottom:6px;">
                        <i class="bi bi-stars me-2"></i>Recommended Best Field for You
                    </h6>
                    <p style="margin:0; font-size:0.9rem;">
                        Based on your grand quiz, you have the strongest potential in
                        <strong style="font-size:1.05rem;">${escapeHtml(result.analysis.best_subject)}</strong>.
                        Consider focusing your studies in this direction!
                    </p>
                </div>
            `;
        }
    }

    if (result.weak_topics && result.weak_topics.length > 0) {
        html += `
            <div class="mb-4">
                <h6 style="color:#1e2b48; font-weight:700;"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Weak Topics</h6>
                <div>
                    ${result.weak_topics.map(t => `<span class="weak-topic-badge">${escapeHtml(t)}</span>`).join('')}
                </div>
            </div>
        `;
    }

    if (result.analysis.suggestions && result.analysis.suggestions.length > 0) {
        html += `
            <div class="mb-4">
                <h6 style="color:#1e2b48; font-weight:700;"><i class="bi bi-lightbulb me-2 text-primary"></i>Suggestions</h6>
                <ul class="text-muted" style="font-size:0.9rem; line-height:1.8;">
                    ${result.analysis.suggestions.map(s => `<li>${escapeHtml(s)}</li>`).join('')}
                </ul>
            </div>
        `;
    }

    html += `
        <div class="mb-2">
            <h6 style="color:#1e2b48; font-weight:700;">
                <i class="bi bi-person-check me-2 text-success"></i>Recommended Tutors
            </h6>
            <div class="alert" style="background:#eef2ff; border:none; border-radius:12px; color:#4f46e5; font-size:0.88rem; padding:12px 16px; line-height:1.6;">
                ${formatTutorMessage(result.tutor_message)}
            </div>
    `;

    if (result.has_tutors && result.recommended_tutors && result.recommended_tutors.length > 0) {
        html += `<div class="row g-3" style="margin:0;">`;

        result.recommended_tutors.forEach(tutor => {
            const t = isArrayLike(tutor) ? tutor : tutor;
            const rating = parseFloat(t.rating || 0);
            const stars = '★'.repeat(Math.round(rating)) + '☆'.repeat(5 - Math.round(rating));
            const availabilityBadge = t.is_booked
                ? `<span class="badge-booked"><i class="bi bi-x-circle me-1"></i>Booked${t.booked_until_human ? ' until ' + t.booked_until_human : ''}</span>`
                : '<span class="badge-available"><i class="bi bi-check-circle me-1"></i>Available</span>';

            const matchedSubject = t.matched_subject
                ? `<span class="badge" style="background:#eef2ff; color:#4f46e5; font-size:0.65rem; padding:3px 8px; border-radius:8px; margin-left:6px;">For: ${escapeHtml(t.matched_subject)}</span>`
                : '';

            const experience = t.experience_years
                ? `<small class="text-muted"><i class="bi bi-briefcase me-1"></i>${t.experience_years} yrs exp</small>`
                : '';

            html += `
                <div class="col-12">
                    <div class="tutor-card">
                        <div class="tutor-row">
                            <div class="tutor-avatar">${escapeHtml((t.name || 'T').charAt(0).toUpperCase())}</div>
                            <div class="tutor-content">
                                <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                                    <div style="min-width:0; flex:1;">
                                        <h6 class="tutor-name">
                                            ${escapeHtml(t.name)}
                                            ${matchedSubject}
                                        </h6>
                                        <span class="tutor-subject">${escapeHtml(t.subject || '')}</span>
                                    </div>
                                    <div style="flex-shrink:0;">
                                        ${availabilityBadge}
                                    </div>
                                </div>
                                <div class="rating-stars mt-1" style="font-size:0.8rem;">
                                    ${stars} <span class="text-muted">(${t.review_count || 0})</span>
                                </div>
                                <p class="tutor-desc">${escapeHtml(t.description || '')}</p>
                                <div class="d-flex justify-content-between align-items-center mt-2 gap-2 flex-wrap">
                                    <div style="min-width:0;">
                                        <span style="color:#4f46e5; font-weight:700; font-size:0.9rem;">Rs.${t.hourly_rate}/hr</span>
                                        ${experience ? '<br>' + experience : ''}
                                    </div>
                                    <a href="{{ route('Student_find-tutors') }}" class="btn btn-sm btn-primary-custom" style="padding:6px 16px; font-size:0.75rem; flex-shrink:0;">
                                        ${t.is_booked ? 'View Profile' : 'Book Now'}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });

        html += `</div>`;
    } else {
        html += `
            <div class="text-center py-4" style="background:#f8fafc; border-radius:14px;">
                <i class="bi bi-bell" style="font-size:2rem; color:#94a3b8;"></i>
                <p class="text-muted mt-2 mb-1" style="font-size:0.9rem;">
                    <strong>We'll notify you</strong> as soon as a tutor becomes available.
                </p>
                <p class="text-muted mb-0" style="font-size:0.78rem;">
                    You'll get an email/notification when a matching tutor joins.
                </p>
            </div>
        `;
    }

    html += `</div>`;

    document.getElementById('resultContent').innerHTML = html;

    const modal = new bootstrap.Modal(document.getElementById('resultModal'));
    modal.show();
}

function isArrayLike(obj) { return obj && typeof obj === 'object'; }

function formatTutorMessage(msg) {
    if (!msg) return '';
    return escapeHtml(msg).replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>').replace(/\n/g, '<br>');
}

function closeResultAndReload() {
    bootstrap.Modal.getInstance(document.getElementById('resultModal'))?.hide();
    setTimeout(() => { location.reload(); }, 200);
}

function startNewQuizAfterResult() {
    bootstrap.Modal.getInstance(document.getElementById('resultModal'))?.hide();
    setTimeout(() => { location.reload(); }, 200);
}

async function viewAttempt(attemptId) {
    showLoading();
    try {
        const response = await fetch('/quiz/history', {
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
        });
        const data = await response.json();
        hideLoading();

        if (data.success && data.attempts) {
            const attempt = data.attempts.data.find(a => a.id === attemptId);
            if (attempt) {
                const result = {
                    score_percentage: attempt.score_percentage,
                    correct: attempt.correct_answers,
                    wrong: attempt.wrong_answers,
                    unanswered: attempt.unanswered,
                    total: attempt.total_questions,
                    weak_topics: attempt.weak_topics || [],
                    analysis: {
                        message: `You scored ${Math.round(attempt.score_percentage)}% in ${attempt.subject}`,
                        suggestions: attempt.score_percentage >= 60 ? ['Keep up the good work!'] : ['Review the topics and practice more.'],
                        ai_used: false,
                        best_subject: null,
                        weakest_subject: null,
                    },
                    recommended_tutors: [],
                    has_tutors: false,
                    tutor_message: 'Tutor recommendations are only shown right after completing a quiz.',
                    is_mixed: attempt.quiz_type === 'grand',
                    subject_performance: [],
                };
                shouldReloadOnResultClose = false;
                showResults(result);
            }
        }
    } catch (error) {
        hideLoading();
        console.error('Error viewing attempt:', error);
    }
}

async function clearHistory() {
    if (!confirm('Are you sure you want to clear all quiz history?')) return;

    showLoading();
    try {
        const response = await fetch('/quiz/clear-history', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });
        const data = await response.json();
        hideLoading();

        if (data.success) location.reload();
    } catch (error) {
        hideLoading();
        console.error('Error clearing history:', error);
    }
}

function showLoading() { document.getElementById('loadingOverlay').classList.add('active'); }
function hideLoading() { document.getElementById('loadingOverlay').classList.remove('active'); }

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function initCharts() {
    const chartLabels = @json($chartLabels ?? []);
    const chartData = @json($chartData ?? []);

    const perfCtx = document.getElementById('performanceChart');
    if (perfCtx && chartLabels.length > 0) {
        new Chart(perfCtx.getContext('2d'), {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Score %',
                    data: chartData,
                    borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79,70,229,0.1)',
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#4f46e5',
                    pointBorderColor: 'white',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { color: '#eef2ff' },
                        ticks: { color: '#8492a6', font: { size: 11 } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#8492a6', font: { size: 11 } }
                    }
                }
            }
        });
    }

    const subjectLabels = @json($subjectPerformance->pluck('subject') ?? []);
    const subjectData = @json($subjectPerformance->pluck('avg_score') ?? []);

    const subjCtx = document.getElementById('subjectChart');
    if (subjCtx && subjectLabels.length > 0) {
        new Chart(subjCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: subjectLabels,
                datasets: [{
                    data: subjectData,
                    backgroundColor: [
                        '#4f46e5', '#7c3aed', '#2563eb', '#0891b2',
                        '#059669', '#ca8a04', '#ea580c', '#dc2626',
                        '#db2777', '#9333ea'
                    ],
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { font: { size: 10 }, padding: 10, boxWidth: 12 }
                    }
                }
            }
        });
    }
}

function toggleChatbot() {
    alert('Chatbot feature is available on the dashboard');
}

document.addEventListener('DOMContentLoaded', function() {
    initCharts();
});
</script>
</body>
</html>