<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>MentorAI | Tutor Verification Panel</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { font-family: 'Inter', sans-serif; }
    body { background: #f4f7fc; overflow-x: hidden; }
    .dashboard-wrapper { display: flex; min-height: 100vh; }

    /* ===== SIDEBAR - UNCHANGED ===== */
    .sidebar {
      width: 280px;
      background: #0c1427;
      border-right: 1px solid rgba(255,255,255,0.08);
      position: fixed;
      height: 100vh;
      overflow-y: auto;
      z-index: 1000;
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2);
      transition: all 0.25s;
    }
    .sidebar::-webkit-scrollbar { width: 4px; }
    .sidebar::-webkit-scrollbar-track { background: #1e2538; }
    .sidebar::-webkit-scrollbar-thumb { background: #ef4444; border-radius: 10px; }
    .main-content {
      margin-left: 280px;
      flex: 1;
      padding: 1.8rem 2rem 2rem 2rem;
      width: calc(100% - 280px);
    }
    .mobile-top-bar {
      display: none;
      background: white;
      padding: 12px 20px;
      border-bottom: 1px solid #eef2ff;
      position: sticky;
      top: 0;
      z-index: 1020;
    }
    @media (max-width: 992px) {
      .sidebar { transform: translateX(-100%); position: fixed; z-index: 1050; }
      .sidebar.open { transform: translateX(0); }
      .main-content { margin-left: 0; width: 100%; padding: 1.2rem; }
      .mobile-top-bar { display: flex; align-items: center; justify-content: space-between; }
      .overlay { position: fixed; top:0;left:0;width:100%;height:100%; background: rgba(0,0,0,0.4); z-index: 1040; display: none; }
      .overlay.active { display: block; }
    }
    .sidebar .nav-link {
      font-weight: 500;
      padding: 0.75rem 1.5rem;
      border-radius: 14px;
      margin: 0.3rem 1rem;
      color: #ccd9f0;
      transition: all 0.2s;
    }
    .sidebar .nav-link i { width: 28px; font-size: 1.2rem; color: #f87171; }
    .sidebar .nav-link.active, .sidebar .nav-link:hover {
      background: rgba(239, 68, 68, 0.15);
      color: white;
    }
    .sidebar .nav-link.active i, .sidebar .nav-link:hover i { color: #f87171; }
    .sidebar-brand { color: white !important; font-weight: 700; }
    .profile-sidebar-card {
      background: rgba(255,255,255,0.05);
      border-radius: 24px;
      border: 1px solid rgba(255,255,255,0.08);
    }
    .assistant-card-sidebar {
      background: rgba(255,255,255,0.05);
      border-radius: 24px;
      border: 1px solid rgba(255,255,255,0.08);
      color: #ccd9f0;
    }

    /* ===== MODERN MAIN CONTENT ===== */
    :root {
      --primary: #6366f1;
      --primary-dark: #4f46e5;
      --primary-light: #eef2ff;
      --success: #10b981;
      --success-light: #ecfdf5;
      --danger: #ef4444;
      --danger-light: #fef2f2;
      --warning: #f59e0b;
      --warning-light: #fffbeb;
      --dark: #0f172a;
      --gray: #64748b;
      --gray-light: #f1f5f9;
      --radius: 20px;
      --radius-sm: 14px;
      --shadow: 0 1px 3px rgba(0,0,0,0.04), 0 6px 24px rgba(0,0,0,0.06);
      --shadow-lg: 0 20px 40px -12px rgba(0,0,0,0.12);
    }

    .dashboard-card {
      background: white;
      border-radius: var(--radius);
      border: 1px solid #e2e8f0;
      box-shadow: var(--shadow);
      transition: all 0.25s;
      height: 100%;
    }
    .dashboard-card:hover { box-shadow: var(--shadow-lg); border-color: #cbd5e1; }

    .stat-icon {
      width: 48px; height: 48px;
      border-radius: 16px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.4rem;
    }
    .stat-icon-warning { background: var(--warning-light); color: var(--warning); }
    .stat-icon-success { background: var(--success-light); color: var(--success); }
    .stat-icon-danger { background: var(--danger-light); color: var(--danger); }
    .stat-icon-primary { background: var(--primary-light); color: var(--primary); }

    .btn-primary-custom {
      background: linear-gradient(135deg, #6366f1, #4f46e5);
      border: none; color: white; font-weight: 600;
      border-radius: 12px; padding: 0.6rem 1.5rem;
      box-shadow: 0 4px 12px -4px rgba(99,102,241,0.5);
      transition: all 0.2s; font-size: 0.875rem;
    }
    .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 8px 20px -6px rgba(99,102,241,0.6); color: white; }

    .btn-outline-custom {
      border: 1.5px solid #e2e8f0; background: white; color: var(--dark);
      border-radius: 12px; font-weight: 600; padding: 0.6rem 1.5rem;
      font-size: 0.875rem; transition: all 0.2s;
    }
    .btn-outline-custom:hover { border-color: #6366f1; color: #6366f1; background: var(--primary-light); }

    .btn-approve {
      background: var(--success); border: none; color: white;
      padding: 0.55rem 1.25rem; border-radius: 12px; font-weight: 600;
      font-size: 0.8rem; transition: all 0.2s;
    }
    .btn-approve:hover { background: #059669; transform: translateY(-2px); color: white; }

    .btn-reject {
      background: white; border: 1.5px solid var(--danger); color: var(--danger);
      padding: 0.55rem 1.25rem; border-radius: 12px; font-weight: 600;
      font-size: 0.8rem; transition: all 0.2s;
    }
    .btn-reject:hover { background: var(--danger); color: white; transform: translateY(-2px); }

    .btn-view {
      background: var(--primary-light); border: none; color: var(--primary);
      padding: 0.55rem 1.25rem; border-radius: 12px; font-size: 0.8rem;
      font-weight: 600; transition: all 0.2s;
    }
    .btn-view:hover { background: var(--primary); color: white; transform: translateY(-2px); }

    .status-badge {
      padding: 0.3rem 0.85rem; border-radius: 40px; font-size: 0.7rem;
      font-weight: 700; letter-spacing: 0.3px; text-transform: uppercase;
    }
    .status-pending { background: var(--warning-light); color: #b45309; }
    .status-approved { background: var(--success-light); color: #047857; }
    .status-rejected { background: var(--danger-light); color: #b91c1c; }

    .tutor-card {
      background: white; border-radius: var(--radius);
      border: 1px solid #e2e8f0; overflow: hidden;
      transition: all 0.3s; margin-bottom: 1.25rem;
    }
    .tutor-card:hover { box-shadow: var(--shadow-lg); border-color: #c7d2fe; transform: translateY(-2px); }

    .tutor-card-header {
      background: #fafbff; padding: 1.25rem 1.5rem;
      border-bottom: 1px solid #e2e8f0;
    }
    .tutor-avatar-large {
      width: 64px; height: 64px;
      background: linear-gradient(135deg, #6366f1, #4f46e5);
      border-radius: 18px; display: flex; align-items: center; justify-content: center;
      font-size: 1.8rem; color: white; flex-shrink: 0; overflow: hidden;
    }
    .tutor-avatar-large img { width: 100%; height: 100%; object-fit: cover; }
    .tutor-name { font-size: 1.1rem; font-weight: 800; margin-bottom: 0.15rem; color: var(--dark); letter-spacing: -0.3px; }
    .tutor-badge {
      background: var(--gray-light); padding: 0.25rem 0.7rem;
      border-radius: 8px; font-size: 0.72rem; font-weight: 600;
      color: var(--gray); display: inline-flex; align-items: center; gap: 0.3rem;
    }
    .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 0.75rem; }
    .info-chip {
      background: var(--gray-light); border-radius: var(--radius-sm);
      padding: 0.6rem 0.85rem; display: flex; align-items: center;
      gap: 0.5rem; font-size: 0.8rem; font-weight: 600; color: var(--dark);
    }
    .info-chip i { color: var(--primary); font-size: 1rem; }
    .action-buttons { display: flex; gap: 0.5rem; flex-wrap: wrap; justify-content: flex-end; }
    @media (max-width: 768px) {
      .action-buttons { justify-content: flex-start; margin-top: 1rem; width: 100%; }
      .tutor-card-header { flex-direction: column; align-items: flex-start !important; }
    }

    .modern-modal .modal-content { border-radius: 24px; border: none; overflow: hidden; }
    .modal-header-modern {
      background: linear-gradient(135deg, #0f172a, #1e293b);
      padding: 1.2rem 1.8rem; border-bottom: none;
    }
    .detail-item {
      background: #f8fafc; padding: 1rem 1.15rem;
      border-radius: var(--radius-sm); border: 1px solid #e2e8f0;
      transition: all 0.2s; margin-bottom: 0.75rem;
    }
    .detail-item:hover { background: #f1f5f9; border-color: #cbd5e1; }
    .detail-label {
      font-size: 0.68rem; text-transform: uppercase; font-weight: 700;
      color: var(--primary); letter-spacing: 0.6px; display: block; margin-bottom: 0.35rem;
    }
    .detail-value { font-weight: 600; color: var(--dark); word-break: break-word; font-size: 0.9rem; }
    .cv-link {
      display: inline-flex; align-items: center; gap: 0.5rem;
      background: linear-gradient(135deg, #6366f1, #4f46e5);
      color: white; padding: 0.6rem 1.3rem; border-radius: 12px;
      text-decoration: none; font-weight: 600; font-size: 0.8rem; transition: all 0.2s;
    }
    .cv-link:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(99,102,241,0.4); color: white; }

    /* CUSTOM CENTER MODALS (Confirm & Success) */
    .custom-overlay {
      position: fixed; top: 0; left: 0; width: 100%; height: 100%;
      background: rgba(15,23,42,0.6); backdrop-filter: blur(8px);
      z-index: 2000; display: none; align-items: center; justify-content: center;
    }
    .custom-overlay.active { display: flex; }
    .custom-modal-card {
      background: white; border-radius: 28px; padding: 2.5rem;
      text-align: center; max-width: 420px; width: 90%;
      animation: popIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
      box-shadow: 0 30px 60px -20px rgba(0,0,0,0.3);
    }
    @keyframes popIn { 0% { transform: scale(0.85); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
    
    .custom-icon {
      width: 85px; height: 85px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-size: 2.8rem; margin: 0 auto 1.2rem;
      animation: iconPulse 0.6s ease-out 0.2s both;
    }
    @keyframes iconPulse { 0% { transform: scale(0); } 60% { transform: scale(1.15); } 100% { transform: scale(1); } }
    
    .custom-icon.success { background: var(--success-light); color: var(--success); box-shadow: 0 0 0 12px rgba(16,185,129,0.1); }
    .custom-icon.danger { background: var(--danger-light); color: var(--danger); box-shadow: 0 0 0 12px rgba(239,68,68,0.1); }
    .custom-icon.warning { background: var(--warning-light); color: var(--warning); box-shadow: 0 0 0 12px rgba(245,158,11,0.1); }

    .custom-title { font-size: 1.5rem; font-weight: 800; color: var(--dark); margin-bottom: 0.5rem; letter-spacing: -0.5px; }
    .custom-text { color: var(--gray); font-size: 0.95rem; margin-bottom: 1.8rem; line-height: 1.6; }
    
    .custom-btn-group { display: flex; gap: 0.75rem; }
    .btn-modal-primary {
      background: linear-gradient(135deg, #6366f1, #4f46e5);
      border: none; color: white; padding: 0.75rem 1rem;
      border-radius: 12px; font-weight: 700; font-size: 0.9rem; flex: 1; transition: all 0.2s;
    }
    .btn-modal-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(99,102,241,0.4); color: white; }
    
    .btn-modal-success {
      background: linear-gradient(135deg, #10b981, #059669);
      border: none; color: white; padding: 0.75rem 1rem;
      border-radius: 12px; font-weight: 700; font-size: 0.9rem; flex: 1; transition: all 0.2s;
    }
    .btn-modal-success:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(16,185,129,0.4); color: white; }
    
    .btn-modal-secondary {
      background: #f1f5f9; border: 1.5px solid #e2e8f0; color: var(--gray);
      padding: 0.75rem 1rem; border-radius: 12px; font-weight: 700;
      font-size: 0.9rem; flex: 1; transition: all 0.2s;
    }
    .btn-modal-secondary:hover { background: #e2e8f0; color: var(--dark); }

    .toast { border-radius: 14px; }

    .welcome-banner {
      background: linear-gradient(135deg, #eef2ff 0%, #fafbff 50%, #f0fdf4 100%);
      border-radius: var(--radius); padding: 2rem;
      border: 1px solid #e0e7ff; position: relative; overflow: hidden;
    }
    .welcome-banner::after {
      content: ''; position: absolute; top: -50px; right: -50px;
      width: 200px; height: 200px;
      background: radial-gradient(circle, rgba(99,102,241,0.15), transparent 70%);
      border-radius: 50%;
    }
    .welcome-banner h2 { font-weight: 800; letter-spacing: -0.8px; color: var(--dark); }
    .welcome-banner p { color: var(--gray); font-weight: 500; }

    .empty-state { padding: 4rem 2rem; text-align: center; }
    .empty-state i { font-size: 4rem; color: var(--success); opacity: 0.7; }
    .empty-state h4 { font-weight: 800; margin-top: 1rem; color: var(--dark); }
    .empty-state p { color: var(--gray); }

    footer { border-top: 1px solid #e2e8f0; color: var(--gray); font-size: 0.8rem; font-weight: 500; }
    .spinner-custom {
      width: 3rem; height: 3rem; border: 3px solid #e2e8f0;
      border-top-color: var(--primary); border-radius: 50%;
      animation: spin 0.8s linear infinite; margin: 0 auto;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
    .pagination-container { margin-top: 2rem; display: flex; justify-content: center; }
  </style>
</head>
<body>
<div class="dashboard-wrapper">
  <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
  
  <!-- SIDEBAR - UNCHANGED -->
  @include('partials.sidebar-admin')

  <div class="main-content">
    <div class="mobile-top-bar">
      <button class="btn btn-light border-0" id="menuToggle" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
      <div class="d-flex gap-2 align-items-center">
        <i class="bi bi-bell fs-5 text-secondary"></i>
        <img src="https://placehold.co/36x36/6366f1/white?text=AD" class="rounded-circle" width="36" height="36">
      </div>
    </div>

    <!-- Welcome Banner -->
    <div class="welcome-banner mb-4 d-flex flex-wrap justify-content-between align-items-center">
      <div>
        <h2 class="mb-1 fs-3">Tutor Verification Panel 👨‍🏫</h2>
        <p class="mb-0">Review and verify tutor applications to maintain platform quality</p>
      </div>
      <div class="mt-3 mt-sm-0">
        <a href="{{ url('/admin/dashboard') }}" class="btn btn-outline-custom">
          <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
        </a>
      </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3">
        <div class="dashboard-card p-3 p-md-4 d-flex justify-content-between align-items-center">
          <div>
            <span class="text-secondary text-uppercase small fw-bold" style="font-size:0.68rem;letter-spacing:0.5px;">Pending</span>
            <h2 class="fw-bold mt-1 mb-0" style="color: var(--warning); font-size:1.8rem;">{{ number_format($totalPending) }}</h2>
            <small class="text-muted" style="font-size:0.7rem;"><i class="bi bi-hourglass-split"></i> Awaiting review</small>
          </div>
          <div class="stat-icon stat-icon-warning"><i class="bi bi-hourglass-split"></i></div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="dashboard-card p-3 p-md-4 d-flex justify-content-between align-items-center">
          <div>
            <span class="text-secondary text-uppercase small fw-bold" style="font-size:0.68rem;letter-spacing:0.5px;">Approved</span>
            <h2 class="fw-bold mt-1 mb-0" style="color: var(--success); font-size:1.8rem;">{{ number_format($totalApproved) }}</h2>
            <small class="text-muted" style="font-size:0.7rem;"><i class="bi bi-check-circle-fill"></i> Verified tutors</small>
          </div>
          <div class="stat-icon stat-icon-success"><i class="bi bi-check-circle-fill"></i></div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="dashboard-card p-3 p-md-4 d-flex justify-content-between align-items-center">
          <div>
            <span class="text-secondary text-uppercase small fw-bold" style="font-size:0.68rem;letter-spacing:0.5px;">Rejected</span>
            <h2 class="fw-bold mt-1 mb-0" style="color: var(--danger); font-size:1.8rem;">{{ number_format($totalRejected) }}</h2>
            <small class="text-muted" style="font-size:0.7rem;"><i class="bi bi-x-circle-fill"></i> Declined</small>
          </div>
          <div class="stat-icon stat-icon-danger"><i class="bi bi-x-circle-fill"></i></div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="dashboard-card p-3 p-md-4 d-flex justify-content-between align-items-center">
          <div>
            <span class="text-secondary text-uppercase small fw-bold" style="font-size:0.68rem;letter-spacing:0.5px;">Total</span>
            <h2 class="fw-bold mt-1 mb-0" style="color: var(--primary); font-size:1.8rem;">{{ number_format($totalTutors) }}</h2>
            <small class="text-muted" style="font-size:0.7rem;"><i class="bi bi-people-fill"></i> Applications</small>
          </div>
          <div class="stat-icon stat-icon-primary"><i class="bi bi-people-fill"></i></div>
        </div>
      </div>
    </div>

    <!-- Pending Applications -->
    <div class="row g-4 mb-4">
      <div class="col-12">
        <div class="dashboard-card p-4">
          <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2" style="color: var(--warning);"></i>Pending Applications</h5>
            <span class="status-badge status-pending">{{ $pendingTutors->total() }} waiting for review</span>
          </div>

          @if($pendingTutors->isEmpty())
            <div class="empty-state">
              <i class="bi bi-check-circle-fill"></i>
              <h4>No pending applications!</h4>
              <p>All tutor applications have been reviewed.</p>
            </div>
          @else
            @foreach($pendingTutors as $tutor)
            <div class="tutor-card" id="tutor-card-{{ $tutor->id }}">
              <div class="tutor-card-header d-flex align-items-center justify-content-between flex-wrap">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                  <div class="tutor-avatar-large">
                    @if($tutor->profile_picture)
                      <img src="{{ Storage::url($tutor->profile_picture) }}" alt="Tutor">
                    @else
                      <i class="bi bi-person-fill"></i>
                    @endif
                  </div>
                  <div>
                    <h5 class="tutor-name mb-1">{{ $tutor->profile_name ?? 'Anonymous Tutor' }}</h5>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                      <span class="tutor-badge"><i class="bi bi-envelope"></i>{{ $tutor->user->email ?? 'N/A' }}</span>
                      <span class="tutor-badge"><i class="bi bi-calendar3"></i>{{ $tutor->created_at ? $tutor->created_at->diffForHumans() : 'N/A' }}</span>
                      <span class="status-badge status-pending"><i class="bi bi-hourglass"></i> Pending</span>
                    </div>
                  </div>
                </div>
                <div class="action-buttons">
                  <button class="btn btn-view" onclick="viewTutorDetails({{ $tutor->id }})">
                    <i class="bi bi-eye me-1"></i>Details
                  </button>
                  <button class="btn btn-approve" onclick="confirmApprove({{ $tutor->id }})">
                    <i class="bi bi-check-lg me-1"></i>Approve
                  </button>
                  <button class="btn btn-reject" onclick="showRejectModal({{ $tutor->id }})">
                    <i class="bi bi-x-lg me-1"></i>Reject
                  </button>
                </div>
              </div>
              <div class="p-4">
                <div class="info-grid">
                  <div class="info-chip"><i class="bi bi-book"></i> {{ $tutor->subject_category ?? 'N/A' }}</div>
                  <div class="info-chip"><i class="bi bi-briefcase"></i> {{ $tutor->experience_years ?? 0 }} years</div>
                  <div class="info-chip"><i class="bi bi-currency-dollar"></i> ${{ number_format($tutor->hourly_rate ?? 0, 2) }}/hr</div>
                  <div class="info-chip"><i class="bi bi-translate"></i> {{ $tutor->language ?? 'N/A' }}</div>
                </div>
                @if($tutor->specialization)
                <div class="mt-3">
                  <span class="badge bg-light text-dark p-2 rounded-pill" style="font-size:0.75rem;font-weight:600;">
                    <i class="bi bi-star-fill me-1" style="color: var(--warning);"></i> Specialization: {{ $tutor->specialization }}
                  </span>
                </div>
                @endif
              </div>
            </div>
            @endforeach

            <div class="pagination-container">
              {{ $pendingTutors->links() }}
            </div>
          @endif
        </div>
      </div>
    </div>

    <!-- AI Insights -->
    <div class="row g-4 mb-4">
      <div class="col-12">
        <div class="dashboard-card p-4" style="background: linear-gradient(135deg, #eef2ff, #fafbff); border-color: #e0e7ff;">
          <div class="d-flex align-items-center gap-3 flex-wrap justify-content-between">
            <div class="d-flex align-items-center gap-3">
              <div class="stat-icon stat-icon-primary" style="width:52px;height:52px;font-size:1.5rem;"><i class="bi bi-robot"></i></div>
              <div>
                <strong style="color: var(--dark);">🤖 AI Platform Insights</strong>
                <div class="text-secondary" style="font-size:0.85rem;">
                  @if($totalPending > 0)
                    ⚠️ {{ $totalPending }} tutor applications pending verification — review to unlock potential revenue.
                  @else
                    ✅ All tutor applications have been reviewed. Platform is up to date!
                  @endif
                </div>
              </div>
            </div>
            <button class="btn btn-primary-custom" onclick="location.reload()">
              <i class="bi bi-arrow-repeat me-1"></i>Refresh
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <footer class="mt-3 pt-3 text-center d-flex justify-content-between flex-wrap gap-2">
      <span><i class="bi bi-shield-check" style="color: var(--primary);"></i> Admin Session Active</span>
      <span>📊 MentorAI v1.0 | Last updated: {{ now()->format('M d, Y H:i') }}</span>
      <span><i class="bi bi-robot"></i> AI monitoring active</span>
    </footer>
  </div>
</div>

<!-- Tutor Details Modal -->
<div class="modal fade modern-modal" id="tutorDetailsModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header-modern text-white">
        <h5 class="modal-title fw-bold">
          <i class="bi bi-person-badge me-2"></i>Tutor Application Full Details
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4" id="tutorDetailsContent">
        <div class="text-center py-5">
          <div class="spinner-custom"></div>
          <p class="mt-3 fw-semibold text-secondary">Loading tutor portfolio...</p>
        </div>
      </div>
      <div class="modal-footer border-0 pt-0 pb-4 px-4">
        <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius: 24px; border: none;">
      <div class="modal-header border-0 pb-0" style="padding: 1.5rem 1.5rem 0;">
        <div>
          <div class="stat-icon stat-icon-danger mb-2" style="width:48px;height:48px;font-size:1.4rem;"><i class="bi bi-x-octagon"></i></div>
          <h5 class="modal-title fw-bold" style="color: var(--dark);">Reject Tutor Application</h5>
          <p class="text-secondary mb-0" style="font-size:0.85rem;">Provide a clear reason for rejection</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="rejectForm">
        <div class="modal-body p-4">
          <input type="hidden" id="reject_tutor_id" name="tutor_id">
          <div class="mb-3">
            <label class="form-label fw-bold" style="font-size:0.85rem;">Rejection Reason <span class="text-danger">*</span></label>
            <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="4" 
                      placeholder="Please provide detailed reason for rejection... (Minimum 10 characters)"
                      style="border-radius: 14px; border-color: #e2e8f0; padding: 1rem; font-size: 0.9rem;"></textarea>
            <div class="form-text text-muted mt-2" style="font-size:0.78rem;">
              <i class="bi bi-info-circle"></i> This reason will be visible to the tutor.
            </div>
          </div>
        </div>
        <div class="modal-footer border-0 pb-4 px-4">
          <button type="button" class="btn btn-outline-custom" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary-custom" style="background: linear-gradient(135deg, #ef4444, #dc2626); box-shadow: 0 4px 12px -4px rgba(239,68,68,0.5);">
            <i class="bi bi-check-lg me-1"></i>Confirm Rejection
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- 1. CUSTOM CONFIRM APPROVE MODAL -->
<div class="custom-overlay" id="confirmApprovePopup">
  <div class="custom-modal-card">
    <div class="custom-icon warning">
      <i class="bi bi-question-lg"></i>
    </div>
    <h3 class="custom-title">Confirm Approval</h3>
    <p class="custom-text">Are you sure you want to approve this tutor application? They will be granted access to start teaching.</p>
    <div class="custom-btn-group">
      <button class="btn-modal-secondary" onclick="closeApprovePopup()">Cancel</button>
      <button class="btn-modal-success" onclick="executeApprove()">Yes, Approve</button>
    </div>
  </div>
</div>

<!-- 2. CUSTOM SUCCESS/RESULT POPUP -->
<div class="custom-overlay" id="successPopup">
  <div class="custom-modal-card">
    <div class="custom-icon" id="successPopupIcon">
      <i class="bi bi-check-lg" id="successPopupIconInner"></i>
    </div>
    <h3 class="custom-title" id="successPopupTitle">Success!</h3>
    <p class="custom-text" id="successPopupText">Action completed successfully.</p>
    <div class="custom-btn-group" style="justify-content: center;">
      <button class="btn-modal-primary" onclick="closeSuccessPopup()">Done</button>
    </div>
  </div>
</div>

<!-- Toast -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1060">
  <div id="toastMessage" class="toast align-items-center text-white border-0" role="alert">
    <div class="d-flex">
      <div class="toast-body"></div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  let currentTutorToApprove = null;

  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobileOverlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
  }
  
  document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('sidebar');
    const menuBtn = document.getElementById('menuToggle');
    if (window.innerWidth <= 992 && sidebar.classList.contains('open') && !sidebar.contains(e.target) && !menuBtn?.contains(e.target)) {
      toggleSidebar();
    }
  });
  
  function showToast(message, type = 'success') {
    const toast = document.getElementById('toastMessage');
    toast.classList.remove('bg-success', 'bg-danger');
    toast.classList.add(type === 'success' ? 'bg-success' : 'bg-danger');
    toast.querySelector('.toast-body').innerText = message;
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
  }

  // --- CONFIRM APPROVE LOGIC ---
  function confirmApprove(tutorId) {
    currentTutorToApprove = tutorId;
    document.getElementById('confirmApprovePopup').classList.add('active');
  }

  function closeApprovePopup() {
    document.getElementById('confirmApprovePopup').classList.remove('active');
    currentTutorToApprove = null;
  }

  async function executeApprove() {
    if (!currentTutorToApprove) return;
    
    // Disable button to prevent double click
    const btn = document.querySelector('#confirmApprovePopup .btn-modal-success');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Approving...';
    btn.disabled = true;

    try {
      const response = await fetch(`/admin/tutor/${currentTutorToApprove}/approve`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
      });
      
      const data = await response.json();
      
      closeApprovePopup();
      
      if (data.success) {
        showSuccessPopup('Approved Successfully!', 'The tutor application has been approved and the tutor can now start teaching on the platform.', 'success');
      } else {
        showToast(data.message || 'Failed to approve tutor', 'danger');
        btn.innerHTML = originalText;
        btn.disabled = false;
      }
    } catch (error) {
      closeApprovePopup();
      showToast('Error: ' + error.message, 'danger');
      btn.innerHTML = originalText;
      btn.disabled = false;
    }
  }

  // --- SUCCESS POPUP LOGIC ---
  function showSuccessPopup(title, text, type = 'success') {
    const popup = document.getElementById('successPopup');
    const icon = document.getElementById('successPopupIcon');
    const iconInner = document.getElementById('successPopupIconInner');
    document.getElementById('successPopupTitle').textContent = title;
    document.getElementById('successPopupText').textContent = text;
    icon.className = 'custom-icon ' + type;
    iconInner.className = type === 'success' ? 'bi bi-check-lg' : 'bi bi-x-lg';
    popup.classList.add('active');
  }

  function closeSuccessPopup() {
    document.getElementById('successPopup').classList.remove('active');
    location.reload();
  }

  // --- VIEW DETAILS LOGIC ---
  async function viewTutorDetails(tutorId) {
    const modal = new bootstrap.Modal(document.getElementById('tutorDetailsModal'));
    const contentDiv = document.getElementById('tutorDetailsContent');
    
    contentDiv.innerHTML = `
      <div class="text-center py-5">
        <div class="spinner-custom"></div>
        <p class="mt-3 fw-semibold text-secondary">Loading tutor portfolio...</p>
      </div>
    `;
    
    modal.show();
    
    try {
      const response = await fetch(`/admin/tutor/${tutorId}/view`);
      const data = await response.json();
      
      if (data.success) {
        const tutor = data.tutor;
        let teachingTopics = tutor.teaching_topics;
        if (typeof teachingTopics === 'string') {
          try { teachingTopics = JSON.parse(teachingTopics); }
          catch(e) { teachingTopics = [teachingTopics]; }
        }
        const topicsList = Array.isArray(teachingTopics) ? teachingTopics.join(', ') : (teachingTopics || 'N/A');
        
        contentDiv.innerHTML = `
          <div class="container-fluid px-0">
            <div class="d-flex align-items-center gap-4 mb-4 pb-3 border-bottom flex-wrap">
              <div class="tutor-avatar-large" style="width: 85px; height: 85px; font-size: 2.5rem; border-radius: 22px;">
                ${tutor.profile_picture ? `<img src="/storage/${tutor.profile_picture}">` : '<i class="bi bi-person-fill"></i>'}
              </div>
              <div>
                <h3 class="fw-bold mb-1" style="letter-spacing:-0.5px;">${tutor.profile_name || 'Tutor Profile'}</h3>
                <div class="d-flex gap-2 flex-wrap">
                  <span class="badge px-3 py-2 rounded-pill" style="background: var(--primary-light); color: var(--primary); font-weight:600;">${tutor.subject_category || 'General'}</span>
                  <span class="badge bg-light text-dark px-3 py-2 rounded-pill" style="font-weight:600;"><i class="bi bi-envelope me-1"></i>${tutor.user?.email || 'N/A'}</span>
                  <span class="badge px-3 py-2 rounded-pill" style="background: var(--gray-light); color: var(--gray); font-weight:600;"><i class="bi bi-calendar3 me-1"></i>Applied: ${new Date(tutor.created_at).toLocaleDateString()}</span>
                </div>
              </div>
            </div>
            
            <div class="row g-3">
              <div class="col-md-6">
                <div class="detail-item">
                  <span class="detail-label"><i class="bi bi-briefcase me-1"></i> Experience</span>
                  <div class="detail-value">${tutor.experience_years || 0} years of teaching experience</div>
                </div>
                <div class="detail-item">
                  <span class="detail-label"><i class="bi bi-currency-dollar me-1"></i> Hourly Rate</span>
                  <div class="detail-value">$${parseFloat(tutor.hourly_rate || 0).toFixed(2)} / hour</div>
                </div>
                <div class="detail-item">
                  <span class="detail-label"><i class="bi bi-translate me-1"></i> Languages</span>
                  <div class="detail-value">${tutor.language || 'N/A'}</div>
                </div>
                <div class="detail-item">
                  <span class="detail-label"><i class="bi bi-star me-1"></i> Specialization</span>
                  <div class="detail-value">${tutor.specialization || 'N/A'}</div>
                </div>
                <div class="detail-item">
                  <span class="detail-label"><i class="bi bi-tags me-1"></i> Teaching Topics</span>
                  <div class="detail-value">${topicsList}</div>
                </div>
              </div>
              
              <div class="col-md-6">
                <div class="detail-item">
                  <span class="detail-label"><i class="bi bi-patch-check me-1"></i> Qualifications</span>
                  <div class="detail-value">${tutor.qualification || 'N/A'}</div>
                </div>
                <div class="detail-item">
                  <span class="detail-label"><i class="bi bi-card-text me-1"></i> Professional Bio</span>
                  <div class="detail-value">${tutor.description || 'No description provided.'}</div>
                </div>
                ${tutor.cv_file ? `
                <div class="detail-item">
                  <span class="detail-label"><i class="bi bi-file-pdf me-1"></i> Curriculum Vitae</span>
                  <div class="detail-value mt-2">
                    <a href="/storage/${tutor.cv_file}" target="_blank" class="cv-link">
                      <i class="bi bi-download me-1"></i> View Complete CV
                    </a>
                  </div>
                </div>
                ` : ''}
                <div class="detail-item">
                  <span class="detail-label"><i class="bi bi-info-circle me-1"></i> Status Info</span>
                  <div class="detail-value">
                    <span class="status-badge ${tutor.status === 'pending' ? 'status-pending' : (tutor.status === 'approved' ? 'status-approved' : 'status-rejected')}">
                      ${tutor.status.toUpperCase()}
                    </span>
                    ${tutor.admin_rejection_reason ? `<p class="mt-2 mb-0 small" style="color: var(--danger);"><i class="bi bi-exclamation-triangle"></i> Rejection Note: ${tutor.admin_rejection_reason}</p>` : ''}
                  </div>
                </div>
              </div>
            </div>
          </div>
        `;
      } else {
        contentDiv.innerHTML = `<div class="alert alert-danger" style="border-radius:14px;">Failed to load tutor details. Please try again.</div>`;
      }
    } catch (error) {
      contentDiv.innerHTML = `<div class="alert alert-danger" style="border-radius:14px;">Error loading details: ${error.message}</div>`;
    }
  }
  
  // --- REJECT LOGIC ---
  function showRejectModal(tutorId) {
    document.getElementById('reject_tutor_id').value = tutorId;
    document.getElementById('rejection_reason').value = '';
    const modal = new bootstrap.Modal(document.getElementById('rejectModal'));
    modal.show();
  }
  
  document.getElementById('rejectForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const tutorId = document.getElementById('reject_tutor_id').value;
    const rejectionReason = document.getElementById('rejection_reason').value;
    
    if (!rejectionReason.trim()) {
      showToast('Please provide a rejection reason', 'danger');
      return;
    }
    
    if (rejectionReason.trim().length < 10) {
      showToast('Rejection reason must be at least 10 characters', 'danger');
      return;
    }
    
    try {
      const response = await fetch(`/admin/tutor/${tutorId}/reject`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ rejection_reason: rejectionReason })
      });
      
      const data = await response.json();
      
      if (data.success) {
        bootstrap.Modal.getInstance(document.getElementById('rejectModal')).hide();
        showSuccessPopup('Rejected Successfully!', 'The tutor application has been rejected. The applicant will be notified with your reason.', 'danger');
      } else {
        showToast(data.message || 'Failed to reject tutor', 'danger');
      }
    } catch (error) {
      showToast('Error: ' + error.message, 'danger');
    }
  });
</script>
</body>
</html>