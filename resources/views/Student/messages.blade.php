{{-- resources/views/student/messages.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MentorAI | Messages — Student Dashboard</title>
    
    <!-- Bootstrap 5 + Icons + Fonts -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: #f4f7fc;
            overflow-x: hidden;
        }
        
        .dashboard-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        /* SIDEBAR - matching my-session.blade.php */
        .sidebar {
            width: 280px;
            background: #0c1427;
            border-right: 1px solid rgba(255,255,255,0.08);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 8px 30px rgba(0,0,0,0.2);
        }
        
        .sidebar::-webkit-scrollbar {
            width: 4px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: #1e2538;
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: #4f46e5;
            border-radius: 10px;
        }
        
        .sidebar .nav-link {
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border-radius: 14px;
            margin: 0.3rem 1rem;
            color: #ccd9f0;
            transition: all 0.2s;
        }
        
        .sidebar .nav-link i {
            width: 28px;
            font-size: 1.2rem;
            color: #a78bfa;
        }
        
        .sidebar .nav-link.active,
        .sidebar .nav-link:hover {
            background: rgba(79,70,229,0.2);
            color: white;
        }
        
        .sidebar .nav-link.active i,
        .sidebar .nav-link:hover i {
            color: white;
        }
        
        .sidebar-brand {
            color: white !important;
        }
        
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 1.8rem 2rem 2rem 2rem;
            width: calc(100% - 280px);
        }
        
        .mobile-top-bar {
            display: none;
            background: white;
            padding: 12px 20px;
            border-bottom: 1px solid #eef2ff;
            position: sticky;
            top: 0;
            z-index: 1020;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                transition: transform 0.2s ease;
                z-index: 1050;
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 1.2rem;
            }
            .mobile-top-bar {
                display: flex;
                align-items: center;
                justify-content: space-between;
            }
            .overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.4);
                z-index: 1040;
                display: none;
            }
            .overlay.active {
                display: block;
            }
        }
        
        /* Messages Container - preserved from original */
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
            background: #4f46e5;
            color: white;
            border-radius: 20px;
            padding: 2px 8px;
            font-size: 0.7rem;
            font-weight: 600;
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
        
        /* New Chat Modal */
        .modal-content {
            border-radius: 28px;
            border: none;
        }
        
        .modal-header {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            border: none;
        }
        
        .tutor-option {
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 0.75rem;
        }
        
        .tutor-option:hover {
            background: #f1f5f9;
            border-color: #4f46e5;
        }
        
        .tutor-option.selected {
            background: linear-gradient(135deg, #eef2ff, #e0e7ff);
            border-color: #4f46e5;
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
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <div class="overlay" id="mobileOverlay" onclick="toggleSidebar()"></div>
    
    <!-- SIDEBAR - Exactly matching my-session.blade.php -->
    @include('partials.sidebar-student')
    
    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="mobile-top-bar">
            <button class="btn btn-light border-0" onclick="toggleSidebar()"><i class="bi bi-list fs-3"></i></button>
            <div class="d-flex gap-2 align-items-center">
                <i class="bi bi-bell fs-5 text-secondary"></i>
                <img src="https://ui-avatars.com/api/?background=4f46e5&color=fff&name={{ urlencode($user->name ?? 'Student') }}"
                     class="rounded-circle" width="36" height="36">
            </div>
        </div>
        
        <div class="mb-4">
            <h2 class="fw-bold mb-2">💬 Messages</h2>
            <p class="text-secondary">Chat with your tutors and manage conversations</p>
        </div>
        
        <!-- Messages Container - Preserved Original Functionality -->
        <div class="messages-container">
            <!-- Conversations Sidebar -->
            <div class="conversations-sidebar">
                <div class="conversations-header">
                    <h5 class="fw-bold mb-2"><i class="bi bi-chat-dots-fill text-primary me-2"></i>Messages</h5>
                    <button class="btn btn-primary w-100 rounded-pill" onclick="openNewChatModal()">
                        <i class="bi bi-plus-lg me-2"></i>New Conversation
                    </button>
                </div>
                <div class="conversations-list" id="conversationsList">
                    @forelse($conversations ?? [] as $conv)
                    <div class="conversation-item" onclick="loadChat({{ $conv['user']->id }})" data-user-id="{{ $conv['user']->id }}">
                        <img src="https://ui-avatars.com/api/?name={{ urlencode($conv['user']->name) }}&background=4f46e5&color=fff&size=48&rounded=true" 
                             class="conversation-avatar">
                        <div class="conversation-info">
                            <div class="conversation-name">
                                <span>{{ $conv['user']->name }}</span>
                                @if($conv['unread_count'] > 0)
                                    <span class="unread-badge">{{ $conv['unread_count'] }}</span>
                                @endif
                            </div>
                            <div class="conversation-last-message">
                                @if($conv['last_message'] ?? false)
                                    {{ Str::limit($conv['last_message']->message, 40) }}
                                @else
                                    No messages yet
                                @endif
                            </div>
                            @if($conv['tutor_profile'] ?? false)
                                <div class="small text-muted mt-1">
                                    <i class="bi bi-mortarboard-fill me-1"></i>{{ $conv['tutor_profile']->subject_category }}
                                </div>
                            @endif
                        </div>
                    </div>
                    @empty
                    <div class="empty-conversations">
                        <i class="bi bi-chat-square-text display-4 d-block mb-3"></i>
                        <p>No conversations yet</p>
                        <button class="btn btn-outline-primary rounded-pill btn-sm" onclick="openNewChatModal()">
                            Start a chat
                        </button>
                    </div>
                    @endforelse
                </div>
            </div>
            
            <!-- Chat Area -->
            <div class="chat-area" id="chatArea">
                <div class="empty-chat" id="emptyChatState">
                    <i class="bi bi-chat-dots display-1 mb-3"></i>
                    <h5>Select a conversation</h5>
                    <p class="text-muted">Choose a tutor to start messaging</p>
                </div>
                
                <div id="activeChat" style="display: none; height: 100%; flex-direction: column;">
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
                </div>
            </div>
        </div>
        
        <footer class="mt-5 pt-3 text-center text-secondary small">
            <i class="bi bi-shield-check"></i> Secure payments · 24/7 AI support · Global tutors network
        </footer>
    </div>
</div>

<!-- New Chat Modal -->
<div class="modal fade" id="newChatModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus me-2"></i>Start New Conversation</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-3">Select a tutor to start messaging:</p>
                <div id="tutorsList">
                    @foreach($availableTutors ?? [] as $tutor)
                    <div class="tutor-option" onclick="selectTutor({{ $tutor->user_id }}, {{ $tutor->id }}, '{{ addslashes($tutor->profile_name) }}')" 
                         data-tutor-user-id="{{ $tutor->user_id }}" data-tutor-profile-id="{{ $tutor->id }}">
                        <div class="d-flex gap-3 align-items-center">
                            <img src="https://ui-avatars.com/api/?name={{ urlencode($tutor->profile_name) }}&background=4f46e5&color=fff&size=40&rounded=true" 
                                 class="rounded-circle" width="40" height="40">
                            <div class="flex-grow-1">
                                <strong>{{ $tutor->profile_name }}</strong>
                                <div class="small text-muted">{{ $tutor->subject_category }} • ${{ $tutor->hourly_rate }}/hr</div>
                            </div>
                            <i class="bi bi-check-circle-fill text-primary" style="display: none;"></i>
                        </div>
                    </div>
                    @endforeach
                </div>
                
                <div class="mt-3" id="greetingSection" style="display: none;">
                    <label class="form-label fw-semibold">Greeting Message</label>
                    <textarea class="form-control" id="greetingMessage" rows="3" placeholder="Hi! I'm interested in learning..."></textarea>
                    <small class="text-muted">This will be your first message to the tutor</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="startChatBtn" onclick="startNewChat()" disabled>Start Chat</button>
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
// Global variables (preserved from original)
let currentChatUserId = null;
let newChatModal;
let selectedTutorUserId = null;
let selectedTutorProfileId = null;
let selectedTutorName = null;
let messagePollingInterval = null;

// Sidebar toggle function (matching my-session.blade.php)
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('mobileOverlay').classList.toggle('active');
}

window.addEventListener('resize', function () {
    if (window.innerWidth > 992) {
        document.getElementById('sidebar').classList.remove('open');
        document.getElementById('mobileOverlay').classList.remove('active');
    }
});

document.addEventListener('DOMContentLoaded', function() {
    newChatModal = new bootstrap.Modal(document.getElementById('newChatModal'));
    
    // Check if there's a chat_with parameter in URL
    const urlParams = new URLSearchParams(window.location.search);
    const chatWith = urlParams.get('chat_with');
    if (chatWith) {
        loadChat(chatWith);
    }
    
    // Auto-resize textarea
    document.getElementById('messageInput')?.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 120) + 'px';
    });
});

