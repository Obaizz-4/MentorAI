<?php

namespace App\Services;

use App\Mail\ComplaintMail;
use App\Models\Complaint;
use App\Models\Userr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * All complaint emails are sent from here.
 * If an email fails, the complaint is still saved (the error is only written to the log).
 */
class ComplaintNotifier
{
    /** New complaint: the complainant, the accused person and all admins */
    public static function filed(Complaint $c): void
    {
        $c->loadMissing(['booking.student', 'booking.tutor.user', 'complainant', 'against']);

        self::send($c->complainant, new ComplaintMail($c, 'filed_confirmation', $c->complainant));
        self::send($c->against, new ComplaintMail($c, 'filed_against', $c->against));

        foreach (Userr::where('role', 'admin')->get() as $admin) {
            self::send($admin, new ComplaintMail($c, 'admin_new', $admin));
        }
    }

    /** Admin changed the status or sent a message: email both parties */
    public static function statusChanged(Complaint $c, ?string $note = null): void
    {
        $c->loadMissing(['booking.student', 'booking.tutor.user', 'complainant', 'against']);

        self::send($c->complainant, new ComplaintMail($c, 'status_update', $c->complainant, $note));
        self::send($c->against, new ComplaintMail($c, 'status_update', $c->against, $note));
    }

    /** A student/tutor replied: email the admins */
    public static function partyReply(Complaint $c, ?string $note = null): void
    {
        $c->loadMissing(['booking.student', 'booking.tutor.user', 'complainant', 'against']);

        foreach (Userr::where('role', 'admin')->get() as $admin) {
            self::send($admin, new ComplaintMail($c, 'party_reply', $admin, $note));
        }
    }

    private static function send(?Userr $to, ComplaintMail $mail): void
    {
        if (!$to || empty($to->email)) {
            return;
        }
        try {
            Mail::to($to->email)->send($mail);
        } catch (\Throwable $e) {
            Log::error('Complaint mail failed to ' . $to->email . ': ' . $e->getMessage());
        }
    }
}