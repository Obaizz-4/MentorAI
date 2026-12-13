<?php

namespace App\Services;

use App\Mail\PaymentNotificationMail;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\Tutor;
use App\Models\Userr;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * PAYMENT BUSINESS LOGIC
 *
 *  Tutor request accept kare  -> Booking::saving hook payment_status='pending', payment_due_at = +24h karta hai
 *  Student "Pay now"          -> startCheckout()  -> Safepay hosted checkout
 *  Safepay se wapsi / webhook -> markPaid()       -> booking 'paid' + commission snapshot + emails
 *  24 ghante guzar gaye       -> expireOverdue()  -> booking auto-cancel, tutor slot free
 */
class PaymentService
{
    public const REASON_CANCELLED  = 'Cancelled by student at checkout';
    public const REASON_SUPERSEDED = 'Superseded by a new attempt';

    protected SafepayService $safepay;

    public function __construct(SafepayService $safepay)
    {
        $this->safepay = $safepay;
    }

    // ------------------------------------------------------------------
    //  Commission
    // ------------------------------------------------------------------
    /** @return array{0: float, 1: float, 2: float} [percent, commission, tutor_amount] */
    public function split(float $amount, ?float $percent = null): array
    {
        $percent    = $percent ?? PlatformSetting::commissionPercent();
        $commission = round($amount * $percent / 100, 2);
        $tutor      = round($amount - $commission, 2);
        return [$percent, $commission, $tutor];
    }

    // ------------------------------------------------------------------
    //  Pay now -> Safepay checkout URL
    // ------------------------------------------------------------------
    public function startCheckout(Booking $booking, Userr $student): string
    {
        // Pehle Safepay se purane attempts check karo (shayad student pehle hi pay kar chuka ho)
        $this->reconcile((int) $student->id, true);
        $this->expireOverdue((int) $student->id);
        $booking->refresh();

        if ((int) $booking->student_id !== (int) $student->id) {
            throw new RuntimeException('Yeh booking aap ki nahi hai.');
        }
        if ($booking->status !== Booking::STATUS_APPROVED || $booking->payment_status !== Booking::PAY_PENDING) {
            throw new RuntimeException('Is booking ki payment ab possible nahi (request cancel ho chuki ya payment ho chuki hai).');
        }
        if (!$booking->payment_due_at || $booking->payment_due_at->isPast()) {
            throw new RuntimeException('Payment ka waqt (24 ghante) khatam ho chuka hai.');
        }
        if (Payment::where('booking_id', $booking->id)->where('status', Payment::STATUS_PAID)->exists()) {
            throw new RuntimeException('Is booking ki payment pehle hi ho chuki hai.');
        }
        if ((float) $booking->total_amount <= 0) {
            throw new RuntimeException('Booking ka amount ghalat hai.');
        }

        $tutor = $booking->tutor ?: Tutor::find($booking->tutor_id);
        $amount = round((float) $booking->total_amount, 2);
        [$percent, $commission, $tutorAmount] = $this->split($amount);

        // Purane unfinished attempts ko supersede karo
        Payment::where('booking_id', $booking->id)
            ->where('status', Payment::STATUS_INITIATED)
            ->update(['status' => Payment::STATUS_CANCELLED, 'failure_reason' => self::REASON_SUPERSEDED]);

        $payment = Payment::create([
            'booking_id'         => $booking->id,
            'student_id'         => $student->id,
            'tutor_id'           => $booking->tutor_id,
            'tutor_user_id'      => $tutor->user_id ?? null,
            'reference'          => 'MA-' . str_pad((string) $booking->id, 6, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(6)),
            'gateway'            => 'safepay',
            'amount'             => $amount,
            'currency'           => $this->safepay->currency(),
            'commission_percent' => $percent,
            'commission_amount'  => $commission,
            'tutor_amount'       => $tutorAmount,
            'status'             => Payment::STATUS_INITIATED,
        ]);

        try {
            [$tracker, $checkoutUrl] = $this->safepay->beginCheckout(
                $amount,
                $payment->reference,
                route('safepay.return'),
                route('safepay.cancel', ['ref' => $payment->reference])
            );
        } catch (\Throwable $e) {
            $payment->update(['status' => Payment::STATUS_FAILED, 'failure_reason' => Str::limit($e->getMessage(), 250, '')]);
            throw new RuntimeException('Payment shuru nahi ho saki: ' . $e->getMessage());
        }

        $payment->update(['tracker' => $tracker]);

        return $checkoutUrl;
    }