function openNewChatModal() {
    selectedTutorUserId = null;
    selectedTutorProfileId = null;
    selectedTutorName = null;
    document.getElementById('greetingSection').style.display = 'none';
    document.getElementById('startChatBtn').disabled = true;
    document.querySelectorAll('.tutor-option .bi-check-circle-fill').forEach(icon => {
        icon.style.display = 'none';
    });
    document.querySelectorAll('.tutor-option').forEach(opt => {
        opt.classList.remove('selected');
    });
    document.getElementById('greetingMessage').value = '';
    newChatModal.show();
}

function selectTutor(userId, profileId, name) {
    // Remove selected class from all
    document.querySelectorAll('.tutor-option').forEach(opt => {
        opt.classList.remove('selected');
        opt.querySelector('.bi-check-circle-fill').style.display = 'none';
    });
    
    // Add selected class to current
    const selectedOption = document.querySelector(`.tutor-option[data-tutor-user-id="${userId}"]`);
    if (selectedOption) {
        selectedOption.classList.add('selected');
        selectedOption.querySelector('.bi-check-circle-fill').style.display = 'inline-block';
    }
    
    selectedTutorUserId = userId;
    selectedTutorProfileId = profileId;
    selectedTutorName = name;
    
    // Show greeting section and enable button
    document.getElementById('greetingSection').style.display = 'block';
    document.getElementById('startChatBtn').disabled = false;
    
    // Set default greeting message
    document.getElementById('greetingMessage').value = `Hello! I'm interested in learning with you. Looking forward to our sessions!`;
}

