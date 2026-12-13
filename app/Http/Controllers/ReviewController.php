<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Userr;
use App\Models\Tutor;

class ReviewController extends Controller
{
    /**
     * Show the review form for a completed session
     */
    public function showReviewForm($bookingId)
    {
        // Get student ID from session (no auth middleware)
        $studentId = session('user_id');
        
        if (!$studentId) {
            return response()->json([
                'success' => false,
                'error' => 'Please login first'
            ], 401);
        }
        
        // Get booking with tutor details
        $booking = Booking::with(['tutor.user', 'review'])
            ->where('id', $bookingId)
            ->where('student_id', $studentId)
            ->first();
        
        if (!$booking) {
            return response()->json([
                'success' => false,
                'error' => 'Booking not found'
            ], 404);
        }
        
        // Check if booking is completed
        if ($booking->status !== Booking::STATUS_COMPLETED) {
            return response()->json([
                'success' => false,
                'error' => 'You can only review completed sessions'
            ], 400);
        }
        
        // Check if already reviewed
        if ($booking->review) {
            return response()->json([
                'success' => false,
                'error' => 'You have already reviewed this session',
                'already_reviewed' => true,
                'review' => $booking->review
            ], 400);
        }
        
        return response()->json([
            'success' => true,
            'booking' => [
                'id' => $booking->id,
                'topic' => $booking->topic,
                'start_date' => $booking->start_date->format('F j, Y'),
                'tutor_name' => $booking->tutor->profile_name ?? $booking->tutor->user->name,
                'tutor_subject' => $booking->tutor->subject_category ?? 'General'
            ]
        ]);
    }
    
