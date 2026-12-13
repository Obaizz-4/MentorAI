<?php
// app/Http/Controllers/StudentController.php

namespace App\Http\Controllers;

use App\Models\Userr;
use App\Models\Tutor;
use App\Models\Booking; // Add this import
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB; // Add this import for DB transactions
use Illuminate\Support\Facades\Log; // Optional: for better error logging


use Carbon\Carbon;

class StudentController extends Controller
{
    // Your existing StudentLogin method
    public function StudentLogin_old()
    {
        // Session se user ID lein
        $StudentId = session('user_id');
        
        if (!$StudentId) {
            return redirect()->route('login')->with('error', 'Please login first');
        }
        
        // Get student from users table with session data
        $user = Userr::find($StudentId);
        
        if (!$user || $user->role != 'student') {
            return redirect()->route('login')->with('error', 'Invalid student access');
        }
        
        return view('dashboard.student', [
            'user' => $user
        ]);
    }


    public function StudentLogin()
    {
        $StudentId = session('user_id');
 
        if (!$StudentId) {
            return redirect()->route('login')->with('error', 'Please login first');
        }
 
        $user = Userr::find($StudentId);
 
        if (!$user || $user->role != 'student') {
            return redirect()->route('login')->with('error', 'Invalid student access');
        }
 
        // ── STATS ──────────────────────────────────────────────────────────────
 
        // Total sessions completed
        $sessionsCompleted = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_COMPLETED)
            ->count();
 
        // Sessions this month
        $sessionsThisMonth = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_COMPLETED)
            ->whereMonth('updated_at', now()->month)
            ->whereYear('updated_at', now()->year)
            ->count();
 
        // Total spending (sum of completed bookings)
        $totalSpending = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_COMPLETED)
            ->sum('total_amount');
 
        // Active/approved tutors count (distinct)
        $activeTutorsCount = Booking::where('student_id', $StudentId)
            ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
            ->distinct('tutor_id')
            ->count('tutor_id');
 
        // Subjects of active tutors
        $activeTutorSubjects = Booking::where('student_id', $StudentId)
            ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
            ->with('tutor:id,subject_category')
            ->get()
            ->pluck('tutor.subject_category')
            ->filter()
            ->unique()
            ->take(3)
            ->implode(', ');
 
        // Pending/requested bookings count
        $pendingBookings = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_REQUESTED)
            ->count();
 
        // ── UPCOMING SESSIONS ──────────────────────────────────────────────────
        $upcomingSessions = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_APPROVED)
            ->where('start_date', '>=', now()->toDateString())
            ->with('tutor:id,profile_name,subject_category,user_id')
            ->orderBy('start_date')
            ->take(3)
            ->get();
 
        // Next session
        $nextSession = $upcomingSessions->first();
 
        // ── CHART DATA — monthly bookings (last 6 months) ─────────────────────
        $monthlyBookings = Booking::where('student_id', $StudentId)
            ->whereIn('status', [Booking::STATUS_COMPLETED, Booking::STATUS_APPROVED])
            ->where('created_at', '>=', now()->subMonths(6))
            ->selectRaw('MONTH(created_at) as month, YEAR(created_at) as year, COUNT(*) as total')
            ->groupBy('year', 'month')
            ->orderBy('year')
            ->orderBy('month')
            ->get();
 
        // Build last 6 months labels + data
        $chartLabels = [];
        $chartData   = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $chartLabels[] = $date->format('M Y');
            $found = $monthlyBookings->first(fn($b) =>
                $b->month == $date->month && $b->year == $date->year
            );
            $chartData[] = $found ? $found->total : 0;
        }
 
        // ── RECENT COMPLETED BOOKINGS (for history table) ─────────────────────
        $recentBookings = Booking::where('student_id', $StudentId)
            ->with('tutor:id,profile_name,subject_category')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();
 
        return view('dashboard.student', compact(
            'user',
            'sessionsCompleted',
            'sessionsThisMonth',
            'totalSpending',
            'activeTutorsCount',
            'activeTutorSubjects',
            'pendingBookings',
            'upcomingSessions',
            'nextSession',
            'chartLabels',
            'chartData',
            'recentBookings'
        ));
    }
    
    // New method to show find tutors page
   // In StudentController.php - Update findTutors method
