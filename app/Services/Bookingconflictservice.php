<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Tutor;
use Carbon\Carbon;

/**
 * Booking conflict checker.
 *
 * Booking table me sirf start_date / end_date hoti hai. Class ka daily time
 * tutor table ke available_from / available_until se aata hai.
 *
 * Conflict tab hota hai jab:
 *   1) dates overlap karein  AND
 *   2) daily time windows overlap karein
 *
 * Back-to-back classes (1:00 PM end, 1:00 PM start) conflict NAHI hain.
 */
class BookingConflictService
{
    /* ------------------------------------------------------------------
     |  Conflict types (JS popup inhi par chalta hai)
     * ------------------------------------------------------------------ */
    const TYPE_TIME_PASSED      = 'time_passed';       // aaj ka class time guzar chuka
    const TYPE_STUDENT_APPROVED = 'student_conflict';  // student ki approved booking se clash  (BLOCK)
    const TYPE_SAME_PROFILE     = 'same_profile';      // isi tutor profile ki booking pehle se hai (BLOCK)
    const TYPE_TUTOR_BUSY       = 'tutor_busy';        // tutor kisi aur student ke sath approved hai (BLOCK)
    const TYPE_STUDENT_PENDING  = 'pending_conflict';  // student ki pending request se clash (SOFT - confirm)

    /**
     * Main entry. Pehla conflict return karta hai, ya null agar sab theek hai.
     *
     * @param  bool $confirmPending  true ho to soft (pending) warning skip hogi
     * @return array|null
     */
    public function check(int $studentId, Tutor $tutor, string $startDate, string $endDate, bool $confirmPending = false, ?int $excludeBookingId = null): ?array
    {
        $newStart  = Carbon::parse($startDate)->startOfDay();
        $newEnd    = Carbon::parse($endDate)->startOfDay();
        $newWindow = $this->window($tutor);

        // ---- 0) Aaj se start ho raha hai magar class ka time guzar chuka ----
        if ($newStart->isToday() && $tutor->available_until && $newWindow['end_label']) {
            $todayEnd = Carbon::today()->setTimeFromTimeString($this->hms($tutor->available_until));
            if ($newWindow['wraps'] === false && now()->greaterThanOrEqualTo($todayEnd)) {
                $tomorrow = Carbon::tomorrow();
                return [
                    'type'            => self::TYPE_TIME_PASSED,
                    'blocking'        => true,
                    'title'           => 'Class time already passed',
                    'message'         => "Is tutor ki aaj ki class ({$newWindow['label']}) ka time khatam ho chuka hai. Booking kal ya uske baad ki date se start karein.",
                    'available_after' => $newStart->copy()->subDay()->toDateString(),
                    'suggest_start'   => $tomorrow->toDateString(),
                    'suggest_start_label' => $tomorrow->format('d M Y'),
                ];
            }
        }

        // ---- 1) Student ki apni bookings (approved) ----
        $studentApproved = Booking::with('tutor')
            ->where('student_id', $studentId)
            ->where('status', Booking::STATUS_APPROVED)
            ->when($excludeBookingId, fn ($q) => $q->where('id', '!=', $excludeBookingId))
            ->whereDate('start_date', '<=', $newEnd->toDateString())
            ->whereDate('end_date', '>=', $newStart->toDateString())
            ->get();

        $hits = [];
        foreach ($studentApproved as $b) {
            if (!$b->tutor) {
                continue;
            }
            $w = $this->window($b->tutor);
            if ($this->windowsOverlap($newWindow, $w)) {
                $hits[] = ['booking' => $b, 'window' => $w];
            }
        }

        if (!empty($hits)) {
            // Same tutor profile pehle se booked?
            $same = collect($hits)->first(fn ($h) => (int) $h['booking']->tutor_id === (int) $tutor->id);
            if ($same) {
                return $this->buildStudentConflict(self::TYPE_SAME_PROFILE, $hits, $newStart, $newEnd, $newWindow, $same);
            }
            return $this->buildStudentConflict(self::TYPE_STUDENT_APPROVED, $hits, $newStart, $newEnd, $newWindow);
        }

        // ---- 2) Tutor busy? (isi profile ya isi tutor ke dusre profiles par approved bookings) ----
        $profileIds = Tutor::where('user_id', $tutor->user_id)->pluck('id')->all();
        $tutorBusy = Booking::with('tutor')
            ->whereIn('tutor_id', $profileIds)
            ->where('status', Booking::STATUS_APPROVED)
            ->where('student_id', '!=', $studentId)
            ->when($excludeBookingId, fn ($q) => $q->where('id', '!=', $excludeBookingId))
            ->whereDate('start_date', '<=', $newEnd->toDateString())
            ->whereDate('end_date', '>=', $newStart->toDateString())
            ->get();

        $busyHits = [];
        foreach ($tutorBusy as $b) {
            $w = $this->window($b->tutor);
            if ($this->windowsOverlap($newWindow, $w)) {
                $busyHits[] = ['booking' => $b, 'window' => $w];
            }
        }

        if (!empty($busyHits)) {
            $latestEnd = collect($busyHits)->map(fn ($h) => Carbon::parse($h['booking']->end_date))->max();
            $first     = $busyHits[0];
            $otherProfile = (int) $first['booking']->tutor_id !== (int) $tutor->id;

            return [
                'type'            => self::TYPE_TUTOR_BUSY,
                'blocking'        => true,
                'title'           => 'Tutor is already booked',
                'message'         => $otherProfile
                    ? 'Ye tutor un dates me apne dusre profile (' . ($first['booking']->tutor->subject_category ?? 'subject') . ') me busy hai.'
                    : 'Ye tutor profile un dates me pehle se kisi aur student ke sath booked hai.',
                'subject_category' => $first['booking']->tutor->subject_category ?? null,
                'conflicts'       => $this->formatHits($busyHits),
                'available_after' => $latestEnd->toDateString(),
                'available_after_label' => $latestEnd->format('d M Y'),
                'suggest_start'   => $latestEnd->copy()->addDay()->toDateString(),
                'suggest_start_label' => $latestEnd->copy()->addDay()->format('d M Y'),
            ];
        }

        // ---- 3) Student ki pending requests (soft warning) ----
        if (!$confirmPending) {
            $pending = Booking::with('tutor')
                ->where('student_id', $studentId)
                ->where('status', Booking::STATUS_REQUESTED)
                ->when($excludeBookingId, fn ($q) => $q->where('id', '!=', $excludeBookingId))
                ->whereDate('start_date', '<=', $newEnd->toDateString())
                ->whereDate('end_date', '>=', $newStart->toDateString())
                ->get();

            $pHits = [];
            foreach ($pending as $b) {
                if (!$b->tutor) {
                    continue;
                }
                $w = $this->window($b->tutor);
                if ($this->windowsOverlap($newWindow, $w)) {
                    $pHits[] = ['booking' => $b, 'window' => $w];
                }
            }

            if (!empty($pHits)) {
                $first = $pHits[0];
                return [
                    'type'      => self::TYPE_STUDENT_PENDING,
                    'blocking'  => false,
                    'title'     => 'Pending request with same timing',
                    'message'   => 'Aapki ' . ($first['booking']->tutor->subject_category ?? 'dusre subject')
                                   . ' ki ek request abhi pending hai jiska time is booking se clash karta hai. '
                                   . 'Agar dono approve ho gayin to tutor approve karte waqt conflict aa sakta hai. Phir bhi request bhejni hai?',
                    'subject_category' => $first['booking']->tutor->subject_category ?? null,
                    'conflicts' => $this->formatHits($pHits),
                    'new_window' => $newWindow['label'],
                ];
            }
        }

        return null;
    }

