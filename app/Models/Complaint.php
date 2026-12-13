<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Complaint extends Model
{
    protected $table = 'complaints';

    protected $fillable = [
        'complaint_no', 'booking_id', 'class_date',
        'complainant_id', 'complainant_role', 'against_id', 'against_role',
        'category', 'priority', 'subject', 'description', 'evidence_path',
        'status', 'assigned_admin_id', 'resolution_note', 'reviewed_at', 'resolved_at',
    ];

    protected $casts = [
        'class_date'  => 'date',
        'reviewed_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    /** List of statuses and how each one looks (label, colour, icon) */
    public const STATUSES = [
        'pending'       => ['label' => 'Pending',       'color' => '#b45309', 'bg' => '#fef3c7', 'icon' => 'bi-hourglass-split',   'hint' => 'Waiting for an admin to pick this up'],
        'under_review'  => ['label' => 'Under Review',  'color' => '#1d4ed8', 'bg' => '#dbeafe', 'icon' => 'bi-eye-fill',          'hint' => 'An admin has started reviewing this complaint'],
        'investigating' => ['label' => 'Investigating', 'color' => '#6d28d9', 'bg' => '#ede9fe', 'icon' => 'bi-search',            'hint' => 'The admin is gathering information from both sides'],
        'resolved'      => ['label' => 'Resolved',      'color' => '#047857', 'bg' => '#d1fae5', 'icon' => 'bi-check-circle-fill', 'hint' => 'This complaint has been resolved'],
        'dismissed'     => ['label' => 'Dismissed',     'color' => '#b91c1c', 'bg' => '#fee2e2', 'icon' => 'bi-x-circle-fill',     'hint' => 'This complaint was closed without action'],
    ];

    public const OPEN_STATUSES   = ['pending', 'under_review', 'investigating'];
    public const CLOSED_STATUSES = ['resolved', 'dismissed'];

    public const CATEGORIES = [
        'behaviour'       => ['label' => 'Unprofessional Behaviour', 'icon' => 'bi-emoji-angry',       'desc' => 'Rude, disrespectful or inappropriate behaviour'],
        'no_show'         => ['label' => 'No-show / Late',           'icon' => 'bi-clock-history',     'desc' => 'Did not attend, or joined very late'],
        'session_quality' => ['label' => 'Session Quality',          'icon' => 'bi-journal-x',         'desc' => 'The quality of the class or the preparation was poor'],
        'payment'         => ['label' => 'Payment Issue',            'icon' => 'bi-cash-coin',         'desc' => 'A problem related to money or payment'],
        'technical'       => ['label' => 'Technical Problem',        'icon' => 'bi-wifi-off',          'desc' => 'Internet, platform or video problem'],
        'other'           => ['label' => 'Other',                    'icon' => 'bi-three-dots',        'desc' => 'Any other problem'],
    ];

    public const PRIORITIES = [
        'low'    => ['label' => 'Low',    'color' => '#475569', 'bg' => '#e2e8f0'],
        'medium' => ['label' => 'Medium', 'color' => '#b45309', 'bg' => '#fef3c7'],
        'high'   => ['label' => 'High',   'color' => '#b91c1c', 'bg' => '#fee2e2'],
    ];

    /* ---------------- Relationships ---------------- */

    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function complainant()
    {
        return $this->belongsTo(Userr::class, 'complainant_id');
    }

    public function against()
    {
        return $this->belongsTo(Userr::class, 'against_id');
    }

    public function admin()
    {
        return $this->belongsTo(Userr::class, 'assigned_admin_id');
    }

    public function updates()
    {
        return $this->hasMany(ComplaintUpdate::class, 'complaint_id')->orderBy('created_at')->orderBy('id');
    }

    /** Students and tutors only see the public updates */
    public function publicUpdates()
    {
        return $this->updates()->where('is_internal', false);
    }

    /* ---------------- Helpers ---------------- */

    public function statusMeta(): array
    {
        return self::STATUSES[$this->status] ?? self::STATUSES['pending'];
    }

    public function categoryMeta(): array
    {
        return self::CATEGORIES[$this->category] ?? self::CATEGORIES['other'];
    }

    public function priorityMeta(): array
    {
        return self::PRIORITIES[$this->priority] ?? self::PRIORITIES['medium'];
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    /** For the progress stepper: 0=Filed, 1=Under Review, 2=Investigating, 3=Closed */
    public function stepIndex(): int
    {
        return match ($this->status) {
            'pending'       => 0,
            'under_review'  => 1,
            'investigating' => 2,
            default         => 3,
        };
    }

    /** Student name / teacher name (as per the booking) */
    public function studentName(): string
    {
        return $this->booking?->student?->name ?? ($this->complainant_role === 'student' ? $this->complainant?->name : $this->against?->name) ?? 'Unknown';
    }

    public function teacherName(): string
    {
        return $this->booking?->tutor?->user?->name ?? ($this->complainant_role === 'tutor' ? $this->complainant?->name : $this->against?->name) ?? 'Unknown';
    }

    /* ---------------- Class (din) helpers ---------------- */

    /** For "Day 3 of 5": which day of the booking this class is */
    public function dayNumber(): ?int
    {
        if (!$this->booking || !$this->class_date) {
            return null;
        }
        return Carbon::parse($this->booking->start_date)->startOfDay()->diffInDays($this->class_date->copy()->startOfDay()) + 1;
    }

    public function totalDays(): ?int
    {
        if (!$this->booking) {
            return null;
        }
        return Carbon::parse($this->booking->start_date)->startOfDay()->diffInDays(Carbon::parse($this->booking->end_date)->startOfDay()) + 1;
    }

    /** Class time (the tutor's daily window, e.g. 09:00 AM - 10:00 AM) */
    public function classTimeLabel(): ?string
    {
        $t = $this->booking?->tutor;
        return ($t && $t->available_from_label) ? $t->available_from_label . ' - ' . $t->available_until_label : null;
    }

    /** "Tue, 11 Nov 2026", or "Whole booking" for older complaints */
    public function classDateLabel(): string
    {
        return $this->class_date ? $this->class_date->format('D, d M Y') : 'Whole booking';
    }

    /** For admins: still pending after more than 24 hours */
    public function isOverdue(): bool
    {
        return $this->status === 'pending' && $this->created_at && $this->created_at->lt(now()->subDay());
    }

    public static function initials(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name));
        $first = mb_substr($parts[0] ?? '?', 0, 1);
        $second = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
        return mb_strtoupper($first . $second);
    }

    /**
     * The CLASSES (days) this user can complain about.
     * Every day of a booking is a separate class, from start_date to end_date.
     * Rules: the booking is approved/completed, the day has arrived (for today, the class time must have started),
     * and this user has no open complaint for that same day already.
     *
     * Return: Collection of ['key','booking','date','day_no','total_days','window','earlier']
     */
    public static function eligibleClassesFor(Userr $user, int $limit = 60): Collection
    {
        $today = Carbon::today();

        $q = Booking::with(['tutor.user', 'student'])
            ->whereIn('status', [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED])
            ->whereDate('start_date', '<=', $today->toDateString());

        if ($user->role === 'student') {
            $q->where('student_id', $user->id);
        } else {
            $q->whereHas('tutor', fn ($t) => $t->where('user_id', $user->id));
        }

        $bookings = $q->orderByDesc('start_date')->get();

        $mine = self::where('complainant_id', $user->id)->whereNotNull('class_date')->get(['booking_id', 'class_date', 'status']);
        $openKeys = $mine->whereIn('status', self::OPEN_STATUSES)
            ->map(fn ($c) => $c->booking_id . '|' . $c->class_date->toDateString())->all();
        $earlier = $mine->whereIn('status', self::CLOSED_STATUSES)
            ->groupBy(fn ($c) => $c->booking_id . '|' . $c->class_date->toDateString())
            ->map->count();

        $slots = collect();

        foreach ($bookings as $b) {
            $start    = Carbon::parse($b->start_date)->startOfDay();
            $fullEnd  = Carbon::parse($b->end_date)->startOfDay();
            $total    = $start->diffInDays($fullEnd) + 1;
            $end      = $fullEnd->copy();

            // If the booking was marked complete early, there are no classes after that day
            if ($b->status === Booking::STATUS_COMPLETED && !empty($b->completed_at)) {
                $end = $end->min(Carbon::parse($b->completed_at)->startOfDay());
            }
            if ($end->gt($today)) {
                $end = $today->copy();
            }

            for ($d = $end->copy(); $d->gte($start); $d->subDay()) {
                $window = $b->tutor?->classWindowOn($d->copy());

                // Today's class: complaints are allowed only after the class time has started
                if ($d->isSameDay($today) && $window && now()->lt($window[0])) {
                    continue;
                }

                $key = $b->id . '|' . $d->toDateString();
                if (in_array($key, $openKeys, true)) {
                    continue;
                }

                $slots->push([
                    'key'        => $key,
                    'booking'    => $b,
                    'date'       => $d->copy(),
                    'day_no'     => $start->diffInDays($d) + 1,
                    'total_days' => $total,
                    'window'     => $window,
                    'earlier'    => (int) ($earlier[$key] ?? 0),
                ]);

                if ($slots->count() >= $limit) {
                    break 2;
                }
            }
        }

        return $slots;
    }
}