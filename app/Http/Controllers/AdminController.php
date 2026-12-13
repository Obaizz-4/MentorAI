<?php

namespace App\Http\Controllers;
use App\Models\Tutor;
use App\Models\Userr;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Payment;
use App\Services\TutorSuspensionService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }


























    /**
 * Show tutor verification page with all pending tutors
 */
public function tutorVerification()
{
    // Session se user ID lein
    $adminId = session('user_id');
    
    if (!$adminId) {
        return redirect()->route('login')->with('error', 'Please login first');
    }
    
    // Get admin from users table
    $admin = Userr::find($adminId);
    
    if (!$admin || $admin->role != 'admin') {
        return redirect()->route('login')->with('error', 'Invalid admin access');
    }
    
    // Get all tutors with pending status, ordered by oldest first
    $pendingTutors = Tutor::with('user')
        ->where('status', 'pending')
        ->orderBy('created_at', 'asc')
        ->paginate(15);
    
    // Get statistics
    $totalPending = Tutor::where('status', 'pending')->count();
    $totalApproved = Tutor::where('status', 'approved')->count();
    $totalRejected = Tutor::where('status', 'rejected')->count();
    $totalTutors = Tutor::count();
    
    return view('Admin.tutor-verification', [
        'adminName' => $admin->name,
        'pendingTutors' => $pendingTutors,
        'totalPending' => $totalPending,
        'totalApproved' => $totalApproved,
        'totalRejected' => $totalRejected,
        'totalTutors' => $totalTutors,
    ]);
}

/**
 * View tutor details
 */
public function viewTutorDetails($id)
{
    $adminId = session('user_id');
    
    if (!$adminId) {
        return response()->json(['error' => 'Unauthorized'], 401);
    }
    
    $admin = Userr::find($adminId);
    
    if (!$admin || $admin->role != 'admin') {
        return response()->json(['error' => 'Unauthorized'], 401);
    }
    
    $tutor = Tutor::with('user')->findOrFail($id);
    
    return response()->json([
        'success' => true,
        'tutor' => $tutor
    ]);
}

/**
 * Approve tutor
 */
