<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplaintUpdate extends Model
{
    protected $table = 'complaint_updates';

    protected $fillable = [
        'complaint_id', 'user_id', 'actor_role', 'type',
        'from_status', 'to_status', 'message', 'is_internal',
    ];

    protected $casts = [
        'is_internal' => 'boolean',
    ];

    public function complaint()
    {
        return $this->belongsTo(Complaint::class, 'complaint_id');
    }

    public function user()
    {
        return $this->belongsTo(Userr::class, 'user_id');
    }
}