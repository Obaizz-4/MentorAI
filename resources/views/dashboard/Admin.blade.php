{{-- resources/views/dashboard/admin.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
  <title>MentorAI | Admin Dashboard — Platform Management</title>
  <!-- Bootstrap 5, Icons, Google Fonts + Chart.js -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    * {
      font-family: 'Inter', sans-serif;
    }
    body {
      background: #f4f7fc;
      overflow-x: hidden;
    }
    .dashboard-wrapper {
      display: flex;
      min-height: 100vh;
    }
    /* SIDEBAR - Admin specific with darker theme */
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
    .sidebar::-webkit-scrollbar {
      width: 4px;
    }
    .sidebar::-webkit-scrollbar-track {
      background: #1e2538;
    }
    .sidebar::-webkit-scrollbar-thumb {
      background: #ef4444;
      border-radius: 10px;
    }
    .main-content {
      margin-left: 280px;
      flex: 1;
      padding: 1.8rem 2rem 2rem 2rem;
      width: calc(100% - 280px);
    }
    /* Mobile responsive */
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
    /* Sidebar navigation */
    .sidebar .nav-link {
      font-weight: 500;
      padding: 0.75rem 1.5rem;
      border-radius: 14px;
      margin: 0.3rem 1rem;
      color: #ccd9f0;
      transition: all 0.2s;
    }
    .sidebar .nav-link i {
      width: 28px;
      font-size: 1.2rem;
      color: #f87171;
    }
    .sidebar .nav-link.active, .sidebar .nav-link:hover {
      background: rgba(239, 68, 68, 0.15);
      color: white;
    }
    .sidebar .nav-link.active i, .sidebar .nav-link:hover i {
      color: #f87171;
    }
    .sidebar-brand {
      color: white !important;
      font-weight: 700;
    }
    .profile-sidebar-card {
      background: rgba(255,255,255,0.05);
      border-radius: 24px;
      border: 1px solid rgba(255,255,255,0.08);
    }
    /* Cards & Stats */
    .dashboard-card {
      background: white;
      border-radius: 28px;
      border: none;
      box-shadow: 0 10px 25px -12px rgba(0,0,0,0.05);
      transition: transform 0.2s, box-shadow 0.2s;
      height: 100%;
    }
    .dashboard-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 20px 30px -14px rgba(239,68,68,0.12);
    }
    .stat-icon {
      width: 54px;
      height: 54px;
      background: #fef2f2;
      border-radius: 24px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.8rem;
      color: #ef4444;
    }
    .stat-icon-primary {
      background: #eef2ff;
      color: #4f46e5;
    }
    .stat-icon-success {
      background: #ecfdf5;
      color: #10b981;
    }
    .stat-icon-warning {
      background: #fffbeb;
      color: #f59e0b;
    }
    /* Buttons */
    .btn-primary-custom {
      background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
      border: none;
      color: white;
      font-weight: 600;
      border-radius: 60px;
      box-shadow: 0 6px 14px -6px rgba(239,68,68,0.4);
      transition: all 0.2s;
    }
    .btn-primary-custom:hover {
      transform: translateY(-2px);
      background: linear-gradient(135deg, #dc2626, #b91c1c);
    }
    .btn-outline-custom {
      border: 1.5px solid #ef4444;
      background: transparent;
      color: #1f2b48;
      border-radius: 60px;
      font-weight: 500;
    }
    .btn-outline-custom:hover {
      background: #ef4444;
      color: white;
    }
    .btn-soft-danger {
      background: #fef2f2;
      color: #ef4444;
      border-radius: 40px;
      font-weight: 500;
    }
    .btn-soft-success {
      background: #ecfdf5;
      color: #10b981;
      border-radius: 40px;
    }
    .btn-soft-warning {
      background: #fffbeb;
      color: #f59e0b;
      border-radius: 40px;
    }
    .status-badge {
      padding: 0.25rem 0.75rem;
      border-radius: 40px;
      font-size: 0.75rem;
      font-weight: 500;
    }
    .status-pending { background: #fffbeb; color: #d97706; }
    .status-approved { background: #ecfdf5; color: #059669; }
    .status-rejected { background: #fef2f2; color: #dc2626; }
    .status-confirmed { background: #eef2ff; color: #4f46e5; }
    .status-completed { background: #ecfdf5; color: #059669; }
    .progress-custom {
      height: 8px;
      border-radius: 12px;
      background-color: #e2e8f0;
    }
    .progress-custom .progress-bar {
      background: linear-gradient(90deg, #ef4444, #f97316);
      border-radius: 12px;
    }
    .admin-stats-value {
      font-size: 2rem;
      font-weight: 800;
      color: #0f172a;
    }
    .bg-soft-gradient {
      background: linear-gradient(145deg, #f1f5ff 0%, #ffffff 100%);
    }
    .welcome-gradient {
      background: linear-gradient(120deg, #ffffff, #f8fafc);
      border-radius: 32px;
    }
    .table-hover-row:hover {
      background-color: #f8fafc;
    }
    .review-chip {
      background: #f8fafc;
      border-radius: 40px;
      padding: 0.75rem;
    }
    .review-chip:hover {
      background: #f1f5f9;
    }
    footer {
      border-top: 1px solid #eef2ff;
    }
    .assistant-card-sidebar {
      background: rgba(255,255,255,0.05);
      border-radius: 24px;
      border: 1px solid rgba(255,255,255,0.08);
      color: #ccd9f0;
    }
  </style>
</head>
<body>
<div class="dashboard-wrapper">
  <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
  
  <!-- SIDEBAR -->
  @include('partials.sidebar-admin')

  <!-- MAIN DASHBOARD CONTENT -->
  <div class="main-content">
    <div class="mobile-top-bar">
      <button class="btn btn-light border-0" id="menuToggle" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
      <div class="d-flex gap-2 align-items-center">
        <i class="bi bi-bell fs-5 text-secondary"></i>
        <img src="https://placehold.co/36x36/ef4444/white?text=AD" class="rounded-circle" width="36" height="36">
      </div>
    </div>

    <!-- Welcome + Quick Actions -->
    <div class="row g-4 mb-4">
      <div class="col-12">
        <div class="welcome-gradient p-4 p-xl-4 d-flex flex-wrap justify-content-between align-items-center">
          <div>
            <h2 class="fw-bold mb-1">Welcome back, {{ $adminName }} 👑</h2>
            <p class="text-secondary mb-0">Platform overview: {{ $stats['total_users'] }} total users ({{ $stats['total_students'] }} students + {{ $stats['total_tutors'] }} tutors)</p>
          </div>
          <div class="mt-3 mt-sm-0">
            <a href="#" class="btn btn-primary-custom rounded-pill px-4 me-2"><i class="bi bi-download"></i> Export Report</a>
            <a href="{{ route('logout') }}" class="btn btn-outline-custom rounded-pill px-4"><i class="bi bi-box-arrow-right"></i> Logout</a>
          </div>
        </div>
      </div>
    </div>

    <!-- STATS CARDS - Main KPIs (Only Users, Students, Tutors) -->
    <div class="row g-4 mb-5">
      <div class="col-md-4">
        <div class="dashboard-card p-4 d-flex justify-content-between align-items-center">
          <div><span class="text-secondary text-uppercase small fw-semibold">Total Users</span><h2 class="fw-bold mt-1 mb-0">{{ number_format($stats['total_users']) }}</h2><small><i class="bi bi-person-plus"></i> {{ $stats['new_users_this_month'] }} new this month</small></div>
          <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="dashboard-card p-4 d-flex justify-content-between align-items-center">
          <div><span class="text-secondary text-uppercase small fw-semibold">Total Students</span><h2 class="fw-bold mt-1 mb-0">{{ number_format($stats['total_students']) }}</h2><small><i class="bi bi-mortarboard"></i> Active learners</small></div>
          <div class="stat-icon stat-icon-primary"><i class="bi bi-person"></i></div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="dashboard-card p-4 d-flex justify-content-between align-items-center">
          <div><span class="text-secondary text-uppercase small fw-semibold">Total Tutors</span><h2 class="fw-bold mt-1 mb-0">{{ number_format($stats['total_tutors']) }}</h2><small><i class="bi bi-hourglass-split"></i> {{ $stats['pending_tutor_profiles'] }} pending verification</small></div>
          <div class="stat-icon stat-icon-success"><i class="bi bi-person-badge"></i></div>
        </div>
      </div>
    </div>

    <!-- Secondary Stats Row (Removed booking and revenue stats) -->
    <div class="row g-4 mb-5">
      <div class="col-md-6">
        <div class="dashboard-card p-4">
          <div class="d-flex justify-content-between align-items-center">
            <div><span class="text-secondary small">Tutor Approval Rate</span><h3 class="fw-bold mb-0">
              @php
                $totalTutorProfiles = $stats['total_tutor_profiles'] ?? 0;
                $approvalRate = $totalTutorProfiles > 0 ? round(($stats['approved_tutor_profiles'] / $totalTutorProfiles) * 100) : 0;
              @endphp
              {{ $approvalRate }}%
            </h3></div>
            <div class="stat-icon stat-icon-success" style="width:48px;height:48px;font-size:1.4rem;"><i class="bi bi-check-circle"></i></div>
          </div>
          <div class="progress progress-custom mt-2"><div class="progress-bar" style="width:{{ $approvalRate }}%"></div></div>
          <p class="small text-secondary mt-2 mb-0">{{ $stats['approved_tutor_profiles'] ?? 0 }} approved / {{ $totalTutorProfiles }} total applications</p>
        </div>
      </div>
      <div class="col-md-6">
        <div class="dashboard-card p-4">
          <div class="d-flex justify-content-between align-items-center">
            <div><span class="text-secondary small">New Users This Month</span><h3 class="fw-bold mb-0">{{ number_format($stats['new_users_this_month']) }}</h3></div>
            <div class="stat-icon stat-icon-warning" style="width:48px;height:48px;font-size:1.4rem;"><i class="bi bi-graph-up"></i></div>
          </div>
          <p class="small text-secondary mt-2 mb-0">+{{ $stats['new_tutors_this_month'] }} new tutors this month</p>
        </div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-5">
      <div class="col-lg-8">
        <div class="dashboard-card p-4">
          <h5 class="fw-bold mb-3"><i class="bi bi-graph-up me-2 text-danger"></i>Platform Growth Overview</h5>
          <canvas id="platformChart" style="max-height: 280px; width:100%"></canvas>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="dashboard-card p-4 h-100">
          <h5 class="fw-bold mb-3"><i class="bi bi-pie-chart me-2 text-danger"></i>User Distribution</h5>
          <canvas id="userDistributionChart" style="max-height: 220px; width:100%"></canvas>
          <div class="mt-3 text-center">
            <div class="d-flex justify-content-between small"><span>👨‍🎓 Students</span><strong>{{ number_format($stats['total_students']) }}</strong></div>
            <div class="d-flex justify-content-between small mt-1"><span>👨‍🏫 Tutors</span><strong>{{ number_format($stats['total_tutors']) }}</strong></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tutor Verification Queue -->
    <div class="row g-4 mb-5" id="tutors">
      <div class="col-12">
        <div class="dashboard-card p-4">
          <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
            <h5 class="fw-bold mb-2"><i class="bi bi-person-check me-2 text-danger"></i>Tutor Verification Queue</h5>
            <span class="badge bg-warning text-dark">{{ $stats['pending_tutor_profiles'] }} pending approvals</span>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead class="bg-light">
                <tr>
                  <th>Tutor</th><th>Subject</th><th>Experience</th><th>Rate</th><th>Submitted</th><th>Status</th><th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse($recentTutors as $tutor)
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <i class="bi bi-person-circle fs-4 text-secondary"></i>
                      <div><strong>{{ $tutor->profile_name ?? 'N/A' }}</strong><br><small class="text-secondary">{{ $tutor->user->email ?? 'N/A' }}</small></div>
                    </div>
                   </div>
                   <td>{{ $tutor->subject_category ?? 'N/A' }}</td>
                   <td>{{ $tutor->experience_years ?? 0 }} years</td>
                   <td>${{ number_format($tutor->hourly_rate ?? 0, 2) }}/hr</td>
                   <td><small>{{ $tutor->created_at ? $tutor->created_at->diffForHumans() : 'N/A' }}</small></td>
                   <td>
                    @if($tutor->status == 'pending')
                      <span class="status-badge status-pending"><i class="bi bi-hourglass"></i> Pending</span>
                    @elseif($tutor->status == 'approved')
                      <span class="status-badge status-approved"><i class="bi bi-check-circle"></i> Approved</span>
                    @else
                      <span class="status-badge status-rejected"><i class="bi bi-x-circle"></i> Rejected</span>
                    @endif
                   </td>
                   <td>
                    @if($tutor->status == 'pending')
                      <div class="btn-group btn-group-sm">
                        <button class="btn btn-soft-success rounded-pill me-1" onclick="approveTutor({{ $tutor->id }})"><i class="bi bi-check-lg"></i> Approve</button>
                        <button class="btn btn-soft-danger rounded-pill" onclick="rejectTutor({{ $tutor->id }})"><i class="bi bi-x-lg"></i> Reject</button>
                      </div>
                    @else
                      <span class="text-secondary small">Reviewed</span>
                    @endif
                   </td>
                 </tr>
                @empty
                <tr><td colspan="7" class="text-center text-secondary">No tutor profiles to display</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div class="mt-3 text-center"><a href="#" class="btn btn-outline-custom rounded-pill px-4">View All Tutors <i class="bi bi-arrow-right"></i></a></div>
        </div>
      </div>
    </div>

    <!-- Recent Users Table -->
    <div class="row g-4 mb-5" id="users">
      <div class="col-12">
        <div class="dashboard-card p-4">
          <h5 class="fw-bold mb-3"><i class="bi bi-people me-2 text-danger"></i>Recently Joined Users</h5>
          <div class="table-responsive">
            <table class="table table-hover">
              <thead>
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Status</th><th></th></tr>
              </thead>
              <tbody>
                @forelse($recentUsers as $user)
                <tr>
                  <td>{{ $user->name }}</td>
                  <td>{{ $user->email }}</td>
                  <td><span class="badge {{ $user->role == 'admin' ? 'bg-danger' : ($user->role == 'tutor' ? 'bg-primary' : 'bg-success') }} bg-opacity-10 text-dark">{{ ucfirst($user->role) }}</span></td>
                  <td><small>{{ $user->created_at ? $user->created_at->diffForHumans() : 'N/A' }}</small></td>
                  <td><i class="bi bi-check-circle-fill text-success"></i> Active</td>
                  <td><button class="btn btn-sm btn-outline-custom rounded-pill">Manage</button></td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center">No users found</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- AI Insights Footer -->
    <div class="row g-4 mb-4">
      <div class="col-12">
        <div class="dashboard-card p-4 bg-soft-gradient">
          <div class="d-flex align-items-center gap-3 flex-wrap justify-content-between">
            <div><i class="bi bi-robot fs-2 text-danger"></i></div>
            <div><strong>🤖 AI Platform Insights:</strong> Platform has {{ $stats['total_users'] }} total users with {{ $stats['total_tutors'] }} tutors. 
            {{ $stats['pending_tutor_profiles'] > 0 ? '⚠️ ' . $stats['pending_tutor_profiles'] . ' tutors pending verification — review to unlock potential revenue.' : '✅ All tutor verifications up to date.' }}</div>
            <button class="btn btn-primary-custom rounded-pill">Run Full Report →</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <footer class="mt-3 pt-3 text-center text-secondary small d-flex justify-content-between flex-wrap">
      <span><i class="bi bi-shield-check text-danger"></i> Admin Session Active</span>
      <span>📊 MentorAI v1.0 | Last updated: {{ now()->format('M d, Y H:i') }}</span>
      <span><i class="bi bi-robot"></i> AI monitoring active</span>
    </footer>
  </div>
</div>

<script>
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
  
  // Platform Growth Chart (Users only)
  const chartData = @json($chartData);
  
  const ctx = document.getElementById('platformChart').getContext('2d');
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: chartData.months,
      datasets: [
        {
          label: 'New Users',
          data: chartData.users,
          borderColor: '#ef4444',
          backgroundColor: 'rgba(239,68,68,0.05)',
          tension: 0.3,
          fill: false,
          pointBackgroundColor: '#ef4444',
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      plugins: { legend: { position: 'top' } },
      scales: {
        y: { beginAtZero: true, title: { display: true, text: 'New Users' } }
      }
    }
  });
  
  // User Distribution Pie Chart (Only Students and Tutors)
  const pieCtx = document.getElementById('userDistributionChart').getContext('2d');
  new Chart(pieCtx, {
    type: 'doughnut',
    data: {
      labels: ['Students', 'Tutors'],
      datasets: [{
        data: [{{ $stats['total_students'] }}, {{ $stats['total_tutors'] }}],
        backgroundColor: ['#4f46e5', '#f59e0b'],
        borderWidth: 0,
      }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
  });
  
  // AJAX functions for tutor approval/rejection
  function approveTutor(tutorId) {
    if (confirm('Approve this tutor profile?')) {
      fetch(`/admin/tutor/${tutorId}/approve`, { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } })
        .then(() => location.reload());
    }
  }
  
  function rejectTutor(tutorId) {
    if (confirm('Reject this tutor profile?')) {
      fetch(`/admin/tutor/${tutorId}/reject`, { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } })
        .then(() => location.reload());
    }
  }
</script>
</body>
</html>