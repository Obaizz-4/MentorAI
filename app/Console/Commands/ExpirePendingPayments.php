<?php

namespace App\Console\Commands;

use App\Services\PaymentService;
use Illuminate\Console\Command;

/**
 * Jin approved bookings ki payment 24 ghante (ya admin ki set ki hui window) mein nahi hui unhe cancel karta hai.
 * Kernel har minute chalata hai:  php artisan schedule:work  (local)  /  cron (server)
 */
class ExpirePendingPayments extends Command
{
    protected $signature = 'payments:expire';
    protected $description = 'Auto-cancel approved bookings whose payment window has expired';

    public function handle(PaymentService $payments): int
    {
        $n = $payments->expireOverdue();
        $this->info("Expired bookings: {$n}");
        return self::SUCCESS;
    }
}