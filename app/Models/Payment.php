<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'payments';

    public const STATUS_INITIATED = 'initiated';
    public const STATUS_PAID      = 'paid';
    public const STATUS_FAILED    = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'booking_id', 'student_id', 'tutor_id', 'tutor_user_id',
        'reference', 'gateway', 'tracker', 'gateway_reference',
        'amount', 'currency', 'commission_percent', 'commission_amount', 'tutor_amount',
        'status', 'failure_reason', 'paid_at', 'gateway_payload',
    ];

    protected $casts = [
        'amount'             => 'float',
        'commission_percent' => 'float',
        'commission_amount'  => 'float',
        'tutor_amount'       => 'float',
        'paid_at'            => 'datetime',
        'gateway_payload'    => 'array',
    ];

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

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }
}