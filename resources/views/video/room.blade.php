<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Live Class | MentorAI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * { font-family: 'Inter', sans-serif; }
        html, body { height: 100%; margin: 0; }
        body { background: #0b1220; display: flex; flex-direction: column; color: #e2e8f0; }

        .topbar {
            background: linear-gradient(180deg, #0f172a 0%, #0c1427 100%);
            border-bottom: 1px solid rgba(255,255,255,.08);
            padding: 10px 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        }
        .brand { font-weight: 800; background: linear-gradient(135deg, #fff, #a78bfa); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
        .role-badge { font-size: .72rem; font-weight: 700; padding: 4px 12px; border-radius: 999px; background: linear-gradient(135deg, #4f46e5, #7c3aed); color: #fff; }
        .info-pill { font-size: .82rem; color: #94a3b8; }
        .btn-back { color: #cbd5e1; border: 1px solid rgba(255,255,255,.18); border-radius: 999px; padding: 6px 16px; font-size: .85rem; text-decoration: none; }
        .btn-back:hover { background: rgba(255,255,255,.08); color: #fff; }
        .btn-end { background: #ef4444; border: 0; color: #fff; border-radius: 999px; padding: 6px 16px; font-size: .85rem; font-weight: 600; }
        .btn-end:hover { background: #dc2626; color: #fff; }

        .stage { flex: 1; position: relative; min-height: 0; }
        #frameWrap { position: absolute; inset: 0; }
        #callFrame { width: 100%; height: 100%; border: 0; background: #000; }

        .state-card {
            position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
            width: min(92%, 480px); text-align: center; background: #111a2e;
            border: 1px solid rgba(255,255,255,.08); border-radius: 24px; padding: 36px 28px;
            box-shadow: 0 20px 50px rgba(0,0,0,.35);
        }
        .state-icon { font-size: 3rem; line-height: 1; margin-bottom: 14px; }
        .btn-go {
            background: linear-gradient(135deg, #10b981, #059669); border: 0; color: #fff; font-weight: 700;
            border-radius: 999px; padding: 12px 28px; font-size: 1rem;
        }
        .btn-go:hover { color: #fff; opacity: .92; }
        .btn-go:disabled { opacity: .6; }
        .pulse { animation: pulse 1.6s ease-in-out infinite; }
        @keyframes pulse { 0%,100% { transform: scale(1); opacity: 1; } 50% { transform: scale(1.12); opacity: .7; } }
    </style>
</head>
<body>

    {{-- ===== top bar ===== --}}
    <div class="topbar">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <span class="brand fs-5"><i class="bi bi-braces-asterisk" style="color:#a78bfa;"></i> MentorAI</span>
            <span class="role-badge">{{ $role === 'tutor' ? 'You are the Tutor' : 'You are the Student' }}</span>
            <span class="info-pill">
                <i class="bi bi-book"></i> {{ $booking->tutor->subject_category ?? 'Class' }}
                @if($booking->topic) &middot; {{ $booking->topic }} @endif
                &middot; {{ $role === 'tutor' ? 'Student: ' . $studentName : 'Tutor: ' . $tutorName }}
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if($role === 'tutor')
                <button class="btn-end d-none" id="endBtn" onclick="endClass()"><i class="bi bi-stop-circle"></i> End class for everyone</button>
            @endif
            <a href="{{ $backUrl }}" class="btn-back"><i class="bi bi-arrow-left"></i> {{ $role === 'tutor' ? 'My Bookings' : 'My Sessions' }}</a>
        </div>
    </div>

    <div class="stage">

        {{-- loading --}}
        <div class="state-card" id="st-loading">
            <div class="spinner-border text-primary mb-3" role="status"></div>
            <h5 class="fw-bold mb-1">Checking class status...</h5>
            <p class="text-secondary mb-0 small">Please wait a moment.</p>
        </div>

        {{-- student: tutor ne abhi start nahi ki --}}
        <div class="state-card d-none" id="st-waiting">
            <div class="state-icon pulse">⏳</div>
            <h4 class="fw-bold">Waiting for {{ $tutorName }}</h4>
            <p class="text-secondary mb-3">Your tutor has not started the class yet. You will be connected <strong>automatically</strong> the moment they start, no need to refresh.</p>
            <div class="spinner-border spinner-border-sm text-secondary" role="status"></div>
            <div class="small text-secondary mt-2">Checking every few seconds...</div>
        </div>

        {{-- tutor: class start karni hai --}}
        <div class="state-card d-none" id="st-notstarted">
            <div class="state-icon">📹</div>
            <h4 class="fw-bold">Ready to start the class?</h4>
            <p class="text-secondary mb-3">
                When you start, <strong>{{ $studentName }}</strong> will get an email saying the class has started and you are waiting.
                Please allow camera and microphone when your browser asks.
            </p>
            <button class="btn-go" id="startBtn" onclick="startClass()"><i class="bi bi-camera-video-fill"></i> Start Class &amp; Notify Student</button>
            <div class="text-danger small mt-3 d-none" id="startError"></div>
        </div>

        {{-- class khatam --}}
        <div class="state-card d-none" id="st-ended">
            <div class="state-icon">✅</div>
            <h4 class="fw-bold">This class has ended</h4>
            <p class="text-secondary mb-3">
                @if($role === 'tutor') You ended the class for everyone. @else The tutor has ended the class. @endif
            </p>
            <a href="{{ $backUrl }}" class="btn-go text-decoration-none d-inline-block">Back to {{ $role === 'tutor' ? 'My Bookings' : 'My Sessions' }}</a>
        </div>

        {{-- error --}}
        <div class="state-card d-none" id="st-error">
            <div class="state-icon">⚠️</div>
            <h5 class="fw-bold">Could not open the video room</h5>
            <p class="text-secondary small" id="errorText">Something went wrong.</p>
            <button class="btn-go" onclick="location.reload()"><i class="bi bi-arrow-repeat"></i> Try again</button>
        </div>

        {{-- live video (Daily Prebuilt) --}}
        <div id="frameWrap" class="d-none">
            <iframe id="callFrame" allow="camera; microphone; fullscreen; display-capture; autoplay" title="MentorAI live class"></iframe>
        </div>
    </div>

<script>
    const ROLE       = @json($role);
    const STATUS_URL = @json(route('video.status', $booking->id));
    const START_URL  = @json(route('video.start', $booking->id));
    const END_URL    = @json(route('video.end', $booking->id));
    const CSRF       = document.querySelector('meta[name="csrf-token"]').content;

    let joined = false;
    let pollTimer = null;

    const STATES = ['loading', 'waiting', 'notstarted', 'ended', 'error'];

    function show(state) {
        STATES.forEach(function (s) {
            document.getElementById('st-' + s).classList.toggle('d-none', s !== state);
        });
        document.getElementById('frameWrap').classList.toggle('d-none', state !== 'live');
        var endBtn = document.getElementById('endBtn');
        if (endBtn) endBtn.classList.toggle('d-none', state !== 'live');
    }

    function showError(msg) {
        document.getElementById('errorText').textContent = msg || 'Something went wrong.';
        show('error');
    }

    function joinCall(url) {
        document.getElementById('callFrame').src = url;
        joined = true;
        show('live');
        startPolling();
    }

    // ---- pehli baar: status + (agar live ho) token ----
    async function firstCheck() {
        try {
            const r = await fetch(STATUS_URL, { headers: { 'Accept': 'application/json' } });
            const d = await r.json();

            if (!d.success) { showError(d.error); return; }

            if (d.live) { joinCall(d.join_url); return; }

            if (ROLE === 'tutor') {
                show('notstarted');
            } else {
                show('waiting');
                startPolling();
            }
        } catch (e) {
            showError('Network error. Please check your internet and try again.');
        }
    }

    // ---- baad mein: halka sa check (token nahi banta) ----
    function startPolling() {
        clearInterval(pollTimer);
        pollTimer = setInterval(poll, 8000);
    }

    async function poll() {
        try {
            const r = await fetch(STATUS_URL + '?check=1', { headers: { 'Accept': 'application/json' } });
            const d = await r.json();
            if (!d.success) return;

            if (!joined && d.live) {
                // tutor ne class start kar di -> student ko turant connect karo
                clearInterval(pollTimer);
                const r2 = await fetch(STATUS_URL, { headers: { 'Accept': 'application/json' } });
                const d2 = await r2.json();
                if (d2.success && d2.live) { joinCall(d2.join_url); } else { startPolling(); }
            } else if (joined && !d.live) {
                // tutor ne class khatam kar di
                clearInterval(pollTimer);
                document.getElementById('callFrame').src = 'about:blank';
                joined = false;
                show('ended');
            }
        } catch (e) { /* agle poll par dobara try */ }
    }

    // ---- TUTOR: start ----
    async function startClass() {
        const btn = document.getElementById('startBtn');
        const err = document.getElementById('startError');
        err.classList.add('d-none');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Starting...';

        try {
            const r = await fetch(START_URL, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' }
            });
            const d = await r.json();

            if (!d.success) {
                err.textContent = d.message || d.error || 'Could not start the class.';
                err.classList.remove('d-none');
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-camera-video-fill"></i> Start Class & Notify Student';
                return;
            }
            show('loading');
            firstCheck();
        } catch (e) {
            err.textContent = 'Network error. Please try again.';
            err.classList.remove('d-none');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-camera-video-fill"></i> Start Class & Notify Student';
        }
    }

    // ---- TUTOR: end ----
    async function endClass() {
        if (!confirm('End the class for everyone? The student will be disconnected.')) return;
        try {
            const r = await fetch(END_URL, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' }
            });
            const d = await r.json();
            if (d.success) {
                clearInterval(pollTimer);
                document.getElementById('callFrame').src = 'about:blank';
                joined = false;
                show('ended');
            } else {
                alert(d.error || 'Could not end the class.');
            }
        } catch (e) {
            alert('Network error. Please try again.');
        }
    }

    show('loading');
    firstCheck();
</script>
</body>
</html>