<?php

namespace App\Http\Controllers;
use App\Models\Tutor;
use App\Models\Userr;
use Illuminate\Http\Request;
use Hash;
use Auth;
use App\Mail\EmailVerificationMail;
use Illuminate\Support\Str;

use Illuminate\Support\Facades\Mail;






class UserrController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function get_login()
    {
        return view('Auth.loginpage');
    }

     public function quiz()
    {
        return view('Student.quiz-analysis');
    }

    

       public function AdminLogin()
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
        
        // Dashboard Statistics
        $stats = $this->getAdminStats();
        
        // Recent activities
        $recentUsers = Userr::orderBy('created_at', 'desc')->limit(10)->get();
        $recentTutors = Tutor::with('user')->orderBy('created_at', 'desc')->limit(10)->get();
        // $recentBookings = Booking::with(['student', 'tutor'])->orderBy('created_at', 'desc')->limit(10)->get();
        // $recentPayments = Payment::with(['booking'])->orderBy('created_at', 'desc')->limit(10)->get();
        // $recentReviews = Review::with(['student', 'tutor'])->orderBy('created_at', 'desc')->limit(10)->get();
        
        // Chart data for last 6 months
        $chartData = $this->getChartData();
        
        return view('dashboard.Admin', [
            'admin' => $admin,
            'stats' => $stats,
            'recentUsers' => $recentUsers,
            'recentTutors' => $recentTutors,
            // 'recentBookings' => $recentBookings,
            // 'recentPayments' => $recentPayments,
            // 'recentReviews' => $recentReviews,
            'chartData' => $chartData,
            'adminName' => $admin->name
        ]);
    }
    
    /**
     * Get comprehensive admin statistics
     */
    private function getAdminStats()
    {
        return [
            'total_users' => Userr::count(),
            'total_students' => Userr::where('role', 'student')->count(),
            'total_tutors' => Userr::where('role', 'tutor')->count(),
            'total_admins' => Userr::where('role', 'admin')->count(),
            
            'total_tutor_profiles' => Tutor::count(),
            'pending_tutor_profiles' => Tutor::where('status', 'pending')->count(),
            'approved_tutor_profiles' => Tutor::where('status', 'approved')->count(),
            'rejected_tutor_profiles' => Tutor::where('status', 'rejected')->count(),
            
            // 'total_bookings' => Booking::count(),
            // 'pending_bookings' => Booking::where('status', 'pending')->count(),
            // 'confirmed_bookings' => Booking::where('status', 'confirmed')->count(),
            // 'completed_bookings' => Booking::where('status', 'completed')->count(),
            // 'cancelled_bookings' => Booking::where('status', 'cancelled')->count(),
            
            // 'total_payments' => Payment::count(),
            // 'total_revenue' => Payment::where('status', 'completed')->sum('amount'),
            // 'pending_payments' => Payment::where('status', 'pending')->count(),
            
            // 'total_reviews' => Review::count(),
            // 'average_rating' => Review::avg('rating') ?? 0,
            
            'new_users_this_month' => Userr::whereMonth('created_at', now()->month)->count(),
            'new_tutors_this_month' => Userr::where('role', 'tutor')->whereMonth('created_at', now()->month)->count(),
            // 'new_bookings_this_month' => Booking::whereMonth('created_at', now()->month)->count(),
            // 'revenue_this_month' => Payment::where('status', 'completed')->whereMonth('created_at', now()->month)->sum('amount'),
        ];
    }
    
    /**
     * Get chart data for the last 6 months
     */
    private function getChartData()
    {
        $months = [];
        $userData = [];
        $bookingData = [];
        $revenueData = [];
        
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $monthName = $month->format('M Y');
            $months[] = $monthName;
            
            $userData[] = Userr::whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->count();
            
            // $bookingData[] = Booking::whereYear('created_at', $month->year)
            //     ->whereMonth('created_at', $month->month)
            //     ->count();
            
            // $revenueData[] = Payment::where('status', 'completed')
            //     ->whereYear('created_at', $month->year)
            //     ->whereMonth('created_at', $month->month)
            //     ->sum('amount');
        }
        
        return [
            'months' => $months,
            'users' => $userData,
            'bookings' => $bookingData,
            'revenue' => $revenueData,
        ];
    }


    public function Student()
    {
        return view('dashboard.student');
    }

   
// app/Http/Controllers/UserrController.php

public function TutorLogin()
{
    // Session se user ID lein
    $tutorId = session('user_id');
    
    if (!$tutorId) {
        return redirect()->route('login')->with('error', 'Please login first');
    }
    
    // Get tutor from users table with session data
    $user = Userr::find($tutorId);
    
    if (!$user || $user->role != 'tutor') {
        return redirect()->route('login')->with('error', 'Invalid tutor access');
    }
    
    // Tutor ke profiles fetch karein
    $profiles = Tutor::where('user_id', $tutorId)->get();
    
    // Profile statistics
    $totalProfiles = $profiles->count();
    $pendingCount = Tutor::where('user_id', $tutorId)->where('status', 'pending')->count();
    $approvedCount = Tutor::where('user_id', $tutorId)->where('status', 'approved')->count();
    $rejectedCount = Tutor::where('user_id', $tutorId)->where('status', 'rejected')->count();
    
    // Total earnings from bookings (if booking system exists)
    $totalEarnings = 0; // You can calculate from bookings table if needed
    
    // Upcoming sessions count (if booking system exists)
    $upcomingSessions = 0; // You can calculate from bookings table if needed
    
    return view('dashboard.tutor', [
        'user' => $user,
        'profiles' => $profiles,
        'totalProfiles' => $totalProfiles,
        'pendingCount' => $pendingCount,
        'approvedCount' => $approvedCount,
        'rejectedCount' => $rejectedCount,
        'totalEarnings' => $totalEarnings,
        'upcomingSessions' => $upcomingSessions,
        'userName' => $user->name
    ]);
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
   public function storeee(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:userrs',
        'role' => 'required|in:student,tutor',
        'password' => 'required|string|min:8|confirmed',
    ]);

    $user = Userr::create([
        'name' => $request->name,
        'email' => $request->email,
        'role' => $request->role,
        'password' => Hash::make($request->password),
    ]);

    return redirect()->route('Auth.loginpage')->with('success', 'verify your email then ! Please login.');
}





















