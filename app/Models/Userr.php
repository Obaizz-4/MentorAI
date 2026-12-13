<?php
// app/Models/Userr.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Userr extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'userrs'; // or your actual table name
    
    protected $fillable = [
        'name',
        'email',
        'password',
        'role', // admin, tutor, student
         'email_verified',       // ← add karo
    'verification_token',   // ← add karo
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];
    
    public function tutorProfiles()
    {
        return $this->hasMany(Tutor::class, 'user_id');
    }




    public function verifyEmail()
{
    $this->email_verified    = true;
    $this->verification_token = null;
    $this->save();
}

public function isEmailVerified()
{
    return $this->email_verified == true;
}
}