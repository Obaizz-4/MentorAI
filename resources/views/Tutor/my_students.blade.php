<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MentorAI | My Students</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: #f4f7fc; overflow-x: hidden; }
        .dashboard-wrapper { display: flex; min-height: 100vh; }
        .sidebar { position: fixed; height: 100vh; overflow-y: auto; z-index: 1000; }
        .main-content { margin-left: 280px; flex: 1; padding: 1.8rem 2rem 2rem 2rem; width: calc(100% - 280px); }
        .mobile-top-bar { display: none; background: #fff; padding: 12px 20px; border-bottom: 1px solid #eef2ff; position: sticky; top: 0; z-index: 1020; }
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); z-index: 1050; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 1.2rem; }
            .mobile-top-bar { display: flex; align-items: center; justify-content: space-between; }
            .overlay { position: fixed; inset: 0; background: rgba(0,0,0,.4); z-index: 1040; display: none; }
            .overlay.active { display: block; }
        }

        .bg-soft-gradient { background: linear-gradient(135deg, #eef2ff 0%, #f5f3ff 100%); border: 1px solid #e0e7ff; }
        .dashboard-card { background: #fff; border-radius: 20px; border: 1px solid #eef2ff; box-shadow: 0 4px 18px rgba(79,70,229,.06); }
        .stat-icon { width: 54px; height: 54px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        .chart-box { position: relative; height: 260px; }

        .filter-tabs .btn { border-radius: 50px; font-weight: 600; font-size: .9rem; }
        .filter-tabs .btn.active { background: #4f46e5; color: #fff; border-color: #4f46e5; }

        .student-card { background: #fff; border-radius: 18px; border: 1px solid #eef2ff; padding: 1.1rem 1.25rem; transition: all .2s; }
        .student-card:hover { box-shadow: 0 8px 24px rgba(79,70,229,.12); transform: translateY(-2px); }
        .avatar { width: 52px; height: 52px; border-radius: 50%; background: linear-gradient(135deg, #4f46e5, #a78bfa); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.1rem; flex-shrink: 0; }
        .badge-phase { font-size: .72rem; padding: .35rem .65rem; border-radius: 50px; font-weight: 600; }
        .phase-current  { background: #dcfce7; color: #15803d; }
        .phase-upcoming { background: #dbeafe; color: #1d4ed8; }
        .phase-past     { background: #f1f5f9; color: #475569; }
        .phase-rejected { background: #fee2e2; color: #b91c1c; }
        .phase-cancelled{ background: #ffedd5; color: #c2410c; }
        .phase-overdue  { background: #fef3c7; color: #b45309; }
        .reason-box { background: #fff7ed; border: 1px solid #fed7aa; border-radius: 12px; padding: .6rem .9rem; font-size: .85rem; }
        .mini-stat { font-size: .82rem; color: #64748b; }
        .star-on { color: #fbbf24; } .star-off { color: #cbd5e1; }

        .booking-box { border: 1px solid #e5e7eb; border-radius: 16px; padding: 1rem 1.1rem; background: #fafbff; }
        .booking-box + .booking-box { margin-top: .9rem; }
        .kv { font-size: .85rem; color: #475569; }
        .kv b { color: #0f172a; }
        .review-box { background: #fffbeb; border: 1px solid #fde68a; border-radius: 12px; padding: .7rem .9rem; }
        .complaint-box { background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; padding: .6rem .9rem; font-size: .85rem; }
        .btn-primary-custom { background: #4f46e5; border-color: #4f46e5; color: #fff; border-radius: 50px; font-weight: 600; }
        .btn-primary-custom:hover { background: #4338ca; color: #fff; }
        .empty-state { text-align: center; padding: 3rem 1rem; color: #94a3b8; }
        .empty-state i { font-size: 3rem; }
    </style>
</head>
<body>
<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>

    @include('partials.sidebar-tutor')

    <div class="main-content">
        <div class="mobile-top-bar">
            <button class="btn btn-light border-0" id="menuToggle" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <span class="fw-bold">My Students</span>
        </div>

        {{-- Header --}}
        <div class="bg-soft-gradient p-4 rounded-4 mb-4 d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold mb-1">🎓 My Students</h2>
                <p class="text-secondary mb-0">Current, past and rejected students from all your profiles, with booking details, reviews, complaints and messaging in one place.</p>
            </div>
        </div>

        {{-- Stats --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg">
                <div class="dashboard-card p-3 d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background:#eef2ff;color:#4f46e5;"><i class="bi bi-people-fill"></i></div>
                    <div><h3 class="fw-bold mb-0">{{ $stats['total'] }}</h3><span class="text-secondary small">Total Students</span></div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="dashboard-card p-3 d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background:#dcfce7;color:#15803d;"><i class="bi bi-person-check-fill"></i></div>
                    <div><h3 class="fw-bold mb-0">{{ $stats['current'] }}</h3><span class="text-secondary small">Current Students</span></div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="dashboard-card p-3 d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background:#f1f5f9;color:#475569;"><i class="bi bi-clock-history"></i></div>
                    <div><h3 class="fw-bold mb-0">{{ $stats['past'] }}</h3><span class="text-secondary small">Past Students</span></div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="dashboard-card p-3 d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background:#ffedd5;color:#ea580c;"><i class="bi bi-person-x-fill"></i></div>
                    <div><h3 class="fw-bold mb-0">{{ $stats['rejected'] }}</h3><span class="text-secondary small">Rejected / Cancelled</span></div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="dashboard-card p-3 d-flex align-items-center gap-3">
                    <div class="stat-icon" style="background:#fee2e2;color:#dc2626;"><i class="bi bi-shield-exclamation"></i></div>
                    <div><h3 class="fw-bold mb-0">{{ $stats['complaints'] }}</h3><span class="text-secondary small">Complaints</span></div>
                </div>
            </div>
        </div>

        {{-- Graphs --}}
        <div class="row g-3 mb-4">
            <div class="col-lg-7">
                <div class="dashboard-card p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart-fill text-primary me-1"></i> Students per Profile (Current / Past / Rejected)</h6>
                    <div class="chart-box"><canvas id="chartProfiles"></canvas></div>
                    <p class="text-secondary small mb-0 mt-2"><i class="bi bi-info-circle me-1"></i>Shows how many students are current, past and rejected/cancelled under each profile. One student can appear in several categories, so the bars may add up to more than the total number of students.</p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="dashboard-card p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart-fill text-primary me-1"></i> Current / Past / Rejected</h6>
                    <div class="chart-box"><canvas id="chartStatus"></canvas></div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="dashboard-card p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-graph-up-arrow text-primary me-1"></i> New Students (Last 6 Months)</h6>
                    <div class="chart-box"><canvas id="chartMonthly"></canvas></div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="dashboard-card p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-star-fill text-warning me-1"></i> Average Rating per Profile</h6>
                    <div class="chart-box"><canvas id="chartRating"></canvas></div>
                </div>
            </div>
            <div class="col-12">
                <div class="dashboard-card p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-cash-coin text-success me-1"></i> Top Students by Paid Amount (Rs)</h6>
                    <div class="chart-box" style="height:240px;"><canvas id="chartTop"></canvas></div>
                </div>
            </div>
        </div>

        {{-- Filters --}}
        <div class="dashboard-card p-3 mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-lg-4">
                    <div class="filter-tabs d-flex gap-2" id="statusTabs">
                        <button class="btn btn-outline-secondary btn-sm active" data-status="all">All</button>
                        <button class="btn btn-outline-secondary btn-sm" data-status="current">Current</button>
                        <button class="btn btn-outline-secondary btn-sm" data-status="past">Past</button>
                        <button class="btn btn-outline-secondary btn-sm" data-status="rejected">Rejected</button>
                    </div>
                </div>
                <div class="col-lg-4">
                    <select id="profileFilter" class="form-select form-select-sm rounded-pill">
                        <option value="all">All Profiles</option>
                        @foreach($profiles as $p)
                            <option value="{{ $p->id }}">{{ $p->profile_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-4">
                    <input type="text" id="searchBox" class="form-control form-control-sm rounded-pill" placeholder="Search student name / email / topic...">
                </div>
            </div>
        </div>

        {{-- Students list --}}
        <div class="row g-3" id="studentsList"></div>
        <div id="emptyState" class="empty-state d-none">
            <i class="bi bi-people"></i>
            <p class="mt-2 mb-0">No students found.</p>
        </div>
    </div>
</div>

{{-- ===== Student detail modal ===== --}}
<div class="modal fade" id="studentModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content" style="border-radius:20px;">
            <div class="modal-header border-0 pb-0">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar" id="sdAvatar"></div>
                    <div>
                        <h5 class="fw-bold mb-0" id="sdName"></h5>
                        <small class="text-secondary" id="sdMeta"></small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="sdBody"></div>
            <div class="modal-footer border-0">
                <a href="#" id="sdChatLink" class="btn btn-outline-primary rounded-pill"><i class="bi bi-chat-dots me-1"></i> Open Chat</a>
                <button class="btn btn-light rounded-pill" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- ===== Message modal ===== --}}
<div class="modal fade" id="msgModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:20px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="fw-bold mb-0"><i class="bi bi-send text-primary me-2"></i>Message <span id="msgTo"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <small class="text-secondary d-block mb-2">The booking details are pre-filled. You can edit the message before sending.</small>
                <textarea id="msgText" class="form-control" rows="9" maxlength="5000"></textarea>
                <div id="msgError" class="text-danger small mt-2 d-none"></div>
            </div>
            <div class="modal-footer border-0">
                <button class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary-custom px-4" id="msgSendBtn"><i class="bi bi-send me-1"></i> Send</button>
            </div>
        </div>
    </div>
</div>

{{-- Message sent popup (centered) --}}
<div class="modal fade" id="sentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content text-center p-3" style="border-radius:20px;">
            <div class="modal-body">
                <div class="mx-auto mb-3 d-flex align-items-center justify-content-center"
                     style="width:72px;height:72px;border-radius:50%;background:#dcfce7;color:#16a34a;font-size:2.4rem;">
                    <i class="bi bi-check-lg"></i>
                </div>
                <h5 class="fw-bold mb-1">Message Sent</h5>
                <p class="text-secondary mb-3" id="sentText"></p>
                <div class="d-flex gap-2 justify-content-center">
                    <a href="#" id="sentChatLink" class="btn btn-outline-primary rounded-pill"><i class="bi bi-chat-dots me-1"></i>Open Chat</a>
                    <button class="btn btn-primary-custom px-4" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    /* ============ Server data ============ */
    const STUDENTS = @json($students);
    const CHARTS   = @json($charts);
    const MESSAGES_URL = "{{ url('/tutor/messages') }}";
    const SEND_URL     = "{{ url('/tutor/messages/send') }}";
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;

    /* ============ Helpers ============ */
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
        document.getElementById('mobileOverlay').classList.toggle('active');
    }
    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }
    function initials(n) { return (n || '?').split(' ').map(w => w[0]).slice(0, 2).join('').toUpperCase(); }
    function stars(r) {
        let h = '';
        for (let i = 1; i <= 5; i++) h += `<i class="bi bi-star-fill ${i <= r ? 'star-on' : 'star-off'}"></i>`;
        return h;
    }
    function phaseBadge(p) {
        const map = {
            current: ['phase-current', 'Current'], upcoming: ['phase-upcoming', 'Upcoming'],
            past: ['phase-past', 'Past'], rejected: ['phase-rejected', 'Rejected'],
            cancelled: ['phase-cancelled', 'Cancelled'], overdue: ['phase-overdue', 'Awaiting completion'],
            completed_early: ['phase-past', 'Completed']
        };
        const [cls, txt] = map[p] || map.past;
        return `<span class="badge-phase ${cls}">${txt}</span>`;
    }
    function showSentPopup(studentId) {
        const s = STUDENTS.find(x => x.id === studentId);
        document.getElementById('sentText').textContent = 'Your message has been sent to ' + (s ? s.name : 'the student') + '.';
        document.getElementById('sentChatLink').href = MESSAGES_URL + '?chat_with=' + studentId;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('sentModal')).show();
    }

    /* ============ Filters + list ============ */
    let fStatus = 'all', fProfile = 'all', fSearch = '';

    // Profile + tab filter ke hisab se student ki bookings
    // Current = approved + end_date nahi guzri | Past = completed + end_date guzri | Rejected = rejected/cancelled
    function bookingsFor(s) {
        let bs = fProfile === 'all' ? s.bookings : s.bookings.filter(b => String(b.profile_id) === String(fProfile));
        if (fStatus === 'current')  bs = bs.filter(b => b.phase === 'current' || b.phase === 'upcoming');
        if (fStatus === 'past')     bs = bs.filter(b => b.phase === 'past');
        if (fStatus === 'rejected') bs = bs.filter(b => b.phase === 'rejected' || b.phase === 'cancelled');
        return bs;
    }

    function renderList() {
        const list = document.getElementById('studentsList');
        const q = fSearch.trim().toLowerCase();

        const rows = STUDENTS.filter(s => {
            const bs = bookingsFor(s);
            if (!bs.length) return false;
            if (q) {
                const hay = (s.name + ' ' + s.email + ' ' + bs.map(b => b.topic + ' ' + b.profile_name).join(' ')).toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });

        document.getElementById('emptyState').classList.toggle('d-none', rows.length > 0);

        list.innerHTML = rows.map(s => {
            const bs = bookingsFor(s);
            const latest = bs[0];
            const st = latest.phase;
            return `
            <div class="col-md-6 col-xl-4">
              <div class="student-card h-100 d-flex flex-column">
                <div class="d-flex align-items-center gap-3 mb-2">
                  <div class="avatar">${esc(initials(s.name))}</div>
                  <div class="flex-grow-1 overflow-hidden">
                    <div class="fw-bold text-truncate">${esc(s.name)}</div>
                    <div class="mini-stat text-truncate">${esc(s.email)}</div>
                  </div>
                  ${phaseBadge(st)}
                </div>
                <div class="mini-stat mb-1"><i class="bi bi-journal-text me-1"></i>Latest: <b class="text-dark">${esc(latest.topic)}</b></div>
                <div class="mini-stat mb-1"><i class="bi bi-person-badge me-1"></i>${esc(latest.profile_name)}</div>
                <div class="mini-stat mb-2"><i class="bi bi-calendar-range me-1"></i>${esc(latest.start_date)} → ${esc(latest.end_date)}</div>
                ${(latest.phase === 'rejected' || latest.phase === 'cancelled') && latest.cancellation_reason
                    ? `<div class="reason-box mb-2 text-truncate" title="${esc(latest.cancellation_reason)}"><i class="bi bi-info-circle me-1"></i>${esc(latest.cancellation_reason)}</div>` : ''}
                <div class="d-flex flex-wrap gap-3 mini-stat mb-3">
                  <span><i class="bi bi-collection me-1"></i>${bs.length} booking${bs.length > 1 ? 's' : ''}</span>
                  <span>${s.avg_rating ? '<i class="bi bi-star-fill star-on me-1"></i>' + s.avg_rating : '<i class="bi bi-star me-1"></i>No review'}</span>
                  <span class="${s.complaints ? 'text-danger' : ''}"><i class="bi bi-shield-exclamation me-1"></i>${s.complaints}</span>
                </div>
                <div class="mt-auto d-flex gap-2">
                  <button class="btn btn-primary-custom btn-sm flex-fill" onclick="openStudent(${s.id})"><i class="bi bi-eye me-1"></i>Details</button>
                  <button class="btn btn-outline-primary btn-sm rounded-pill flex-fill" onclick="openMessage(${s.id}, ${latest.id})"><i class="bi bi-chat-dots me-1"></i>Message</button>
                </div>
              </div>
            </div>`;
        }).join('');
    }

    document.querySelectorAll('#statusTabs .btn').forEach(btn => btn.addEventListener('click', () => {
        document.querySelectorAll('#statusTabs .btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        fStatus = btn.dataset.status;
        renderList();
    }));
    document.getElementById('profileFilter').addEventListener('change', e => { fProfile = e.target.value; renderList(); });
    document.getElementById('searchBox').addEventListener('input', e => { fSearch = e.target.value; renderList(); });

    /* ============ Student detail modal ============ */
    function openStudent(id) {
        const s = STUDENTS.find(x => x.id === id);
        if (!s) return;

        // Sirf active tab (+ profile filter) ki bookings dikhao
        const bs = bookingsFor(s);
        const tabLabel = { all: 'All bookings', current: 'Current bookings', past: 'Past bookings', rejected: 'Rejected / Cancelled bookings' }[fStatus];
        const ratings = bs.filter(b => b.review).map(b => b.review.rating);
        const avgRating = ratings.length ? (ratings.reduce((a, c) => a + c, 0) / ratings.length).toFixed(1) : null;
        const complaintsTotal = bs.reduce((n, b) => n + b.complaints.length, 0);
        const paidTotal = bs.filter(b => b.payment_status === 'paid').reduce((n, b) => n + Number(b.amount), 0);

        document.getElementById('sdAvatar').textContent = initials(s.name);
        document.getElementById('sdName').textContent = s.name;
        document.getElementById('sdMeta').textContent = s.email + (s.level ? ' • ' + s.level : '') + ' • ' + tabLabel;
        document.getElementById('sdChatLink').href = MESSAGES_URL + '?chat_with=' + s.id;

        let html = `
          <div class="row g-2 mb-3 text-center">
            <div class="col-3"><div class="booking-box py-2"><div class="fw-bold">${bs.length}</div><small class="text-secondary">Bookings</small></div></div>
            <div class="col-3"><div class="booking-box py-2"><div class="fw-bold">${avgRating ?? '—'}</div><small class="text-secondary">Avg Rating</small></div></div>
            <div class="col-3"><div class="booking-box py-2"><div class="fw-bold">${complaintsTotal}</div><small class="text-secondary">Complaints</small></div></div>
            <div class="col-3"><div class="booking-box py-2"><div class="fw-bold">Rs ${paidTotal.toLocaleString()}</div><small class="text-secondary">Paid</small></div></div>
          </div>`;
        if (s.goal) html += `<p class="kv mb-3"><i class="bi bi-bullseye me-1"></i>Learning goal: <b>${esc(s.goal)}</b></p>`;

        html += bs.map(b => `
          <div class="booking-box">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
              <div>
                <div class="fw-bold">${esc(b.topic)}</div>
                <div class="kv"><i class="bi bi-person-badge me-1"></i>${esc(b.profile_name)}</div>
              </div>
              <div class="text-end">${phaseBadge(b.phase)}
                <div class="kv mt-1">Booking #${b.id}</div></div>
            </div>
            <div class="row g-2 kv mb-2">
              <div class="col-sm-6"><i class="bi bi-calendar-event me-1"></i>Start: <b>${esc(b.start_date)}</b></div>
              <div class="col-sm-6"><i class="bi bi-calendar-check me-1"></i>End: <b>${esc(b.end_date)}</b></div>
              <div class="col-sm-6"><i class="bi bi-hourglass-split me-1"></i>Duration: <b>${esc(b.duration)}</b> (${b.total_days} days)</div>
              <div class="col-sm-6"><i class="bi bi-cash me-1"></i>Amount: <b>Rs ${Number(b.amount).toLocaleString()}</b> • ${esc(b.payment_status || '')}</div>
            </div>
            ${b.message ? `<div class="kv mb-2"><i class="bi bi-chat-quote me-1"></i>Student note: <i>${esc(b.message)}</i></div>` : ''}

            ${(b.phase === 'rejected' || b.phase === 'cancelled') ? `
                <div class="reason-box mb-2">
                  <b><i class="bi bi-x-circle me-1"></i>${b.phase === 'rejected' ? 'Rejected' : 'Cancelled'}${b.cancelled_by ? ' by ' + esc(b.cancelled_by) : ''}${b.closed_at ? ' on ' + esc(b.closed_at) : ''}</b>
                  <div class="kv mt-1">Reason: ${b.cancellation_reason ? esc(b.cancellation_reason) : '<i>No reason given</i>'}</div>
                </div>` : ''}

            ${(b.phase === 'rejected' || b.phase === 'cancelled') ? '' : (b.review
                ? `<div class="review-box mb-2">
                     <div class="d-flex justify-content-between"><span>${stars(b.review.rating)}</span><small class="text-secondary">${esc(b.review.date)}</small></div>
                     <div class="kv mt-1">${b.review.text ? esc(b.review.text) : '<i>Rating only, no written review</i>'}</div>
                   </div>`
                : `<div class="kv mb-2 text-secondary"><i class="bi bi-star me-1"></i>No review yet</div>`)}

            ${b.complaints.length ? b.complaints.map(c => `
                <div class="complaint-box mb-2">
                  <div class="d-flex justify-content-between flex-wrap">
                    <b><i class="bi bi-shield-exclamation me-1"></i>${esc(c.no || ('#' + c.id))}: ${esc(c.subject)}</b>
                    <span class="badge text-bg-light border">${esc(c.status)}</span>
                  </div>
                  <div class="kv">${esc(c.category)} • filed by ${esc(c.by)} • ${esc(c.date)}
                    • <a href="${c.url}">View</a></div>
                </div>`).join('') : ''}

            <div class="d-flex flex-wrap gap-2 mt-2">
              <button class="btn btn-primary-custom btn-sm" onclick="openMessage(${s.id}, ${b.id})"><i class="bi bi-send me-1"></i>Message about this booking</button>
              ${(b.phase === 'rejected' || b.phase === 'cancelled') ? '' : `<a class="btn btn-outline-danger btn-sm rounded-pill" href="${b.complaint_url}"><i class="bi bi-flag me-1"></i>File complaint</a>`}
            </div>
          </div>`).join('');

        document.getElementById('sdBody').innerHTML = html;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('studentModal')).show();
    }

    /* ============ Message modal ============ */
    let msgCtx = null; // {studentId, bookingId, profileId}

    function openMessage(studentId, bookingId) {
        const s = STUDENTS.find(x => x.id === studentId);
        const b = s && s.bookings.find(x => x.id === bookingId);
        if (!s || !b) return;
        msgCtx = { studentId, bookingId, profileId: b.profile_id };

        const lines = [
            `Hi ${s.name},`,
            ``,
            `Regarding your booking:`,
            `• Profile: ${b.profile_name}`,
            `• Topic: ${b.topic}`,
            `• Start date: ${b.start_date}`,
            `• End date: ${b.end_date}`,
            `• Duration: ${b.duration} (${b.total_days} days)`,
            `• Booking #: ${b.id}`,
        ];
        if (b.review) lines.push(`• Your review: ${b.review.rating}/5${b.review.text ? ' - "' + b.review.text + '"' : ''}`);
        if ((b.phase === 'rejected' || b.phase === 'cancelled') && b.cancellation_reason)
            lines.push(`• ${b.phase === 'rejected' ? 'Rejection' : 'Cancellation'} reason: ${b.cancellation_reason}`);
        if (b.complaints.length) lines.push(`• Complaint: ${b.complaints.map(c => (c.no || '#' + c.id) + ' (' + c.status + ')').join(', ')}`);
        lines.push(``, `Message: `);

        document.getElementById('msgTo').textContent = s.name;
        document.getElementById('msgText').value = lines.join('\n');
        document.getElementById('msgError').classList.add('d-none');

        // Agar detail modal khula hai to pehle band karo
        const sm = bootstrap.Modal.getInstance(document.getElementById('studentModal'));
        if (sm) sm.hide();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('msgModal')).show();
    }

    document.getElementById('msgSendBtn').addEventListener('click', async function () {
        if (!msgCtx) return;
        const text = document.getElementById('msgText').value.trim();
        const err = document.getElementById('msgError');
        if (!text) { err.textContent = 'Please write a message.'; err.classList.remove('d-none'); return; }

        this.disabled = true;
        try {
            const res = await fetch(SEND_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: JSON.stringify({ to_user_id: msgCtx.studentId, message: text, tutor_id: msgCtx.profileId })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                const msgEl = document.getElementById('msgModal');
                const sentTo = msgCtx.studentId;
                // Show the centered popup only after the message modal is fully closed
                msgEl.addEventListener('hidden.bs.modal', () => showSentPopup(sentTo), { once: true });
                bootstrap.Modal.getInstance(msgEl).hide();
            } else {
                err.textContent = data.message || data.error || 'The message could not be sent.';
                err.classList.remove('d-none');
            }
        } catch (e) {
            err.textContent = 'Network error. Please try again.';
            err.classList.remove('d-none');
        } finally {
            this.disabled = false;
        }
    });

    /* ============ Charts ============ */
    function buildCharts() {
        const pp = CHARTS.perProfile;

        new Chart(document.getElementById('chartProfiles'), {
            type: 'bar',
            data: {
                labels: pp.map(p => p.name),
                datasets: [
                    { label: 'Current', data: pp.map(p => p.current), backgroundColor: '#4f46e5', borderRadius: 6 },
                    { label: 'Past',    data: pp.map(p => p.past),    backgroundColor: '#cbd5e1', borderRadius: 6 },
                    { label: 'Rejected / Cancelled', data: pp.map(p => p.rejected), backgroundColor: '#f87171', borderRadius: 6 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { tooltip: { callbacks: { label: c => ` ${c.dataset.label}: ${c.parsed.y} student${c.parsed.y === 1 ? '' : 's'}` } } },
                scales: {
                    x: { title: { display: true, text: 'Profiles' } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Number of students' } }
                }
            }
        });

        new Chart(document.getElementById('chartStatus'), {
            type: 'doughnut',
            data: { labels: ['Current', 'Past', 'Rejected / Cancelled'], datasets: [{ data: CHARTS.status, backgroundColor: ['#4f46e5', '#cbd5e1', '#f87171'], borderWidth: 0 }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '65%', plugins: { legend: { position: 'bottom' } } }
        });

        new Chart(document.getElementById('chartMonthly'), {
            type: 'line',
            data: {
                labels: CHARTS.monthly.labels,
                datasets: [{ label: 'New students', data: CHARTS.monthly.data, borderColor: '#4f46e5',
                    backgroundColor: 'rgba(79,70,229,.12)', fill: true, tension: .35, pointRadius: 4 }]
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
        });

        new Chart(document.getElementById('chartRating'), {
            type: 'bar',
            data: {
                labels: pp.map(p => p.name),
                datasets: [{ label: 'Avg rating', data: pp.map(p => p.rating), backgroundColor: '#fbbf24', borderRadius: 6 }]
            },
            options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                scales: { x: { min: 0, max: 5 } }, plugins: { legend: { display: false } } }
        });

        new Chart(document.getElementById('chartTop'), {
            type: 'bar',
            data: {
                labels: CHARTS.topStudents.labels,
                datasets: [{ label: 'Paid (Rs)', data: CHARTS.topStudents.data, backgroundColor: '#22c55e', borderRadius: 6 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } } }
        });
    }

    document.addEventListener('DOMContentLoaded', () => { renderList(); buildCharts(); });

    document.addEventListener('click', function (e) {
        const sb = document.getElementById('sidebar'), mb = document.getElementById('menuToggle');
        if (window.innerWidth <= 992 && sb.classList.contains('open') && !sb.contains(e.target) && !mb?.contains(e.target)) toggleSidebar();
    });
</script>
</body>
</html>