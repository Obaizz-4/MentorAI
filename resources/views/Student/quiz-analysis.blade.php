<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MentorAI | Quiz & Analysis</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%); overflow-x: hidden; }
        .dashboard-wrapper { display: flex; min-height: 100vh; }
        .sidebar {
            width: 280px; background: linear-gradient(180deg, #0f172a 0%, #0c1427 100%);
            border-right: 1px solid rgba(255,255,255,0.08); position: fixed; height: 100vh;
            overflow-y: auto; z-index: 1000; box-shadow: 0 0 40px rgba(0,0,0,0.1);
        }
        .sidebar .nav-link { font-weight: 500; padding: 0.75rem 1.5rem; border-radius: 12px; margin: 0.3rem 1rem; color: #cbd5e1; transition: all 0.3s; font-size: 0.95rem; }
        .sidebar .nav-link i { width: 28px; font-size: 1.2rem; color: #a78bfa; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover { background: rgba(79,70,229,0.15); color: white; transform: translateX(5px); }
        .sidebar .nav-link.active i, .sidebar .nav-link:hover i { color: white; }
        .sidebar-brand { background: linear-gradient(135deg, #fff, #a78bfa); -webkit-background-clip: text; -webkit-text-fill-color: transparent; font-weight: 800; }
        .profile-sidebar-card { background: rgba(255,255,255,0.05); border-radius: 24px; }
        .assistant-card-sidebar { background: rgba(79,70,229,0.12); border-radius: 20px; }
        .main-content { margin-left: 280px; flex: 1; padding: 1.8rem 2rem 2rem; width: calc(100% - 280px); }
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); transition: transform 0.3s ease; z-index: 1050; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 1rem; }
        }
        .stat-card { background: white; border-radius: 20px; box-shadow: 0 20px 35px -12px rgba(0,0,0,0.1); padding: 1.5rem; }
        .stat-icon { width: 50px; height: 50px; border-radius: 14px; background: #eef2ff; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #4f46e5; }
        .stat-label { font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: #8492a6; }
        .stat-value { font-size: 1.85rem; font-weight: 800; color: #1e2b48; line-height: 1.1; }
        .subject-card { background: white; border-radius: 20px; padding: 1.5rem; text-align: center; cursor: pointer; transition: all 0.3s; border: 2px solid transparent; }
        .subject-card:hover { transform: translateY(-5px); border-color: #4f46e5; box-shadow: 0 20px 40px -12px rgba(79,70,229,0.3); }
        .subject-card .icon { width: 60px; height: 60px; border-radius: 16px; background: linear-gradient(135deg, #eef2ff, #e0e7ff); display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; font-size: 1.6rem; color: #4f46e5; }
        .grand-card { background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%); color: white; border-radius: 24px; padding: 2rem; position: relative; overflow: hidden; }
        .grand-card .icon { width: 70px; height: 70px; border-radius: 20px; background: linear-gradient(135deg, #4f46e5, #7c3aed); display: flex; align-items: center; justify-content: center; font-size: 2rem; color: white; }
        .quiz-modal { position: fixed; inset: 0; background: rgba(0,0,0,0.75); z-index: 2000; display: none; align-items: center; justify-content: center; padding: 20px; }
        .quiz-modal.open { display: flex; }
        .quiz-box { background: white; border-radius: 24px; max-width: 750px; width: 100%; max-height: 90vh; overflow-y: auto; }
        .quiz-header { background: #0f172a; color: white; padding: 20px 26px; border-radius: 24px 24px 0 0; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 10; }
        .quiz-body { padding: 26px; }
        .question-block { background: #f8fafc; border-radius: 16px; padding: 20px; margin-bottom: 16px; }
        .question-block .q-num { background: #4f46e5; color: white; width: 30px; height: 30px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.85rem; margin-right: 8px; }
        .question-block .q-text { font-weight: 600; color: #1e2b48; font-size: 1rem; }
        .option-label { display: block; padding: 12px 16px; background: white; border: 2px solid #e2e8f0; border-radius: 12px; margin-bottom: 8px; cursor: pointer; transition: all 0.2s; font-size: 0.9rem; }
        .option-label:hover { border-color: #a78bfa; background: #faf5ff; }
        .option-label input { margin-right: 10px; }
        .option-label.selected { border-color: #4f46e5; background: #eef2ff; }
        .timer-badge { background: #fef3c7; color: #92400e; padding: 6px 14px; border-radius: 20px; font-weight: 700; font-size: 0.85rem; }
        .history-table { font-size: 0.85rem; }
        .history-table th { color: #8492a6; font-weight: 600; text-transform: uppercase; font-size: 0.7rem; }
        .badge-score { padding: 5px 12px; border-radius: 20px; font-weight: 700; font-size: 0.78rem; }
        .score-high { background: #dcfce7; color: #16a34a; }
        .score-mid { background: #fef9c3; color: #ca8a04; }
        .score-low { background: #fee2e2; color: #dc2626; }
        .toast-msg { position: fixed; top: 20px; right: 20px; z-index: 3000; padding: 14px 20px; border-radius: 12px; color: white; font-weight: 600; box-shadow: 0 10px 30px rgba(0,0,0,0.2); display: none; }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <!-- SIDEBAR -->
    @include('partials.sidebar-student')

    <!-- MAIN -->
    <div class="main-content">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0" style="color:#1e293b;">Quiz & Analysis</h4>
                <p class="text-muted mt-1 mb-0">Test your knowledge and get AI-powered tutor recommendations</p>
            </div>
            <button class="btn d-lg-none" onclick="document.getElementById('sidebar').classList.toggle('open')" style="background:#0f172a;color:white;">
                <i class="bi bi-list"></i>
            </button>
        </div>

        <!-- STATS -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-label">Quizzes Taken</div>
                        <div class="stat-value">{{ $stats['total_quizzes'] }}</div>
                    </div>
                    <div class="stat-icon"><i class="bi bi-journal-check"></i></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-label">Average Score</div>
                        <div class="stat-value">{{ $stats['avg_score'] }}%</div>
                    </div>
                    <div class="stat-icon" style="background:#fef9c3;color:#ca8a04;"><i class="bi bi-graph-up"></i></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card d-flex align-items-center justify-content-between">
                    <div>
                        <div class="stat-label">Best Score</div>
                        <div class="stat-value">{{ $stats['best_score'] }}%</div>
                    </div>
                    <div class="stat-icon" style="background:#dcfce7;color:#16a34a;"><i class="bi bi-trophy"></i></div>
                </div>
            </div>
        </div>

        <!-- GRAND QUIZ -->
        <div class="grand-card mb-4">
            <div class="row align-items-center position-relative" style="z-index:1;">
                <div class="col-md-8">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="icon"><i class="bi bi-stars"></i></div>
                        <div>
                            <h5 class="fw-bold mb-0">Grand Quiz — All Subjects</h5>
                            <small style="color:#a5b4fc;">20 mixed questions • 30 minutes • AI deep analysis</small>
                        </div>
                    </div>
                    <p style="color:#cbd5e1;font-size:0.9rem;margin-bottom:0;">
                        Take this comprehensive test covering Math, Physics, Chemistry & Biology. AI will analyze your overall strengths and weaknesses across all subjects and recommend the best tutors for you.
                    </p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <button class="btn btn-lg px-4" style="background:white;color:#4f46e5;font-weight:700;border-radius:14px;" onclick="startGrandQuiz()">
                        Start Grand Quiz <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- SUBJECT QUIZZES -->
        <h6 class="fw-bold mb-3" style="color:#1e2b48;"><i class="bi bi-book me-2 text-primary"></i>Choose a Subject Quiz</h6>
        <div class="row g-4 mb-4">
            @forelse($subjects as $subject)
            <div class="col-6 col-md-4 col-lg-3">
                <div class="subject-card" onclick="startSubjectQuiz('{{ $subject }}')">
                    <div class="icon">
                        @php
                            $icon = 'bi-book';
                            $s = strtolower($subject);
                            if (str_contains($s, 'math')) $icon = 'bi-calculator';
                            elseif (str_contains($s, 'phy')) $icon = 'bi-lightning-charge';
                            elseif (str_contains($s, 'chem')) $icon = 'bi-droplet';
                            elseif (str_contains($s, 'bio')) $icon = 'bi-heart-pulse';
                        @endphp
                        <i class="bi {{ $icon }}"></i>
                    </div>
                    <h6 class="fw-bold mb-1" style="color:#1e2b48;">{{ $subject }}</h6>
                    <small class="text-muted">Start Quiz <i class="bi bi-arrow-right"></i></small>
                </div>
            </div>
            @empty
            <div class="col-12">
                <div class="stat-card text-center text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    No quizzes available. Please contact admin.
                </div>
            </div>
            @endforelse
        </div>

        <!-- HISTORY -->
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0" style="color:#1e2b48;"><i class="bi bi-clock-history me-2 text-primary"></i>Quiz History</h6>
            </div>
            @if($history->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover history-table mb-0">
                    <thead>
                        <tr>
                            <th>Quiz</th>
                            <th>Subject</th>
                            <th>Score</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($history as $h)
                        <tr>
                            <td class="fw-semibold" style="color:#1e2b48;">{{ $h->quiz->title ?? 'Quiz' }}</td>
                            <td class="text-secondary">{{ $h->quiz->subject_category ?? '—' }}</td>
                            <td>
                                @php
                                    $sc = $h->score_percentage;
                                    $cls = $sc >= 80 ? 'score-high' : ($sc >= 60 ? 'score-mid' : 'score-low');
                                @endphp
                                <span class="badge-score {{ $cls }}">{{ $sc }}%</span>
                            </td>
                            <td class="text-secondary">{{ $h->completed_at ? $h->completed_at->format('d M Y, h:i A') : '—' }}</td>
                            <td>
                                <a href="{{ route('student.quiz.result', $h->id) }}" class="btn btn-sm" style="background:#eef2ff;color:#4f46e5;font-weight:600;border-radius:10px;">
                                    View Analysis
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="text-center text-muted py-4">
                <i class="bi bi-clipboard-x fs-2 d-block mb-2"></i>
                No quiz attempts yet. Start your first quiz above!
            </div>
            @endif
        </div>
    </div>
</div>

<!-- QUIZ MODAL -->
<div class="quiz-modal" id="quizModal">
    <div class="quiz-box">
        <div class="quiz-header">
            <div>
                <h6 class="fw-bold mb-0" id="quizTitle">Quiz</h6>
                <small style="color:#94a3b8;" id="quizSubtitle">Loading...</small>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="timer-badge" id="timerBadge"><i class="bi bi-clock me-1"></i><span id="timerText">--:--</span></span>
                <button onclick="closeQuiz()" style="background:none;border:none;color:#94a3b8;font-size:1.3rem;cursor:pointer;"><i class="bi bi-x-lg"></i></button>
            </div>
        </div>
        <div class="quiz-body" id="quizBody">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-3 text-muted">Loading questions...</p>
            </div>
        </div>
        <div class="p-3 border-top d-flex justify-content-between align-items-center" id="quizFooter" style="display:none!important;">
            <small class="text-muted" id="progressText">0 / 0 answered</small>
            <button class="btn px-4" style="background:#4f46e5;color:white;font-weight:700;border-radius:12px;" onclick="submitQuiz()" id="submitBtn">
                Submit Quiz <i class="bi bi-check2-circle ms-1"></i>
            </button>
        </div>
    </div>
</div>

<!-- Toast -->
<div class="toast-msg" id="toastMsg"></div>

<script>
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
let currentAttempt = null;
let currentQuestions = [];
let timerInterval = null;
let timeLeft = 0;

function showToast(msg, type = 'success') {
    const t = document.getElementById('toastMsg');
    t.style.background = type === 'success' ? '#16a34a' : '#dc2626';
    t.textContent = msg;
    t.style.display = 'block';
    setTimeout(() => t.style.display = 'none', 3000);
}

async function startSubjectQuiz(subject) {
    await startQuiz({ subject: subject, type: 'subject' });
}

async function startGrandQuiz() {
    await startQuiz({ subject: 'All Subjects', type: 'grand' });
}

async function startQuiz(payload) {
    const modal = document.getElementById('quizModal');
    const body = document.getElementById('quizBody');
    modal.classList.add('open');
    body.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary"></div><p class="mt-3 text-muted">Loading questions...</p></div>';
    document.getElementById('quizFooter').style.display = 'none';

    try {
        const res = await fetch('{{ route("student.quiz.start") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (!data.success) {
            showToast(data.message || 'Failed to start quiz', 'error');
            closeQuiz();
            return;
        }

        currentAttempt = data.attempt_id;
        currentQuestions = data.questions;
        timeLeft = data.quiz.duration * 60;

        document.getElementById('quizTitle').textContent = data.quiz.title;
        document.getElementById('quizSubtitle').textContent = data.questions.length + ' questions • ' + data.quiz.duration + ' minutes';

        renderQuestions(data.questions);
        document.getElementById('quizFooter').style.display = 'flex';
        startTimer();

    } catch (e) {
        showToast('Connection error', 'error');
        closeQuiz();
    }
}

function renderQuestions(questions) {
    const body = document.getElementById('quizBody');
    let html = '';
    questions.forEach((q, i) => {
        html += `<div class="question-block">
            <div class="mb-3"><span class="q-num">${i + 1}</span><span class="q-text">${escapeHtml(q.question)}</span></div>`;
        q.options.forEach((opt, j) => {
            const letter = String.fromCharCode(65 + j); // A, B, C, D
            html += `<label class="option-label" data-qid="${q.id}" data-letter="${letter}">
                <input type="radio" name="q_${q.id}" value="${letter}" onchange="onAnswerSelect(this)">
                <strong>${letter}.</strong> ${escapeHtml(opt)}
            </label>`;
        });
        html += `</div>`;
    });
    body.innerHTML = html;
    updateProgress();
}

function onAnswerSelect(input) {
    const qid = input.name.replace('q_', '');
    document.querySelectorAll(`.option-label[data-qid="${qid}"]`).forEach(el => el.classList.remove('selected'));
    input.closest('.option-label').classList.add('selected');
    updateProgress();
}

function updateProgress() {
    let answered = 0;
    currentQuestions.forEach(q => {
        if (document.querySelector(`input[name="q_${q.id}"]:checked`)) answered++;
    });
    document.getElementById('progressText').textContent = `${answered} / ${currentQuestions.length} answered`;
}

function startTimer() {
    if (timerInterval) clearInterval(timerInterval);
    updateTimerDisplay();
    timerInterval = setInterval(() => {
        timeLeft--;
        updateTimerDisplay();
        if (timeLeft <= 0) {
            clearInterval(timerInterval);
            showToast('Time up! Submitting...', 'error');
            submitQuiz();
        }
    }, 1000);
}

function updateTimerDisplay() {
    const m = Math.floor(timeLeft / 60);
    const s = timeLeft % 60;
    document.getElementById('timerText').textContent = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
}

function closeQuiz() {
    if (timerInterval) clearInterval(timerInterval);
    document.getElementById('quizModal').classList.remove('open');
    currentAttempt = null;
    currentQuestions = [];
}

async function submitQuiz() {
    if (!currentAttempt) return;

    const answers = currentQuestions.map(q => {
        const sel = document.querySelector(`input[name="q_${q.id}"]:checked`);
        return { question_id: q.id, selected: sel ? sel.value : null };
    });

    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Analyzing...';

    try {
        const res = await fetch('{{ route("student.quiz.submit") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ attempt_id: currentAttempt, answers })
        });
        const data = await res.json();
        if (data.success) {
            showToast('Quiz submitted! Analyzing...');
            setTimeout(() => { window.location.href = data.redirect; }, 800);
        } else {
            showToast(data.message || 'Submit failed', 'error');
            btn.disabled = false;
            btn.innerHTML = 'Submit Quiz <i class="bi bi-check2-circle ms-1"></i>';
        }
    } catch (e) {
        showToast('Connection error', 'error');
        btn.disabled = false;
        btn.innerHTML = 'Submit Quiz <i class="bi bi-check2-circle ms-1"></i>';
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}
</script>

</body>
</html>