    /* ------------------------------------------------------------------
     |  Tutor accept karte waqt dobara check (race condition)
     |  Sirf student ki dusri APPROVED bookings dekhta hai.
     * ------------------------------------------------------------------ */
    public function studentApprovedConflictForBooking(Booking $booking): ?array
    {
        $tutor = $booking->tutor ?: Tutor::find($booking->tutor_id);
        if (!$tutor) {
            return null;
        }

        $newStart  = Carbon::parse($booking->start_date)->toDateString();
        $newEnd    = Carbon::parse($booking->end_date)->toDateString();
        $newWindow = $this->window($tutor);

        $others = Booking::with('tutor')
            ->where('student_id', $booking->student_id)
            ->where('status', Booking::STATUS_APPROVED)
            ->where('id', '!=', $booking->id)
            ->whereDate('start_date', '<=', $newEnd)
            ->whereDate('end_date', '>=', $newStart)
            ->get();

        $hits = [];
        foreach ($others as $b) {
            if (!$b->tutor) {
                continue;
            }
            $w = $this->window($b->tutor);
            if ($this->windowsOverlap($newWindow, $w)) {
                $hits[] = ['booking' => $b, 'window' => $w];
            }
        }

        if (empty($hits)) {
            return null;
        }

        $latestEnd = collect($hits)->map(fn ($h) => Carbon::parse($h['booking']->end_date))->max();
        return [
            'subject_category' => $hits[0]['booking']->tutor->subject_category ?? null,
            'end_date'         => $latestEnd->format('Y-m-d'),
        ];
    }

    /* ------------------------------------------------------------------
     |  Helpers
     * ------------------------------------------------------------------ */

