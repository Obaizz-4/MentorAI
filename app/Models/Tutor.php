<?php
// app/Models/Tutor.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Tutor extends Model
{
    use HasFactory;
    
    protected $table = 'tutor';
    
    protected $fillable = [
        'user_id',
        'profile_name',
        'subject_category',
        'specialization',
        'description',
        'qualification',
        'experience_years',
        'hourly_rate',
        'language',
        'teaching_topics',
        'profile_picture',
        'cv_file',
        'availability',
        'available_from',
        'available_until',
        'is_booked',
        'status',
        'admin_rejection_reason',
        'approved_at',
        'rejected_at'
    ];
    
    protected $casts = [
        'teaching_topics' => 'array',
        'availability' => 'array',
        'hourly_rate' => 'decimal:2',
        'experience_years' => 'integer',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime'
    ];
    
    public function user()
    {
        return $this->belongsTo(Userr::class, 'user_id');
    }
    
    public function isBooked()
    {
        return $this->is_booked === 'yes';
    }
    
    /**
     * JSON me automatically ye 12-hour labels bhi jayenge (e.g. "09:00 AM").
     * Frontend ko new Date() se time convert karne ki zaroorat nahi -> laptop
     * timezone / laptop clock ka koi asar nahi.
     */
    protected $appends = [
        'available_from_label',
        'available_until_label',
    ];

    /* ------------------------------------------------------------------
     |  CLASS TIME (available_from / available_until)
     |------------------------------------------------------------------
     |  DB column TIME hai (sirf "09:00:00"), is liye isko 'datetime' cast
     |  NAHI karte. Pehle datetime cast tha -> JSON me UTC ISO string
     |  ("...T04:00:00Z") jaati thi aur browser JS usko LAPTOP timezone me
     |  convert karta tha. Ab hamesha plain "H:i:s" string milti hai.
     */
    public static function normalizeTime($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('H:i:s');
        }
        $value = (string) $value;
        if (strpos($value, ' ') !== false || strpos($value, 'T') !== false) {
            return Carbon::parse($value)->format('H:i:s');
        }
        $parts = explode(':', $value);
        return sprintf('%02d:%02d:%02d', (int) ($parts[0] ?? 0), (int) ($parts[1] ?? 0), (int) ($parts[2] ?? 0));
    }

    public function getAvailableFromAttribute($value)
    {
        return self::normalizeTime($value);
    }

    public function getAvailableUntilAttribute($value)
    {
        return self::normalizeTime($value);
    }

    public function getAvailableFromLabelAttribute(): ?string
    {
        $t = $this->available_from;
        return $t ? Carbon::createFromFormat('H:i:s', $t)->format('h:i A') : null;
    }

    public function getAvailableUntilLabelAttribute(): ?string
    {
        $t = $this->available_until;
        return $t ? Carbon::createFromFormat('H:i:s', $t)->format('h:i A') : null;
    }

    /**
     * Kisi bhi din ke liye class ka [start, end] Carbon (SERVER timezone me).
     * Overnight class (22:00 -> 02:00) ho to end agle din chala jata hai.
     * Time set nahi ho to null.
     */
    public function classWindowOn(Carbon $day): ?array
    {
        if (!$this->available_from || !$this->available_until) {
            return null;
        }
        $start = $day->copy()->setTimeFromTimeString($this->available_from);
        $end   = $day->copy()->setTimeFromTimeString($this->available_until);
        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }
        return [$start, $end];
    }

    /** Abhi (SERVER time) class chal rahi hai ya nahi */
    public function isClassLiveNow(?Carbon $now = null): bool
    {
        $now = $now ?: Carbon::now();
        foreach ([-1, 0] as $offset) {
            $w = $this->classWindowOn($now->copy()->startOfDay()->addDays($offset));
            if ($w && $now->between($w[0], $w[1])) {
                return true;
            }
        }
        return false;
    }

    public function isAvailable()
    {
        if ($this->is_booked === 'yes') {
            return false;
        }

        if ($this->available_from && $this->available_until) {
            return $this->isClassLiveNow();
        }

        return true;
    }

    // Add this relationship to your Tutor model
public function reviews()
{
    return $this->hasMany(Review::class, 'tutor_id');
}

// Add this to get average rating
public function getAverageRatingAttribute()
{
    return $this->reviews()->avg('rating') ?? 0;
}

// Add this to get review count
public function getReviewsCountAttribute()
{
    return $this->reviews()->count();
}
}