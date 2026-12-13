<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Messages | MentorAI - Tutor</title>
    
    <!-- Bootstrap 5 + Icons + Fonts -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #f0f2f5 100%);
            overflow-x: hidden;
        }
        
        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar - EXACT SAME as my-booking.blade.php */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #0f172a 0%, #0c1427 100%);
            border-right: 1px solid rgba(255,255,255,0.08);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 0 40px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-track { background: #1e293b; }
        .sidebar::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 10px;
        }
        
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 1.8rem 2rem 2rem 2rem;
            width: calc(100% - 280px);
        }
        
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                transition: transform 0.3s ease;
                z-index: 1050;
            }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; width: 100%; padding: 1rem; }
            .mobile-top-bar {
                display: flex !important;
                align-items: center;
                justify-content: space-between;
                background: white;
                padding: 12px 20px;
                position: sticky;
                top: 0;
                z-index: 1020;
            }
            .overlay {
                position: fixed; top: 0; left: 0;
                width: 100%; height: 100%;
                background: rgba(0,0,0,0.5);
                backdrop-filter: blur(4px);
                z-index: 1040; display: none;
            }
            .overlay.active { display: block; }
        }
        
        .sidebar .nav-link {
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            margin: 0.3rem 1rem;
            color: #cbd5e1;
            transition: all 0.3s;
        }
        .sidebar .nav-link i { width: 28px; font-size: 1.2rem; color: #a78bfa; }
        .sidebar .nav-link.active, .sidebar .nav-link:hover {
            background: rgba(79,70,229,0.15);
            color: white;
        }
        .sidebar-brand {
            color: white !important;
            background: linear-gradient(135deg, #fff, #a78bfa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        /* Messages Container Styles - PRESERVED from original */
        .messages-container {
            background: white;
            border-radius: 28px;
            box-shadow: 0 20px 35px -12px rgba(0,0,0,0.1);
            overflow: hidden;
            height: calc(100vh - 140px);
            display: flex;
        }
        
        /* Conversations Sidebar */
        .conversations-sidebar {
            width: 320px;
            border-right: 1px solid #e2e8f0;
            background: #fafbfc;
            display: flex;
            flex-direction: column;
        }
        
        .conversations-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            background: white;
        }
        
        .conversations-list {
            flex: 1;
            overflow-y: auto;
        }
        
        .conversation-item {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
        }
        
        .conversation-item:hover {
            background: #f1f5f9;
        }
        
        .conversation-item.active {
            background: linear-gradient(135deg, #eef2ff, #e0e7ff);
            border-left: 3px solid #4f46e5;
        }
        
        .conversation-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
        }
        
        .conversation-info {
            flex: 1;
            min-width: 0;
        }
        
        .conversation-name {
            font-weight: 600;
            margin-bottom: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .conversation-last-message {
            font-size: 0.8rem;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .unread-badge {
            background: #ef4444;
            color: white;
            border-radius: 20px;
            padding: 2px 8px;
            font-size: 0.7rem;
            font-weight: 600;
            min-width: 22px;
            text-align: center;
            animation: pulse 1s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        /* Chat Area */
        .chat-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: white;
        }
        
        .chat-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            background: white;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1.5rem;
            background: #f8fafc;
        }
        
        .message {
            display: flex;
            margin-bottom: 1rem;
            animation: fadeInUp 0.3s ease-out;
        }
        
        .message.sent {
            justify-content: flex-end;
        }
        
        .message.received {
            justify-content: flex-start;
        }
        
        .message-bubble {
            max-width: 70%;
            padding: 0.75rem 1rem;
            border-radius: 20px;
            position: relative;
            word-wrap: break-word;
        }
        
        .message.sent .message-bubble {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            border-bottom-right-radius: 4px;
        }
        
        .message.received .message-bubble {
            background: white;
            color: #1e293b;
            border: 1px solid #e2e8f0;
            border-bottom-left-radius: 4px;
        }
        
        .message-time {
            font-size: 0.65rem;
            margin-top: 4px;
            opacity: 0.7;
        }
        
        .message.sent .message-time {
            text-align: right;
        }
        
        .chat-input-area {
            padding: 1rem 1.5rem;
            border-top: 1px solid #e2e8f0;
            background: white;
        }
        
        .chat-input-group {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }
        
        .chat-input {
            flex: 1;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 0.75rem 1.25rem;
            resize: none;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        
        .chat-input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79,70,229,0.1);
        }
        
        .send-btn {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border: none;
            color: white;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .send-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(79,70,229,0.3);
        }
        
        .empty-chat {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #94a3b8;
        }
        
        .empty-conversations {
            padding: 2rem;
            text-align: center;
            color: #94a3b8;
        }
        
        /* Loading */
        .loading {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(8px);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .loading.active {
            display: flex;
        }
        
        .spinner-custom {
            width: 60px;
            height: 60px;
            border: 4px solid rgba(255,255,255,0.2);
            border-top: 4px solid #4f46e5;
            border-right: 4px solid #7c3aed;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Toast Notifications */
        .toast-notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
        }
        
        .toast {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        
        /* Typing indicator */
        .typing-indicator {
            padding: 10px 15px;
            background: #f1f5f9;
            border-radius: 20px;
            display: inline-block;
            margin-bottom: 10px;
        }
        
        .typing-indicator span {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #94a3b8;
            margin: 0 2px;
            animation: typing 1.4s infinite;
        }
        
        .typing-indicator span:nth-child(2) {
            animation-delay: 0.2s;
        }
        
        .typing-indicator span:nth-child(3) {
            animation-delay: 0.4s;
        }
        
        @keyframes typing {
            0%, 60%, 100% {
                transform: translateY(0);
                opacity: 0.4;
            }
            30% {
                transform: translateY(-10px);
                opacity: 1;
            }
        }
        
        /* Scroll to bottom button */
        .scroll-to-bottom {
            position: absolute;
            bottom: 80px;
            right: 30px;
            background: #4f46e5;
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: none;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            z-index: 10;
        }
        
        .scroll-to-bottom:hover {
            transform: scale(1.1);
        }

        /* Additional preserved styles */
        .toast-notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
        }

        .rating-star {
            color: #fbbf24;
        }

        .profile-sidebar-card {
            background: rgba(255,255,255,0.05);
            border-radius: 24px;
        }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
    
    <!-- Sidebar - EXACT SAME STRUCTURE as my-booking.blade.php -->
    @include('partials.sidebar-tutor')
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="mobile-top-bar" style="display: none;">
            <button class="btn btn-light border-0 shadow-sm" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <div class="d-flex gap-2">
                <img src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=4f46e5&color=fff&size=36" class="rounded-circle" width="36" height="36">
            </div>
        </div>
        <div class="mb-4">
            <h2 class="fw-bold mb-2">💬 Messages</h2>
            <p class="text-secondary">Chat with your Students and manage conversations</p>
        </div>
        
        <!-- Messages Container - PRESERVED ORIGINAL FUNCTIONALITY -->
        <div class="messages-container">
            <!-- Conversations Sidebar -->
            <div class="conversations-sidebar">
                <div class="conversations-header">
                    <h5 class="fw-bold mb-0"><i class="bi bi-chat-dots-fill text-primary me-2"></i>Messages</h5>
                    <small class="text-muted" id="totalUnreadText">{{ $conversations->sum('unread_count') ?? 0 }} unread total</small>
                </div>
                <div class="conversations-list" id="conversationsList">
                    @forelse($conversations as $conv)
                    <div class="conversation-item" onclick="loadChat({{ $conv['user']->id }})" data-user-id="{{ $conv['user']->id }}">
                        <img src="https://ui-avatars.com/api/?name={{ urlencode($conv['user']->name) }}&background=4f46e5&color=fff&size=48&rounded=true" 
                             class="conversation-avatar">
                        <div class="conversation-info">
                            <div class="conversation-name">
                                <span>{{ $conv['user']->name }}</span>
                                @if($conv['unread_count'] > 0)
                                    <span class="unread-badge" data-unread-for="{{ $conv['user']->id }}">{{ $conv['unread_count'] }}</span>
                                @endif
                            </div>
                            <div class="conversation-last-message">
                                @if($conv['last_message'])
                                    {{ Str::limit($conv['last_message']->message, 40) }}
                                @else
                                    No messages yet
                                @endif
                            </div>
                            <div class="small text-muted mt-1">
                                Student
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="empty-conversations">
                        <i class="bi bi-chat-square-text display-4 d-block mb-3"></i>
                        <p>No conversations yet</p>
                        <p class="small text-muted">When students message you, they'll appear here</p>
                    </div>
                    @endforelse
                </div>
            </div>
            
            <!-- Chat Area -->
            <div class="chat-area" id="chatArea">
                <div class="empty-chat" id="emptyChatState">
                    <i class="bi bi-chat-dots display-1 mb-3"></i>
                    <h5>Select a conversation</h5>
                    <p class="text-muted">Choose a student to start messaging</p>
                </div>
                
                <div id="activeChat" style="display: none; height: 100%; flex-direction: column; position: relative;">
                    <div class="chat-header" id="chatHeader">
                        <!-- Dynamic chat header -->
                    </div>
                    <div class="chat-messages" id="chatMessages">
                        <!-- Dynamic messages -->
                    </div>
                    <div class="chat-input-area">
                        <div class="chat-input-group">
                            <textarea class="chat-input" id="messageInput" rows="1" placeholder="Type your message..." onkeypress="handleEnterKey(event)"></textarea>
                            <button class="send-btn" onclick="sendMessage()">
                                <i class="bi bi-send-fill"></i>
                            </button>
                        </div>
                    </div>
                    <button class="scroll-to-bottom" id="scrollToBottom" onclick="scrollToBottom()">
                        <i class="bi bi-chevron-down"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Loading Spinner -->
<div class="loading" id="loading">
    <div class="spinner-custom"></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Global variables - PRESERVED FROM ORIGINAL
let currentChatUserId = null;
let messagePollingInterval = null;
let isTyping = false;
let typingTimeout = null;

document.addEventListener('DOMContentLoaded', function() {
    // Check if there's a chat_with parameter in URL
    const urlParams = new URLSearchParams(window.location.search);
    const chatWith = urlParams.get('chat_with');
    if (chatWith) {
        loadChat(chatWith);
    }
    
    // Auto-resize textarea
    const messageInput = document.getElementById('messageInput');
    if (messageInput) {
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
    }
    
    // Start polling for unread counts
    startUnreadCountPolling();
    
    // Initialize scroll button visibility
    const chatMessages = document.getElementById('chatMessages');
    if (chatMessages) {
        chatMessages.addEventListener('scroll', function() {
            const scrollBtn = document.getElementById('scrollToBottom');
            if (scrollBtn) {
                const isNearBottom = chatMessages.scrollHeight - chatMessages.scrollTop - chatMessages.clientHeight < 100;
                scrollBtn.style.display = isNearBottom ? 'none' : 'flex';
            }
        });
    }
});

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobileOverlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
}

function loadChat(userId) {
    if (currentChatUserId === userId) return;
    
    // Stop polling previous chat
    if (messagePollingInterval) {
        clearInterval(messagePollingInterval);
        messagePollingInterval = null;
    }
    
    currentChatUserId = userId;
    
    // Update active class on conversation items
    document.querySelectorAll('.conversation-item').forEach(item => {
        item.classList.remove('active');
        if (item.dataset.userId == userId) {
            item.classList.add('active');
        }
    });
    
    showLoading();
    
    fetch(`/tutor/messages/get-messages?with_user=${userId}`, {
        method: 'GET',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayChat(data);
            startMessagePolling(userId);
            
            // Remove unread badge for this conversation
            const badge = document.querySelector(`.conversation-item[data-user-id="${userId}"] .unread-badge`);
            if (badge) {
                badge.remove();
            }
            
            // Update total unread count
            updateTotalUnreadCount();
        } else {
            showToast('Failed to load messages', 'error');
        }
        hideLoading();
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'error');
        hideLoading();
    });
}