public function approveTutor($id, Request $request)
{
    try {
        $adminId = session('user_id');
        
        if (!$adminId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $admin = Userr::find($adminId);
        
        if (!$admin || $admin->role != 'admin') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $tutor = Tutor::findOrFail($id);
        
        // Update tutor status
        $tutor->status = 'approved';
        $tutor->approved_at = now();
        $tutor->admin_rejection_reason = null; // Clear any previous rejection reason
        $tutor->save();
        
        // Also update user role if not already tutor
        $user = Userr::find($tutor->user_id);
        if ($user && $user->role != 'tutor') {
            $user->role = 'tutor';
            $user->save();
        }
        
        return response()->json([
            'success' => true,
            'message' => 'Tutor approved successfully'
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

/**
 * Reject tutor with reason
 */
public function rejectTutor($id, Request $request)
{
    try {
        $adminId = session('user_id');
        
        if (!$adminId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $admin = Userr::find($adminId);
        
        if (!$admin || $admin->role != 'admin') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $request->validate([
            'rejection_reason' => 'required|string|min:10|max:500'
        ]);
        
        $tutor = Tutor::findOrFail($id);
        
        // Update tutor status
        $tutor->status = 'rejected';
        $tutor->rejected_at = now();
        $tutor->admin_rejection_reason = $request->rejection_reason;
        $tutor->save();
        
        return response()->json([
            'success' => true,
            'message' => 'Tutor rejected successfully'
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

























// =====================================================================
// ADMIN : USERS MANAGEMENT TAB
// =====================================================================

/** Admin session check. Admin ho to Userr, warna null */
private function adminUser(): ?Userr
{
    $adminId = session('user_id');
    if (!$adminId) {
        return null;
    }
    $admin = Userr::find($adminId);
    return ($admin && $admin->role === 'admin') ? $admin : null;
}

private function unauthorized()
{
    return response()->json(['success' => false, 'message' => 'Unauthorized. Please login as admin.'], 401);
}

private function currency(): string
{
    return config('services.safepay.currency', 'USD');
}

public function usersManagement()
{
    $admin = $this->adminUser();
    if (!$admin) {
        return redirect()->route('login')->with('error', 'Invalid admin access');
    }

    // Booking khatam ho chuki ho to scheduled suspension abhi lag jaye
    app(TutorSuspensionService::class)->applyDue();

    // ---- Students (profile + booking/payment summary) ----
    $students = Userr::where('role', 'student')
        ->with('studentProfile')
        ->orderBy('created_at', 'desc')
        ->get();

    $studentBookingStats = Booking::selectRaw("
            student_id,
            COUNT(*) AS total,
            SUM(CASE WHEN status IN ('approved','completed') THEN 1 ELSE 0 END) AS confirmed,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed
        ")->groupBy('student_id')->get()->keyBy('student_id');

    $studentSpent = Payment::where('status', Payment::STATUS_PAID)
        ->selectRaw('student_id, SUM(amount) AS spent')
        ->groupBy('student_id')
        ->pluck('spent', 'student_id');

    // ---- Tutors + profiles ----
    $tutors = Userr::where('role', 'tutor')
        ->with(['tutorProfiles' => function ($query) {
            $query->orderBy('created_at', 'desc');
        }])
        ->orderBy('created_at', 'desc')
        ->get();

    // Har profile ki abhi chal rahi booking (sab se late end_date wali)
    $activeBookings = Booking::with('student')
        ->where('status', Booking::STATUS_APPROVED)
        ->whereDate('end_date', '>=', Carbon::today()->toDateString())
        ->orderBy('end_date', 'asc')
        ->get()
        ->keyBy('tutor_id');

    // Har profile kitni dafa book hui + total income
    $profileBooked = Booking::selectRaw("tutor_id, COUNT(*) AS times_booked")
        ->whereIn('status', ['approved', 'completed'])
        ->groupBy('tutor_id')
        ->pluck('times_booked', 'tutor_id');

    $profileIncomeRows = Payment::where('status', Payment::STATUS_PAID)
        ->selectRaw('tutor_id, SUM(tutor_amount) AS income, SUM(amount) AS gross')
        ->groupBy('tutor_id')
        ->get()
        ->keyBy('tutor_id');

    return view('Admin.users_management', [
        'admin'               => $admin,
        'adminName'           => $admin->name,
        'students'            => $students,
        'studentBookingStats' => $studentBookingStats,
        'studentSpent'        => $studentSpent,
        'tutors'              => $tutors,
        'activeBookings'      => $activeBookings,
        'profileBooked'       => $profileBooked,
        'profileIncomeRows'   => $profileIncomeRows,
        'registrationStats'   => $this->liveStats(),
        'currency'            => $this->currency(),
    ]);
}

/** Cards ke live numbers (page load + har polling par) */
private function liveStats(): array
{
    $today = Carbon::today();

    return [
        'total_registered'   => Userr::count(),
        'total_students'     => Userr::where('role', 'student')->count(),
        'total_tutors'       => Userr::where('role', 'tutor')->count(),
        'total_admins'       => Userr::where('role', 'admin')->count(),
        'total_profiles'     => Tutor::count(),
        'booked_profiles'    => Booking::where('status', Booking::STATUS_APPROVED)
                                    ->whereDate('end_date', '>=', $today->toDateString())
                                    ->distinct()->count('tutor_id'),
        'suspended_profiles' => Tutor::where('is_suspended', true)->count(),
        'new_students_today' => Userr::where('role', 'student')->whereDate('created_at', $today->toDateString())->count(),
        'new_tutors_today'   => Userr::where('role', 'tutor')->whereDate('created_at', $today->toDateString())->count(),
        'server_time'        => now()->format('h:i:s A'),
    ];
}

/** Ek time range mein kitne naye users (role: student ya tutor) register hue */
private function registeredCount(string $role, Carbon $from, Carbon $to): int
{
    return Userr::where('role', $role)->whereBetween('created_at', [$from, $to])->count();
}

// ---------------------------------------------------------------------
//  LIVE CHART  (asli database data, koi random nahi)
// ---------------------------------------------------------------------
public function getChartData(Request $request)
{
    if (!$this->adminUser()) {
        return $this->unauthorized();
    }

    $period   = $request->get('period', 'weekly');
    $labels   = [];
    $students = [];
    $tutors   = [];

    if ($period === 'daily') {                        // aaj ka din, ghante ke hisaab se
        $rows = Userr::where('created_at', '>=', Carbon::today())
            ->whereIn('role', ['student', 'tutor'])
            ->get(['role', 'created_at']);

        for ($h = 0; $h < 24; $h++) {
            $inHour     = $rows->filter(fn ($u) => (int) $u->created_at->format('G') === $h);
            $labels[]   = Carbon::today()->setHour($h)->format('g A');
            $students[] = $inHour->where('role', 'student')->count();
            $tutors[]   = $inHour->where('role', 'tutor')->count();
        }
    } elseif ($period === 'weekly') {                 // pichle 7 din
        for ($i = 6; $i >= 0; $i--) {
            $d = Carbon::today()->subDays($i);
            $labels[]   = $d->format('D, M j');
            $students[] = $this->registeredCount('student', $d->copy()->startOfDay(), $d->copy()->endOfDay());
            $tutors[]   = $this->registeredCount('tutor', $d->copy()->startOfDay(), $d->copy()->endOfDay());
        }
    } elseif ($period === 'yearly') {                 // pichle 5 saal
        for ($i = 4; $i >= 0; $i--) {
            $from = Carbon::today()->startOfYear()->subYears($i);
            $to   = $from->copy()->endOfYear();
            $labels[]   = $from->format('Y');
            $students[] = $this->registeredCount('student', $from, $to);
            $tutors[]   = $this->registeredCount('tutor', $from, $to);
        }
    } else {                                          // monthly: pichle 6 mahine
        for ($i = 5; $i >= 0; $i--) {
            $from = Carbon::today()->startOfMonth()->subMonthsNoOverflow($i);
            $to   = $from->copy()->endOfMonth();
            $labels[]   = $from->format('M Y');
            $students[] = $this->registeredCount('student', $from, $to);
            $tutors[]   = $this->registeredCount('tutor', $from, $to);
        }
    }

    return response()->json([
        'success' => true,
        'period'  => $period,
        'labels'  => $labels,
        'students' => $students,
        'tutors'   => $tutors,
        'totals'   => ['students' => array_sum($students), 'tutors' => array_sum($tutors)],
        'stats'   => $this->liveStats(),
    ]);
}

public function getUserStats()
{
    if (!$this->adminUser()) {
        return $this->unauthorized();
    }

    app(TutorSuspensionService::class)->applyDue();

    return response()->json([
        'success' => true,
        'stats'   => $this->liveStats(),
    ]);
}

// ---------------------------------------------------------------------
//  DELETE
// ---------------------------------------------------------------------
public function deleteStudent($id)
{
    if (!$this->adminUser()) {
        return $this->unauthorized();
    }

    try {
        $student = Userr::where('role', 'student')->find($id);
        if (!$student) {
            return response()->json(['success' => false, 'message' => 'Student not found'], 404);
        }

        $studentName = $student->name;
        $student->delete();

        return response()->json([
            'success' => true,
            'message' => "Student '{$studentName}' has been deleted successfully",
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to delete student: ' . $e->getMessage(),
        ], 500);
    }
}

public function deleteTutor($id)
{
    if (!$this->adminUser()) {
        return $this->unauthorized();
    }

    try {
        $tutor = Userr::where('role', 'tutor')->find($id);
        if (!$tutor) {
            return response()->json(['success' => false, 'message' => 'Tutor not found'], 404);
        }

        $tutor->tutorProfiles()->delete();

        $tutorName = $tutor->name;
        $tutor->delete();

        return response()->json([
            'success' => true,
            'message' => "Tutor '{$tutorName}' and all associated profiles have been deleted successfully",
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to delete tutor: ' . $e->getMessage(),
        ], 500);
    }
}

// ---------------------------------------------------------------------
//  STUDENT FULL DETAILS (View button)
// ---------------------------------------------------------------------
public function studentDetails($id)
{
    if (!$this->adminUser()) {
        return $this->unauthorized();
    }

    $user = Userr::where('role', 'student')->with('studentProfile')->find($id);
    if (!$user) {
        return response()->json(['success' => false, 'message' => 'Student not found'], 404);
    }

    $profile  = $user->studentProfile;
    $bookings = Booking::with('tutor.user')
        ->where('student_id', $user->id)
        ->orderByDesc('created_at')
        ->get();

    $spent = (float) Payment::where('student_id', $user->id)->where('status', Payment::STATUS_PAID)->sum('amount');

    $levels = \App\Models\Student::LEVELS;
    $goals  = \App\Models\Student::GOALS;

    return response()->json([
        'success' => true,
        'currency' => $this->currency(),
        'student' => [
            'id'           => $user->id,
            'name'         => $user->name,
            'email'        => $user->email,
            'verified'     => (bool) $user->email_verified,
            'joined'       => optional($user->created_at)->format('d M Y, h:i A'),
            'academic_level'     => $profile ? ($levels[$profile->academic_level] ?? $profile->academic_level) : null,
            'learning_goal'      => $profile ? ($goals[$profile->learning_goal] ?? $profile->learning_goal) : null,
            'goal_details'       => $profile->goal_details ?? null,
            'interests'          => $profile && is_array($profile->interests) ? $profile->interests : [],
            'preferred_language' => $profile->preferred_language ?? null,
            'budget_max'         => $profile->budget_max ?? null,
            'learning_style'     => $profile->learning_style ?? null,
            'career_details'     => $profile->career_details ?? null,
            'profile_completeness' => $profile ? $profile->completeness() : 0,
        ],
        'stats' => [
            'total_bookings' => $bookings->count(),
            'requested'      => $bookings->where('status', 'requested')->count(),
            'active'         => $bookings->where('status', 'approved')->filter(fn ($b) => Carbon::parse($b->end_date)->gte(Carbon::today()))->count(),
            'completed'      => $bookings->where('status', 'completed')->count(),
            'cancelled'      => $bookings->whereIn('status', ['cancelled', 'rejected'])->count(),
            'total_spent'    => round($spent, 2),
        ],
        'bookings' => $bookings->take(25)->map(fn ($b) => [
            'id'      => $b->id,
            'tutor'   => optional($b->tutor)->profile_name ?? 'Deleted profile',
            'tutor_name' => optional(optional($b->tutor)->user)->name,
            'subject' => optional($b->tutor)->subject_category,
            'start'   => optional($b->start_date)->format('d M Y'),
            'end'     => optional($b->end_date)->format('d M Y'),
            'status'  => $b->status,
            'payment' => $b->payment_status,
            'amount'  => (float) $b->total_amount,
        ])->values(),
    ]);
}

// ---------------------------------------------------------------------
//  TUTOR PROFILE FULL DETAILS (View button): booked history, income, current booking
// ---------------------------------------------------------------------
public function tutorProfileDetails($id)
{
    if (!$this->adminUser()) {
        return $this->unauthorized();
    }

    $profile = Tutor::with('user')->find($id);
    if (!$profile) {
        return response()->json(['success' => false, 'message' => 'Profile not found'], 404);
    }

    $svc      = app(TutorSuspensionService::class);
    $svc->applyDue();
    $profile->refresh();

    $bookings = Booking::with('student')
        ->where('tutor_id', $profile->id)
        ->orderByDesc('created_at')
        ->get();

    $confirmed = $bookings->whereIn('status', ['approved', 'completed']);

    $pay = Payment::where('tutor_id', $profile->id)->where('status', Payment::STATUS_PAID)
        ->selectRaw('COALESCE(SUM(amount),0) gross, COALESCE(SUM(tutor_amount),0) income, COALESCE(SUM(commission_amount),0) commission, COUNT(*) paid_count')
        ->first();

    $current = $svc->activeBooking($profile);

    $reviews = Review::where('tutor_id', $profile->id);

    return response()->json([
        'success'  => true,
        'currency' => $this->currency(),
        'profile'  => [
            'id'               => $profile->id,
            'profile_name'     => $profile->profile_name,
            'subject_category' => $profile->subject_category,
            'specialization'   => $profile->specialization,
            'description'      => $profile->description,
            'qualification'    => $profile->qualification,
            'experience_years' => $profile->experience_years,
            'hourly_rate'      => $profile->hourly_rate,
            'language'         => $profile->language,
            'teaching_topics'  => is_array($profile->teaching_topics) ? $profile->teaching_topics : [],
            'class_time'       => ($profile->available_from_label && $profile->available_until_label)
                                    ? $profile->available_from_label . ' - ' . $profile->available_until_label : null,
            'status'           => $profile->status,
            'created'          => optional($profile->created_at)->format('d M Y'),
            'approved'         => optional($profile->approved_at)->format('d M Y'),
            'tutor_name'       => optional($profile->user)->name,
            'tutor_email'      => optional($profile->user)->email,
            'picture'          => $profile->profile_picture ? asset('storage/' . $profile->profile_picture) : null,
            'cv'               => $profile->cv_file ? asset('storage/' . $profile->cv_file) : null,
        ],
        'stats' => [
            'times_booked'  => $confirmed->count(),
            'completed'     => $bookings->where('status', 'completed')->count(),
            'cancelled'     => $bookings->whereIn('status', ['cancelled', 'rejected'])->count(),
            'requests'      => $bookings->where('status', 'requested')->count(),
            'unique_students' => $confirmed->pluck('student_id')->unique()->count(),
            'gross'         => round((float) $pay->gross, 2),
            'income'        => round((float) $pay->income, 2),
            'commission'    => round((float) $pay->commission, 2),
            'paid_count'    => (int) $pay->paid_count,
            'avg_rating'    => round((float) ($reviews->avg('rating') ?? 0), 1),
            'reviews_count' => $reviews->count(),
        ],
        'current_booking' => $current ? $svc->bookingInfo($current) + [
            'topic'  => $current->topic,
            'amount' => (float) $current->total_amount,
        ] : null,
        'suspension' => [
            'state'            => $profile->suspensionState(),   // active | scheduled | suspended
            'type'             => $profile->suspension_type,
            'duration'         => $profile->suspensionDurationLabel(),
            'reason'           => $profile->suspension_reason,
            'since'            => optional($profile->suspended_at)->format('d M Y, h:i A'),
            'until'            => optional($profile->suspended_until)->format('d M Y, h:i A'),
            'scheduled_from'   => optional($profile->scheduled_suspension_from)->format('d M Y'),
            'scheduled_type'   => $profile->scheduled_suspension_type,
            'scheduled_days'   => $profile->scheduled_suspension_days,
            'scheduled_reason' => $profile->scheduled_suspension_reason,
        ],
        'bookings' => $bookings->take(30)->map(fn ($b) => [
            'id'      => $b->id,
            'student' => optional($b->student)->name ?? 'Deleted student',
            'topic'   => $b->topic,
            'start'   => optional($b->start_date)->format('d M Y'),
            'end'     => optional($b->end_date)->format('d M Y'),
            'status'  => $b->status,
            'payment' => $b->payment_status,
            'amount'  => (float) $b->total_amount,
        ])->values(),
    ]);
}

// ---------------------------------------------------------------------
//  SUSPEND / UNSUSPEND
// ---------------------------------------------------------------------
public function suspendProfile(Request $request, $id)
{
    if (!$this->adminUser()) {
        return $this->unauthorized();
    }

    $data = $request->validate([
        'type'                  => 'required|in:temporary,permanent',
        'days'                  => 'required_if:type,temporary|nullable|integer|min:1|max:365',
        'reason'                => 'required|string|min:5|max:500',
        'schedule_after_booking' => 'nullable|boolean',
    ]);

    $profile = Tutor::with('user')->find($id);
    if (!$profile) {
        return response()->json(['success' => false, 'message' => 'Profile not found'], 404);
    }

    if ($profile->isSuspendedNow()) {
        return response()->json(['success' => false, 'message' => 'This profile is already suspended. Unsuspend it first to change the suspension.'], 422);
    }

    $svc    = app(TutorSuspensionService::class);
    $days   = $data['type'] === 'temporary' ? (int) $data['days'] : null;
    $result = $svc->suspend($profile, $data['type'], $days, $data['reason'], (bool) ($data['schedule_after_booking'] ?? false));

    if ($result['status'] === 'needs_confirmation') {
        // Admin ko popup: profile booked hai, kis student ne, kab tak
        return response()->json([
            'success'            => false,
            'needs_confirmation' => true,
            'booking'            => $result['booking'],
            'message'            => 'This profile is currently booked.',
        ], 409);
    }

    if ($result['status'] === 'scheduled') {
        return response()->json([
            'success' => true,
            'state'   => 'scheduled',
            'message' => "Profile will be suspended automatically on {$result['from']} (after the current booking ends). The tutor has been notified by email.",
        ]);
    }

    return response()->json([
        'success' => true,
        'state'   => 'suspended',
        'message' => 'Profile suspended. The tutor has been notified by email.',
    ]);
}

public function unsuspendProfile($id)
{
    if (!$this->adminUser()) {
        return $this->unauthorized();
    }

    $profile = Tutor::with('user')->find($id);
    if (!$profile) {
        return response()->json(['success' => false, 'message' => 'Profile not found'], 404);
    }

    if (!$profile->is_suspended && !$profile->suspension_scheduled) {
        return response()->json(['success' => false, 'message' => 'This profile is not suspended.'], 422);
    }

    $result = app(TutorSuspensionService::class)->unsuspend($profile);

    return response()->json([
        'success' => true,
        'message' => $result === 'unsuspended'
            ? 'Profile unsuspended. It is visible to students again and the tutor has been notified.'
            : 'Scheduled suspension cancelled.',
    ]);
}
}