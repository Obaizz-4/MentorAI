{{-- Student AI chatbot - copied unchanged from the student dashboard so 'Ask MentorAI' works on the complaint pages --}}
<style>
        /* Chatbot FAB */
        .chatbot-fab {
            position: fixed;
            bottom: 28px;
            right: 28px;
            width: 54px;
            height: 54px;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.4rem;
            cursor: pointer;
            z-index: 2000;
            box-shadow: 0 6px 20px rgba(79,70,229,0.45);
            border: none;
            transition: transform 0.2s;
        }
        
        .chatbot-fab:hover {
            transform: scale(1.08);
        }
        
        .chatbot-panel {
            position: fixed;
            bottom: 90px;
            right: 28px;
            width: 340px;
            height: 460px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.18);
            z-index: 1999;
            display: none;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid #e8ecf4;
        }
        
        .chatbot-panel.open {
            display: flex;
        }
        
        .chatbot-head {
            background: #0f172a;
            padding: 14px 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .chatbot-head .avatar {
            width: 36px;
            height: 36px;
            background: #4f46e5;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            color: white;
        }
        
        .chatbot-head h6 {
            color: white;
            margin: 0;
            font-size: 0.9rem;
            font-weight: 700;
        }
        
        .chatbot-head small {
            color: #94a3b8;
            font-size: 0.72rem;
        }
        
        .chatbot-messages {
            flex: 1;
            overflow-y: auto;
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            background: #f8fafc;
        }
        
        .msg-bubble {
            max-width: 82%;
            padding: 9px 13px;
            border-radius: 14px;
            font-size: 0.83rem;
            line-height: 1.5;
        }
        
        .msg-bot {
            background: white;
            color: #1e2b48;
            border: 1px solid #e8ecf4;
            align-self: flex-start;
            border-bottom-left-radius: 4px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.05);
        }
        
        .msg-user {
            background: #4f46e5;
            color: white;
            align-self: flex-end;
            border-bottom-right-radius: 4px;
        }
        
        .chatbot-input-area {
            padding: 10px 12px;
            background: white;
            border-top: 1px solid #eef2ff;
            display: flex;
            gap: 8px;
        }
        
        .chatbot-input-area input {
            flex: 1;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 8px 12px;
            font-size: 0.82rem;
            outline: none;
            font-family: 'Inter', sans-serif;
        }
        
        .chatbot-input-area input:focus {
            border-color: #4f46e5;
        }
        
        .chatbot-input-area button {
            background: #4f46e5;
            color: white;
            border: none;
            border-radius: 10px;
            padding: 8px 14px;
            font-size: 0.82rem;
            cursor: pointer;
            font-weight: 600;
        }
        
        .quick-replies {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 4px;
        }
        
        .quick-reply-btn {
            background: #eef2ff;
            color: #4f46e5;
            border: 1px solid #c7d2fe;
            border-radius: 20px;
            padding: 4px 11px;
            font-size: 0.76rem;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.15s;
        }
        
        .quick-reply-btn:hover {
            background: #4f46e5;
            color: white;
        }
</style>

<!-- Chatbot FAB -->
<button class="chatbot-fab" onclick="toggleChatbot()" id="chatFab" title="Chat with Support">
    <i class="bi bi-chat-dots-fill" id="chatFabIcon"></i>
</button>

<!-- Chatbot Panel -->
<div class="chatbot-panel" id="chatbotPanel">
    <div class="chatbot-head">
        <div class="avatar"><i class="bi bi-headset"></i></div>
        <div>
            <h6>MentorAI Support</h6>
            <small>Online · Replies instantly</small>
        </div>
        <button onclick="toggleChatbot()" style="background:none;border:none;color:#94a3b8;margin-left:auto;font-size:1.2rem;cursor:pointer;"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="chatbot-messages" id="chatMessages">
        <div class="msg-bubble msg-bot">
            👋 Hi <strong>{{ $myName ?? 'there' }}</strong>! I'm MentorAI Support.<br>How can I help you today?
        </div>
        <div>
            <div class="quick-replies" id="quickReplies">
                <span class="quick-reply-btn" onclick="sendQuick('How do I book a session?')">Book a session</span>
                <span class="quick-reply-btn" onclick="sendQuick('How do I cancel a booking?')">Cancel booking</span>
                <span class="quick-reply-btn" onclick="sendQuick('How do payments work?')">Payments</span>
                <span class="quick-reply-btn" onclick="sendQuick('How to find a tutor?')">Find tutor</span>
            </div>
        </div>
    </div>
    <div class="chatbot-input-area">
        <input type="text" id="chatInput" placeholder="Type a message…" onkeydown="if(event.key==='Enter') sendMessage()">
        <button onclick="sendMessage()">Send</button>
    </div>
