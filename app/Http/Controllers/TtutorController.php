<?php
// app/Http/Controllers/TutorController.php

namespace App\Http\Controllers;

use App\Models\Tutor;
use App\Models\Userr;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;      // ← YEH ADD KARO
use Illuminate\Support\Facades\Log;     // ← YEH ADD KARO
use Carbon\Carbon; 

class TutorController extends Controller
{
    /**
     * Display tutor dashboard with profiles
     */
    public function TutorProfile()
    {
        $tutorId = session('user_id');
        
        if (!$tutorId) {
            return redirect()->route('login')->with('error', 'Please login first');
        }
        
        $user = Userr::find($tutorId);
        $profiles = Tutor::where('user_id', $tutorId)->get();
        
        $pendingCount = Tutor::where('user_id', $tutorId)->where('status', 'pending')->count();
        $approvedCount = Tutor::where('user_id', $tutorId)->where('status', 'approved')->count();
        $bookedCount = Tutor::where('user_id', $tutorId)->where('is_booked', 'yes')->count();
        
        return view('Tutor.tutor_profiles', [
            'user' => $user,
            'profiles' => $profiles,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'bookedCount' => $bookedCount
        ]);
    }
    
    /**
     * Store a new tutor profile
     */
    public function store(Request $request)
    {
        try {
            $tutorId = session('user_id');
            
            if (!$tutorId) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }
            
            $validated = $request->validate([
                'profile_name' => 'required|string|max:255',
                'subject_category' => 'required|string|max:100',
                'specialization' => 'nullable|string|max:255',
                'description' => 'nullable|string',
                'qualification' => 'nullable|string|max:255',
                'experience_years' => 'nullable|integer|min:0|max:50',
                'hourly_rate' => 'nullable|numeric|min:0',
                'language' => 'nullable|string|max:50',
                'teaching_topics' => 'nullable|json',
                'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'cv_file' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
                'available_from' => 'nullable|date_format:H:i',
                'available_until' => 'nullable|date_format:H:i|after:available_from',
            ]);
            
            // Handle teaching topics
            $teachingTopics = null;
            if ($request->has('teaching_topics') && $request->teaching_topics) {
                $teachingTopics = json_decode($request->teaching_topics, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $validated['teaching_topics'] = $teachingTopics;
                } else {
                    // If not valid JSON, treat as comma-separated string
                    $topics = explode(',', $request->teaching_topics);
                    $validated['teaching_topics'] = array_map('trim', $topics);
                }
            }
            
            // Handle profile picture upload
            if ($request->hasFile('profile_picture')) {
                $profilePicturePath = $request->file('profile_picture')->store('tutor_profiles/pictures', 'public');
                $validated['profile_picture'] = $profilePicturePath;
            }
            
            // Handle CV upload
            if ($request->hasFile('cv_file')) {
                $cvPath = $request->file('cv_file')->store('tutor_profiles/cvs', 'public');
                $validated['cv_file'] = $cvPath;
            }
            
            // Set user_id and default status
            $validated['user_id'] = $tutorId;
            $validated['status'] = 'pending'; // Default status pending admin approval
            $validated['availability'] = json_encode([]); // Default empty availability
            $validated['is_booked'] = 'no'; // Default not booked
            
            // Create tutor profile
            $tutor = Tutor::create($validated);
            
            return response()->json([
                'success' => true,
                'message' => 'Profile created successfully! Admin will review it soon.',
                'profile' => $tutor
            ]);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Display a specific tutor profile
     */
    public function show($id)
    {
        try {
            $tutorId = session('user_id');
            
            if (!$tutorId) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }
            
            $profile = Tutor::where('id', $id)->where('user_id', $tutorId)->first();
            
            if (!$profile) {
                return response()->json(['success' => false, 'message' => 'Profile not found'], 404);
            }
            
            return response()->json([
                'success' => true,
                'profile' => $profile
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching profile: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Update a tutor profile
     */
    public function update(Request $request, $id)
    {
        try {
            $tutorId = session('user_id');
            
            if (!$tutorId) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }
            
            $profile = Tutor::where('id', $id)->where('user_id', $tutorId)->first();
            
            if (!$profile) {
                return response()->json(['success' => false, 'message' => 'Profile not found'], 404);
            }
            
            $validated = $request->validate([
                'profile_name' => 'sometimes|required|string|max:255',
                'subject_category' => 'sometimes|required|string|max:100',
                'specialization' => 'nullable|string|max:255',
                'description' => 'nullable|string',
                'qualification' => 'nullable|string|max:255',
                'experience_years' => 'nullable|integer|min:0|max:50',
                'hourly_rate' => 'nullable|numeric|min:0',
                'language' => 'nullable|string|max:50',
                'teaching_topics' => 'nullable|json',
                'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'cv_file' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
                'available_from' => 'nullable|date_format:H:i',
                'available_until' => 'nullable|date_format:H:i|after:available_from',
            ]);
            
            // Check if profile was approved, reset status if needed
            $wasApproved = ($profile->status == 'approved');
            
            // Handle teaching topics
            if ($request->has('teaching_topics') && $request->teaching_topics) {
                $teachingTopics = json_decode($request->teaching_topics, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $validated['teaching_topics'] = $teachingTopics;
                } else {
                    $topics = explode(',', $request->teaching_topics);
                    $validated['teaching_topics'] = array_map('trim', $topics);
                }
            }
            
            // Handle profile picture upload
            if ($request->hasFile('profile_picture')) {
                // Delete old picture if exists
                if ($profile->profile_picture && Storage::disk('public')->exists($profile->profile_picture)) {
                    Storage::disk('public')->delete($profile->profile_picture);
                }
                $profilePicturePath = $request->file('profile_picture')->store('tutor_profiles/pictures', 'public');
                $validated['profile_picture'] = $profilePicturePath;
            }
            
            // Handle CV upload
            if ($request->hasFile('cv_file')) {
                // Delete old CV if exists
                if ($profile->cv_file && Storage::disk('public')->exists($profile->cv_file)) {
                    Storage::disk('public')->delete($profile->cv_file);
                }
                $cvPath = $request->file('cv_file')->store('tutor_profiles/cvs', 'public');
                $validated['cv_file'] = $cvPath;
            }
            
            // Reset status to pending if profile was approved and changes were made
            if ($wasApproved && count($validated) > 0) {
                $validated['status'] = 'pending';
                $validated['admin_rejection_reason'] = null;
                $validated['approved_at'] = null;
                $validated['rejected_at'] = null;
            }
            
            $profile->update($validated);
            
            $statusMessage = $wasApproved ? 
                'Profile updated successfully! It will need re-approval from admin.' : 
                'Profile updated successfully!';
            
            return response()->json([
                'success' => true,
                'message' => $statusMessage,
                'profile' => $profile
            ]);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Delete a tutor profile
     */
    public function destroy($id)
    {
        try {
            $tutorId = session('user_id');
            
            if (!$tutorId) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }
            
            $profile = Tutor::where('id', $id)->where('user_id', $tutorId)->first();
            
            if (!$profile) {
                return response()->json(['success' => false, 'message' => 'Profile not found'], 404);
            }
            
            // Delete associated files
            if ($profile->profile_picture && Storage::disk('public')->exists($profile->profile_picture)) {
                Storage::disk('public')->delete($profile->profile_picture);
            }
            if ($profile->cv_file && Storage::disk('public')->exists($profile->cv_file)) {
                Storage::disk('public')->delete($profile->cv_file);
            }
            
            $profile->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Profile deleted successfully!'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting profile: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get all profiles for the logged-in tutor (API)
     */
    public function getMyProfiles()
    {
        $tutorId = session('user_id');
        
        if (!$tutorId) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }
        
        $profiles = Tutor::where('user_id', $tutorId)->get();
        
        return response()->json([
            'success' => true,
            'profiles' => $profiles,
            'stats' => [
                'total' => $profiles->count(),
                'pending' => $profiles->where('status', 'pending')->count(),
                'approved' => $profiles->where('status', 'approved')->count(),
                'rejected' => $profiles->where('status', 'rejected')->count(),
                'booked' => $profiles->where('is_booked', 'yes')->count()
            ]
        ]);
    }






































// tutor see booking request aslo accept or reject

 public function bookingRequests()
    {
        $tutorId = session('user_id');
        
        if (!$tutorId) {
            return redirect()->route('login')->with('error', 'Please login first');
        }
        
        $user = Userr::find($tutorId);
        
        if (!$user || $user->role != 'tutor') {
            return redirect()->route('login')->with('error', 'Invalid tutor access');
        }
        
        // Get all profiles for this tutor
        $tutorProfiles = Tutor::where('user_id', $tutorId)->pluck('id');
        
        // Get all booking requests for these profiles with status 'requested'
        $bookingRequests = Booking::with(['student', 'tutor'])
            ->whereIn('tutor_id', $tutorProfiles)
            ->where('status', Booking::STATUS_REQUESTED)
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Get statistics
        $totalRequests = $bookingRequests->count();
        $totalApproved = Booking::whereIn('tutor_id', $tutorProfiles)
            ->where('status', Booking::STATUS_APPROVED)
            ->count();
        $totalCompleted = Booking::whereIn('tutor_id', $tutorProfiles)
            ->where('status', Booking::STATUS_COMPLETED)
            ->count();
        
        return view('Tutor.booking_requests', [
            'user' => $user,
            'bookingRequests' => $bookingRequests,
            'totalRequests' => $totalRequests,
            'totalApproved' => $totalApproved,
            'totalCompleted' => $totalCompleted,
            'userName' => $user->name
        ]);
    }
    
    /**
     * Get booking details for AJAX view
     */
    public function getBookingDetails($id)
    {
        try {
            $tutorId = session('user_id');
            
            if (!$tutorId) {
                return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
            }
            
            $booking = Booking::with(['student', 'tutor'])->findOrFail($id);
            
            // Verify this booking belongs to tutor's profile
            $tutorProfiles = Tutor::where('user_id', $tutorId)->pluck('id');
            if (!$tutorProfiles->contains($booking->tutor_id)) {
                return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
            }
            
            return response()->json([
                'success' => true,
                'booking' => $booking,
                'student' => $booking->student,
                'tutor_profile' => $booking->tutor
            ]);
            
        } catch (\Exception $e) {
            Log::error('Get booking details error: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Failed to load booking details'], 500);
        }
    }
    
    /**
     * Accept a booking request
     */
    public function acceptBooking($id)
    {
        try {
            DB::beginTransaction();
            
            $tutorId = session('user_id');
            
            if (!$tutorId) {
                return response()->json(['success' => false, 'error' => 'Please login first'], 401);
            }
            
            $booking = Booking::with(['tutor'])->findOrFail($id);
            
            // Log for debugging
            Log::info('Accepting booking:', [
                'booking_id' => $id,
                'tutor_id' => $booking->tutor_id,
                'status' => $booking->status,
                'start_date' => $booking->start_date,
                'end_date' => $booking->end_date
            ]);
            
            // Verify this booking belongs to tutor's profile
            $tutorProfiles = Tutor::where('user_id', $tutorId)->pluck('id');
            if (!$tutorProfiles->contains($booking->tutor_id)) {
                return response()->json(['success' => false, 'error' => 'Unauthorized access'], 403);
            }
            
            // Check if booking is still in requested status
            if ($booking->status !== Booking::STATUS_REQUESTED) {
                return response()->json([
                    'success' => false, 
                    'error' => 'This booking request has already been ' . $booking->status
                ], 400);
            }
            
            // Convert dates to Carbon instances for proper comparison
            $newStartDate = Carbon::parse($booking->start_date);
            $newEndDate = Carbon::parse($booking->end_date);
            
            // Check if tutor profile is already booked for overlapping dates
            $existingBooking = Booking::where('tutor_id', $booking->tutor_id)
                ->where('status', Booking::STATUS_APPROVED)
                ->where(function($query) use ($newStartDate, $newEndDate) {
                    $query->where(function($q) use ($newStartDate, $newEndDate) {
                        // Case 1: Existing booking starts during new booking period
                        $q->where('start_date', '>=', $newStartDate)
                          ->where('start_date', '<=', $newEndDate);
                    })->orWhere(function($q) use ($newStartDate, $newEndDate) {
                        // Case 2: Existing booking ends during new booking period
                        $q->where('end_date', '>=', $newStartDate)
                          ->where('end_date', '<=', $newEndDate);
                    })->orWhere(function($q) use ($newStartDate, $newEndDate) {
                        // Case 3: Existing booking completely contains new booking
                        $q->where('start_date', '<=', $newStartDate)
                          ->where('end_date', '>=', $newEndDate);
                    })->orWhere(function($q) use ($newStartDate, $newEndDate) {
                        // Case 4: New booking completely contains existing booking
                        $q->where('start_date', '>=', $newStartDate)
                          ->where('end_date', '<=', $newEndDate);
                    });
                })
                ->first();
            
            if ($existingBooking) {
                Log::warning('Booking conflict detected:', [
                    'existing_booking_id' => $existingBooking->id,
                    'existing_start' => $existingBooking->start_date,
                    'existing_end' => $existingBooking->end_date
                ]);
                
                return response()->json([
                    'success' => false,
                    'already_booked' => true,
                    'message' => 'This tutor profile is already booked for the selected period',
                    'existing_booking_end_date' => Carbon::parse($existingBooking->end_date)->format('Y-m-d')
                ], 409);
            }
            
            // Update booking status
            $booking->status = Booking::STATUS_APPROVED;
            $booking->approved_at = now();
            $booking->save();
            
            // Update tutor's is_booked status to 'yes'
            $tutor = Tutor::find($booking->tutor_id);
            if ($tutor) {
                $tutor->is_booked = 'yes';
                $tutor->save();
                Log::info('Updated tutor profile book status:', [
                    'tutor_id' => $tutor->id,
                    'is_booked' => $tutor->is_booked
                ]);
            }
            
            DB::commit();
            
            Log::info('Booking accepted successfully:', ['booking_id' => $id]);
            
            return response()->json([
                'success' => true,
                'message' => 'Booking request accepted successfully!'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Accept booking error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false, 
                'error' => 'Failed to accept booking: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Reject a booking request with reason
     */
    public function rejectBooking(Request $request, $id)
    {
        try {
            DB::beginTransaction();
            
            $tutorId = session('user_id');
            
            if (!$tutorId) {
                return response()->json(['success' => false, 'error' => 'Please login first'], 401);
            }
            
            // Validate rejection reason
            $request->validate([
                'rejection_reason' => 'required|string|min:5|max:500'
            ]);
            
            $booking = Booking::with(['tutor'])->findOrFail($id);
            
            // Log for debugging
            Log::info('Rejecting booking:', [
                'booking_id' => $id,
                'reason' => $request->rejection_reason
            ]);
            
            // Verify this booking belongs to tutor's profile
            $tutorProfiles = Tutor::where('user_id', $tutorId)->pluck('id');
            if (!$tutorProfiles->contains($booking->tutor_id)) {
                return response()->json(['success' => false, 'error' => 'Unauthorized access'], 403);
            }
            
            // Check if booking is still in requested status
            if ($booking->status !== Booking::STATUS_REQUESTED) {
                return response()->json([
                    'success' => false, 
                    'error' => 'This booking request has already been ' . $booking->status
                ], 400);
            }
            
            // Update booking status with rejection reason
            $booking->status = Booking::STATUS_REJECTED;
            $booking->rejected_at = now();
            $booking->cancellation_reason = $request->rejection_reason;
            $booking->save();
            
            DB::commit();
            
            Log::info('Booking rejected successfully:', ['booking_id' => $id]);
            
            return response()->json([
                'success' => true,
                'message' => 'Booking request rejected successfully!'
            ]);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Please provide a rejection reason (minimum 5 characters)'
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Reject booking error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false, 
                'error' => 'Failed to reject booking: ' . $e->getMessage()
            ], 500);
        }
    
    }

































    // tutor apni sare booked profile dkh skhta ha

/**
 * Display tutor's approved bookings (My Bookings page)
 */
public function myBookings()
{
    $tutorId = session('user_id');
    
    if (!$tutorId) {
        return redirect()->route('login')->with('error', 'Please login first');
    }
    
    $user = Userr::find($tutorId);
    
    if (!$user || $user->role != 'tutor') {
        return redirect()->route('login')->with('error', 'Invalid tutor access');
    }
    
    // Get all profiles for this tutor
    $tutorProfiles = Tutor::where('user_id', $tutorId)->get(); // Changed to get full tutor objects
    $tutorProfileIds = $tutorProfiles->pluck('id');
    
    // Get all APPROVED bookings (not completed or cancelled)
    $bookings = Booking::with(['student', 'tutor'])
        ->whereIn('tutor_id', $tutorProfileIds)
        ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
        ->orderBy('start_date', 'asc')
        ->get();
    
    // Separate upcoming and completed bookings
    $today = Carbon::today();
    $upcomingBookings = [];
    $completedBookings = [];
    $activeBookings = [];
    
    foreach ($bookings as $booking) {
        if ($booking->status === Booking::STATUS_COMPLETED) {
            $completedBookings[] = $booking;
        } elseif ($booking->end_date < $today) {
            // Booking has passed but not marked as completed - auto complete
            $this->autoCompleteBooking($booking);
            $completedBookings[] = $booking;
        } elseif ($booking->start_date <= $today && $booking->end_date >= $today) {
            // Currently active/ongoing booking
            $activeBookings[] = $booking;
        } else {
            $upcomingBookings[] = $booking;
        }
    }
    
    // Get statistics
    $totalBookings = $bookings->count();
    $totalActive = count($activeBookings);
    $totalUpcoming = count($upcomingBookings);
    $totalCompleted = count($completedBookings);
    $totalEarnings = Booking::whereIn('tutor_id', $tutorProfileIds)
        ->where('status', Booking::STATUS_COMPLETED)
        ->sum('total_amount');
    
    return view('Tutor.my_bookings', [
        'user' => $user,
        'tutorProfiles' => $tutorProfiles, // Pass full tutor profiles
        'activeBookings' => $activeBookings,
        'upcomingBookings' => $upcomingBookings,
        'completedBookings' => $completedBookings,
        'totalBookings' => $totalBookings,
        'totalActive' => $totalActive,
        'totalUpcoming' => $totalUpcoming,
        'totalCompleted' => $totalCompleted,
        'totalEarnings' => $totalEarnings,
        'userName' => $user->name
    ]);
}

/**
 * Auto-complete booking if end date has passed
 */
private function autoCompleteBooking($booking)
{
    try {
        if ($booking->status === Booking::STATUS_APPROVED && Carbon::today() > $booking->end_date) {
            DB::beginTransaction();
            
            $booking->status = Booking::STATUS_COMPLETED;
            $booking->save();
            
            // Check if tutor has any other active bookings
            $hasOtherActiveBookings = Booking::where('tutor_id', $booking->tutor_id)
                ->where('status', Booking::STATUS_APPROVED)
                ->where('end_date', '>=', Carbon::today())
                ->exists();
            
            // If no other active bookings, set is_booked to 'no'
            if (!$hasOtherActiveBookings) {
                $tutor = Tutor::find($booking->tutor_id);
                if ($tutor) {
                    $tutor->is_booked = 'no';
                    $tutor->save();
                }
            }
            
            DB::commit();
            Log::info('Booking auto-completed:', ['booking_id' => $booking->id]);
        }
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Auto-complete booking error: ' . $e->getMessage());
    }
}

/**
 * Get single booking detail for modal view
 */
public function getBookingDetail($id)
{
    try {
        $tutorId = session('user_id');
        
        if (!$tutorId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }
        
        $booking = Booking::with(['student', 'tutor'])->findOrFail($id);
        
        // Verify ownership
        $tutorProfiles = Tutor::where('user_id', $tutorId)->pluck('id');
        if (!$tutorProfiles->contains($booking->tutor_id)) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }
        
        // Calculate time remaining or time passed
        $now = Carbon::now();
        $startDate = Carbon::parse($booking->start_date);
        $endDate = Carbon::parse($booking->end_date);
        
        $timeInfo = [];
        if ($booking->status === Booking::STATUS_APPROVED) {
            if ($now < $startDate) {
                $timeInfo['status'] = 'upcoming';
                $timeInfo['message'] = 'Starts in ' . $now->diffForHumans($startDate, ['parts' => 2]);
                $timeInfo['days'] = $now->diffInDays($startDate);
                $timeInfo['hours'] = $now->diffInHours($startDate) % 24;
            } elseif ($now >= $startDate && $now <= $endDate) {
                $timeInfo['status'] = 'active';
                $timeInfo['message'] = 'Ongoing session';
                $timeInfo['remaining_days'] = $now->diffInDays($endDate);
            } else {
                $timeInfo['status'] = 'completed_pending';
                $timeInfo['message'] = 'Session completed - pending confirmation';
            }
        } else {
            $timeInfo['status'] = 'completed';
            $timeInfo['message'] = 'Completed on ' . $endDate->format('M d, Y');
        }
        
        return response()->json([
            'success' => true,
            'booking' => $booking,
            'student' => $booking->student,
            'tutor_profile' => $booking->tutor,
            'time_info' => $timeInfo
        ]);
        
    } catch (\Exception $e) {
        Log::error('Get booking detail error: ' . $e->getMessage());
        return response()->json(['success' => false, 'error' => 'Failed to load booking details'], 500);
    }
}

/**
 * Cancel a booking (tutor side)
 */
public function cancelBooking(Request $request, $id)
{
    try {
        DB::beginTransaction();
        
        $tutorId = session('user_id');
        
        if (!$tutorId) {
            return response()->json(['success' => false, 'error' => 'Please login first'], 401);
        }
        
        $request->validate([
            'cancellation_reason' => 'required|string|min:5|max:500'
        ]);
        
        $booking = Booking::findOrFail($id);
        
        // Verify ownership
        $tutorProfiles = Tutor::where('user_id', $tutorId)->pluck('id');
        if (!$tutorProfiles->contains($booking->tutor_id)) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }
        
        // Can only cancel approved or requested bookings
        if (!in_array($booking->status, [Booking::STATUS_APPROVED, Booking::STATUS_REQUESTED])) {
            return response()->json([
                'success' => false,
                'error' => 'This booking cannot be cancelled as it is already ' . $booking->status
            ], 400);
        }
        
        $booking->status = Booking::STATUS_CANCELLED;
        $booking->cancellation_reason = $request->cancellation_reason;
        $booking->save();
        
        // Check if tutor has any other active bookings
        $hasOtherActiveBookings = Booking::where('tutor_id', $booking->tutor_id)
            ->where('status', Booking::STATUS_APPROVED)
            ->exists();
        
        if (!$hasOtherActiveBookings) {
            $tutor = Tutor::find($booking->tutor_id);
            if ($tutor) {
                $tutor->is_booked = 'no';
                $tutor->save();
            }
        }
        
        DB::commit();
        
        Log::info('Booking cancelled by tutor:', ['booking_id' => $id, 'reason' => $request->cancellation_reason]);
        
        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled successfully!'
        ]);
        
    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'error' => 'Please provide a cancellation reason (minimum 5 characters)'
        ], 422);
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Cancel booking error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'error' => 'Failed to cancel booking: ' . $e->getMessage()
        ], 500);
    }
}

