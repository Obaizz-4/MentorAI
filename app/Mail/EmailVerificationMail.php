<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\Userr;

class EmailVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $verificationToken;

    public function __construct(Userr $user, string $verificationToken)
    {
        $this->user = $user;
        $this->verificationToken = $verificationToken;
    }

    public function build()
    {
        $verificationUrl = route('email.verify', $this->verificationToken);

        return $this->subject('Verify Your MentorAI Account')
                    ->view('emails.verify-email')
                    ->with([
                        'user'            => $this->user,
                        'verificationUrl' => $verificationUrl,
                    ]);
    }
}