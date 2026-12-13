<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Booking Requests | MentorAI Tutor</title>

    <!-- Bootstrap 5 + Icons + Fonts -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --brand-1: #4f46e5;
            --brand-2: #7c3aed;
            --brand-soft: #eef2ff;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e8ecf3;
        }

        * { font-family: 'Inter', sans-serif; }

        body {
            background: #f4f6fb;
            background-image:
                radial-gradient(1200px 600px at 100% -10%, rgba(124,58,237,0.10), transparent 60%),
                radial-gradient(1000px 500px at -10% 10%, rgba(79,70,229,0.08), transparent 55%);
            overflow-x: hidden;
            color: var(--ink);
        }

        .dashboard-wrapper { display: flex; min-height: 100vh; }

        /* Sidebar untouched */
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

        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 1.6rem 2rem 2.5rem 2rem;
            width: calc(100% - 280px);
        }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); position: fixed; transition: transform 0.3s ease; z-index: 1050; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 1rem; }
            .mobile-top-bar {
                display: flex !important;
                align-items: center;
                justify-content: space-between;
                background: white;
                padding: 12px 16px;
                position: sticky;
                top: 0;
                z-index: 1020;
                border-radius: 16px;
                margin-bottom: 1rem;
                box-shadow: 0 6px 20px -10px rgba(15,23,42,0.25);
            }
            .overlay {
                position: fixed; inset: 0; background: rgba(2,6,23,0.55);
                backdrop-filter: blur(4px); z-index: 1040; display: none;
            }
            .overlay.active { display: block; }
        }

        /* Header */
        .page-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.4rem; }
        .page-head h2 {
            font-weight: 800; letter-spacing: -0.02em; margin: 0;
            background: linear-gradient(135deg, #0f172a, #4f46e5 90%);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
        }
        .page-head p { margin: .25rem 0 0; color: var(--muted); }
        .head-pill {
            display: inline-flex; align-items: center; gap: .5rem;
            background: #fff; border: 1px solid var(--line);
            padding: .55rem .9rem; border-radius: 999px; font-weight: 600; font-size: .82rem;
            box-shadow: 0 6px 18px -12px rgba(15,23,42,.4);
        }
        .head-pill .dot { width: 8px; height: 8px; border-radius: 50%; background: #f59e0b; box-shadow: 0 0 0 4px rgba(245,158,11,.18); }

        /* Stats */
        .stat-card {
            position: relative; background: #fff; border-radius: 20px; padding: 1.25rem 1.4rem;
            border: 1px solid var(--line); transition: all .3s ease; overflow: hidden;
            box-shadow: 0 8px 24px -20px rgba(15,23,42,.5);
        }
        .stat-card::after {
            content: ""; position: absolute; inset: auto -30% -60% auto; width: 180px; height: 180px;
            border-radius: 50%; opacity: .12; background: currentColor; transition: .4s ease;
        }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 18px 40px -24px rgba(79,70,229,.55); }
        .stat-card:hover::after { transform: scale(1.15); }
        .stat-ico {
            width: 44px; height: 44px; border-radius: 14px; display: grid; place-items: center;
            font-size: 1.25rem; margin-bottom: .9rem;
        }
        .stat-card.c-warn  { color: #f59e0b; }
        .stat-card.c-ok    { color: #10b981; }
        .stat-card.c-brand { color: #4f46e5; }
        .stat-card.c-warn  .stat-ico { background: #fff7e6; }
        .stat-card.c-ok    .stat-ico { background: #e8faf1; }
        .stat-card.c-brand .stat-ico { background: #eef2ff; }
        .stat-number { font-size: 2rem; font-weight: 800; letter-spacing: -.03em; color: var(--ink); line-height: 1; }
        .stat-label { font-size: .8rem; color: var(--muted); font-weight: 500; margin-top: .35rem; }

        /* Request cards */
        .request-card {
            background: #fff; border-radius: 22px; border: 1px solid var(--line);
            box-shadow: 0 10px 30px -22px rgba(15,23,42,.55);
            transition: all .3s ease; overflow: hidden; margin-bottom: 1.25rem; position: relative;
        }
        .request-card::before {
            content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
            background: linear-gradient(180deg, #f59e0b, #fb923c);
        }
        .request-card:hover { transform: translateY(-3px); box-shadow: 0 26px 50px -26px rgba(79,70,229,.45); }

        .request-header {
            padding: 1rem 1.4rem 1rem 1.6rem;
            display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap;
            background: linear-gradient(90deg, rgba(79,70,229,0.06), rgba(124,58,237,0.03));
            border-bottom: 1px solid var(--line);
        }
        .req-id { display: flex; align-items: center; gap: .65rem; font-weight: 700; color: var(--ink); }
        .req-id .avatar {
            width: 34px; height: 34px; border-radius: 11px; display: grid; place-items: center;
            background: linear-gradient(135deg, var(--brand-1), var(--brand-2)); color: #fff; font-size: .85rem;
        }
        .badge-requested {
            display: inline-flex; align-items: center; gap: .35rem;
            background: #fff7e6; color: #b45309; border: 1px solid #fde8c3;
            padding: 5px 12px; border-radius: 999px; font-size: .72rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: .03em;
        }

        .field-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: #94a3b8; font-weight: 600; margin-bottom: .15rem; }
        .field-value { font-weight: 600; color: var(--ink); font-size: .93rem; word-break: break-word; }
        .field-value.amount { color: var(--brand-1); font-weight: 800; }
        .topic-box { background: #f8fafc; border: 1px dashed var(--line); border-radius: 12px; padding: .6rem .85rem; color: #334155; font-size: .9rem; }

        /* Buttons */
        .btn-accept, .btn-reject, .btn-view {
            border: none; font-weight: 600; border-radius: 12px; padding: 9px 18px;
            font-size: .87rem; transition: all .25s ease; display: inline-flex; align-items: center; justify-content: center; gap: .4rem;
        }
        .btn-accept { background: linear-gradient(135deg, #10b981, #059669); color: #fff; box-shadow: 0 8px 18px -12px rgba(16,185,129,.9); }
        .btn-accept:hover { transform: translateY(-2px); box-shadow: 0 12px 22px -10px rgba(16,185,129,.85); color: #fff; }
        .btn-reject { background: #fff1f2; color: #e11d48; border: 1px solid #fecdd3; }
        .btn-reject:hover { background: linear-gradient(135deg, #ef4444, #dc2626); color: #fff; border-color: transparent; transform: translateY(-2px); }
        .btn-view { background: #f1f5f9; color: #334155; border: 1px solid var(--line); }
        .btn-view:hover { background: var(--brand-1); border-color: var(--brand-1); color: #fff; transform: translateY(-2px); }
        .btn-accept:disabled, .btn-reject:disabled { opacity: .55; cursor: not-allowed; transform: none !important; box-shadow: none; }

        /* Modal */
        .detail-modal .modal-content { border-radius: 24px; border: none; overflow: hidden; box-shadow: 0 40px 80px -30px rgba(15,23,42,.6); }
        .detail-modal .modal-header {
            background: linear-gradient(135deg, var(--brand-1), var(--brand-2));
            color: #fff; border: none; padding: 1.3rem 1.5rem;
        }
        .info-block { background: #f8fafc; border: 1px solid var(--line); border-radius: 16px; padding: 1rem 1.15rem; margin-bottom: .9rem; }
        .info-label { font-weight: 700; color: var(--ink); margin-bottom: .55rem; font-size: .9rem; display: flex; align-items: center; gap: .5rem; }
        .info-value p { margin-bottom: .35rem; color: #475569; font-size: .9rem; }
        .info-value p:last-child { margin-bottom: 0; }

        /* Empty */
        .empty-state {
            text-align: center; padding: 4rem 1.5rem; background: #fff; border-radius: 28px; border: 1px solid var(--line);
            box-shadow: 0 20px 50px -35px rgba(15,23,42,.5);
        }
        .empty-ico {
            width: 96px; height: 96px; margin: 0 auto 1.2rem; border-radius: 28px; display: grid; place-items: center;
            background: linear-gradient(135deg, #eef2ff, #f5f3ff); color: var(--brand-1); font-size: 2.4rem;
        }

        /* Loading */
        .loading {
            display: none; position: fixed; inset: 0; background: rgba(2,6,23,.65); backdrop-filter: blur(8px);
            z-index: 9999; justify-content: center; align-items: center;
        }
        .loading.active { display: flex; }
        .spinner-custom {
            width: 56px; height: 56px; border: 4px solid rgba(255,255,255,.2);
            border-top-color: var(--brand-1); border-right-color: var(--brand-2);
            border-radius: 50%; animation: spin .8s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        .custom-swal { border-radius: 24px !important; font-family: 'Inter', sans-serif !important; }
        .custom-swal .swal2-title { font-weight: 700 !important; }
        .custom-swal .swal2-confirm { border-radius: 40px !important; padding: 11px 24px !important; font-weight: 600 !important; }
        .custom-swal .swal2-cancel { border-radius: 40px !important; padding: 11px 24px !important; font-weight: 600 !important; }

        .fade-up { animation: fadeUp .45s ease both; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar (unchanged) -->
    @include('partials.sidebar-tutor')

    <!-- Main Content -->
    <div class="main-content">
        <div class="mobile-top-bar" style="display: none;">
            <button class="btn btn-light border-0 shadow-sm" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <div class="d-flex gap-2">
                <img src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=4f46e5&color=fff&size=36" class="rounded-circle" width="36" height="36">
            </div>
        </div>

        <!-- Page Header -->
        <div class="page-head fade-up">
            <div>
                <h2>Booking Requests</h2>
                <p>Review and manage student booking requests</p>
            </div>
            <div class="head-pill">
                <span class="dot"></span>
                <span>{{ $totalRequests }} pending</span>
            </div>
        </div>

        <!-- Stats Section -->
        <div class="row g-3 g-md-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card c-warn fade-up" style="animation-delay:.05s">
                    <div class="stat-ico"><i class="bi bi-clock-history"></i></div>
                    <div class="stat-number">{{ $totalRequests }}</div>
                    <div class="stat-label">Pending Requests</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card c-ok fade-up" style="animation-delay:.1s">
                    <div class="stat-ico"><i class="bi bi-check-circle-fill"></i></div>
                    <div class="stat-number">{{ $totalApproved }}</div>
                    <div class="stat-label">Approved Bookings</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card c-brand fade-up" style="animation-delay:.15s">
                    <div class="stat-ico"><i class="bi bi-trophy-fill"></i></div>
                    <div class="stat-number">{{ $totalCompleted }}</div>
                    <div class="stat-label">Completed Sessions</div>
                </div>
            </div>
        </div>

        <!-- Booking Requests List -->
        @if($bookingRequests->isEmpty())
            <div class="empty-state fade-up">
                <div class="empty-ico"><i class="bi bi-inbox"></i></div>
                <h4 class="fw-bold mb-2">No Booking Requests</h4>
                <p class="text-secondary mb-0">You don't have any pending booking requests at the moment.</p>
            </div>
        @else
            @foreach($bookingRequests as $request)
            <div class="request-card fade-up" id="request-{{ $request->id }}" data-booking-id="{{ $request->id }}" style="animation-delay:{{ $loop->index * 0.04 }}s">
                <div class="request-header">
                    <div class="req-id">
                        <div class="avatar"><i class="bi bi-calendar-check"></i></div>
                        <span>Request #{{ $request->id }}</span>
                    </div>
                    <span class="badge-requested"><i class="bi bi-hourglass-split"></i> {{ ucfirst($request->status) }}</span>
                </div>
                <div class="p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <div class="field-label">Student Name</div>
                                    <div class="field-value">{{ $request->student->name }}</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="field-label">Student Email</div>
                                    <div class="field-value">{{ $request->student->email }}</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="field-label">Tutor Profile</div>
                                    <div class="field-value">{{ $request->tutor->profile_name }}</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="field-label">Subject</div>
                                    <div class="field-value">{{ $request->tutor->subject_category }}</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="field-label">Duration</div>
                                    <div class="field-value">{{ $request->duration_display }}</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="field-label">Total Amount</div>
                                    <div class="field-value amount">${{ number_format($request->total_amount, 2) }}</div>
                                </div>
                                <div class="col-12">
                                    <div class="field-label">Topic</div>
                                    <div class="topic-box">{{ $request->topic }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex flex-column gap-2 mt-2 mt-md-0">
                                <button class="btn-view w-100" onclick="viewBookingDetails({{ $request->id }})">
                                    <i class="bi bi-eye"></i> View Details
                                </button>
                                <button class="btn-accept w-100" onclick="acceptBooking({{ $request->id }})" id="accept-btn-{{ $request->id }}">
                                    <i class="bi bi-check-circle"></i> Accept Request
                                </button>
                                <button class="btn-reject w-100" onclick="rejectBooking({{ $request->id }})" id="reject-btn-{{ $request->id }}">
                                    <i class="bi bi-x-circle"></i> Reject Request
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        @endif
    </div>
</div>

<!-- Loading Spinner -->
<div class="loading" id="loading">
    <div class="spinner-custom"></div>
</div>

<!-- Booking Details Modal -->
<div class="modal fade detail-modal" id="bookingDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-info-circle me-2"></i>Booking Request Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4" id="detailContent">
                <!-- Dynamic content -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
let detailModal;
let processingRequests = new Set();

document.addEventListener('DOMContentLoaded', function() {
    detailModal = new bootstrap.Modal(document.getElementById('bookingDetailModal'));
});

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobileOverlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
}

function showLoading() { document.getElementById('loading').classList.add('active'); }
function hideLoading() { document.getElementById('loading').classList.remove('active'); }

function viewBookingDetails(bookingId) {
    showLoading();
    fetch(`/tutor/booking-details/${bookingId}`, {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayBookingDetails(data);
            detailModal.show();
        } else {
            Swal.fire({ title: 'Error!', text: data.error || 'Failed to load details', icon: 'error', confirmButtonText: 'OK', customClass: { popup: 'custom-swal' } });
        }
        hideLoading();
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({ title: 'Error!', text: 'An error occurred. Please try again.', icon: 'error', confirmButtonText: 'OK', customClass: { popup: 'custom-swal' } });
        hideLoading();
    });
}

function displayBookingDetails(data) {
    const booking = data.booking;
    const student = data.student;
    const tutorProfile = data.tutor_profile;
    const startDate = new Date(booking.start_date);
    const endDate = new Date(booking.end_date);

    const content = `
        <div class="info-block">
            <div class="info-label"><i class="bi bi-person-circle text-primary"></i>Student Information</div>
            <div class="info-value">
                <p><strong>Name:</strong> ${escapeHtml(student.name)}</p>
                <p><strong>Email:</strong> ${escapeHtml(student.email)}</p>
                <p><strong>Role:</strong> ${escapeHtml(student.role)}</p>
            </div>
        </div>
        <div class="info-block">
            <div class="info-label"><i class="bi bi-mortarboard text-primary"></i>Tutor Profile</div>
            <div class="info-value">
                <p><strong>Profile Name:</strong> ${escapeHtml(tutorProfile.profile_name)}</p>
                <p><strong>Subject Category:</strong> ${escapeHtml(tutorProfile.subject_category)}</p>
                <p><strong>Specialization:</strong> ${escapeHtml(tutorProfile.specialization || 'General')}</p>
            </div>
        </div>
        <div class="info-block">
            <div class="info-label"><i class="bi bi-calendar-range text-primary"></i>Booking Details</div>
            <div class="info-value">
                <p><strong>Start Date:</strong> ${startDate.toLocaleDateString()}</p>
                <p><strong>End Date:</strong> ${endDate.toLocaleDateString()}</p>
                <p><strong>Duration:</strong> ${escapeHtml(booking.duration_display)} (${booking.total_days} days)</p>
                <p><strong>Topic:</strong> ${escapeHtml(booking.topic)}</p>
                <p><strong>Total Amount:</strong> <span class="text-primary fw-bold">$${parseFloat(booking.total_amount).toFixed(2)}</span></p>
            </div>
        </div>
        ${booking.message ? `
        <div class="info-block">
            <div class="info-label"><i class="bi bi-chat-dots text-primary"></i>Student Message</div>
            <div class="info-value"><p class="mb-0">${escapeHtml(booking.message)}</p></div>
        </div>` : ''}
        <div class="info-block mb-0">
            <div class="info-label"><i class="bi bi-info-circle text-primary"></i>Request Information</div>
            <div class="info-value">
                <p><strong>Request ID:</strong> #${booking.id}</p>
                <p><strong>Status:</strong> <span class="badge bg-warning">${booking.status.toUpperCase()}</span></p>
                <p class="mb-0"><strong>Requested On:</strong> ${new Date(booking.created_at).toLocaleString()}</p>
            </div>
        </div>
    `;
    document.getElementById('detailContent').innerHTML = content;
}

function acceptBooking(bookingId) {
    if (processingRequests.has(bookingId)) return;

    Swal.fire({
        title: 'Accept Booking Request?',
        html: `<div style="text-align: left;">
                <p>Are you sure you want to accept this booking request?</p>
                <p class="text-muted small mt-2">Note: Once accepted, your profile will be marked as booked for the selected duration.</p>
            </div>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#10b981',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Accept!',
        cancelButtonText: 'Cancel',
        customClass: { popup: 'custom-swal' }
    }).then((result) => {
        if (result.isConfirmed) {
            sendAccept(bookingId, false);
        }
    });
}

// confirmAfterBooked = true tab hota hai jab tutor "profile already booked" warning par Continue dabata hai
function sendAccept(bookingId, confirmAfterBooked) {
    if (processingRequests.has(bookingId)) return;

    disableBookingButtons(bookingId, true);
    processingRequests.add(bookingId);
    showLoading();

    fetch(`/tutor/booking-accept/${bookingId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ confirm_after_booked: confirmAfterBooked ? 1 : 0 })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        processingRequests.delete(bookingId);
        if (data.success) {
            Swal.fire({ title: 'Success!', text: data.message, icon: 'success', confirmButtonText: 'OK', customClass: { popup: 'custom-swal' } })
                .then(() => removeRequestCard(bookingId));
        } else if (data.needs_confirm) {
            // Profile abhi kisi aur booking me hai, yeh request us ke baad ki hai -> warning + continue
            disableBookingButtons(bookingId, false);
            Swal.fire({
                title: 'Profile Already Booked',
                html: `<div style="text-align: left;">
                        <p>This profile is already booked until <strong>${escapeHtml(data.booked_until_label)}</strong>.</p>
                        <p class="mt-2">This new booking starts on <strong>${escapeHtml(data.starts_on_label)}</strong>, after your current booking ends.</p>
                        <p class="text-muted mt-2">If you want to accept this booking for after that date, press Continue.</p>
                    </div>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Continue & Accept',
                cancelButtonText: 'Cancel',
                customClass: { popup: 'custom-swal' }
            }).then((res) => {
                if (res.isConfirmed) {
                    sendAccept(bookingId, true);
                }
            });
        } else if (data.already_booked) {
            Swal.fire({
                title: 'Profile Already Booked!',
                html: `<div style="text-align: left;">
                        <p>This tutor profile is already booked for the selected period.</p>
                        <p class="mt-2"><strong>The profile is booked until:</strong> ${data.existing_booking_end_date}</p>
                        <p class="text-muted mt-2">Please select a different date range or contact the student to reschedule.</p>
                    </div>`,
                icon: 'warning',
                confirmButtonText: 'Got it',
                customClass: { popup: 'custom-swal' }
            });
            disableBookingButtons(bookingId, false);
        } else {
            Swal.fire({ title: 'Error!', text: data.error || 'Failed to accept booking', icon: 'error', confirmButtonText: 'OK', customClass: { popup: 'custom-swal' } });
            disableBookingButtons(bookingId, false);
        }
    })
    .catch(error => {
        hideLoading();
        processingRequests.delete(bookingId);
        console.error('Error:', error);
        Swal.fire({ title: 'Error!', text: 'An error occurred. Please try again.', icon: 'error', confirmButtonText: 'OK', customClass: { popup: 'custom-swal' } });
        disableBookingButtons(bookingId, false);
    });
}

function rejectBooking(bookingId) {
    if (processingRequests.has(bookingId)) return;

    Swal.fire({
        title: 'Reject Booking Request',
        html: `<div style="text-align: left;">
                <p>Please provide a reason for rejection:</p>
                <textarea id="rejectionReason" class="swal2-textarea" placeholder="Enter rejection reason..." rows="4" style="width: 100%; padding: 10px; border-radius: 12px; border: 1px solid #e2e8f0;"></textarea>
                <small class="text-muted">Minimum 5 characters required</small>
            </div>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Reject!',
        cancelButtonText: 'Cancel',
        customClass: { popup: 'custom-swal' },
        preConfirm: () => {
            const reason = document.getElementById('rejectionReason').value;
            if (!reason || reason.trim().length < 5) {
                Swal.showValidationMessage('Please provide a valid rejection reason (minimum 5 characters)');
                return false;
            }
            return reason;
        }
    }).then((result) => {
        if (result.isConfirmed) {
            disableBookingButtons(bookingId, true);
            processingRequests.add(bookingId);
            showLoading();

            fetch(`/tutor/booking-reject/${bookingId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ rejection_reason: result.value })
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                processingRequests.delete(bookingId);
                if (data.success) {
                    Swal.fire({ title: 'Rejected!', text: data.message, icon: 'success', confirmButtonText: 'OK', customClass: { popup: 'custom-swal' } })
                        .then(() => removeRequestCard(bookingId));
                } else {
                    Swal.fire({ title: 'Error!', text: data.error || 'Failed to reject booking', icon: 'error', confirmButtonText: 'OK', customClass: { popup: 'custom-swal' } });
                    disableBookingButtons(bookingId, false);
                }
            })
            .catch(error => {
                hideLoading();
                processingRequests.delete(bookingId);
                console.error('Error:', error);
                Swal.fire({ title: 'Error!', text: 'An error occurred. Please try again.', icon: 'error', confirmButtonText: 'OK', customClass: { popup: 'custom-swal' } });
                disableBookingButtons(bookingId, false);
            });
        }
    });
}

function disableBookingButtons(bookingId, disabled) {
    const acceptBtn = document.getElementById(`accept-btn-${bookingId}`);
    const rejectBtn = document.getElementById(`reject-btn-${bookingId}`);
    if (acceptBtn) {
        acceptBtn.disabled = disabled;
        acceptBtn.style.opacity = disabled ? '0.6' : '1';
        acceptBtn.style.cursor = disabled ? 'not-allowed' : 'pointer';
    }
    if (rejectBtn) {
        rejectBtn.disabled = disabled;
        rejectBtn.style.opacity = disabled ? '0.6' : '1';
        rejectBtn.style.cursor = disabled ? 'not-allowed' : 'pointer';
    }
}

function removeRequestCard(bookingId) {
    const card = document.getElementById(`request-${bookingId}`);
    if (card) {
        card.style.transition = 'all .3s ease';
        card.style.opacity = '0';
        card.style.transform = 'translateX(100px)';
        setTimeout(() => {
            card.remove();
            const remainingCards = document.querySelectorAll('.request-card');
            if (remainingCards.length === 0) location.reload();
        }, 300);
    } else {
        location.reload();
    }
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('sidebar');
    const menuBtn = document.getElementById('menuToggle');
    if (window.innerWidth <= 992 && sidebar && sidebar.classList.contains('open') && !sidebar.contains(e.target) && !menuBtn?.contains(e.target)) {
        toggleSidebar();
    }
});
</script>

</body>
</html>