/**
 * Manually complete a booking
 */public function completeBooking($id)
{
    try {
        DB::beginTransaction();
        
        $tutorId = session('user_id');
        
        if (!$tutorId) {
            return response()->json(['success' => false, 'error' => 'Please login first'], 401);
        }
        
        $booking = Booking::with(['tutor'])->findOrFail($id);
        
        // Verify ownership
        $tutorProfiles = Tutor::where('user_id', $tutorId)->pluck('id');
        if (!$tutorProfiles->contains($booking->tutor_id)) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }
        
        // Check if booking is approved
        if ($booking->status !== Booking::STATUS_APPROVED) {
            return response()->json([
                'success' => false,
                'error' => 'Only approved bookings can be marked as completed'
            ], 400);
        }
        
        // Check if end_date has passed or not
        $today = Carbon::today();
        $endDate = Carbon::parse($booking->end_date);
        
        if ($endDate->isFuture()) {
            // Calculate days remaining
            $daysRemaining = $today->diffInDays($endDate, false);
            
            return response()->json([
                'success' => false,
                'error' => 'cannot_complete_yet',
                'message' => "You cannot mark this session as completed yet!",
                'days_remaining' => $daysRemaining,
                'end_date' => $endDate->format('d M, Y'),
                'days_remaining_text' => $daysRemaining . ' day' . ($daysRemaining > 1 ? 's' : '') . ' remaining'
            ], 400);
        }
        
        // End date has passed or is today, proceed with completion
        $booking->status = Booking::STATUS_COMPLETED;
        $booking->save();
        
        // Check if tutor has any other active bookings
        $hasOtherActiveBookings = Booking::where('tutor_id', $booking->tutor_id)
            ->where('status', Booking::STATUS_APPROVED)
            ->where('id', '!=', $booking->id)
            ->exists();
        
        if (!$hasOtherActiveBookings) {
            $tutor = Tutor::find($booking->tutor_id);
            if ($tutor) {
                $tutor->is_booked = 'no';
                $tutor->save();
            }
        }
        
        DB::commit();
        
        Log::info('Booking completed successfully by tutor:', ['booking_id' => $id]);
        
        return response()->json([
            'success' => true,
            'message' => 'Session marked as completed successfully!'
        ]);
        
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Complete booking error: ' . $e->getMessage());
        return response()->json([
            'success' => false,
            'error' => 'Failed to complete booking: ' . $e->getMessage()
        ], 500);
    }
}







