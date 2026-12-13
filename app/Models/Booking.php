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
        'cancellation_reason',
        // ---- video session (Daily.co) ----
        'daily_room_name',
        'daily_room_url',
        'session_started_at',
        'session_ended_at',
        // ---- payments (Safepay) ----
        'payment_status',
        'payment_due_at',
        'paid_at',
        'commission_percent',
        'commission_amount',
        'tutor_amount',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'session_started_at' => 'datetime',
        'session_ended_at' => 'datetime',
        'payment_due_at' => 'datetime',
        'paid_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Status constants
    const STATUS_REQUESTED = 'requested';
    const STATUS_APPROVED = 'approved';
    const STATUS_REJECTED = 'rejected';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    // Payment status constants (Safepay payment module)
    const PAY_UNPAID  = 'unpaid';    // abhi tutor ne accept nahi kiya
    const PAY_PENDING = 'pending';   // accept ho gaya, student ko 24 ghante mein pay karna hai
    const PAY_PAID    = 'paid';
    const PAY_EXPIRED = 'expired';   // 24 ghante mein pay nahi hua -> auto-cancel

    /**
     * Tutor jab 'requested' booking ko 'approved' karta hai (TutorController::acceptBooking ka
     * $booking->save()) to yahan se khud payment window shuru ho jati hai:
     *   payment_status = pending, payment_due_at = abhi + 24 ghante (admin badal sakta hai)
     * aur student ko "Pay now" email jati hai.
     */
    protected static function booted()
    {
        static::saving(function (Booking $b) {
            if ($b->isDirty('status')
                && $b->status === self::STATUS_APPROVED
                && $b->getOriginal('status') === self::STATUS_REQUESTED) {
                $b->payment_status = self::PAY_PENDING;
                $b->payment_due_at = Carbon::now()->addHours(\App\Models\PlatformSetting::paymentWindowHours());
            }
        });

        static::saved(function (Booking $b) {
            if ($b->wasChanged('payment_status') && $b->payment_status === self::PAY_PENDING) {
                try {
                    app(\App\Services\PaymentService::class)->notifyPaymentRequested($b);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Pay-request email failed: ' . $e->getMessage());
                }
            }
        });
    }

    // Relationships
    public function student()
    {
        return $this->belongsTo(Userr::class, 'student_id');
    }

    public function tutor()
    {
        return $this->belongsTo(Tutor::class, 'tutor_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'booking_id');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAY_PAID;
    }

    /**
     * Kya is booking ki video class abhi live hai?
     * (tutor ne start ki, khatam nahi ki, aur 12 ghante se purani nahi)
     */
    public function isLiveSession(): bool
    {
        if (!$this->session_started_at) {
            return false;
        }
        if ($this->session_ended_at && $this->session_ended_at->gte($this->session_started_at)) {
            return false;
        }
        return $this->session_started_at->gt(Carbon::now()->subHours(12));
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