public function findTutors()
{
    $StudentId = session('user_id');
    
    if (!$StudentId) {
        return redirect()->route('login')->with('error', 'Please login first');
    }
    
    $user = Userr::find($StudentId);
    
    if (!$user || $user->role != 'student') {
        return redirect()->route('login')->with('error', 'Invalid student access');
    }
    
    // Get all tutors with their reviews loaded
    $tutors = Tutor::where('is_booked', 'no')
                   ->where('status', 'approved')
                   ->with(['reviews' => function($query) {
                       $query->with('student'); // Load student for each review
                   }])
                   ->orderBy('created_at', 'desc')
                   ->get();
    
    // Calculate average rating and count for each tutor
    foreach ($tutors as $tutor) {
        $tutor->avg_rating = $tutor->reviews->avg('rating') ?? 0;
        $tutor->reviews_count = $tutor->reviews->count();
    }
    
    return view('Student.find-tutors', [
        'user' => $user,
        'tutors' => $tutors
    ]);
}
    
    // Method to get tutor details for AJAX view
    // In StudentController.php - Update getTutorDetails method
public function getTutorDetails($id)
{
    $tutor = Tutor::with(['user', 'reviews.student'])->findOrFail($id);
    
    // Decode JSON fields if they are stored as JSON
    if (is_string($tutor->teaching_topics)) {
        $tutor->teaching_topics = json_decode($tutor->teaching_topics, true);
    }
    if (is_string($tutor->availability)) {
        $tutor->availability = json_decode($tutor->availability, true);
    }
    
    // Calculate average rating
    $tutor->avg_rating = $tutor->reviews->avg('rating') ?? 0;
    $tutor->reviews_count = $tutor->reviews->count();
    
    // Format reviews with student names
    $formattedReviews = $tutor->reviews->map(function($review) {
        return [
            'id' => $review->id,
            'rating' => $review->rating,
            'review' => $review->review,
            'student_name' => $review->student ? $review->student->name : 'Anonymous',
            'created_at' => $review->created_at ? $review->created_at->format('M d, Y') : null,
        ];
    });
    
    return response()->json([
        'success' => true,
        'tutor' => $tutor,
        'reviews' => $formattedReviews,
        'avg_rating' => $tutor->avg_rating,
        'reviews_count' => $tutor->reviews_count
    ]);
}