/**
 * Get class timing information for active session
 */
public function getClassTiming($bookingId)
{
    try {
        $tutorId = session('user_id');
        if (!$tutorId) return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);

        $booking = Booking::with(['tutor'])->findOrFail($bookingId);
        $tutorProfiles = Tutor::where('user_id', $tutorId)->pluck('id');
        if (!$tutorProfiles->contains($booking->tutor_id)) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }

        $tutor = $booking->tutor;

        // Return raw time strings (H:i:s format) for JS to use
        return response()->json([
            'success' => true,
            'data' => [
                'available_from' => $tutor->available_from 
                    ? Carbon::parse($tutor->available_from)->format('H:i:s') 
                    : null,
                'available_until' => $tutor->available_until 
                    ? Carbon::parse($tutor->available_until)->format('H:i:s') 
                    : null,
            ]
        ]);

    } catch (\Exception $e) {
        Log::error('Get class timing error: ' . $e->getMessage());
        return response()->json(['success' => false, 'error' => 'Failed'], 500);
    }
}

/**
 * Start session and track it
 */
public function startSessionTrack(Request $request, $bookingId)
{
    try {
        $tutorId = session('user_id');
        
        if (!$tutorId) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 401);
        }
        
        $booking = Booking::with(['tutor'])->findOrFail($bookingId);
        
        // Verify ownership
        $tutorProfiles = Tutor::where('user_id', $tutorId)->pluck('id');
        if (!$tutorProfiles->contains($booking->tutor_id)) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }
        
        // Create a session tracking record (you may need to create a sessions table)
        // For now, just return success
        $tutor = $booking->tutor;
        
        return response()->json([
            'success' => true,
            'message' => 'Session started successfully',
            'available_until' => $tutor->available_until
        ]);
        
    } catch (\Exception $e) {
        Log::error('Start session error: ' . $e->getMessage());
        return response()->json(['success' => false, 'error' => 'Failed to start session'], 500);
    }
}



















































































