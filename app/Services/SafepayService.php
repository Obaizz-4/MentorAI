<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Safepay (Pakistan) gateway - sirf HTTP + signature ka kaam. Business logic PaymentService mein hai.
 *
 * Flow (Safepay ke official WooCommerce plugin jaisa):
 *   1. POST  {api}/order/v1/init           -> tracker token
 *   2. Student ko {checkout}/checkout/pay?env=..&beacon=<tracker>&order_id=..&redirect_url=..&cancel_url=.. par bhejte hain
 *   3. Payment ke baad Safepay student ko redirect_url par wapas bhejta hai (tracker + sig ke saath)
 *   4. Hum SERVER se tracker fetch kar ke confirm karte hain  (GET {api}/reporter/api/v1/payments/{tracker})
 *   5. Webhook (X-SFPY-SIGNATURE, HMAC-SHA512) backup confirmation hai (sirf deploy ke baad kaam karta hai)
 *
 * Keys (.env):  SAFEPAY_PUBLIC_KEY, SAFEPAY_SECRET_KEY, SAFEPAY_WEBHOOK_SECRET, SAFEPAY_ENV, SAFEPAY_CURRENCY
 */
class SafepayService
{
    public function isSandbox(): bool
    {
        return strtolower((string) config('services.safepay.env', 'sandbox')) !== 'production';
    }

    public function environment(): string
    {
        return $this->isSandbox() ? 'sandbox' : 'production';
    }

    public function currency(): string
    {
        return strtoupper((string) config('services.safepay.currency', 'USD'));
    }

    public function isConfigured(): bool
    {
        return (bool) config('services.safepay.public_key') && (bool) config('services.safepay.secret_key');
    }

    private function apiBase(): string
    {
        return $this->isSandbox() ? 'https://sandbox.api.getsafepay.com' : 'https://api.getsafepay.com';
    }

    private function checkoutBase(): string
    {
        return $this->isSandbox()
            ? 'https://sandbox.api.getsafepay.com/checkout/pay'
            : 'https://getsafepay.com/checkout/pay';
    }

