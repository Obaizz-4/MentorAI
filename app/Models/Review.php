<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    protected $table = 'reviews';

    protected $fillable = [
        'booking_id',
        'student_id',
        'tutor_id',
        'rating',
        'review'
    ];

    protected $casts = [
        'rating' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function student()
    {
        return $this->belongsTo(Userr::class, 'student_id');
    }

    public function tutor()
    {
        return $this->belongsTo(Tutor::class, 'tutor_id');
    }

    // Check if review exists for a booking
    public static function existsForBooking($bookingId)
    {
        return self::where('booking_id', $bookingId)->exists();
    }

    // Get average rating for a tutor
    public static function getTutorAverageRating($tutorId)
    {
        return self::where('tutor_id', $tutorId)->avg('rating') ?? 0;
    }

    // Get review count for a tutor
    public static function getTutorReviewCount($tutorId)
    {
        return self::where('tutor_id', $tutorId)->count();
    }
}