    // ------------------------------------------------------------------
    //  Safepay se wapsi (browser redirect)
    // ------------------------------------------------------------------
    /** @return array{paid: bool, pending: bool, message: string} */
    public function confirmFromReturn(Payment $payment, ?string $sig, ?string $reference): array
    {
        if ($payment->isPaid()) {
            return ['paid' => true, 'pending' => false, 'message' => 'Payment already confirmed.'];
        }
        if (!$payment->tracker) {
            return ['paid' => false, 'pending' => false, 'message' => 'Payment session not found.'];
        }

        $sigOk      = $this->safepay->verifySignature($payment->tracker, $sig);
        $remote     = $this->safepay->fetchTracker($payment->tracker);
        $remotePaid = $this->safepay->trackerIsPaid($remote);

        // Safepay kabhi kabhi 1-2 second late update karta hai: thori der ruk kar dobara poochho
        for ($i = 0; $i < 2 && !$sigOk && !$remotePaid; $i++) {
            usleep(800000);
            $remote     = $this->safepay->fetchTracker($payment->tracker);
            $remotePaid = $this->safepay->trackerIsPaid($remote);
        }

        Log::info('Safepay return', [
            'payment' => $payment->id,
            'sig_ok'  => $sigOk,
            'state'   => $this->safepay->trackerState($remote),
        ]);

        if (!$sigOk && !$remotePaid) {
            // Page khud poll kar ke status update kar dega
            return ['paid' => false, 'pending' => true, 'message' => 'Payment abhi confirm nahi hui. Page khud check karta rahega.'];
        }

        if (!$this->amountMatches($this->safepay->trackerAmount($remote), $payment)) {
            Log::warning('Safepay amount mismatch', ['payment' => $payment->id, 'remote' => $this->safepay->trackerAmount($remote)]);
            $payment->update(['failure_reason' => 'Amount mismatch with gateway']);
            return ['paid' => false, 'pending' => false, 'message' => 'Payment amount match nahi hua. Admin se rabta karein.'];
        }

        $this->markPaid($payment, $reference, $remote);
        return ['paid' => true, 'pending' => false, 'message' => 'Payment successful.'];
    }

    // ------------------------------------------------------------------
    //  Reconcile: Safepay se poochh kar apna status theek karo
    //  (browser Back button / band tab / localhost par webhook na aane ka hal)
    // ------------------------------------------------------------------
    /** Wo payments jinka status Safepay se dobara check hona chahiye (pichhle 3 din) */
    private function reconcilable()
    {
        return Payment::whereNotNull('tracker')
            ->where('created_at', '>=', now()->subDays(3))
            ->where(function ($q) {
                $q->where('status', Payment::STATUS_INITIATED)
                  ->orWhere(function ($q2) {
                      // student ne cancel dabaya ya naya attempt shuru kiya, lekin shayad Safepay par paid ho chuka ho
                      $q2->where('status', Payment::STATUS_CANCELLED)
                         ->whereIn('failure_reason', [self::REASON_CANCELLED, self::REASON_SUPERSEDED]);
                  });
            });
    }

    /** Ek payment ko Safepay se check karo. true = ab paid mark ho gayi. */
    private function reconcileOne(Payment $p): bool
    {
        if ($p->isPaid() || !$p->tracker) {
            return false;
        }

        $remote = $this->safepay->fetchTracker($p->tracker);

        if ($this->safepay->trackerIsPaid($remote)
            && $this->amountMatches($this->safepay->trackerAmount($remote), $p)) {
            return $this->markPaid($p, null, $remote);
        }
        return false;
    }

