<?php
// app/Http/Controllers/MessagesController.php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\Userr;
use App\Models\Tutor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessagesController extends Controller
{
    /**
     * Get the current logged-in user ID from session
     */
    private function getUserId()
    {
        return session('user_id');
    }

    /**
     * Get the current user's role
     */
    private function getUserRole()
    {
        $userId = $this->getUserId();
        if (!$userId) return null;
        
        $user = Userr::find($userId);
        return $user ? $user->role : null;
    }

    /**
     * Display messages page with conversations
     */
    public function index()
    {
        $userId = $this->getUserId();
        $userRole = $this->getUserRole();
        
        if (!$userId) {
            return redirect()->route('login')->with('error', 'Please login first');
        }
        
        $user = Userr::find($userId);
        
        // Determine which view to return based on role
        if ($userRole == 'student') {
            return $this->studentMessagesView($user);
        } elseif ($userRole == 'tutor') {
            return $this->tutorMessagesView($user);
        }
        
        return redirect()->route('login')->with('error', 'Invalid user access');
    }

    /**
     * Student messages view
     */
    private function studentMessagesView($user)
    {
        $studentId = $user->id;
        
        // Get all conversations (unique users the student has chatted with) - Now returns collection
        $conversations = collect($this->getConversations($studentId));
        
        // Get all tutors for new conversation
        $availableTutors = Tutor::where('status', 'approved')
            ->where('is_booked', '!=', 'yes')
            ->orderBy('profile_name')
            ->get();
        
        return view('student.messages', [
            'user' => $user,
            'conversations' => $conversations,
            'availableTutors' => $availableTutors,
            'activeChat' => request()->get('chat_with')
        ]);
    }

    /**
     * Tutor messages view - FIXED: Convert array to collection
     */
    private function tutorMessagesView($user)
    {
        $tutorId = $user->id;
        
        // Get tutor profile
        $tutorProfile = Tutor::where('user_id', $tutorId)->first();
        
        // Get all conversations - CONVERT TO COLLECTION
        $conversationsArray = $this->getConversations($tutorId);
        $conversations = collect($conversationsArray);
        
        return view('tutor.messages', [
            'user' => $user,
            'tutorProfile' => $tutorProfile,
            'conversations' => $conversations  // Now this is a collection, not an array
        ]);
    }

    /**
     * Get all conversations for a user
     */
    private function getConversations($userId)
    {
        // Get unique conversation partners
        $conversationUsers = Message::where('from_id', $userId)
            ->orWhere('to_id', $userId)
            ->select('from_id', 'to_id')
            ->get()
            ->map(function($message) use ($userId) {
                return $message->from_id == $userId ? $message->to_id : $message->from_id;
            })
            ->unique()
            ->values();
        
        $conversations = [];
        
        foreach ($conversationUsers as $partnerId) {
            $partner = Userr::find($partnerId);
            if ($partner) {
                // Get last message
                $lastMessage = Message::where(function($q) use ($userId, $partnerId) {
                    $q->where('from_id', $userId)->where('to_id', $partnerId);
                })->orWhere(function($q) use ($userId, $partnerId) {
                    $q->where('from_id', $partnerId)->where('to_id', $userId);
                })->orderBy('created_at', 'desc')->first();
                
                // Get unread count (messages from partner to current user that are unread)
                $unreadCount = Message::where('from_id', $partnerId)
                    ->where('to_id', $userId)
                    ->where('is_read', false)
                    ->count();
                
                // Get tutor profile if partner is a tutor
                $tutorProfile = null;
                if ($partner->role == 'tutor') {
                    $tutorProfile = Tutor::where('user_id', $partnerId)->first();
                }
                
                $conversations[] = [
                    'user' => $partner,
                    'tutor_profile' => $tutorProfile,
                    'last_message' => $lastMessage,
                    'unread_count' => $unreadCount,
                    'last_message_time' => $lastMessage ? $lastMessage->created_at : null
                ];
            }
        }
        
        // Sort by last message time (most recent first)
        usort($conversations, function($a, $b) {
            $timeA = $a['last_message_time'] ?? null;
            $timeB = $b['last_message_time'] ?? null;
            
            if (!$timeA && !$timeB) return 0;
            if (!$timeA) return 1;
            if (!$timeB) return -1;
            
            return $timeB->timestamp - $timeA->timestamp;
        });
        
        return $conversations;
    }

    /**
     * Get messages for a specific conversation
     */
    public function getMessages(Request $request)
    {
        $userId = $this->getUserId();
        
        if (!$userId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $request->validate([
            'with_user' => 'required|integer|exists:userrs,id'
        ]);
        
        $withUserId = $request->with_user;
        
        // Get messages between current user and the other user
        $messages = Message::conversation($userId, $withUserId)
            ->with(['sender', 'receiver'])
            ->orderBy('created_at', 'asc')
            ->get();
        
        // Mark messages from the other user as read
        $updatedCount = Message::where('to_id', $userId)
            ->where('from_id', $withUserId)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
                'status' => 'read'
            ]);
        
        // Get user info for the chat partner
        $chatPartner = Userr::find($withUserId);
        $tutorProfile = null;
        
        if ($chatPartner && $chatPartner->role == 'tutor') {
            $tutorProfile = Tutor::where('user_id', $withUserId)->first();
        }
        
        return response()->json([
            'success' => true,
            'messages' => $messages,
            'unread_marked_count' => $updatedCount,
            'chat_partner' => [
                'id' => $chatPartner->id,
                'name' => $chatPartner->name,
                'email' => $chatPartner->email,
                'role' => $chatPartner->role,
                'tutor_profile' => $tutorProfile
            ]
        ]);
    }

    /**
     * Send a new message
     */
    public function sendMessage(Request $request)
    {
        $userId = $this->getUserId();
        
        if (!$userId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $request->validate([
            'to_user_id' => 'required|integer|exists:userrs,id',
            'message' => 'required|string|max:5000',
            'tutor_id' => 'nullable|exists:tutor,id'
        ]);
        
        $toUserId = $request->to_user_id;
        $toUser = Userr::find($toUserId);
        
        if (!$toUser) {
            return response()->json(['error' => 'Recipient not found'], 404);
        }
        
        // Create message
        $message = Message::create([
            'from_id' => $userId,
            'to_id' => $toUserId,
            'tutor_id' => $request->tutor_id,
            'message' => $request->message,
            'is_read' => false,
            'status' => 'sent'
        ]);
        
        // Load relationships
        $message->load(['sender', 'receiver']);
        
        return response()->json([
            'success' => true,
            'message' => $message,
            'notification' => 'Message sent successfully'
        ]);
    }

    /**
     * Start a new conversation with a tutor (Student only)
     */
    public function startConversation(Request $request)
    {
        $userId = $this->getUserId();
        $userRole = $this->getUserRole();
        
        if (!$userId || $userRole != 'student') {
            return response()->json(['error' => 'Only students can start conversations'], 401);
        }
        
        $request->validate([
            'tutor_user_id' => 'required|integer|exists:userrs,id',
            'tutor_profile_id' => 'required|integer|exists:tutor,id',
            'greeting_message' => 'required|string|max:1000'
        ]);
        
        $tutorUserId = $request->tutor_user_id;
        $tutorProfileId = $request->tutor_profile_id;
        $greetingMessage = $request->greeting_message;
        
        // Check if user is a tutor
        $tutor = Userr::where('id', $tutorUserId)->where('role', 'tutor')->first();
        
        if (!$tutor) {
            return response()->json(['error' => 'Invalid tutor'], 400);
        }
        
        // Create the first message
        $message = Message::create([
            'from_id' => $userId,
            'to_id' => $tutorUserId,
            'tutor_id' => $tutorProfileId,
            'message' => $greetingMessage,
            'is_read' => false,
            'status' => 'sent'
        ]);
        
        $message->load(['sender', 'receiver']);
        
        return response()->json([
            'success' => true,
            'message' => $message,
            'conversation_started' => true,
            'chat_with_user_id' => $tutorUserId,
            'notification' => 'Conversation started!'
        ]);
    }

    /**
     * Get unread message counts per conversation
     */
    public function getUnreadCounts()
    {
        $userId = $this->getUserId();
        
        if (!$userId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        // Get unread counts grouped by sender
        $unreadCounts = Message::where('to_id', $userId)
            ->where('is_read', false)
            ->select('from_id', DB::raw('count(*) as count'))
            ->groupBy('from_id')
            ->get()
            ->pluck('count', 'from_id')
            ->toArray();
        
        // Get total unread count
        $totalUnread = array_sum($unreadCounts);
        
        return response()->json([
            'success' => true,
            'unread_counts' => $unreadCounts,
            'total_unread' => $totalUnread
        ]);
    }

    /**
     * Get total unread message count for badge
     */
    public function getUnreadCount()
    {
        $userId = $this->getUserId();
        
        if (!$userId) {
            return response()->json(['unread_count' => 0]);
        }
        
        $unreadCount = Message::where('to_id', $userId)
            ->where('is_read', false)
            ->count();
        
        return response()->json([
            'unread_count' => $unreadCount
        ]);
    }

    /**
     * Mark a conversation as read
     */
    public function markConversationAsRead($userId, $withUserId)
    {
        if (!$withUserId) {
            return;
        }
        
        Message::where('to_id', $userId)
            ->where('from_id', $withUserId)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
                'status' => 'read'
            ]);
    }

    /**
     * Delete a message (soft delete - just for user view)
     */
    public function deleteMessage($messageId)
    {
        $userId = $this->getUserId();
        
        if (!$userId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $message = Message::where('id', $messageId)
            ->where(function($q) use ($userId) {
                $q->where('from_id', $userId)->orWhere('to_id', $userId);
            })
            ->first();
        
        if (!$message) {
            return response()->json(['error' => 'Message not found'], 404);
        }
        
        $message->delete();
        
        return response()->json([
            'success' => true,
            'notification' => 'Message deleted'
        ]);
    }

    /**
     * Get unread conversations list (for API/ AJAX polling)
     */
    public function getUnreadConversations()
    {
        $userId = $this->getUserId();
        
        if (!$userId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        // Get all unread messages grouped by sender
        $unreadMessages = Message::where('to_id', $userId)
            ->where('is_read', false)
            ->with('sender')
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('from_id');
        
        $unreadConversations = [];
        
        foreach ($unreadMessages as $fromId => $messages) {
            $sender = $messages->first()->sender;
            $unreadConversations[] = [
                'user_id' => $fromId,
                'user_name' => $sender ? $sender->name : 'Unknown',
                'user_role' => $sender ? $sender->role : 'unknown',
                'message_count' => $messages->count(),
                'last_message' => $messages->first()->message,
                'last_message_time' => $messages->first()->created_at
            ];
        }
        
        return response()->json([
            'success' => true,
            'unread_conversations' => $unreadConversations,
            'total_unread' => $unreadMessages->count()
        ]);
    }

    /**
     * Mark multiple messages as read
     */
    public function markMessagesAsRead(Request $request)
    {
        $userId = $this->getUserId();
        
        if (!$userId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $request->validate([
            'from_user_id' => 'required|integer|exists:userrs,id'
        ]);
        
        $fromUserId = $request->from_user_id;
        
        $updated = Message::where('to_id', $userId)
            ->where('from_id', $fromUserId)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
                'status' => 'read'
            ]);
        
        return response()->json([
            'success' => true,
            'marked_count' => $updated,
            'notification' => 'Messages marked as read'
        ]);
    }

    /**
     * Search messages
     */
    public function searchMessages(Request $request)
    {
        $userId = $this->getUserId();
        
        if (!$userId) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        $request->validate([
            'query' => 'required|string|min:2'
        ]);
        
        $query = $request->query;
        
        $messages = Message::where(function($q) use ($userId) {
                $q->where('from_id', $userId)->orWhere('to_id', $userId);
            })
            ->where('message', 'like', '%' . $query . '%')
            ->with(['sender', 'receiver'])
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();
        
        return response()->json([
            'success' => true,
            'messages' => $messages,
            'count' => $messages->count()
        ]);
    }
}