function displayChat(data) {
    const emptyChatState = document.getElementById('emptyChatState');
    const activeChat = document.getElementById('activeChat');
    const chatHeader = document.getElementById('chatHeader');
    const chatMessages = document.getElementById('chatMessages');
    
    emptyChatState.style.display = 'none';
    activeChat.style.display = 'flex';
    
    // Update header
    const partner = data.chat_partner;
    
    chatHeader.innerHTML = `
        <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(partner.name)}&background=4f46e5&color=fff&size=40&rounded=true" 
             class="rounded-circle" width="40" height="40">
        <div class="flex-grow-1">
            <h6 class="mb-0 fw-bold">${escapeHtml(partner.name)}</h6>
            <small class="text-muted">Student</small>
        </div>
        <button class="btn btn-sm btn-outline-secondary rounded-pill" onclick="refreshChat()">
            <i class="bi bi-arrow-repeat"></i>
        </button>
    `;
    
    // Update messages
    if (data.messages.length === 0) {
        chatMessages.innerHTML = `
            <div class="empty-chat" style="height: auto; padding: 2rem;">
                <i class="bi bi-chat-text display-5 mb-3"></i>
                <p>No messages yet. Send a message to start the conversation!</p>
            </div>
        `;
    } else {
        chatMessages.innerHTML = data.messages.map(msg => {
            const isSent = msg.from_id == {{ $user->id }};
            const time = new Date(msg.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
            const date = new Date(msg.created_at).toLocaleDateString();
            
            return `
                <div class="message ${isSent ? 'sent' : 'received'}">
                    <div class="message-bubble">
                        ${escapeHtml(msg.message)}
                        <div class="message-time">
                            ${time} • ${date}
                            ${isSent ? (msg.is_read ? '<i class="bi bi-check2-all ms-1"></i>' : '<i class="bi bi-check2 ms-1"></i>') : ''}
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }
    
    // Scroll to bottom
    setTimeout(() => scrollToBottom(), 100);
}

function sendMessage() {
    const messageInput = document.getElementById('messageInput');
    const message = messageInput.value.trim();
    
    if (!message || !currentChatUserId) return;
    
    // Clear input
    messageInput.value = '';
    messageInput.style.height = 'auto';
    
    // Add message immediately (optimistic update)
    addMessageToChat({{ $user->id }}, currentChatUserId, message, true);
    
    // Send to server
    fetch('/tutor/messages/send', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            to_user_id: currentChatUserId,
            message: message
        })
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            showToast(data.error || 'Failed to send message', 'error');
            refreshChat();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Failed to send message', 'error');
        refreshChat();
    });
}

function addMessageToChat(fromId, toId, message, isSent) {
    const chatMessages = document.getElementById('chatMessages');
    const emptyDiv = chatMessages.querySelector('.empty-chat');
    if (emptyDiv) emptyDiv.remove();
    
    const time = new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
    const date = new Date().toLocaleDateString();
    
    const messageHtml = `
        <div class="message ${isSent ? 'sent' : 'received'}">
            <div class="message-bubble">
                ${escapeHtml(message)}
                <div class="message-time">
                    ${time} • ${date}
                    ${isSent ? '<i class="bi bi-check2 ms-1"></i>' : ''}
                </div>
            </div>
        </div>
    `;
    
    chatMessages.insertAdjacentHTML('beforeend', messageHtml);
    scrollToBottom();
}

function refreshChat() {
    if (currentChatUserId) {
        loadChat(currentChatUserId);
    }
}

function startMessagePolling(userId) {
    // Poll every 3 seconds for new messages
    messagePollingInterval = setInterval(() => {
        if (currentChatUserId === userId) {
            fetch(`/tutor/messages/get-messages?with_user=${userId}`, {
                method: 'GET',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && currentChatUserId === userId) {
                    updateMessagesIfNeeded(data);
                }
            })
            .catch(error => console.error('Polling error:', error));
        }
    }, 3000);
}

function updateMessagesIfNeeded(data) {
    const chatMessages = document.getElementById('chatMessages');
    const currentMessageCount = chatMessages.querySelectorAll('.message').length;
    
    if (data.messages.length !== currentMessageCount) {
        displayChat(data);
        
        // Mark messages as read in sidebar
        const badge = document.querySelector(`.conversation-item[data-user-id="${currentChatUserId}"] .unread-badge`);
        if (badge) {
            badge.remove();
        }
        
        // Update total unread count
        updateTotalUnreadCount();
    }
}

function startUnreadCountPolling() {
    // Poll every 5 seconds for unread counts
    setInterval(() => {
        updateTotalUnreadCount();
    }, 5000);
}

function updateTotalUnreadCount() {
    fetch('/tutor/messages/unread-counts', {
        method: 'GET',
        headers: {
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update badges for each conversation
            for (const [userId, count] of Object.entries(data.unread_counts)) {
                const conversationItem = document.querySelector(`.conversation-item[data-user-id="${userId}"]`);
                if (conversationItem) {
                    let badge = conversationItem.querySelector('.unread-badge');
                    if (count > 0) {
                        if (badge) {
                            badge.textContent = count;
                        } else {
                            const nameSpan = conversationItem.querySelector('.conversation-name');
                            const badgeHtml = `<span class="unread-badge" data-unread-for="${userId}">${count}</span>`;
                            nameSpan.insertAdjacentHTML('beforeend', badgeHtml);
                        }
                    } else if (badge) {
                        badge.remove();
                    }
                }
            }
            
            // Update total unread text
            const totalUnreadText = document.getElementById('totalUnreadText');
            const totalUnreadBadge = document.getElementById('totalUnreadBadge');
            
            if (totalUnreadText) {
                totalUnreadText.textContent = `${data.total_unread} unread total`;
            }
            
            if (totalUnreadBadge) {
                if (data.total_unread > 0) {
                    totalUnreadBadge.style.display = 'inline-block';
                    totalUnreadBadge.textContent = data.total_unread;
                } else {
                    totalUnreadBadge.style.display = 'none';
                }
            }
        }
    })
    .catch(error => console.error('Error fetching unread counts:', error));
}

function handleEnterKey(event) {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        sendMessage();
    }
}

function scrollToBottom() {
    const chatMessages = document.getElementById('chatMessages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
        const scrollBtn = document.getElementById('scrollToBottom');
        if (scrollBtn) {
            scrollBtn.style.display = 'none';
        }
    }
}

function showLoading() {
    document.getElementById('loading').classList.add('active');
}

function hideLoading() {
    document.getElementById('loading').classList.remove('active');
}

function showToast(message, type = 'success') {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-notification';
        document.body.appendChild(container);
    }
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0 mb-2 show`;
    toast.setAttribute('role', 'alert');
    toast.setAttribute('data-bs-autohide', 'true');
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 5000);
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>

</body>
</html>