// In StudentController.php - Add this method
public function getTutorReviews($tutorId)
{
    $tutor = Tutor::findOrFail($tutorId);
    
    $reviews = Review::where('tutor_id', $tutorId)
        ->with('student')
        ->orderBy('created_at', 'desc')
        ->get()
        ->map(function($review) {
            return [
                'id' => $review->id,
                'rating' => $review->rating,
                'review' => $review->review,
                'student_name' => $review->student ? $review->student->name : 'Anonymous',
                'created_at' => $review->created_at->format('M d, Y'),
            ];
        });
    
    $avgRating = Review::where('tutor_id', $tutorId)->avg('rating') ?? 0;
    
    return response()->json([
        'success' => true,
        'reviews' => $reviews,
        'avg_rating' => round($avgRating, 1),
        'total_reviews' => $reviews->count()
    ]);
}
public function bookTutor(Request $request)
{
    try {
        // Validate request
        $request->validate([
            'tutor_id' => 'required|exists:tutor,id',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'topic' => 'required|string|max:255',
            'message' => 'nullable|string|max:1000'
        ]);
        
        // Get student ID from session
        $studentId = session('user_id');
        
        if (!$studentId) {
            return response()->json([
                'success' => false,
                'error' => 'Please login first'
            ], 401);
        }
        
        // Get student details
        $student = Userr::find($studentId);
        
        if (!$student || $student->role != 'student') {
            return response()->json([
                'success' => false,
                'error' => 'Invalid student access'
            ], 403);
        }
        
        // Get tutor details
        $tutor = Tutor::find($request->tutor_id);
        
        if (!$tutor) {
            return response()->json([
                'success' => false,
                'error' => 'Tutor not found'
            ], 404);
        }
        
        // Check if tutor is already booked
        if ($tutor->is_booked === 'yes') {
            return response()->json([
                'success' => false,
                'error' => 'This tutor is already booked. Please choose another tutor.'
            ]);
        }
        
        // Check if tutor status is approved
        if ($tutor->status !== 'approved') {
            return response()->json([
                'success' => false,
                'error' => 'This tutor is not available for booking at the moment.'
            ]);
        }
        
        // Calculate days between dates
        $startDate = new \DateTime($request->start_date);
        $endDate = new \DateTime($request->end_date);
        $interval = $startDate->diff($endDate);
        $totalDays = $interval->days + 1; // Including both start and end dates
        
        // Calculate duration display
        if ($totalDays >= 30) {
            $months = floor($totalDays / 30);
            $remainingDays = $totalDays % 30;
            if ($remainingDays > 0) {
                $durationDisplay = $months . ' month' . ($months > 1 ? 's' : '') . ' and ' . $remainingDays . ' day' . ($remainingDays > 1 ? 's' : '');
            } else {
                $durationDisplay = $months . ' month' . ($months > 1 ? 's' : '');
            }
        } else if ($totalDays >= 7) {
            $weeks = floor($totalDays / 7);
            $remainingDays = $totalDays % 7;
            if ($remainingDays > 0) {
                $durationDisplay = $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' and ' . $remainingDays . ' day' . ($remainingDays > 1 ? 's' : '');
            } else {
                $durationDisplay = $weeks . ' week' . ($weeks > 1 ? 's' : '');
            }
        } else {
            $durationDisplay = $totalDays . ' day' . ($totalDays > 1 ? 's' : '');
        }
        
        // Calculate total amount (assuming daily rate = hourly_rate * 4 hours per day)
        $dailyRate = $tutor->hourly_rate * 4;
        $totalAmount = $dailyRate * $totalDays;
        
        // NO CONFLICT CHECK - Anyone can send request even if date range is already booked
        
        // Create booking
        DB::beginTransaction();
        
        $booking = Booking::create([
            'student_id' => $studentId,
            'tutor_id' => $request->tutor_id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'duration_display' => $durationDisplay,
            'total_days' => $totalDays,
            'topic' => $request->topic,
            'message' => $request->message,
            'total_amount' => $totalAmount,
            'status' => 'requested'  // Status set to 'requested'
        ]);
        
        DB::commit();
        
        return response()->json([
            'success' => true,
            'message' => 'Booking request sent successfully!',
            'booking' => $booking,
            'duration_display' => $durationDisplay,
            'total_days' => $totalDays,
            'total_amount' => $totalAmount
        ]);
        
    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'error' => $e->errors()
        ], 422);
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Booking error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
        
        return response()->json([
            'success' => false,
            'error' => 'An error occurred while processing your booking. Please try again.'
        ], 500);
    }
}
    public function myBookings()
    {
        $studentId = session('user_id');
        
        if (!$studentId) {
            return redirect()->route('login')->with('error', 'Please login first');
        }
        
        $user = Userr::find($studentId);
        
        if (!$user || $user->role != 'student') {
            return redirect()->route('login')->with('error', 'Invalid student access');
        }
        
        $bookings = Booking::with('tutor')
            ->where('student_id', $studentId)
            ->orderBy('created_at', 'desc')
            ->get();
        
        return view('Student.my-bookings', [
            'user' => $user,
            'bookings' => $bookings
        ]);
    }
    
    // Method to cancel a booking
    public function cancelBooking(Request $request, $id)
    {
        try {
            $studentId = session('user_id');
            
            if (!$studentId) {
                return response()->json([
                    'success' => false,
                    'error' => 'Please login first'
                ], 401);
            }
            
            $booking = Booking::where('id', $id)
                ->where('student_id', $studentId)
                ->first();
            
            if (!$booking) {
                return response()->json([
                    'success' => false,
                    'error' => 'Booking not found'
                ], 404);
            }
            
            // Only pending or approved bookings can be cancelled
            if (!in_array($booking->status, [Booking::STATUS_PENDING, Booking::STATUS_APPROVED])) {
                return response()->json([
                    'success' => false,
                    'error' => 'This booking cannot be cancelled'
                ]);
            }
            
            DB::beginTransaction();
            
            $booking->status = Booking::STATUS_CANCELLED;
            $booking->cancelled_by = 'student';
            $booking->cancellation_reason = $request->cancellation_reason;
            $booking->cancelled_at = now();
            $booking->save();
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Booking cancelled successfully'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Cancel booking error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while cancelling the booking'
            ], 500);
        }
    }










