function startNewChat() {
    const greetingMessage = document.getElementById('greetingMessage').value.trim();
    
    if (!greetingMessage) {
        showToast('Please enter a greeting message', 'error');
        return;
    }
    
    showLoading();
    
    fetch('/student/messages/start-conversation', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            tutor_user_id: selectedTutorUserId,
            tutor_profile_id: selectedTutorProfileId,
            greeting_message: greetingMessage
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            newChatModal.hide();
            // Reload page to show new conversation
            window.location.href = `/student/messages?chat_with=${data.chat_with_user_id}`;
        } else {
            showToast(data.error || 'Failed to start conversation', 'error');
        }
        hideLoading();
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('An error occurred. Please try again.', 'error');
        hideLoading();
    });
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
    
    fetch(`/student/messages/get-messages?with_user=${userId}`, {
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
    const tutorProfile = partner.tutor_profile;
    
    chatHeader.innerHTML = `
        <img src="https://ui-avatars.com/api/?name=${encodeURIComponent(partner.name)}&background=4f46e5&color=fff&size=40&rounded=true" 
             class="rounded-circle" width="40" height="40">
        <div class="flex-grow-1">
            <h6 class="mb-0 fw-bold">${escapeHtml(partner.name)}</h6>
            ${tutorProfile ? `<small class="text-muted">${escapeHtml(tutorProfile.subject_category)} • ${escapeHtml(tutorProfile.specialization || 'Tutor')}</small>` : '<small class="text-muted">Tutor</small>'}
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
            const isSent = msg.from_id == {{ $user->id ?? 0 }};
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
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

function sendMessage() {
    const messageInput = document.getElementById('messageInput');
    const message = messageInput.value.trim();
    
    if (!message || !currentChatUserId) return;
    
    // Clear input
    messageInput.value = '';
    messageInput.style.height = 'auto';
    
    // Add message immediately (optimistic update)
    addMessageToChat({{ $user->id ?? 0 }}, currentChatUserId, message, true);
    
    // Send to server
    fetch('/student/messages/send', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            to_user_id: currentChatUserId,
            message: message,
            tutor_id: null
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
    chatMessages.scrollTop = chatMessages.scrollHeight;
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
            fetch(`/student/messages/get-messages?with_user=${userId}`, {
                method: 'GET',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && currentChatUserId === userId) {
                    // Update unread counts in sidebar
                    updateUnreadCounts();
                    // Update messages (check if new messages arrived)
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
    }
}

function updateUnreadCounts() {
    fetch('/student/messages/unread-count', {
        method: 'GET',
        headers: {
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        // Update unread badges in sidebar
        document.querySelectorAll('.conversation-item').forEach(item => {
            const userId = item.dataset.userId;
            // This would need a more sophisticated approach to get per-user unread counts
        });
    })
    .catch(error => console.error('Error fetching unread counts:', error));
}

function handleEnterKey(event) {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        sendMessage();
    }
}

function showLoading() {
    document.getElementById('loading').classList.add('active');
}

function hideLoading() {
    document.getElementById('loading').classList.remove('active');
}

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) {
        const toastContainer = document.createElement('div');
        toastContainer.id = 'toastContainer';
        toastContainer.className = 'toast-notification';
        document.body.appendChild(toastContainer);
    }
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type === 'success' ? 'success' : 'danger'} border-0 mb-2 show`;
    toast.setAttribute('role', 'alert');
    
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    document.getElementById('toastContainer').appendChild(toast);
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