// tutor see his reviews in dashbord not using yet


public function TutorLoginn()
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
        
        // Get all tutor profile IDs for this tutor
        $tutorProfileIds = $profiles->pluck('id')->toArray();
        
        // Total earnings from completed bookings
        $totalEarnings = Booking::whereIn('tutor_id', $tutorProfileIds)
            ->where('status', Booking::STATUS_COMPLETED)
            ->sum('total_amount');
        
        // Upcoming sessions count (approved bookings with future dates)
        $upcomingSessions = Booking::whereIn('tutor_id', $tutorProfileIds)
            ->where('status', Booking::STATUS_APPROVED)
            ->where('start_date', '>=', now())
            ->count();
        
        // Completed sessions count
        $completedSessions = Booking::whereIn('tutor_id', $tutorProfileIds)
            ->where('status', Booking::STATUS_COMPLETED)
            ->count();
        
        // Active students (unique students with approved/completed bookings)
        $activeStudents = Booking::whereIn('tutor_id', $tutorProfileIds)
            ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
            ->distinct('student_id')
            ->count('student_id');
        
        // Get average rating across all profiles
        $averageRating = Review::whereIn('tutor_id', $tutorProfileIds)->avg('rating') ?? 0;
        $totalReviews = Review::whereIn('tutor_id', $tutorProfileIds)->count();
        
        // Get all reviews with student and booking details for ALL profiles
        $allReviews = Review::with(['student', 'booking'])
            ->whereIn('tutor_id', $tutorProfileIds)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($review) {
                return [
                    'id' => $review->id,
                    'rating' => $review->rating,
                    'review' => $review->review,
                    'created_at' => $review->created_at,
                    'student_name' => $review->student ? $review->student->name : 'Unknown Student',
                    'student_email' => $review->student ? $review->student->email : 'N/A',
                    'booking_id' => $review->booking_id,
                    'booking_details' => $review->booking ? [
                        'topic' => $review->booking->topic,
                        'start_date' => $review->booking->start_date,
                        'end_date' => $review->booking->end_date,
                        'total_amount' => $review->booking->total_amount,
                        'status' => $review->booking->status,
                    ] : null,
                    'tutor_profile' => $review->tutor ? [
                        'profile_name' => $review->tutor->profile_name,
                        'subject_category' => $review->tutor->subject_category,
                    ] : null,
                ];
            });
        
        // Get reviews grouped by profile
        $reviewsByProfile = [];
        foreach ($profiles as $profile) {
            $profileReviews = Review::with(['student', 'booking'])
                ->where('tutor_id', $profile->id)
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function($review) {
                    return [
                        'id' => $review->id,
                        'rating' => $review->rating,
                        'review' => $review->review,
                        'created_at' => $review->created_at,
                        'student_name' => $review->student ? $review->student->name : 'Unknown Student',
                        'student_email' => $review->student ? $review->student->email : 'N/A',
                        'booking_id' => $review->booking_id,
                        'booking_topic' => $review->booking ? $review->booking->topic : 'N/A',
                        'booking_date' => $review->booking ? $review->booking->start_date : null,
                    ];
                });
            
            $reviewsByProfile[$profile->id] = [
                'profile' => $profile,
                'reviews' => $profileReviews,
                'average_rating' => $profile->average_rating,
                'review_count' => $profile->reviews_count,
            ];
        }
        
        // Get recent bookings with student info
        $recentBookings = Booking::with(['student'])
            ->whereIn('tutor_id', $tutorProfileIds)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function($booking) {
                return [
                    'id' => $booking->id,
                    'student_name' => $booking->student ? $booking->student->name : 'Unknown',
                    'topic' => $booking->topic,
                    'start_date' => $booking->start_date,
                    'total_amount' => $booking->total_amount,
                    'status' => $booking->status,
                ];
            });
        
        // Weekly earnings data for chart
        $weeklyEarnings = [];
        for ($i = 4; $i >= 0; $i--) {
            $startOfWeek = now()->subWeeks($i)->startOfWeek();
            $endOfWeek = now()->subWeeks($i)->endOfWeek();
            
            $weeklyTotal = Booking::whereIn('tutor_id', $tutorProfileIds)
                ->where('status', Booking::STATUS_COMPLETED)
                ->whereBetween('created_at', [$startOfWeek, $endOfWeek])
                ->sum('total_amount');
            
            $weeklyEarnings[] = [
                'week' => 'Week ' . (5 - $i),
                'amount' => $weeklyTotal,
            ];
        }
        
        return view('dashboard.tutor', [
            'user' => $user,
            'profiles' => $profiles,
            'totalProfiles' => $totalProfiles,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
            'totalEarnings' => $totalEarnings,
            'upcomingSessions' => $upcomingSessions,
            'completedSessions' => $completedSessions,
            'activeStudents' => $activeStudents,
            'averageRating' => round($averageRating, 1),
            'totalReviews' => $totalReviews,
            'allReviews' => $allReviews,
            'reviewsByProfile' => $reviewsByProfile,
            'recentBookings' => $recentBookings,
            'weeklyEarnings' => $weeklyEarnings,
            'userName' => $user->name
        ]);
    }
    
    /**
     * Get all reviews for tutor's profiles (AJAX endpoint)
     */
    public function getReviewsData(Request $request)
    {
        $tutorId = session('user_id');
        
        if (!$tutorId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $user = Userr::find($tutorId);
        if (!$user || $user->role != 'tutor') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $profiles = Tutor::where('user_id', $tutorId)->get();
        $tutorProfileIds = $profiles->pluck('id')->toArray();
        
        // Get all reviews with details
        $reviews = Review::with(['student', 'booking', 'tutor'])
            ->whereIn('tutor_id', $tutorProfileIds)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function($review) {
                return [
                    'id' => $review->id,
                    'rating' => $review->rating,
                    'review_text' => $review->review,
                    'created_at' => $review->created_at->format('M d, Y'),
                    'student' => [
                        'name' => $review->student ? $review->student->name : 'Unknown',
                        'email' => $review->student ? $review->student->email : 'N/A',
                    ],
                    'booking' => $review->booking ? [
                        'id' => $review->booking->id,
                        'topic' => $review->booking->topic,
                        'date' => $review->booking->start_date->format('M d, Y'),
                        'amount' => $review->booking->total_amount,
                    ] : null,
                    'profile' => $review->tutor ? [
                        'name' => $review->tutor->profile_name,
                        'subject' => $review->tutor->subject_category,
                    ] : null,
                ];
            });
        
        // Statistics
        $stats = [
            'total_reviews' => $reviews->count(),
            'average_rating' => round($reviews->avg('rating'), 1),
            'rating_distribution' => [
                5 => $reviews->where('rating', 5)->count(),
                4 => $reviews->where('rating', 4)->count(),
                3 => $reviews->where('rating', 3)->count(),
                2 => $reviews->where('rating', 2)->count(),
                1 => $reviews->where('rating', 1)->count(),
            ]
        ];
        
        return response()->json([
            'success' => true,
            'reviews' => $reviews,
            'stats' => $stats,
        ]);
    }
    
    /**
     * Get specific profile reviews
     */
    public function getProfileReviews($profileId)
    {
        $tutorId = session('user_id');
        
        if (!$tutorId) {
            return redirect()->route('login')->with('error', 'Please login first');
        }
        
        $user = Userr::find($tutorId);
        if (!$user || $user->role != 'tutor') {
            return redirect()->route('login')->with('error', 'Unauthorized access');
        }
        
        // Verify profile belongs to this tutor
        $profile = Tutor::where('id', $profileId)->where('user_id', $tutorId)->first();
        
        if (!$profile) {
            return redirect()->route('tutor.dashboard')->with('error', 'Profile not found');
        }
        
        $reviews = Review::with(['student', 'booking'])
            ->where('tutor_id', $profileId)
            ->orderBy('created_at', 'desc')
            ->get();
        
        $averageRating = $reviews->avg('rating') ?? 0;
        
        return view('dashboard.tutor-profile-reviews', [
            'profile' => $profile,
            'reviews' => $reviews,
            'averageRating' => round($averageRating, 1),
            'totalReviews' => $reviews->count(),
            'userName' => $user->name
        ]);
    }
    
    /**
     * Get booking details for a specific review
     */
    public function getReviewBookingDetails($reviewId)
    {
        $tutorId = session('user_id');
        
        if (!$tutorId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $review = Review::with(['student', 'booking', 'tutor'])
            ->where('id', $reviewId)
            ->first();
        
        if (!$review) {
            return response()->json(['error' => 'Review not found'], 404);
        }
        
        // Verify this review belongs to tutor's profile
        $tutorProfile = Tutor::where('id', $review->tutor_id)->where('user_id', $tutorId)->first();
        
        if (!$tutorProfile) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        return response()->json([
            'success' => true,
            'review' => [
                'id' => $review->id,
                'rating' => $review->rating,
                'review_text' => $review->review,
                'created_at' => $review->created_at,
            ],
            'booking' => $review->booking ? [
                'id' => $review->booking->id,
                'topic' => $review->booking->topic,
                'start_date' => $review->booking->start_date,
                'end_date' => $review->booking->end_date,
                'total_days' => $review->booking->total_days,
                'total_amount' => $review->booking->total_amount,
                'message' => $review->booking->message,
                'status' => $review->booking->status,
                'created_at' => $review->booking->created_at,
            ] : null,
            'student' => $review->student ? [
                'name' => $review->student->name,
                'email' => $review->student->email,
            ] : null,
            'profile' => [
                'name' => $tutorProfile->profile_name,
                'subject' => $tutorProfile->subject_category,
            ]
        ]);
    }








































    // reviews tab to view the reviews 
    public function showReviews()
    {
        // Session se user ID lein
        $tutorId = session('user_id');
        
        if (!$tutorId) {
            return redirect()->route('login')->with('error', 'Please login first');
        }
        
        // Get tutor from users table
        $user = Userr::find($tutorId);
        
        if (!$user || $user->role != 'tutor') {
            return redirect()->route('login')->with('error', 'Invalid tutor access');
        }
        
        // Get all tutor profiles for this user
        $profiles = Tutor::where('user_id', $tutorId)->get();
        $profileIds = $profiles->pluck('id')->toArray();
        
        // Fetch all reviews with related data using eager loading
        $reviews = Review::with(['student', 'booking', 'tutor'])
            ->whereIn('tutor_id', $profileIds)
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Calculate statistics
        $totalReviews = $reviews->count();
        $averageRating = $reviews->avg('rating') ?? 0;
        
        // Rating distribution for chart
        $ratingDistribution = [
            1 => $reviews->where('rating', 1)->count(),
            2 => $reviews->where('rating', 2)->count(),
            3 => $reviews->where('rating', 3)->count(),
            4 => $reviews->where('rating', 4)->count(),
            5 => $reviews->where('rating', 5)->count(),
        ];
        
        // Monthly review trend (last 6 months)
        $monthlyTrend = Review::whereIn('tutor_id', $profileIds)
            ->select(DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'), 
                     DB::raw('COUNT(*) as count'),
                     DB::raw('AVG(rating) as avg_rating'))
            ->groupBy('month')
            ->orderBy('month', 'desc')
            ->limit(6)
            ->get()
            ->reverse()
            ->values();
        
        // Reviews by profile
        $reviewsByProfile = [];
        foreach ($profiles as $profile) {
            $profileReviews = $reviews->where('tutor_id', $profile->id);
            $reviewsByProfile[$profile->id] = [
                'profile_name' => $profile->profile_name,
                'count' => $profileReviews->count(),
                'avg_rating' => $profileReviews->avg('rating') ?? 0,
                'reviews' => $profileReviews
            ];
        }
        
        // Recent reviews with complete details
        $recentReviews = $reviews->take(10);
        
        // Word cloud data (most used words in reviews)
        $allReviewsText = $reviews->pluck('review')->filter()->implode(' ');
        $words = str_word_count(strtolower($allReviewsText), 1);
        $stopWords = ['the', 'and', 'to', 'of', 'a', 'in', 'for', 'is', 'on', 'that', 'by', 'this', 'with', 'i', 'you', 'it', 'or', 'are', 'be', 'as', 'was', 'but', 'not', 'have', 'my', 'me', 'very', 'so', 'just', 'too', 'can', 'will', 'at', 'from', 'an', 'has', 'had', 'been', 'were', 'their', 'there', 'they'];
        $wordFrequency = [];
        foreach ($words as $word) {
            if (strlen($word) > 3 && !in_array($word, $stopWords)) {
                $wordFrequency[$word] = ($wordFrequency[$word] ?? 0) + 1;
            }
        }
        arsort($wordFrequency);
        $topWords = array_slice($wordFrequency, 0, 15);
        
        return view('Tutor.tutor-reviews', [
            'user' => $user,
            'profiles' => $profiles,
            'reviews' => $reviews,
            'totalReviews' => $totalReviews,
            'averageRating' => round($averageRating, 2),
            'ratingDistribution' => $ratingDistribution,
            'monthlyTrend' => $monthlyTrend,
            'reviewsByProfile' => $reviewsByProfile,
            'recentReviews' => $recentReviews,
            'topWords' => $topWords,
            'userName' => $user->name
        ]);
    }
    
    /**
     * Get reviews data as JSON for AJAX calls
     */
    public function getReviewsJson(Request $request)
    {
        $tutorId = session('user_id');
        
        if (!$tutorId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $profileIds = Tutor::where('user_id', $tutorId)->pluck('id')->toArray();
        
        $reviews = Review::with(['student', 'booking', 'tutor'])
            ->whereIn('tutor_id', $profileIds);
        
        // Apply filters
        if ($request->has('rating') && $request->rating > 0) {
            $reviews->where('rating', $request->rating);
        }
        
        if ($request->has('profile_id') && $request->profile_id > 0) {
            $reviews->where('tutor_id', $request->profile_id);
        }
        
        if ($request->has('date_from') && $request->date_from) {
            $reviews->whereDate('created_at', '>=', $request->date_from);
        }
        
        if ($request->has('date_to') && $request->date_to) {
            $reviews->whereDate('created_at', '<=', $request->date_to);
        }
        
        $reviews = $reviews->orderBy('created_at', 'desc')->get();
        
        // Calculate statistics for filtered results
        $stats = [
            'total' => $reviews->count(),
            'average' => round($reviews->avg('rating') ?? 0, 2),
            'distribution' => [
                1 => $reviews->where('rating', 1)->count(),
                2 => $reviews->where('rating', 2)->count(),
                3 => $reviews->where('rating', 3)->count(),
                4 => $reviews->where('rating', 4)->count(),
                5 => $reviews->where('rating', 5)->count(),
            ]
        ];
        
        return response()->json([
            'reviews' => $reviews,
            'stats' => $stats
        ]);
    }

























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
        $profileIds = $profiles->pluck('id')->toArray();
        
        // Profile statistics
        $totalProfiles = $profiles->count();
        $pendingCount = Tutor::where('user_id', $tutorId)->where('status', 'pending')->count();
        $approvedCount = Tutor::where('user_id', $tutorId)->where('status', 'approved')->count();
        $rejectedCount = Tutor::where('user_id', $tutorId)->where('status', 'rejected')->count();
        
        // ========== EARNINGS CALCULATIONS ==========
        // Total earnings from all approved/completed bookings (using total_amount from bookings table)
        $totalEarnings = Booking::whereIn('tutor_id', $profileIds)
            ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
            ->sum('total_amount');
        
        // This week earnings
        $thisWeekEarnings = Booking::whereIn('tutor_id', $profileIds)
            ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
            ->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
            ->sum('total_amount');
        
        // Last week earnings (for comparison)
        $lastWeekEarnings = Booking::whereIn('tutor_id', $profileIds)
            ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
            ->whereBetween('created_at', [Carbon::now()->subWeek()->startOfWeek(), Carbon::now()->subWeek()->endOfWeek()])
            ->sum('total_amount');
        
        // Calculate percentage change
        $earningsChange = $lastWeekEarnings > 0 
            ? round((($thisWeekEarnings - $lastWeekEarnings) / $lastWeekEarnings) * 100) 
            : ($thisWeekEarnings > 0 ? 100 : 0);
        
        // Weekly earnings data for chart (last 6 weeks)
        $weeklyEarnings = [];
        $weekLabels = [];
        for ($i = 5; $i >= 0; $i--) {
            $weekStart = Carbon::now()->subWeeks($i)->startOfWeek();
            $weekEnd = Carbon::now()->subWeeks($i)->endOfWeek();
            $weekLabels[] = 'Week ' . (6 - $i);
            $weeklyEarnings[] = Booking::whereIn('tutor_id', $profileIds)
                ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->sum('total_amount');
        }
        
        // Monthly earnings for chart (last 6 months)
        $monthlyEarnings = [];
        $monthLabels = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = Carbon::now()->subMonths($i)->startOfMonth();
            $monthEnd = Carbon::now()->subMonths($i)->endOfMonth();
            $monthLabels[] = $monthStart->format('M Y');
            $monthlyEarnings[] = Booking::whereIn('tutor_id', $profileIds)
                ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->sum('total_amount');
        }
        
        // ========== COMPLETED SESSIONS ==========
        $totalCompletedSessions = Booking::whereIn('tutor_id', $profileIds)
            ->where('status', Booking::STATUS_COMPLETED)
            ->count();
        
        $thisMonthCompletedSessions = Booking::whereIn('tutor_id', $profileIds)
            ->where('status', Booking::STATUS_COMPLETED)
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->count();
        
        // ========== ACTIVE STUDENTS (Unique students with approved/completed bookings) ==========
        $activeStudents = Userr::whereIn('id', function($query) use ($profileIds) {
            $query->select('student_id')
                ->from('bookings')
                ->whereIn('tutor_id', $profileIds)
                ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED]);
        })->get();
        
        $totalActiveStudents = $activeStudents->count();
        
        // New students this week
        $newStudentsThisWeek = Userr::whereIn('id', function($query) use ($profileIds) {
            $query->select('student_id')
                ->from('bookings')
                ->whereIn('tutor_id', $profileIds)
                ->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
        })->count();
        
        // ========== REVIEWS & RATINGS ==========
        $allReviews = Review::whereIn('tutor_id', $profileIds)->get();
        $totalReviews = $allReviews->count();
        $averageRating = $allReviews->avg('rating') ?? 0;
        
        // Get recent 3 reviews with student details
        $recentReviews = Review::with(['student', 'booking'])
            ->whereIn('tutor_id', $profileIds)
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get();
        
        // ========== UPCOMING SESSIONS (Approved bookings with future start date) ==========
        $upcomingSessions = Booking::with(['student'])
            ->whereIn('tutor_id', $profileIds)
            ->where('status', Booking::STATUS_APPROVED)
            ->where('start_date', '>=', Carbon::today())
            ->orderBy('start_date', 'asc')
            ->limit(5)
            ->get();
        
        $upcomingSessionsCount = Booking::whereIn('tutor_id', $profileIds)
            ->where('status', Booking::STATUS_APPROVED)
            ->where('start_date', '>=', Carbon::today())
            ->count();
        
        // ========== ACTIVE STUDENTS LIST WITH DETAILS ==========
        $activeStudentsList = Booking::with(['student'])
            ->whereIn('tutor_id', $profileIds)
            ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
            ->select('student_id', DB::raw('MAX(created_at) as last_booking'), DB::raw('COUNT(*) as total_sessions'))
            ->groupBy('student_id')
            ->orderBy('last_booking', 'desc')
            ->limit(10)
            ->get()
            ->map(function($booking) {
                return [
                    'student' => $booking->student,
                    'total_sessions' => $booking->total_sessions,
                    'last_booking' => $booking->last_booking,
                    'next_session' => Booking::where('student_id', $booking->student_id)
                        ->whereIn('tutor_id', function($q) use ($booking) {
                            $q->select('id')->from('tutor')->where('user_id', session('user_id'));
                        })
                        ->where('status', Booking::STATUS_APPROVED)
                        ->where('start_date', '>=', Carbon::today())
                        ->orderBy('start_date', 'asc')
                        ->first()
                ];
            });
        
        // Calculate completion rate
        $totalSessions = Booking::whereIn('tutor_id', $profileIds)->count();
        $completionRate = $totalSessions > 0 
            ? round(($totalCompletedSessions / $totalSessions) * 100) 
            : 0;
        
        // Calculate retention rate (students who booked more than once)
        $repeatStudents = Booking::whereIn('tutor_id', $profileIds)
            ->select('student_id')
            ->groupBy('student_id')
            ->havingRaw('COUNT(*) > 1')
            ->count();
        
        $retentionRate = $totalActiveStudents > 0 
            ? round(($repeatStudents / $totalActiveStudents) * 100) 
            : 0;
        
        // Get tutor's subjects/distinct topics taught
        $subjectsTaught = Booking::whereIn('tutor_id', $profileIds)
            ->whereNotNull('topic')
            ->select('topic')
            ->distinct()
            ->limit(5)
            ->pluck('topic')
            ->toArray();
        
        // Get available time slots from tutor profiles
        $availableTimeSlots = [];
        foreach ($profiles as $profile) {
            if ($profile->availability && is_array($profile->availability)) {
                $availableTimeSlots = array_merge($availableTimeSlots, $profile->availability);
            }
        }
        $availableTimeSlots = array_unique($availableTimeSlots);
        
        // Calculate estimated next payout (pending approved bookings not yet paid)
        $pendingPayout = Booking::whereIn('tutor_id', $profileIds)
            ->where('status', Booking::STATUS_APPROVED)
            ->where('start_date', '<', Carbon::today())
            ->sum('total_amount');
        
        return view('dashboard.tutor', [
            'user' => $user,
            'profiles' => $profiles,
            'totalProfiles' => $totalProfiles,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
            'userName' => $user->name,
            
            // Earnings
            'totalEarnings' => $totalEarnings,
            'thisWeekEarnings' => $thisWeekEarnings,
            'lastWeekEarnings' => $lastWeekEarnings,
            'earningsChange' => $earningsChange,
            'weeklyEarnings' => $weeklyEarnings,
            'weekLabels' => $weekLabels,
            'monthlyEarnings' => $monthlyEarnings,
            'monthLabels' => $monthLabels,
            
            // Sessions
            'totalCompletedSessions' => $totalCompletedSessions,
            'thisMonthCompletedSessions' => $thisMonthCompletedSessions,
            
            // Students
            'totalActiveStudents' => $totalActiveStudents,
            'newStudentsThisWeek' => $newStudentsThisWeek,
            'activeStudentsList' => $activeStudentsList,
            
            // Reviews
            'totalReviews' => $totalReviews,
            'averageRating' => round($averageRating, 2),
            'recentReviews' => $recentReviews,
            
            // Upcoming
            'upcomingSessions' => $upcomingSessions,
            'upcomingSessionsCount' => $upcomingSessionsCount,
            
            // Performance metrics
            'completionRate' => $completionRate,
            'retentionRate' => $retentionRate,
            'subjectsTaught' => $subjectsTaught,
            'availableTimeSlots' => $availableTimeSlots,
            'pendingPayout' => $pendingPayout,
        ]);
    }
    





    // tutor see his earnings


  
    public function earning()
    {
        // Session se user ID lein
        $tutorId = session('user_id');
        
        if (!$tutorId) {
            return redirect()->route('login')->with('error', 'Please login first');
        }
        
        // Get tutor from users table
        $user = Userr::find($tutorId);
        
        if (!$user || $user->role != 'tutor') {
            return redirect()->route('login')->with('error', 'Invalid tutor access');
        }
        
        // Get all tutor profiles
        $profiles = Tutor::where('user_id', $tutorId)->get();
        $profileIds = $profiles->pluck('id')->toArray();
        
        // ========== TOTAL EARNINGS ==========
        $totalEarnings = Booking::whereIn('tutor_id', $profileIds)
            ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
            ->sum('total_amount');
        
        // ========== YEARLY EARNINGS DATA ==========
        $yearlyData = [];
        $currentYear = Carbon::now()->year;
        for ($year = $currentYear - 4; $year <= $currentYear; $year++) {
            $yearlyData[$year] = Booking::whereIn('tutor_id', $profileIds)
                ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
                ->whereYear('created_at', $year)
                ->sum('total_amount');
        }
        
        // ========== MONTHLY EARNINGS DATA (Current Year) ==========
        $monthlyData = [];
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        for ($month = 1; $month <= 12; $month++) {
            $monthlyData[$month] = Booking::whereIn('tutor_id', $profileIds)
                ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
                ->whereYear('created_at', $currentYear)
                ->whereMonth('created_at', $month)
                ->sum('total_amount');
        }
        
        // ========== WEEKLY EARNINGS DATA (Last 12 weeks) ==========
        $weeklyData = [];
        $weekLabels = [];
        for ($i = 11; $i >= 0; $i--) {
            $weekStart = Carbon::now()->subWeeks($i)->startOfWeek();
            $weekEnd = Carbon::now()->subWeeks($i)->endOfWeek();
            $weekLabels[] = 'Week ' . (12 - $i);
            $weeklyData[] = Booking::whereIn('tutor_id', $profileIds)
                ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->sum('total_amount');
        }
        
        // ========== DAILY EARNINGS DATA (Last 30 days) ==========
        $dailyData = [];
        $dailyLabels = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $dailyLabels[] = $date->format('M d');
            $dailyData[] = Booking::whereIn('tutor_id', $profileIds)
                ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
                ->whereDate('created_at', $date)
                ->sum('total_amount');
        }
        
        // ========== PROFILE-WISE EARNINGS ==========
        $profileEarnings = [];
        foreach ($profiles as $profile) {
            $earnings = Booking::where('tutor_id', $profile->id)
                ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
                ->sum('total_amount');
            
            $profileEarnings[$profile->id] = [
                'profile_name' => $profile->profile_name,
                'subject_category' => $profile->subject_category,
                'hourly_rate' => $profile->hourly_rate,
                'total_earnings' => $earnings,
                'total_sessions' => Booking::where('tutor_id', $profile->id)
                    ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
                    ->count(),
                'color' => $this->getRandomColor($profile->id)
            ];
        }
        
        // ========== MONTHLY PROFILE BREAKDOWN ==========
        $profileMonthlyData = [];
        foreach ($profiles as $profile) {
            for ($month = 1; $month <= 12; $month++) {
                $profileMonthlyData[$profile->id][$month] = Booking::where('tutor_id', $profile->id)
                    ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
                    ->whereYear('created_at', $currentYear)
                    ->whereMonth('created_at', $month)
                    ->sum('total_amount');
            }
        }
        
        // ========== TRANSACTION HISTORY ==========
        $transactions = Booking::with(['student', 'tutor'])
            ->whereIn('tutor_id', $profileIds)
            ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
            ->orderBy('created_at', 'desc')
            ->paginate(15);
        
        // ========== PAYOUT SUMMARY ==========
        $pendingPayout = Booking::whereIn('tutor_id', $profileIds)
            ->where('status', Booking::STATUS_APPROVED)
            ->where('start_date', '<', Carbon::today())
            ->sum('total_amount');
        
        $processingPayout = 0; // Can be implemented if you have a payout_request table
        $paidPayout = Booking::whereIn('tutor_id', $profileIds)
            ->where('status', Booking::STATUS_COMPLETED)
            ->whereNotNull('approved_at')
            ->sum('total_amount');
        
        // ========== BEST PERFORMING MONTH ==========
        $bestMonth = array_keys($monthlyData, max($monthlyData))[0] ?? null;
        $bestMonthEarnings = max($monthlyData) ?? 0;
        $bestMonthName = $bestMonth ? $monthNames[$bestMonth - 1] : 'N/A';
        
        // ========== EARNINGS TREND ==========
        $lastMonthEarnings = $monthlyData[Carbon::now()->month] ?? 0;
        $previousMonthEarnings = $monthlyData[Carbon::now()->subMonth()->month] ?? 0;
        $monthlyTrend = $previousMonthEarnings > 0 
            ? round((($lastMonthEarnings - $previousMonthEarnings) / $previousMonthEarnings) * 100)
            : ($lastMonthEarnings > 0 ? 100 : 0);
        
        return view('Tutor.tutor-earnings', [
            'user' => $user,
            'profiles' => $profiles,
            'userName' => $user->name,
            'totalEarnings' => $totalEarnings,
            'yearlyData' => $yearlyData,
            'monthlyData' => $monthlyData,
            'monthNames' => $monthNames,
            'weeklyData' => $weeklyData,
            'weekLabels' => $weekLabels,
            'dailyData' => $dailyData,
            'dailyLabels' => $dailyLabels,
            'profileEarnings' => $profileEarnings,
            'profileMonthlyData' => $profileMonthlyData,
            'transactions' => $transactions,
            'pendingPayout' => $pendingPayout,
            'processingPayout' => $processingPayout,
            'paidPayout' => $paidPayout,
            'bestMonthName' => $bestMonthName,
            'bestMonthEarnings' => $bestMonthEarnings,
            'monthlyTrend' => $monthlyTrend,
            'currentYear' => $currentYear,
            'totalProfiles' => $profiles->count(),
            'approvedCount' => Tutor::where('user_id', $tutorId)->where('status', 'approved')->count(),
            'pendingCount' => Tutor::where('user_id', $tutorId)->where('status', 'pending')->count(),
            'averageRating' => Review::whereIn('tutor_id', $profileIds)->avg('rating') ?? 0,
            'totalReviews' => Review::whereIn('tutor_id', $profileIds)->count(),
        ]);
    }
    
    private function getRandomColor($id)
    {
        $colors = [
            '#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', 
            '#ec489a', '#06b6d4', '#84cc16', '#f97316', '#6366f1'
        ];
        return $colors[$id % count($colors)];
    }
}