public function store(Request $request)
{
    $request->validate([
        'name'     => 'required|string|max:255',
        'email'    => 'required|email|unique:userrs',
        'role'     => 'required|in:student,tutor',
        'password' => 'required|string|min:8|confirmed',
    ]);

    $verificationToken = Str::random(60);

    $user = Userr::create([
        'name'               => $request->name,
        'email'              => $request->email,
        'role'               => $request->role,
        'password'           => Hash::make($request->password),
        'email_verified'     => false,
        'verification_token' => $verificationToken,
    ]);

    try {
        Mail::to($user->email)
            ->send(new EmailVerificationMail($user, $verificationToken));

        return redirect()->route('Auth.loginpage')->with([
            'success'   => 'Account created! Please check your email to verify your account before logging in.',
            'form_type' => 'register',
        ]);
    } catch (\Exception $e) {
        return redirect()->route('Auth.loginpage')->with([
            'success'   => 'Account created! But verification email could not be sent. Please contact support.',
            'form_type' => 'register',
        ]);
    }
}

// ─── VERIFY EMAIL ────────────────────────────────────────────
public function verifyEmail($token)
{
    $user = Userr::where('verification_token', $token)->first();

    if (!$user) {
        return redirect()->route('Auth.loginpage')->with([
            'error'     => 'Invalid or expired verification link.',
            'form_type' => 'login',
        ]);
    }

    if ($user->email_verified) {
        return redirect()->route('Auth.loginpage')->with([
            'success'   => 'Email already verified. You can login now.',
            'form_type' => 'login',
        ]);
    }

    $user->verifyEmail();

    return redirect()->route('Auth.loginpage')->with([
        'success'   => 'Email verified successfully! You can now login.',
        'form_type' => 'login',
    ]);
}

// ─── RESEND VERIFICATION ─────────────────────────────────────
public function resendVerification(Request $request)
{
    $request->validate([
        'email' => 'required|email|exists:userrs,email',
    ]);

    $user = Userr::where('email', $request->email)->first();

    if ($user->email_verified) {
        return back()->with('error', 'Email is already verified.');
    }

    $verificationToken          = Str::random(60);
    $user->verification_token   = $verificationToken;
    $user->save();

    Mail::to($user->email)->send(new EmailVerificationMail($user, $verificationToken));

    return back()->with('success', 'Verification email sent successfully!');
}

// ─── LOGIN — email_verified check add karo ────────────────────
public function loginn(Request $request)
{
    $request->validate([
        'email'    => 'required|email',
        'password' => 'required|string',
    ]);

    $user = Userr::where('email', $request->email)->first();

    if (!$user || !Hash::check($request->password, $user->password)) {
        return redirect()->back()->with([
            'error'     => 'Email ya password ghalat hai.',
            'form_type' => 'login'
        ]);
    }

    // Email verification check
    if (!$user->isEmailVerified()) {
        return redirect()->back()->with([
            'error'     => 'Please verify your email first. Check your inbox for verification link.',
            'form_type' => 'login'
        ]);
    }

    // Session save karo
    session([
        'user_id' => $user->id,
        'role'    => $user->role,
        'name'    => $user->name,
    ]);

    // MentorAI ke roles ke hisaab se redirect
    if ($user->role == 'admin') {
        return redirect()->route('admin.login');
    } elseif ($user->role == 'tutor') {
        return redirect()->route('tutor.login');
    } elseif ($user->role == 'student') {
        return redirect()->route('student.login');
    } else {
        return redirect()->back()->with([
            'error'     => 'Invalid role.',
            'form_type' => 'login'
        ]);
    }
}
    








public function loginnn(Request $request)
{
    $request->validate([
        'email' => 'required|email',
        'password' => 'required|string',
    ]);

    $user = Userr::where('email', $request->email)->first();

    if ($user && Hash::check($request->password, $user->password)) {
        

        // Save user in session
        session([
            'user_id' => $user->id,
            'role' => $user->role,
            'name' => $user->name,
        ]);

        // Redirect according to role
        if ($user->role == 'admin') {
            return redirect()->route('admin.login');
        } elseif ($user->role == 'tutor') {
            return redirect()->route('tutor.login');
        } elseif ($user->role == 'student') {
            return redirect()->route('student.login');
        } else {
            return redirect()->back()->with('error', 'Invalid role.');
        }

    } else {
        return redirect()->back()->with([
            'error' => 'Email ya password ghalat hai.',
            'form_type' => 'login'
        ]);
    }
}




 public function logout(Request $request)
    {
        session()->flush();
        return redirect('/login')->with('success', 'Logged out successfully');
    }








    /**
     * Display the specified resource.
     */
    
    public function show(Userr $userr)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Userr $userr)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Userr $userr)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Userr $userr)
    {
        //
    }
}