// student check my sessions

  public function mySessions()
{
    // Session se user ID lein
    $StudentId = session('user_id');
    
    if (!$StudentId) {
        return redirect()->route('login')->with('error', 'Please login first');
    }
    
    // Get student from users table
    $user = Userr::find($StudentId);
    
    if (!$user || $user->role != 'student') {
        return redirect()->route('login')->with('error', 'Invalid student access');
    }
    
    // Get all bookings for this student with tutor details
    $bookings = Booking::where('student_id', $StudentId)
        ->with(['tutor', 'tutor.user'])
        ->orderBy('created_at', 'desc')
        ->get();
    
    // Categorize bookings
    $activeBookings = [];
    $completedBookings = [];
    $rejectedBookings = [];
    $cancelledBookings = [];
    $requestedBookings = [];
    
    $now = Carbon::now();
    
    foreach ($bookings as $booking) {
        // Parse dates using the correct column names from database (start_date and end_date)
        $startDateTime = Carbon::parse($booking->start_date);
        $endDateTime = Carbon::parse($booking->end_date);
        
        // Calculate status for active sessions (approved and not ended)
        if ($booking->status == 'approved') {
            if ($endDateTime->isPast()) {
                // Session has ended - mark as completed if not already
                if ($booking->status != 'completed') {
                    $booking->status = 'completed';
                    $booking->save();
                }
                // Add start_date and end_date as Carbon objects for the view
                $booking->start_date_time = $startDateTime;
                $booking->end_date_time = $endDateTime;
                $completedBookings[] = $booking;
            } else {
                // Active session - add the Carbon objects for the view
                $booking->start_date_time = $startDateTime;
                $booking->end_date_time = $endDateTime;
                $booking->time_remaining = $now->diffInSeconds($startDateTime, false);
                $activeBookings[] = $booking;
            }
        } elseif ($booking->status == 'completed') {
            $booking->start_date_time = $startDateTime;
            $booking->end_date_time = $endDateTime;
            $completedBookings[] = $booking;
        } elseif ($booking->status == 'rejected') {
            $booking->start_date_time = $startDateTime;
            $booking->end_date_time = $endDateTime;
            $rejectedBookings[] = $booking;
        } elseif ($booking->status == 'cancelled') {
            $booking->start_date_time = $startDateTime;
            $booking->end_date_time = $endDateTime;
            $cancelledBookings[] = $booking;
        } elseif ($booking->status == 'requested') {
            $booking->start_date_time = $startDateTime;
            $booking->end_date_time = $endDateTime;
            $requestedBookings[] = $booking;
        }
    }
    
    // Sort active bookings by start date (closest first)
    usort($activeBookings, function($a, $b) {
        return $a->start_date_time <=> $b->start_date_time;
    });
    
    return view('student.my-sessions', [
        'user' => $user,
        'activeBookings' => $activeBookings,
        'completedBookings' => $completedBookings,
        'rejectedBookings' => $rejectedBookings,
        'cancelledBookings' => $cancelledBookings,
        'requestedBookings' => $requestedBookings,
    ]);
}
    
    public function cancelBookingg($id)
    {
        $StudentId = session('user_id');
        
        if (!$StudentId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $booking = Booking::where('id', $id)
            ->where('student_id', $StudentId)
            ->first();
        
        if (!$booking) {
            return response()->json(['error' => 'Booking not found'], 404);
        }
        
        if ($booking->status == 'approved') {
            $booking->status = 'cancelled';
            $booking->cancellation_reason = 'Cancelled by student';
            $booking->save();
            
            return response()->json(['success' => true, 'message' => 'Booking cancelled successfully']);
        }
        
        return response()->json(['error' => 'Cannot cancel this booking'], 400);
    }
    
    public function getBookingDetails($id)
    {
        $StudentId = session('user_id');
        
        if (!$StudentId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $booking = Booking::where('id', $id)
            ->where('student_id', $StudentId)
            ->with(['tutor', 'tutor.user'])
            ->first();
        
        if (!$booking) {
            return response()->json(['error' => 'Booking not found'], 404);
        }
        
        $booking->start_date_formatted = Carbon::parse($booking->start_date)->format('F j, Y g:i A');
        $booking->end_date_formatted = Carbon::parse($booking->end_date)->format('F j, Y g:i A');
        
        return response()->json(['success' => true, 'booking' => $booking]);
    }










































































    public function findTutorss()
{
    $StudentId = session('user_id');
    
    if (!$StudentId) {
        return redirect()->route('login')->with('error', 'Please login first');
    }
    
    $user = Userr::find($StudentId);
    
    if (!$user || $user->role != 'student') {
        return redirect()->route('login')->with('error', 'Invalid student access');
    }
    
    // Get all tutors with their reviews loaded
    $tutors = Tutor::where('status', 'approved')
                   ->with(['reviews' => function($query) {
                       $query->with('student'); // Load student for each review
                   }])
                   ->orderBy('created_at', 'desc')
                   ->get();
    
    // Calculate average rating and count for each tutor
    foreach ($tutors as $tutor) {
        $tutor->avg_rating = $tutor->reviews->avg('rating') ?? 0;
        $tutor->reviews_count = $tutor->reviews->count();
    }
    
    return view('Student.allprofiles', [
        'user' => $user,
        'tutors' => $tutors
    ]);
}
    














// student see his payment tab
 public function index()
    {
        // Session se user ID lein
        $StudentId = session('user_id');
        
        if (!$StudentId) {
            return redirect()->route('login')->with('error', 'Please login first');
        }
        
        // Get student from users table
        $user = Userr::find($StudentId);
        
        if (!$user || $user->role != 'student') {
            return redirect()->route('login')->with('error', 'Invalid student access');
        }
        
        // Get all bookings for this student
        $bookings = Booking::where('student_id', $StudentId)
            ->with('tutor')
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Calculate Total Spend (completed bookings)
        $totalSpend = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_COMPLETED)
            ->sum('total_amount');
        
        // Calculate Requested Amount (status = requested)
        $requestedAmount = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_REQUESTED)
            ->sum('total_amount');
        
        // Calculate Ongoing Amount (status = approved)
        $ongoingAmount = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_APPROVED)
            ->sum('total_amount');
        
        // Get monthly payment data for chart (last 6 months)
        $monthlyData = $this->getMonthlyPaymentData($StudentId);
        
        // Get payment history grouped by status
        $completedBookings = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_COMPLETED)
            ->with('tutor')
            ->orderBy('updated_at', 'desc')
            ->get();
        
        $requestedBookings = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_REQUESTED)
            ->with('tutor')
            ->orderBy('created_at', 'desc')
            ->get();
        
        $approvedBookings = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_APPROVED)
            ->with('tutor')
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Get current month earnings for the student
        $currentMonthEarnings = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_COMPLETED)
            ->whereMonth('updated_at', Carbon::now()->month)
            ->whereYear('updated_at', Carbon::now()->year)
            ->sum('total_amount');
        
        // Get last month earnings
        $lastMonthEarnings = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_COMPLETED)
            ->whereMonth('updated_at', Carbon::now()->subMonth()->month)
            ->whereYear('updated_at', Carbon::now()->subMonth()->year)
            ->sum('total_amount');
        
        // Calculate percentage change
        $percentageChange = 0;
        if ($lastMonthEarnings > 0) {
            $percentageChange = (($currentMonthEarnings - $lastMonthEarnings) / $lastMonthEarnings) * 100;
        } elseif ($currentMonthEarnings > 0) {
            $percentageChange = 100;
        }
        
        // Get all time stats
        $totalBookings = $bookings->count();
        $completedCount = $completedBookings->count();
        $requestedCount = $requestedBookings->count();
        $approvedCount = $approvedBookings->count();
        
        // Get average booking amount
        $averageAmount = 0;
        if ($totalBookings > 0) {
            $averageAmount = Booking::where('student_id', $StudentId)
                ->where('status', Booking::STATUS_COMPLETED)
                ->avg('total_amount') ?? 0;
        }
        
        // Get recent transactions (last 10)
        $recentTransactions = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_COMPLETED)
            ->with('tutor')
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get();
        
        return view('student.payment', compact(
            'user',
            'totalSpend',
            'requestedAmount',
            'ongoingAmount',
            'monthlyData',
            'completedBookings',
            'requestedBookings',
            'approvedBookings',
            'currentMonthEarnings',
            'lastMonthEarnings',
            'percentageChange',
            'totalBookings',
            'completedCount',
            'requestedCount',
            'approvedCount',
            'averageAmount',
            'recentTransactions'
        ));
    }
    
    private function getMonthlyPaymentData($studentId)
    {
        $months = [];
        $amounts = [];
        
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $monthName = $month->format('M Y');
            $months[] = $monthName;
            
            $amount = Booking::where('student_id', $studentId)
                ->where('status', Booking::STATUS_COMPLETED)
                ->whereMonth('updated_at', $month->month)
                ->whereYear('updated_at', $month->year)
                ->sum('total_amount');
            
            $amounts[] = round($amount, 2);
        }
        
        return [
            'months' => $months,
            'amounts' => $amounts
        ];
    }

    // Invoice Download Method
    public function downloadInvoice($bookingId)
    {
        $StudentId = session('user_id');
        
        if (!$StudentId) {
            return redirect()->route('login')->with('error', 'Please login first');
        }
        
        $booking = Booking::where('id', $bookingId)
            ->where('student_id', $StudentId)
            ->with('tutor')
            ->first();
        
        if (!$booking || $booking->status != Booking::STATUS_COMPLETED) {
            return redirect()->back()->with('error', 'Invoice not available for this booking');
        }
        
        $student = Userr::find($StudentId);
        
        // Generate invoice HTML
        $invoiceHtml = $this->generateInvoiceHTML($booking, $student);
        
        // Return as downloadable HTML/PDF
        return response($invoiceHtml)
            ->header('Content-Type', 'text/html')
            ->header('Content-Disposition', 'attachment; filename="invoice_#' . str_pad($booking->id, 6, '0', STR_PAD_LEFT) . '.html"');
    }
    
    private function generateInvoiceHTML($booking, $student)
    {
        $invoiceNumber = 'INV-' . date('Ymd') . '-' . str_pad($booking->id, 6, '0', STR_PAD_LEFT);
        $date = Carbon::now()->format('F d, Y');
        
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <title>Invoice #' . str_pad($booking->id, 6, '0', STR_PAD_LEFT) . '</title>
            <style>
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }
                body {
                    font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
                    background: #f4f7fc;
                    padding: 40px;
                    font-size: 14px;
                    line-height: 1.5;
                    color: #1e293b;
                }
                .invoice-container {
                    max-width: 900px;
                    margin: 0 auto;
                    background: white;
                    border-radius: 24px;
                    box-shadow: 0 20px 40px -12px rgba(0,0,0,0.1);
                    overflow: hidden;
                }
                .invoice-header {
                    background: linear-gradient(135deg, #0c1427 0%, #1a1f3a 100%);
                    padding: 40px;
                    color: white;
                }
                .invoice-logo {
                    font-size: 28px;
                    font-weight: 800;
                    margin-bottom: 20px;
                }
                .invoice-logo span {
                    color: #a78bfa;
                }
                .invoice-title {
                    font-size: 32px;
                    font-weight: 700;
                    margin-top: 20px;
                }
                .invoice-details {
                    display: flex;
                    justify-content: space-between;
                    margin-top: 30px;
                    flex-wrap: wrap;
                    gap: 20px;
                }
                .invoice-info {
                    background: white;
                    padding: 30px 40px;
                }
                .info-grid {
                    display: grid;
                    grid-template-columns: repeat(2, 1fr);
                    gap: 30px;
                    margin-bottom: 40px;
                }
                .info-section h4 {
                    font-size: 12px;
                    text-transform: uppercase;
                    letter-spacing: 1px;
                    color: #64748b;
                    margin-bottom: 12px;
                    font-weight: 600;
                }
                .info-section p {
                    margin-bottom: 6px;
                    color: #1e293b;
                }
                .info-section .strong {
                    font-weight: 700;
                    font-size: 16px;
                    color: #0f172a;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 20px 0;
                }
                th {
                    text-align: left;
                    padding: 12px 0;
                    border-bottom: 2px solid #e2e8f0;
                    color: #475569;
                    font-weight: 600;
                    font-size: 12px;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                td {
                    padding: 12px 0;
                    border-bottom: 1px solid #f1f5f9;
                }
                .amount-positive {
                    color: #10b981;
                    font-weight: 700;
                }
                .totals {
                    margin-top: 30px;
                    text-align: right;
                }
                .totals-row {
                    display: flex;
                    justify-content: flex-end;
                    gap: 40px;
                    margin-bottom: 10px;
                }
                .totals-label {
                    color: #64748b;
                    font-weight: 500;
                }
                .totals-value {
                    font-weight: 700;
                    min-width: 120px;
                    text-align: right;
                }
                .grand-total {
                    font-size: 20px;
                    color: #4f46e5;
                    border-top: 2px solid #e2e8f0;
                    padding-top: 15px;
                    margin-top: 10px;
                }
                .invoice-footer {
                    background: #f8fafc;
                    padding: 30px 40px;
                    text-align: center;
                    color: #64748b;
                    font-size: 12px;
                    border-top: 1px solid #e2e8f0;
                }
                .status-badge {
                    display: inline-block;
                    padding: 4px 12px;
                    background: #d1fae5;
                    color: #065f46;
                    border-radius: 40px;
                    font-size: 12px;
                    font-weight: 600;
                }
                @media print {
                    body {
                        background: white;
                        padding: 0;
                    }
                    .invoice-container {
                        box-shadow: none;
                        border-radius: 0;
                    }
                    .btn-print {
                        display: none;
                    }
                }
                .btn-print {
                    background: #4f46e5;
                    color: white;
                    border: none;
                    padding: 10px 24px;
                    border-radius: 40px;
                    cursor: pointer;
                    font-weight: 600;
                    margin: 20px;
                    float: right;
                }
                .clearfix {
                    clear: both;
                }
            </style>
        </head>
        <body>
            <button class="btn-print" onclick="window.print()">🖨️ Print Invoice</button>
            <div class="invoice-container">
                <div class="invoice-header">
                    <div class="invoice-logo">
                        <span>Mentor</span>AI
                    </div>
                    <div class="invoice-title">
                        Tax Invoice
                    </div>
                    <div class="invoice-details">
                        <div>
                            <div style="opacity:0.8; font-size:12px;">INVOICE NUMBER</div>
                            <div style="font-weight:700; font-size:18px;">' . $invoiceNumber . '</div>
                        </div>
                        <div>
                            <div style="opacity:0.8; font-size:12px;">INVOICE DATE</div>
                            <div style="font-weight:700;">' . $date . '</div>
                        </div>
                        <div>
                            <div style="opacity:0.8; font-size:12px;">STATUS</div>
                            <div><span class="status-badge">PAID</span></div>
                        </div>
                    </div>
                </div>
                
                <div class="invoice-info">
                    <div class="info-grid">
                        <div class="info-section">
                            <h4>BILLING FROM</h4>
                            <p class="strong">MentorAI Education Platform</p>
                            <p>123 Learning Street</p>
                            <p>Knowledge City, KC 12345</p>
                            <p>support@mentorai.com</p>
                        </div>
                        <div class="info-section">
                            <h4>BILLING TO</h4>
                            <p class="strong">' . htmlspecialchars($student->name ?? 'Student') . '</p>
                            <p>' . htmlspecialchars($student->email ?? 'student@example.com') . '</p>
                            <p>Student ID: #' . str_pad($student->id ?? 0, 6, '0', STR_PAD_LEFT) . '</p>
                        </div>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th>Session Date</th>
                                <th>Duration</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>' . htmlspecialchars($booking->topic ?? 'Tutoring Session') . '</strong><br>
                                    <small>Tutor: ' . htmlspecialchars($booking->tutor->profile_name ?? 'Professional Tutor') . '</small><br>
                                    <small>Subject: ' . htmlspecialchars($booking->tutor->subject_category ?? 'Academic Support') . '</small>
                                </td>
                                <td>' . Carbon::parse($booking->start_date)->format('F d, Y') . '<br>
                                    <small>' . Carbon::parse($booking->start_date)->format('h:i A') . '</small>
                                </td>
                                <td>' . ($booking->duration_display ?? $booking->total_days . ' days') . '</td>
                                <td class="amount-positive">$' . number_format($booking->total_amount, 2) . '</td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <div class="totals">
                        <div class="totals-row">
                            <span class="totals-label">Subtotal</span>
                            <span class="totals-value">$' . number_format($booking->total_amount, 2) . '</span>
                        </div>
                        <div class="totals-row">
                            <span class="totals-label">Platform Fee</span>
                            <span class="totals-value">$0.00</span>
                        </div>
                        <div class="totals-row grand-total">
                            <span class="totals-label">Total Paid</span>
                            <span class="totals-value">$' . number_format($booking->total_amount, 2) . '</span>
                        </div>
                    </div>
                </div>
                
                <div class="invoice-footer">
                    <p>Thank you for choosing MentorAI!</p>
                    <p style="margin-top: 10px;">This is a computer-generated invoice and does not require a signature.</p>
                    <p style="margin-top: 10px;">For any queries, please contact support@mentorai.com</p>
                </div>
            </div>
        </body>
        </html>
        ';
    }
    
    // Cancel booking request
    public function cancelBookinggg(Request $request)
    {
        $StudentId = session('user_id');
        
        if (!$StudentId) {
            return response()->json(['success' => false, 'message' => 'Please login first'], 401);
        }
        
        $booking = Booking::where('id', $request->booking_id)
            ->where('student_id', $StudentId)
            ->where('status', Booking::STATUS_REQUESTED)
            ->first();
        
        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found or cannot be cancelled'], 404);
        }
        
        $booking->status = Booking::STATUS_CANCELLED;
        $booking->cancellation_reason = $request->reason ?? 'Cancelled by student';
        $booking->save();
        
        return response()->json(['success' => true, 'message' => 'Booking cancelled successfully']);
    }

    public function getChartData(Request $request)
{
    $StudentId = session('user_id');
    
    if (!$StudentId) {
        return response()->json(['error' => 'Unauthorized'], 401);
    }
    
    $period = $request->get('period', '6months');
    
    $months = [];
    $amounts = [];
    
    if ($period == 'year') {
        $monthsCount = 11; // Last 12 months
    } else {
        $monthsCount = 5; // Last 6 months
    }
    
    for ($i = $monthsCount; $i >= 0; $i--) {
        $month = Carbon::now()->subMonths($i);
        $monthName = $month->format('M Y');
        $months[] = $monthName;
        
        $amount = Booking::where('student_id', $StudentId)
            ->where('status', Booking::STATUS_COMPLETED)
            ->whereMonth('updated_at', $month->month)
            ->whereYear('updated_at', $month->year)
            ->sum('total_amount');
        
        $amounts[] = round($amount, 2);
    }
    
    return response()->json([
        'labels' => $months,
        'values' => $amounts
    ]);
}
}