<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Booking request se judi emails:
 *   new_request_tutor    -> tutor ko : naya booking request aya (student name + booking detail)
 *   request_sent_student -> student ko: aapki request fulan tutor ko bhej di gayi
 *   rejected_student     -> student ko: tutor ne reject kar di (reason ke sath)
 *   rejected_tutor       -> tutor ko : aapne request reject kar di (confirmation + reason)
 *
 * Mail ShouldQueue hai: QUEUE_CONNECTION=database ho to request fauran return hoti hai
 * aur email background worker bhejta hai (page slow nahi hota).
 */
class BookingNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    // database queue use karein to fail hone par 3 baar try (sync me yeh lagu nahi)
    public $tries = 3;
    public $backoff = 10;

    public function __construct(
        public string $type,
        public Booking $booking
    ) {
        // transaction commit hone ke baad hi email job chale
        $this->afterCommit = true;
    }

    public function build()
    {
        $booking   = $this->booking->loadMissing(['student', 'tutor.user']);
        $tutor     = $booking->tutor;
        $tutorUser = $tutor->user->name ?? 'Tutor';
        $tutorName = $tutor->profile_name ?? $tutorUser;
        $student   = $booking->student->name ?? 'Student';

        $subjects = [
            'new_request_tutor'    => "New booking request from {$student} | MentorAI",
            'request_sent_student' => "Your booking request was sent to {$tutorName} | MentorAI",
            'rejected_student'     => 'Your booking request was not accepted | MentorAI',
            'rejected_tutor'       => "You declined the booking request from {$student} | MentorAI",
        ];

        $url = match ($this->type) {
            'new_request_tutor'    => route('tutor.bookings_requests'),
            'request_sent_student' => route('student.my.bookings'),
            'rejected_student'     => route('Student_all-profiles'),
            'rejected_tutor'       => route('tutor.bookings_requests'),
            default                => url('/'),
        };

        return $this->subject($subjects[$this->type] ?? 'MentorAI booking update')
            ->view('emails.booking-notification')
            ->with([
                'type'        => $this->type,
                'studentName' => $student,
                'tutorName'   => $tutorName,
                'tutorUser'   => $tutorUser,
                'subjectName' => $tutor->subject_category ?? 'your subject',
                'topic'       => $booking->topic,
                'studentMsg'  => $booking->message,
                'startDate'   => optional($booking->start_date)->format('M d, Y'),
                'endDate'     => optional($booking->end_date)->format('M d, Y'),
                'totalDays'   => $booking->total_days,
                'duration'    => $booking->duration_display,
                'amount'      => $booking->total_amount,
                'currency'    => config('services.safepay.currency', 'USD'),
                'reason'      => $booking->cancellation_reason,
                'url'         => $url,
            ]);
    }

    /* ------------------------------------------------------------------
     |  Helpers - controller sirf yeh 2 line call karta hai
     * ------------------------------------------------------------------ */

    /** Student ne request bheji -> tutor + student dono ko mail */
    public static function newRequest(Booking $booking): void
    {
        $booking->loadMissing(['student', 'tutor.user']);
        self::push(optional(optional($booking->tutor)->user)->email, 'new_request_tutor', $booking);
        self::push(optional($booking->student)->email, 'request_sent_student', $booking);
    }

    /** Tutor ne reject ki -> student (reason ke sath) + tutor dono ko mail */
    public static function rejected(Booking $booking): void
    {
        $booking->loadMissing(['student', 'tutor.user']);
        self::push(optional($booking->student)->email, 'rejected_student', $booking);
        self::push(optional(optional($booking->tutor)->user)->email, 'rejected_tutor', $booking);
    }

    private static function push(?string $to, string $type, Booking $booking): void
    {
        if (!$to) {
            return;
        }

        // Gmail SMTP kabhi kabhi connection tor deta hai ("Unable to connect with STARTTLS",
        // "Expected response code 250 but got empty code") -> ek baar naye connection se dobara try
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                Mail::to($to)->queue(new self($type, $booking));
                return;
            } catch (\Throwable $e) {
                Log::warning("Booking email ({$type}) to {$to} failed (attempt {$attempt}): " . $e->getMessage());
                Mail::purge(); // purana (stale) SMTP connection hatao
            }
        }
    }
}