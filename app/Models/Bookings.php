<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Booking extends Model
{
    use HasFactory;

    protected $table = 'bookings';

    protected $fillable = [
        'student_id',
        'tutor_id',
        'start_date',
        'end_date',
        'total_days',
        'duration_display',
        'topic',
        'message',
        'total_amount',
        'status',
        'approved_at',
        'rejected_at',
        'cancellation_reason'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Status constants
    const STATUS_REQUESTED = 'requested';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    // Relationships
    public function student()
    {
        return $this->belongsTo(Userr::class, 'student_id');
    }

    public function tutor()
    {
        return $this->belongsTo(Tutor::class, 'tutor_id');
    }

    // Check if booking overlaps with another booking
    public function overlapsWith($startDate, $endDate)
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        $existingStart = Carbon::parse($this->start_date);
        $existingEnd = Carbon::parse($this->end_date);

        return !($end < $existingStart || $start > $existingEnd);
    }

    // Check if tutor is available for the given dates
    public static function isTutorAvailable($tutorId, $startDate, $endDate, $excludeBookingId = null)
    {
        $query = self::where('tutor_id', $tutorId)
            ->where('status', self::STATUS_APPROVED);

        if ($excludeBookingId) {
            $query->where('id', '!=', $excludeBookingId);
        }

        $bookings = $query->get();
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        foreach ($bookings as $booking) {
            if ($booking->overlapsWith($startDate, $endDate)) {
                return false;
            }
        }

        return true;
    }

    // Add this relationship method to your Booking model
public function review()
{
    return $this->hasOne(Review::class, 'booking_id');
}
}