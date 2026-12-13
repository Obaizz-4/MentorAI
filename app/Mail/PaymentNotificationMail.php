<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Payment se judi emails:
 *   pay_request     -> student ko: tutor ne accept kiya, 24 ghante mein pay karein
 *   paid_student    -> student ko: payment mil gayi (receipt)
 *   paid_tutor      -> tutor ko : student ne pay kar diya, class confirmed
 *   expired_student -> student ko: 24 ghante mein pay nahi hua, request cancel
 *   expired_tutor   -> tutor ko : request cancel hui, slot free
 */
class PaymentNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $type,
        public Booking $booking,
        public ?Payment $payment = null
    ) {
    }

    public function build()
    {
        $tutor     = $this->booking->tutor;
        $tutorName = $tutor->profile_name ?? ($tutor->user->name ?? 'Tutor');

        $subjects = [
            'pay_request'     => "Action needed: pay for your session with {$tutorName} within 24 hours",
            'paid_student'    => 'Payment received - your session is confirmed | MentorAI',
            'paid_tutor'      => 'A student has paid - your class is confirmed | MentorAI',
            'expired_student' => 'Your booking request was cancelled (payment not received) | MentorAI',
            'expired_tutor'   => 'Booking request cancelled - student did not pay | MentorAI',
        ];

        $url = match ($this->type) {
            'pay_request', 'expired_student' => route('student.pay.show', $this->booking->id),
            'paid_student'                   => route('Student_my-sessions'),
            'paid_tutor', 'expired_tutor'    => route('tutor.my_bookings'),
            default                          => url('/'),
        };

        if ($this->type === 'expired_student') {
            $url = route('Student_find-tutors');
        }

        return $this->subject($subjects[$this->type] ?? 'MentorAI payment update')
            ->view('emails.payment-notification')
            ->with([
                'type'        => $this->type,
                'studentName' => $this->booking->student->name ?? 'Student',
                'tutorName'   => $tutorName,
                'subjectName' => $tutor->subject_category ?? 'your subject',
                'topic'       => $this->booking->topic,
                'startDate'   => optional($this->booking->start_date)->format('M d, Y'),
                'endDate'     => optional($this->booking->end_date)->format('M d, Y'),
                'totalDays'   => $this->booking->total_days,
                'amount'      => $this->booking->total_amount,
                'currency'    => $this->payment->currency ?? config('services.safepay.currency', 'USD'),
                'tutorAmount' => $this->payment->tutor_amount ?? null,
                'reference'   => $this->payment->reference ?? null,
                'dueAt'       => optional($this->booking->payment_due_at)->format('M d, Y g:i A'),
                'url'         => $url,
            ]);
    }
}