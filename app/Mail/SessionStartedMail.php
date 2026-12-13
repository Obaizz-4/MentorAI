<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Tutor ne class start ki -> student ko email: "Tumhari class shuru ho gayi, tutor wait kar raha hai"
 */
class SessionStartedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Booking $booking,
        public string $joinUrl
    ) {
    }

    public function build()
    {
        $tutor     = $this->booking->tutor;
        $tutorName = $tutor->profile_name ?? ($tutor->user->name ?? 'Your tutor');

        return $this->subject("Your class has started - {$tutorName} is waiting | MentorAI")
            ->view('emails.session-started')
            ->with([
                'student'   => $this->booking->student,
                'tutorName' => $tutorName,
                'subject_'  => $tutor->subject_category ?? 'your subject',
                'topic'     => $this->booking->topic,
                'joinUrl'   => $this->joinUrl,
            ]);
    }
}