    private function http(): PendingRequest
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Safepay keys .env mein nahi hain (SAFEPAY_PUBLIC_KEY / SAFEPAY_SECRET_KEY). Phir "php artisan config:clear" chalayein.');
        }

        return Http::acceptJson()
            ->asJson()
            ->timeout(25)
            ->withHeaders(['X-SFPY-MERCHANT-SECRET' => (string) config('services.safepay.secret_key')])
            // XAMPP/Windows par "cURL error 60" aaye to .env mein SAFEPAY_VERIFY_SSL=false (sirf local ke liye)
            ->withOptions(['verify' => (bool) config('services.safepay.verify_ssl', true)]);
    }

    /** Naya tracker (payment session) banata hai. Return: tracker token */
    public function createTracker(float $amount, ?string $currency = null): string
    {
        $res = $this->http()->post($this->apiBase() . '/order/v1/init', [
            'client'      => (string) config('services.safepay.public_key'),
            'amount'      => round($amount, 2),          // major units (jaise 25.50)
            'currency'    => $currency ?: $this->currency(),
            'environment' => $this->environment(),
        ]);

        $token = $res->json('data.token');

        if (!$res->successful() || !$token) {
            $msg = $res->json('status.message') ?: $res->body();
            Log::error('Safepay init failed', ['http' => $res->status(), 'body' => $res->body()]);
            throw new RuntimeException('Safepay ne tracker nahi banaya: ' . $msg);
        }

        return $token;
    }

    // ------------------------------------------------------------------
    //  Safepay v3 (Payments 2.0) flow  -  YEH WOH FLOW HAI JIS KA STATUS API SE PUCHHA JA SAKTA HAI
    //  Purana /order/v1/init tracker "reporter" API ko nahi milta (500: cannot find tracker),
    //  isi liye payment hone ke bawajood DB mein status 'paid' nahi hota tha.
    // ------------------------------------------------------------------
    public function useV3(): bool
    {
        return strtolower((string) config('services.safepay.flow', 'v3')) !== 'legacy';
    }

    /** v3 payment session (tracker). Amount LOWEST unit mein (cents/paisa). Return: tracker token */
    public function createSessionV3(float $amount, string $orderId, ?string $currency = null): string
    {
        $res = $this->http()->post($this->apiBase() . '/order/payments/v3/', [
            'merchant_api_key' => (string) config('services.safepay.public_key'),
            'intent'           => 'CYBERSOURCE',
            'mode'             => 'payment',
            'currency'         => $currency ?: $this->currency(),
            'amount'           => (int) round($amount * 100),
            'metadata'         => ['order_id' => $orderId],
        ]);

        $token = $res->json('data.tracker.token');

        if (!$res->successful() || !$token) {
            Log::error('Safepay v3 session failed', ['http' => $res->status(), 'body' => $res->body()]);
            throw new RuntimeException('Safepay v3 session nahi bana: ' . ($res->json('status.message') ?: $res->body()));
        }

        return $token;
    }

    /** Checkout page ke liye chhota-umar (1 ghanta) auth token (tbt) */
    public function createPassportToken(): string
    {
        $res = $this->http()->post($this->apiBase() . '/client/passport/v1/token', new \stdClass());

        $tbt = $res->json('data');

        if (!$res->successful() || !is_string($tbt) || $tbt === '') {
            Log::error('Safepay passport token failed', ['http' => $res->status(), 'body' => $res->body()]);
            throw new RuntimeException('Safepay auth token nahi bana: ' . ($res->json('status.message') ?: $res->body()));
        }

        return $tbt;
    }

    public function checkoutUrlV3(string $tracker, string $tbt, string $orderId, string $redirectUrl, string $cancelUrl): string
    {
        $base = $this->isSandbox()
            ? 'https://sandbox.api.getsafepay.com/embedded/'
            : 'https://getsafepay.com/embedded/';

        return $base . '?' . http_build_query([
            'environment'  => $this->environment(),
            'tracker'      => $tracker,
            'tbt'          => $tbt,
            'source'       => 'hosted',
            'order_id'     => $orderId,
            'redirect_url' => $redirectUrl,
            'cancel_url'   => $cancelUrl,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Checkout shuru karo. v3 pehle; kisi wajah se v3 fail ho (jaise account par Cybersource enabled na ho)
     * to purane flow par girta hai taake payment page kaam karta rahe.
     * Return: [tracker, checkoutUrl]
     */
    public function beginCheckout(float $amount, string $orderId, string $redirectUrl, string $cancelUrl): array
    {
        if ($this->useV3()) {
            try {
                $tracker = $this->createSessionV3($amount, $orderId);
                $tbt     = $this->createPassportToken();
                return [$tracker, $this->checkoutUrlV3($tracker, $tbt, $orderId, $redirectUrl, $cancelUrl)];
            } catch (\Throwable $e) {
                Log::warning('Safepay v3 fail hua, legacy flow par ja rahe hain: ' . $e->getMessage());
            }
        }

        $tracker = $this->createTracker($amount);
        return [$tracker, $this->checkoutUrl($tracker, $orderId, $redirectUrl, $cancelUrl)];
    }

    /** Student ko jis hosted-checkout URL par bhejna hai */
    public function checkoutUrl(string $tracker, string $orderId, string $redirectUrl, string $cancelUrl): string
    {
        return $this->checkoutBase() . '?' . http_build_query([
            'env'          => $this->environment(),
            'beacon'       => $tracker,
            'source'       => 'custom',
            'order_id'     => $orderId,
            'redirect_url' => $redirectUrl,
            'cancel_url'   => $cancelUrl,
        ]);
    }

    /** Safepay se tracker ki current halat (server-to-server). Fail ho to null. */
    public function fetchTracker(string $tracker): ?array
    {
        try {
            $res = $this->http()->get($this->apiBase() . '/reporter/api/v1/payments/' . $tracker);
            if ($res->successful() && is_array($res->json())) {
                // Debugging ke liye: LOG_LEVEL=debug ho to storage/logs/laravel.log mein state nazar aayegi
                Log::debug('Safepay tracker state', [
                    'tracker' => $tracker,
                    'state'   => $this->trackerState($res->json()),
                ]);
                return $res->json();
            }
            Log::warning('Safepay fetchTracker not ok', ['http' => $res->status(), 'body' => $res->body()]);
        } catch (\Throwable $e) {
            Log::warning('Safepay fetchTracker error: ' . $e->getMessage());
        }
        return null;
    }

    /** Tracker ki state (jaise TRACKER_STARTED / TRACKER_ENDED) - alag-alag response shapes ke liye safe */
    public function trackerState(?array $payload): ?string
    {
        if (!$payload) {
            return null;
        }
        $state = $payload['data']['tracker']['state']
            ?? ($payload['data']['state']
            ?? ($payload['tracker']['state']
            ?? ($payload['state'] ?? null)));

        return $state ? strtoupper((string) $state) : null;
    }

    /** Tracker ki state se payment kamyab hai? (TRACKER_ENDED = paid) */
    public function trackerIsPaid(?array $payload): bool
    {
        $state = $this->trackerState($payload);
        if (!$state) {
            return false;
        }
        return in_array($state, [
            'TRACKER_ENDED', 'TRACKER_COMPLETED', 'TRACKER_CAPTURED',
            'PAID', 'COMPLETED', 'CAPTURED', 'SUCCESS', 'SUCCEEDED',
        ], true);
    }

    /** Tracker ke payload se amount nikalna (jo bhi units mein ho): [value|null] */
    public function trackerAmount(?array $payload)
    {
        if (!$payload) {
            return null;
        }
        return $payload['data']['tracker']['purchase_totals']['quote_amount']['amount']
            ?? ($payload['data']['purchase_totals']['quote_amount']['amount']
            ?? ($payload['data']['tracker']['amount'] ?? ($payload['data']['amount'] ?? null)));
    }

    /** Return-URL ki signature: HMAC-SHA256(tracker, secret key) */
    public function verifySignature(string $tracker, ?string $sig): bool
    {
        $secret = (string) config('services.safepay.secret_key');
        if (!$sig || !$secret || !$tracker) {
            return false;
        }
        return hash_equals(hash_hmac('sha256', $tracker, $secret), strtolower(trim($sig)));
    }

    /**
     * Webhook ki signature (X-SFPY-SIGNATURE) = HMAC-SHA512(payload, shared secret).
     * Return: webhook ka 'data' array (valid ho to) warna null.
     */
    public function verifyWebhook(string $rawBody, ?string $signature): ?array
    {
        $secret = (string) config('services.safepay.webhook_secret');
        if (!$secret) {
            Log::warning('Safepay webhook aaya magar SAFEPAY_WEBHOOK_SECRET set nahi hai.');
            return null;
        }
        if (!$signature) {
            return null;
        }

        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            return null;
        }
        $hook = $decoded['data'] ?? $decoded;

        // Safepay ke alag-alag official examples alag payload sign karte hain, isliye teeno try karte hain:
        //  - Laravel SDK example : poori request body ka json_encode(..., JSON_UNESCAPED_SLASHES)
        //  - WooCommerce plugin  : sirf 'data' hissa
        //  - raw body bytes
        $candidates = [
            json_encode($decoded, JSON_UNESCAPED_SLASHES),
            json_encode($hook, JSON_UNESCAPED_SLASHES),
            $rawBody,
        ];

        foreach ($candidates as $payload) {
            if (hash_equals(hash_hmac('sha512', (string) $payload, $secret), strtolower(trim($signature)))) {
                return $hook;
            }
        }
        return null;
    }

    /** Debug ke liye (safepay:test command) */
    public function debugCreate(float $amount): array
    {
        $res = $this->http()->post($this->apiBase() . '/order/v1/init', [
            'client'      => (string) config('services.safepay.public_key'),
            'amount'      => round($amount, 2),
            'currency'    => $this->currency(),
            'environment' => $this->environment(),
        ]);
        return ['http' => $res->status(), 'body' => $res->json() ?? $res->body()];
    }
}