</div>

<script>
// ============ Chatbot functionality (AI connected) ============
let isSending = false;

function toggleChatbot() {
    const panel = document.getElementById('chatbotPanel');
    const icon = document.getElementById('chatFabIcon');
    panel.classList.toggle('open');
    icon.className = panel.classList.contains('open') ? 'bi bi-x-lg' : 'bi bi-chat-dots-fill';
    if (panel.classList.contains('open')) {
        const msgs = document.getElementById('chatMessages');
        msgs.scrollTop = msgs.scrollHeight;
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

function formatBot(text) {
    let t = escapeHtml(text);
    t = t.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
    t = t.replace(/\*(.*?)\*/g, '<em>$1</em>');
    t = t.replace(/\n/g, '<br>');
    return t;
}

function appendMsg(html, type) {
    const msgs = document.getElementById('chatMessages');
    const div = document.createElement('div');
    div.className = 'msg-bubble msg-' + type;
    div.innerHTML = html;
    msgs.appendChild(div);
    msgs.scrollTop = msgs.scrollHeight;
}

function appendTyping() {
    const msgs = document.getElementById('chatMessages');
    const div = document.createElement('div');
    div.className = 'msg-bubble msg-bot';
    div.id = 'typingIndicator';
    div.innerHTML = '<i class="bi bi-three-dots" style="letter-spacing:2px;"></i> typing…';
    msgs.appendChild(div);
    msgs.scrollTop = msgs.scrollHeight;
}

function removeTyping() {
    const el = document.getElementById('typingIndicator');
    if (el) el.remove();
}

function removeSuggestions() {
    document.querySelectorAll('.quick-replies').forEach(el => el.parentElement && el.remove());
}

function appendSuggestions(list) {
    if (!list || !list.length) return;
    const msgs = document.getElementById('chatMessages');
    const wrap = document.createElement('div');
    wrap.className = 'quick-replies';
    list.forEach(s => {
        const chip = document.createElement('span');
        chip.className = 'quick-reply-btn';
        chip.textContent = s;
        chip.addEventListener('click', () => sendQuick(s));
        wrap.appendChild(chip);
    });
    msgs.appendChild(wrap);
    msgs.scrollTop = msgs.scrollHeight;
}

async function sendToServer(text) {
    if (isSending) return;
    isSending = true;

    removeSuggestions();
    appendMsg(escapeHtml(text), 'user');
    appendTyping();

    try {
        const res = await fetch('/chatbot/message', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
            },
            body: JSON.stringify({ message: text })
        });
        const data = await res.json();
        removeTyping();

        if (data.success) {
            appendMsg(formatBot(data.response), 'bot');
            appendSuggestions(data.suggestions || []);
        } else {
            appendMsg(escapeHtml(data.response || 'Unable to connect. Please try again.'), 'bot');
        }
    } catch (err) {
        removeTyping();
        appendMsg('Connection error. Please check your network.', 'bot');
    } finally {
        isSending = false;
    }
}

function sendMessage() {
    const input = document.getElementById('chatInput');
    const text = input.value.trim();
    if (!text) return;
    input.value = '';
    sendToServer(text);
}

function sendQuick(text) {
    sendToServer(text);
}

// Purani chat history DB se load karo
document.addEventListener('DOMContentLoaded', async function () {
    try {
        const res = await fetch('/chatbot/history', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success && data.history && data.history.length) {
            removeSuggestions();
            data.history.forEach(h => {
                if (h.sender === 'user') appendMsg(escapeHtml(h.message), 'user');
                else appendMsg(formatBot(h.message), 'bot');
            });
        }
    } catch (e) { console.error('History load error:', e); }
});
</script>