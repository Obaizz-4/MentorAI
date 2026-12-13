<?php

namespace App\Console\Commands;

use App\Services\SafepayService;
use Illuminate\Console\Command;

/**
 * Safepay connection ka quick test:  php artisan safepay:test
 * Sirf tracker banata hai (koi payment/DB record nahi) aur raw response dikhata hai.
 */
class SafepayTest extends Command
{
    protected $signature = 'safepay:test {amount=10}';
    protected $description = 'Check Safepay keys and create a test tracker';

    public function handle(SafepayService $safepay): int
    {
        $mask = fn ($v) => $v ? substr($v, 0, 6) . '...' . substr($v, -3) . ' (len ' . strlen($v) . ')' : 'MISSING';

        $this->line('Environment : ' . $safepay->environment());
        $this->line('Currency    : ' . $safepay->currency());
        $this->line('Public key  : ' . $mask(config('services.safepay.public_key')));
        $this->line('Secret key  : ' . $mask(config('services.safepay.secret_key')));
        $this->line('Webhook key : ' . $mask(config('services.safepay.webhook_secret')) . '  (local par optional)');

        if (!$safepay->isConfigured()) {
            $this->error('Public/Secret key missing. .env check karein, phir: php artisan config:clear');
            return self::FAILURE;
        }

        try {
            $r = $safepay->debugCreate((float) $this->argument('amount'));
        } catch (\Throwable $e) {
            $this->error('Request failed: ' . $e->getMessage());
            $this->line('Agar "cURL error 60" hai to .env mein SAFEPAY_VERIFY_SSL=false (sirf local).');
            return self::FAILURE;
        }

        $this->line('HTTP status : ' . $r['http']);
        $this->line('Response    : ' . json_encode($r['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $token = $r['body']['data']['token'] ?? null;
        if ($token) {
            $this->info('Tracker created: ' . $token);
            $this->line('Checkout URL  : ' . $safepay->checkoutUrl($token, 'TEST-1', url('/safepay/return'), url('/safepay/cancel')));
            return self::SUCCESS;
        }

        $this->error('Tracker nahi bana. Upar ka response mujhe bhej dein.');
        return self::FAILURE;
    }
}