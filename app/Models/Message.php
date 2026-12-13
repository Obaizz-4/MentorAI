<?php
// app/Models/Message.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;

    protected $table = 'messages';

    protected $fillable = [
        'from_id',
        'to_id',
        'tutor_id',
        'message',
        'is_read',
        'read_at',
        'status'
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    // Relationships
    public function sender()
    {
        return $this->belongsTo(Userr::class, 'from_id');
    }

    public function receiver()
    {
        return $this->belongsTo(Userr::class, 'to_id');
    }

    public function tutor()
    {
        return $this->belongsTo(Tutor::class, 'tutor_id');
    }

    // Scope for unread messages
    public function scopeUnread($query, $userId)
    {
        return $query->where('to_id', $userId)->where('is_read', false);
    }

    // Scope for conversation between two users
    public function scopeConversation($query, $user1Id, $user2Id)
    {
        return $query->where(function($q) use ($user1Id, $user2Id) {
            $q->where('from_id', $user1Id)->where('to_id', $user2Id);
        })->orWhere(function($q) use ($user1Id, $user2Id) {
            $q->where('from_id', $user2Id)->where('to_id', $user1Id);
        })->orderBy('created_at', 'asc');
    }

    // Mark as read
    public function markAsRead()
    {
        if (!$this->is_read) {
            $this->is_read = true;
            $this->read_at = now();
            $this->status = 'read';
            $this->save();
        }
    }

    // Get conversation participants
    public static function getConversations($userId)
    {
        return self::where('from_id', $userId)
            ->orWhere('to_id', $userId)
            ->with(['sender', 'receiver'])
            ->get()
            ->groupBy(function($message) use ($userId) {
                return $message->from_id == $userId ? $message->to_id : $message->from_id;
            });
    }
}