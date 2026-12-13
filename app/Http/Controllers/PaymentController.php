<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Userr;
use App\Services\PaymentService;
use App\Services\SafepayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Student payment flow + Safepay callbacks.
 * Auth middleware use nahi hua: login session('user_id') se controller ke andar check hota hai.
 *
 *   GET  /student/pay/{booking}               -> checkout summary page
 *   POST /student/pay/{booking}               -> Safepay hosted checkout par redirect
 *   GET|POST /safepay/return                  -> Safepay se wapsi (session ki zaroorat nahi, tracker se pehchan)
 *   GET  /safepay/cancel                      -> student ne checkout cancel kiya
 *   GET  /student/payments/sync               -> JSON: status sync + polling (Back button / band tab ka hal)
 *   POST /safepay/webhook                     -> Safepay server-to-server (backup)
 *   GET  /student/payments/receipt/{payment}  -> receipt
 */
class PaymentController extends Controller
{
    protected PaymentService $payments;
    protected SafepayService $safepay;

    public function __construct(PaymentService $payments, SafepayService $safepay)
    {
        $this->payments = $payments;
        $this->safepay  = $safepay;
    }

    private function currentStudent(): ?Userr
    {
        $id = session('user_id');
        if (!$id) {
            return null;
        }
        $user = Userr::find($id);
        return ($user && $user->role === 'student') ? $user : null;
    }

    // ------------------------------------------------------------------
    //  Checkout summary
    // ------------------------------------------------------------------
    public function show($bookingId)
    {
        $user = $this->currentStudent();
        if (!$user) {
            return redirect()->route('Auth.loginpage')->with('error', 'Please login as a student first');
        }

        // Pehle Safepay se pending payments verify hongi, phir expiry check
        $this->payments->expireOverdue((int) $user->id);

        $booking = Booking::with(['tutor.user', 'student'])->find($bookingId);
        if (!$booking || (int) $booking->student_id !== (int) $user->id) {
            return redirect()->route('Student_my-sessions')->with('error', 'Booking not found.');
        }

        if ($booking->payment_status === Booking::PAY_PAID) {
            return redirect()->route('student.payments')->with('success', 'This booking is already paid.');
        }
        if ($booking->status !== Booking::STATUS_APPROVED || $booking->payment_status !== Booking::PAY_PENDING) {
            return redirect()->route('Student_my-sessions')
                ->with('error', 'This booking can no longer be paid (it may have been cancelled because the payment window ended).');
        }

        return view('Student.checkout', [
            'user'      => $user,
            'booking'   => $booking,
            'tutor'     => $booking->tutor,
            'amount'    => (float) $booking->total_amount,
            'currency'  => $this->safepay->currency(),
            'sandbox'   => $this->safepay->isSandbox(),
            'configured' => $this->safepay->isConfigured(),
            'serverNow' => now()->timestamp,
            'cancelled' => request()->boolean('cancelled'),
        ]);
    }

    // ------------------------------------------------------------------
    //  Pay now -> Safepay
    // ------------------------------------------------------------------
    public function start(Request $request, $bookingId)
    {
        $user = $this->currentStudent();
        if (!$user) {
            return redirect()->route('Auth.loginpage')->with('error', 'Please login as a student first');
        }

        $booking = Booking::with('tutor')->find($bookingId);
        if (!$booking) {
            return redirect()->route('Student_my-sessions')->with('error', 'Booking not found.');
        }

        try {
            $url = $this->payments->startCheckout($booking, $user);
        } catch (\Throwable $e) {
            Log::warning('Pay start failed: ' . $e->getMessage());
            return redirect()->route('student.pay.show', $booking->id)->with('error', $e->getMessage());
        }

        return redirect()->away($url);
    }

    // ------------------------------------------------------------------
    //  Safepay se wapsi
    // ------------------------------------------------------------------
    public function gatewayReturn(Request $request)
    {
        $tracker   = $request->input('tracker');
        $orderRef  = $request->input('order_id');
        $sig       = $request->input('sig');
        $reference = $request->input('reference');

        $payment = null;
        if ($tracker) {
            $payment = Payment::where('tracker', $tracker)->first();
        }
        if (!$payment && $orderRef) {
            $payment = Payment::where('reference', $orderRef)->first();
        }

        if (!$payment) {
            Log::warning('Safepay return: payment not found', $request->all());
            return redirect()->route('student.payments', ['paid' => 0, 'msg' => 'notfound']);
        }

        $result = $this->payments->confirmFromReturn($payment, $sig, $reference);

        // paid=1 -> kamyab | paid=2 -> verify ho rahi hai (page khud poll karega) | paid=0 -> masla
        $flag = $result['paid'] ? 1 : (!empty($result['pending']) ? 2 : 0);

        return redirect()->route('student.payments', [
            'paid' => $flag,
            'ref'  => $payment->reference,
        ]);
    }

    public function gatewayCancel(Request $request)
    {
        $payment = Payment::where('reference', $request->query('ref'))->first();

        if (!$payment) {
            return redirect()->route('student.payments');
        }

        // Seedha cancel nahi: pehle Safepay se check, shayad payment ho chuki ho
        $outcome = $this->payments->markCancelled($payment);

        if ($outcome === 'paid') {
            return redirect()->route('student.payments', ['paid' => 1, 'ref' => $payment->reference]);
        }

        return redirect()->route('student.pay.show', ['booking' => $payment->booking_id, 'cancelled' => 1]);
    }

    // ------------------------------------------------------------------
    //  Polling endpoint (payments / my-sessions / checkout pages isay har 5 sec call karte hain)
    // ------------------------------------------------------------------
    public function sync()
    {
        $user = $this->currentStudent();
        if (!$user) {
            return response()->json(['error' => 'unauthorized'], 401);
        }

        $this->payments->expireOverdue((int) $user->id);   // pehle reconcile, phir expiry

        return response()
            ->json($this->payments->pollSummary((int) $user->id))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    // ------------------------------------------------------------------
    //  Webhook
    // ------------------------------------------------------------------
    public function webhook(Request $request)
    {
        $hook = $this->safepay->verifyWebhook($request->getContent(), $request->header('X-SFPY-SIGNATURE'));

        if (!$hook) {
            return response('Invalid signature', 400);
        }

        try {
            $this->payments->handleWebhook($hook);
        } catch (\Throwable $e) {
            Log::error('Safepay webhook handling failed: ' . $e->getMessage());
            return response('Error', 500);   // Safepay dobara bhejega
        }

        return response('OK', 200);
    }

    // ------------------------------------------------------------------
    //  Receipt
    // ------------------------------------------------------------------
    public function receipt($paymentId)
    {
        $user = $this->currentStudent();
        if (!$user) {
            return redirect()->route('Auth.loginpage')->with('error', 'Please login as a student first');
        }

        $payment = Payment::with(['booking', 'tutor.user', 'student'])->find($paymentId);
        if (!$payment || (int) $payment->student_id !== (int) $user->id || !$payment->isPaid()) {
            return redirect()->route('student.payments')->with('error', 'Receipt not available.');
        }

        return view('Student.receipt', ['payment' => $payment, 'user' => $user]);
    }
}