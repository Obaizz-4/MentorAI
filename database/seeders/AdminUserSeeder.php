<?php

namespace Database\Seeders;

use App\Mail\EmailVerificationMail;
use App\Models\Userr;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $verificationToken = Str::random(60);

        $user = Userr::create([
            'name'               => 'Admin',
            'email'              => 'meerubaidbutt762@gmail.com',
            'role'               => 'admin',
            'password'           => Hash::make('haniya123'),
            'email_verified'     => false,
            'verification_token' => $verificationToken,
        ]);

        try {
            Mail::to($user->email)
                ->send(new EmailVerificationMail($user, $verificationToken));

            $this->command->info('Admin created! Verification email sent to ' . $user->email);
        } catch (\Exception $e) {
            $this->command->error('Admin created, but verification email could not be sent: ' . $e->getMessage());
        }
    }
}