    /**
     * Pending payments (ek student ki, ya sab ki) Safepay se verify karo.
     * @return int kitni payments paid mark hui
     */
    public function reconcile(?int $studentId = null, bool $force = false, int $limit = 15): int
    {
        $key = 'sp_reconcile_' . ($studentId ?: 'all');
        if (!$force && !Cache::add($key, 1, 4)) {      // 4 second throttle
            return 0;
        }

        $fixed = 0;
        try {
            $q = $this->reconcilable();
            if ($studentId) {
                $q->where('student_id', $studentId);
            }

            foreach ($q->orderByDesc('id')->limit($limit)->get() as $p) {
                // Purani unfinished payments ko har baar na chhedo (minute mein ek baar)
                $gap = $p->created_at && $p->created_at->lt(now()->subMinutes(30)) ? 60 : 3;
                if (!$force && !Cache::add('sp_chk_' . $p->id, 1, $gap)) {
                    continue;
                }
                if ($this->reconcileOne($p)) {
                    $fixed++;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Payment reconcile failed: ' . $e->getMessage());
        }

        return $fixed;
    }

    /** Page polling ke liye chhota summary: "state" badle to page reload hota hai */
    public function pollSummary(int $studentId): array
    {
        $paid = Payment::where('student_id', $studentId)->where('status', Payment::STATUS_PAID)->count();
        $awaiting = Booking::where('student_id', $studentId)
            ->where('status', Booking::STATUS_APPROVED)
            ->where('payment_status', Booking::PAY_PENDING)
            ->count();
        $cancelled = Booking::where('student_id', $studentId)
            ->where('status', Booking::STATUS_CANCELLED)
            ->count();

        return [
            'state'    => "paid:{$paid}|awaiting:{$awaiting}|cancelled:{$cancelled}",
            'paid'     => $paid,
            'awaiting' => $awaiting,
        ];
    }

    // ------------------------------------------------------------------
    //  Webhook (backup, deploy ke baad)
    // ------------------------------------------------------------------
    public function handleWebhook(array $hook): void
    {
        $type  = (string) ($hook['type'] ?? '');
        $notif = $hook['notification'] ?? [];
        $tracker = $notif['tracker'] ?? null;
        if (!$tracker) {
            return;
        }

        $payment = Payment::where('tracker', $tracker)->first();
        if (!$payment) {
            return;
        }

        if ($type === 'payment:created') {
            if (!$this->amountMatches($notif['amount'] ?? null, $payment)) {
                Log::warning('Safepay webhook amount mismatch', ['payment' => $payment->id]);
                return;
            }
            $this->markPaid($payment, $notif['reference'] ?? null, $hook);
        } elseif (str_contains($type, 'fail') && !$payment->isPaid()) {
            $payment->update(['status' => Payment::STATUS_FAILED, 'failure_reason' => 'Gateway reported failure']);
        }
    }

    /** Gateway ka amount (major ya minor units mein) hamare amount se milta hai? null ho to skip. */
    private function amountMatches($gatewayAmount, Payment $payment): bool
    {
        if ($gatewayAmount === null || $gatewayAmount === '') {
            return true;
        }
        $g = (float) $gatewayAmount;
        $a = (float) $payment->amount;
        return abs($g - $a) < 0.011 || abs($g - round($a * 100)) < 1.01;   // 1 cent tak rounding ki ijazat
    }

    // ------------------------------------------------------------------
    //  Payment kamyab
    // ------------------------------------------------------------------
    public function markPaid(Payment $payment, ?string $reference = null, ?array $payload = null): bool
    {
        $didPay = false;

        DB::transaction(function () use ($payment, $reference, $payload, &$didPay) {
            $p = Payment::lockForUpdate()->find($payment->id);
            if (!$p || $p->isPaid()) {
                return;
            }

            $p->forceFill([
                'status'            => Payment::STATUS_PAID,
                'paid_at'           => now(),
                'gateway_reference' => $reference ?: $p->gateway_reference,
                'gateway_payload'   => $payload,
                'failure_reason'    => null,
            ])->save();

            $booking = Booking::lockForUpdate()->find($p->booking_id);

            Payment::where('booking_id', $p->booking_id)
                ->where('id', '!=', $p->id)
                ->where('status', Payment::STATUS_INITIATED)
                ->update(['status' => Payment::STATUS_CANCELLED, 'failure_reason' => 'Another attempt was paid']);

            if ($booking && in_array($booking->status, [Booking::STATUS_APPROVED, Booking::STATUS_COMPLETED], true)) {
                $booking->forceFill([
                    'payment_status'     => Booking::PAY_PAID,
                    'paid_at'            => now(),
                    'commission_percent' => $p->commission_percent,
                    'commission_amount'  => $p->commission_amount,
                    'tutor_amount'       => $p->tutor_amount,
                ])->save();
            } else {
                // Paisay aa gaye magar booking cancel ho chuki (jaise expiry ke bilkul baad): admin ko dikhega
                Log::warning('Payment received for a non-active booking - admin review/refund needed', ['payment' => $p->id, 'booking' => $p->booking_id]);
            }

            $didPay = true;
            $payment->setRawAttributes($p->getAttributes(), true);
        });

        if ($didPay) {
            $this->notifyPaid($payment->fresh());
        }
        return $didPay;
    }

    /**
     * Student ne Safepay par cancel dabaya. Seedha cancel NAHI karte: pehle Safepay se poochhte hain
     * ke kahin payment ho to nahi chuki.
     *
     * @return string 'paid' | 'cancelled' | 'ignored'
     */
    public function markCancelled(Payment $payment, string $reason = self::REASON_CANCELLED): string
    {
        if ($payment->isPaid()) {
            return 'paid';
        }
        if ($payment->status !== Payment::STATUS_INITIATED) {
            return 'ignored';
        }

        if ($payment->tracker && $this->reconcileOne($payment)) {
            return 'paid';
        }

        $payment->refresh();
        if ($payment->isPaid()) {
            return 'paid';
        }

        $payment->update(['status' => Payment::STATUS_CANCELLED, 'failure_reason' => $reason]);
        return 'cancelled';
    }

    // ------------------------------------------------------------------
    //  Student khud booking cancel kare
    // ------------------------------------------------------------------
    /**
     * @return string 'ok' | 'paid' (payment ho chuki, cancel nahi hoga) | 'invalid'
     */
    public function studentCancel(Booking $booking, ?string $reason = null): string
    {
        // Pehle Safepay se check: shayad payment ho chuki ho (tab cancel nahi hona chahiye)
        $this->reconcile((int) $booking->student_id, true);
        $booking->refresh();

        if ($booking->payment_status === Booking::PAY_PAID) {
            return 'paid';
        }

        $result = 'invalid';
        DB::transaction(function () use ($booking, $reason, &$result) {
            $b = Booking::lockForUpdate()->find($booking->id);
            if (!$b || !in_array($b->status, [Booking::STATUS_REQUESTED, Booking::STATUS_APPROVED], true)) {
                return;
            }
            if ($b->payment_status === Booking::PAY_PAID) {
                $result = 'paid';
                return;
            }

            $wasApproved = $b->status === Booking::STATUS_APPROVED;

            $b->forceFill([
                'status'              => Booking::STATUS_CANCELLED,
                'cancelled_by'        => 'student',
                'cancelled_at'        => now(),
                'cancellation_reason' => $reason ?: 'Cancelled by student',
                'payment_status'      => Booking::PAY_UNPAID,
                'payment_due_at'      => null,
            ])->save();

            Payment::where('booking_id', $b->id)
                ->where('status', Payment::STATUS_INITIATED)
                ->update(['status' => Payment::STATUS_CANCELLED, 'failure_reason' => 'Booking cancelled by student']);

            if ($wasApproved) {
                $this->freeTutorIfNoOtherBookings($b);
            }
            $result = 'ok';
        });

        return $result;
    }

    // ------------------------------------------------------------------
    //  24 ghante ki auto-cancel
    // ------------------------------------------------------------------
    /** @return int kitni bookings cancel hui */
    public function expireOverdue(?int $studentId = null): int
    {
        $count = 0;

        // Expire karne se pehle Safepay se verify karo (paid wali booking kabhi expire na ho)
        $this->reconcile($studentId);

        try {
            $overdue = Booking::where('status', Booking::STATUS_APPROVED)
                ->where('payment_status', Booking::PAY_PENDING)
                ->whereNotNull('payment_due_at')
                ->where('payment_due_at', '<', now())
                ->get();

            foreach ($overdue as $booking) {
                // Aakhri mauqa: shayad student ne pay kar diya tha magar return page nahi khula
                $this->recheckInitiatedPayments($booking);
                $booking->refresh();
                if ($booking->payment_status !== Booking::PAY_PENDING) {
                    continue;
                }

                $expired = false;
                DB::transaction(function () use ($booking, &$expired) {
                    $b = Booking::lockForUpdate()->find($booking->id);
                    if (!$b || $b->status !== Booking::STATUS_APPROVED || $b->payment_status !== Booking::PAY_PENDING) {
                        return;
                    }

                    $hours = PlatformSetting::paymentWindowHours();
                    $b->forceFill([
                        'status'              => Booking::STATUS_CANCELLED,
                        'cancelled_by'        => 'admin',
                        'cancelled_at'        => now(),
                        'cancellation_reason' => "Payment not received within {$hours} hours (auto-cancelled by system)",
                        'payment_status'      => Booking::PAY_EXPIRED,
                    ])->save();

                    Payment::where('booking_id', $b->id)
                        ->where('status', Payment::STATUS_INITIATED)
                        ->update(['status' => Payment::STATUS_CANCELLED, 'failure_reason' => 'Booking expired']);

                    $this->freeTutorIfNoOtherBookings($b);
                    $expired = true;
                });

                if ($expired) {
                    $count++;
                    $this->safeMail($booking->student?->email, new PaymentNotificationMail('expired_student', $booking->fresh(['tutor.user', 'student'])));
                    $tutorEmail = optional(optional($booking->tutor)->user)->email;
                    $this->safeMail($tutorEmail, new PaymentNotificationMail('expired_tutor', $booking->fresh(['tutor.user', 'student'])));
                }
            }
        } catch (\Throwable $e) {
            Log::error('expireOverdue failed: ' . $e->getMessage());
        }

        return $count;
    }

    private function recheckInitiatedPayments(Booking $booking): void
    {
        $candidates = $this->reconcilable()
            ->where('booking_id', $booking->id)
            ->get();

        foreach ($candidates as $p) {
            if ($this->reconcileOne($p)) {
                return;
            }
        }
    }

    private function freeTutorIfNoOtherBookings(Booking $booking): void
    {
        $hasOther = Booking::where('tutor_id', $booking->tutor_id)
            ->where('status', Booking::STATUS_APPROVED)
            ->where('id', '!=', $booking->id)
            ->where('end_date', '>=', Carbon::today())
            ->exists();

        if (!$hasOther) {
            $tutor = Tutor::find($booking->tutor_id);
            if ($tutor) {
                $tutor->is_booked = 'no';
                $tutor->save();
            }
        }
    }

    // ------------------------------------------------------------------
    //  Emails
    // ------------------------------------------------------------------
    /** Tutor ne accept kiya -> student ko "24 ghante mein pay karein" */
    public function notifyPaymentRequested(Booking $booking): void
    {
        $booking->loadMissing(['tutor.user', 'student']);
        $this->safeMail($booking->student?->email, new PaymentNotificationMail('pay_request', $booking));
    }

    private function notifyPaid(Payment $payment): void
    {
        $booking = Booking::with(['tutor.user', 'student'])->find($payment->booking_id);
        if (!$booking) {
            return;
        }
        $this->safeMail($booking->student?->email, new PaymentNotificationMail('paid_student', $booking, $payment));
        $this->safeMail(optional(optional($booking->tutor)->user)->email, new PaymentNotificationMail('paid_tutor', $booking, $payment));
    }

    private function safeMail(?string $to, PaymentNotificationMail $mail): void
    {
        if (!$to) {
            return;
        }
        try {
            Mail::to($to)->send($mail);
        } catch (\Throwable $e) {
            Log::warning('Payment email failed: ' . $e->getMessage());
        }
    }
}