    private function buildStudentConflict(string $type, array $hits, Carbon $newStart, Carbon $newEnd, array $newWindow, ?array $focus = null): array
    {
        $first     = $focus ?? $hits[0];
        $b         = $first['booking'];
        $exStart   = Carbon::parse($b->start_date);
        $exEnd     = Carbon::parse($b->end_date);
        $subject   = $b->tutor->subject_category ?? 'selected subject';
        $latestEnd = collect($hits)->map(fn ($h) => Carbon::parse($h['booking']->end_date))->max();

        // Overlap ki shakal batane ke liye
        if ($exStart->equalTo($newStart) && $exEnd->equalTo($newEnd)) {
            $shape = 'exact';
        } elseif ($exStart->lte($newStart) && $exEnd->gte($newEnd)) {
            $shape = 'inside';     // nayi booking puri tarah purani ke andar
        } elseif ($newStart->lte($exStart) && $newEnd->gte($exEnd)) {
            $shape = 'covers';     // nayi booking purani ko cover karti hai
        } else {
            $shape = 'partial';
        }

        $overlapFrom = $newStart->greaterThan($exStart) ? $newStart : $exStart;
        $overlapTo   = $newEnd->lessThan($exEnd) ? $newEnd : $exEnd;

        $timeNote = $newWindow['label'] === $first['window']['label']
            ? "dono ka time same hai ({$newWindow['label']})"
            : "aapka naya time {$newWindow['label']} hai aur purani class {$first['window']['label']} me hai (time overlap)";

        if ($type === self::TYPE_SAME_PROFILE) {
            $title   = 'Already booked with this tutor';
            $message = "Aap is tutor profile ({$subject}) ke sath in dates me pehle se booked hain "
                     . "({$exStart->format('d M')} - {$exEnd->format('d M Y')}).";
        } else {
            $title   = 'Time conflict';
            $message = "Aapka time conflict aa raha hai. {$subject} ke sath aapki booking "
                     . "{$exStart->format('d M')} se {$exEnd->format('d M Y')} tak approved hai aur {$timeNote}.";
        }

        return [
            'type'             => $type,
            'blocking'         => true,
            'shape'            => $shape,
            'title'            => $title,
            'message'          => $message,
            'subject_category' => $subject,
            'conflicts'        => $this->formatHits($hits),
            'overlap_from'     => $overlapFrom->format('d M Y'),
            'overlap_to'       => $overlapTo->format('d M Y'),
            'new_window'       => $newWindow['label'],
            'available_after'  => $latestEnd->toDateString(),                       // is date tak busy
            'available_after_label' => $latestEnd->format('d M Y'),
            'suggest_start'    => $latestEnd->copy()->addDay()->toDateString(),     // is date se request ja sakti hai
            'suggest_start_label' => $latestEnd->copy()->addDay()->format('d M Y'),
        ];
    }

    private function formatHits(array $hits): array
    {
        return array_map(function ($h) {
            $b = $h['booking'];
            return [
                'booking_id'       => $b->id,
                'subject_category' => $b->tutor->subject_category ?? null,
                'profile_name'     => $b->tutor->profile_name ?? null,
                'start_date'       => Carbon::parse($b->start_date)->format('d M Y'),
                'end_date'         => Carbon::parse($b->end_date)->format('d M Y'),
                'end_date_raw'     => Carbon::parse($b->end_date)->toDateString(),
                'time'             => $h['window']['label'],
                'status'           => $b->status,
            ];
        }, $hits);
    }

    /**
     * Tutor ka daily class window (minutes me).
     * Agar available_from/until set nahi to poora din maana jata hai (conservative).
     */
    public function window(?Tutor $tutor): array
    {
        $from = $tutor && $tutor->available_from  ? $this->hms($tutor->available_from)  : null;
        $to   = $tutor && $tutor->available_until ? $this->hms($tutor->available_until) : null;

        if (!$from || !$to) {
            return ['start' => 0, 'end' => 1440, 'wraps' => false, 'label' => 'All day', 'end_label' => null];
        }

        $s = $this->toMinutes($from);
        $e = $this->toMinutes($to);
        $wraps = $e <= $s;          // e.g. 22:00 -> 02:00
        if ($wraps) {
            $e += 1440;
        }

        return [
            'start' => $s,
            'end'   => $e,
            'wraps' => $wraps,
            'label' => Carbon::parse($from)->format('g:i A') . ' - ' . Carbon::parse($to)->format('g:i A'),
            'end_label' => $to,
        ];
    }

    /**
     * Do daily windows overlap? (strict: touching edges = no overlap)
     * Midnight wrap handle karne ke liye -1440 / 0 / +1440 shift try karte hain.
     */
    public function windowsOverlap(array $a, array $b): bool
    {
        foreach ([-1440, 0, 1440] as $shift) {
            $bs = $b['start'] + $shift;
            $be = $b['end'] + $shift;
            if ($a['start'] < $be && $bs < $a['end']) {
                return true;
            }
        }
        return false;
    }

    private function toMinutes(string $hms): int
    {
        [$h, $m] = array_map('intval', array_slice(explode(':', $hms), 0, 2));
        return $h * 60 + $m;
    }

    /** DB TIME / Carbon / string kuch bhi ho -> "H:i:s" */
    private function hms($value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('H:i:s');
        }
        $value = (string) $value;
        // Agar poori datetime string ho to sirf time nikalo
        if (strpos($value, ' ') !== false || strpos($value, 'T') !== false) {
            return Carbon::parse($value)->format('H:i:s');
        }
        return $value;
    }
}