    /**
     * Store a new review
     */
    public function storeReview(Request $request, $bookingId)
    {
        // Get student ID from session (no auth middleware)
        $studentId = session('user_id');
        
        if (!$studentId) {
            return response()->json([
                'success' => false,
                'error' => 'Please login first'
            ], 401);
        }
        
        // Validate request
        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000'
        ]);
        
        // Get booking
        $booking = Booking::with('review')
            ->where('id', $bookingId)
            ->where('student_id', $studentId)
            ->first();
        
        if (!$booking) {
            return response()->json([
                'success' => false,
                'error' => 'Booking not found'
            ], 404);
        }
        
        // Check if booking is completed
        if ($booking->status !== Booking::STATUS_COMPLETED) {
            return response()->json([
                'success' => false,
                'error' => 'You can only review completed sessions'
            ], 400);
        }
        
        // Check if already reviewed
        if ($booking->review) {
            return response()->json([
                'success' => false,
                'error' => 'You have already reviewed this session'
            ], 400);
        }
        
        try {
            // Create review
            $review = Review::create([
                'booking_id' => $booking->id,
                'student_id' => $studentId,
                'tutor_id' => $booking->tutor_id,
                'rating' => $validated['rating'],
                'review' => $validated['review'] ?? null
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Thank you for your review!',
                'review' => [
                    'rating' => $review->rating,
                    'review' => $review->review,
                    'created_at' => $review->created_at->format('M j, Y')
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to save review: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get review for a booking (if exists)
     */
    public function getReview($bookingId)
    {
        $studentId = session('user_id');
        
        if (!$studentId) {
            return response()->json([
                'success' => false,
                'error' => 'Please login first'
            ], 401);
        }
        
        $review = Review::with(['booking', 'tutor.user'])
            ->where('booking_id', $bookingId)
            ->where('student_id', $studentId)
            ->first();
        
        if (!$review) {
            return response()->json([
                'success' => false,
                'error' => 'Review not found'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'review' => [
                'rating' => $review->rating,
                'review' => $review->review,
                'created_at' => $review->created_at->format('F j, Y')
            ]
        ]);
    }































    public function getReviewData($bookingId)
    {
        // Get student ID from session (no auth middleware)
        $studentId = session('user_id');
        
        if (!$studentId) {
            return response()->json([
                'success' => false,
                'error' => 'Please login first'
            ], 401);
        }
        
        // Get booking with review
        $booking = Booking::with(['tutor.user', 'review'])
            ->where('id', $bookingId)
            ->where('student_id', $studentId)
            ->first();
        
        if (!$booking) {
            return response()->json([
                'success' => false,
                'error' => 'Booking not found'
            ], 404);
        }
        
        // Check if booking is completed
        if ($booking->status !== Booking::STATUS_COMPLETED) {
            return response()->json([
                'success' => false,
                'error' => 'You can only review completed sessions'
            ], 400);
        }
        
        // Prepare response data
        $response = [
            'success' => true,
            'booking' => [
                'id' => $booking->id,
                'topic' => $booking->topic,
                'start_date' => $booking->start_date->format('F j, Y'),
                'tutor_name' => $booking->tutor->profile_name ?? $booking->tutor->user->name,
                'tutor_subject' => $booking->tutor->subject_category ?? 'General'
            ]
        ];
        
        // If review exists, include it
        if ($booking->review) {
            $response['has_review'] = true;
            $response['review'] = [
                'id' => $booking->review->id,
                'rating' => $booking->review->rating,
                'review' => $booking->review->review,
                'created_at' => $booking->review->created_at->format('F j, Y'),
                'updated_at' => $booking->review->updated_at->format('F j, Y')
            ];
        } else {
            $response['has_review'] = false;
        }
        
        return response()->json($response);
    }
    
    /**
     * Store or update a review
     */
    public function storeOrUpdateReview(Request $request, $bookingId)
    {
        // Get student ID from session (no auth middleware)
        $studentId = session('user_id');
        
        if (!$studentId) {
            return response()->json([
                'success' => false,
                'error' => 'Please login first'
            ], 401);
        }
        
        // Validate request
        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000'
        ]);
        
        // Get booking
        $booking = Booking::with('review')
            ->where('id', $bookingId)
            ->where('student_id', $studentId)
            ->first();
        
        if (!$booking) {
            return response()->json([
                'success' => false,
                'error' => 'Booking not found'
            ], 404);
        }
        
        // Check if booking is completed
        if ($booking->status !== Booking::STATUS_COMPLETED) {
            return response()->json([
                'success' => false,
                'error' => 'You can only review completed sessions'
            ], 400);
        }
        
        try {
            DB::beginTransaction();
            
            // Check if review already exists
            $existingReview = Review::where('booking_id', $booking->id)->first();
            
            if ($existingReview) {
                // Update existing review
                $existingReview->update([
                    'rating' => $validated['rating'],
                    'review' => $validated['review'] ?? null
                ]);
                
                DB::commit();
                
                return response()->json([
                    'success' => true,
                    'message' => 'Your review has been updated successfully!',
                    'action' => 'updated',
                    'review' => [
                        'id' => $existingReview->id,
                        'rating' => $existingReview->rating,
                        'review' => $existingReview->review,
                        'updated_at' => $existingReview->updated_at->format('M j, Y')
                    ]
                ]);
            } else {
                // Create new review
                $review = Review::create([
                    'booking_id' => $booking->id,
                    'student_id' => $studentId,
                    'tutor_id' => $booking->tutor_id,
                    'rating' => $validated['rating'],
                    'review' => $validated['review'] ?? null
                ]);
                
                DB::commit();
                
                return response()->json([
                    'success' => true,
                    'message' => 'Thank you for your review!',
                    'action' => 'created',
                    'review' => [
                        'id' => $review->id,
                        'rating' => $review->rating,
                        'review' => $review->review,
                        'created_at' => $review->created_at->format('M j, Y')
                    ]
                ]);
            }
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'error' => 'Failed to save review: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Delete review (optional - if you want to allow deletion)
     */
    public function deleteReview($bookingId)
    {
        $studentId = session('user_id');
        
        if (!$studentId) {
            return response()->json([
                'success' => false,
                'error' => 'Please login first'
            ], 401);
        }
        
        $review = Review::where('booking_id', $bookingId)
            ->where('student_id', $studentId)
            ->first();
        
        if (!$review) {
            return response()->json([
                'success' => false,
                'error' => 'Review not found'
            ], 404);
        }
        
        try {
            $review->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Review deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to delete review'
            ], 500);
        }
    }
}