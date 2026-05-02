<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>EduHelperAgent</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f0f4f8;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 16px;
        }

        .app-wrapper {
            display: flex;
            gap: 16px;
            width: 100%;
            max-width: 1050px;
            height: 88vh;
        }

        /* ── History Sidebar ── */
        .history-sidebar {
            width: 260px;
            min-width: 260px;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transition: width 0.3s, min-width 0.3s, opacity 0.3s;
        }

        .history-sidebar.collapsed {
            width: 0;
            min-width: 0;
            opacity: 0;
            pointer-events: none;
        }

        .sidebar-header {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: #fff;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-weight: 700;
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        .sidebar-header span { display: flex; align-items: center; gap: 6px; }

        .btn-clear-history {
            background: rgba(255,255,255,0.18);
            border: 1px solid rgba(255,255,255,0.35);
            color: #fff;
            border-radius: 6px;
            padding: 3px 10px;
            font-size: 0.73rem;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-clear-history:hover { background: rgba(255,255,255,0.3); }

        .history-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px 8px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .history-item {
            border-radius: 10px;
            padding: 8px 11px;
            font-size: 0.82rem;
            line-height: 1.45;
            word-break: break-word;
        }

        .history-item.user {
            background: #eef2ff;
            color: #3730a3;
            border-left: 3px solid #4f46e5;
        }

        .history-item.assistant {
            background: #f8fafc;
            color: #334155;
            border-left: 3px solid #94a3b8;
        }

        .history-role {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
            opacity: 0.65;
        }

        .history-empty {
            text-align: center;
            color: #94a3b8;
            font-size: 0.82rem;
            padding: 24px 12px;
        }

        /* ── Chat Panel ── */
        .chat-container {
            flex: 1;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.10);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .chat-header {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: #fff;
            padding: 16px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }

        .chat-header-left { display: flex; align-items: center; gap: 12px; }

        .btn-toggle-history {
            background: rgba(255,255,255,0.18);
            border: 1px solid rgba(255,255,255,0.35);
            color: #fff;
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 0.78rem;
            cursor: pointer;
            transition: background 0.2s;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .btn-toggle-history:hover { background: rgba(255,255,255,0.28); }

        .chat-header h1 { font-size: 1.15rem; font-weight: 700; }
        .chat-header p  { font-size: 0.76rem; opacity: 0.85; margin-top: 2px; }

        .topics-badge { display: flex; gap: 5px; flex-wrap: wrap; margin-top: 7px; }
        .badge {
            background: rgba(255,255,255,0.2);
            border-radius: 20px;
            font-size: 0.7rem;
            padding: 2px 9px;
        }

        .header-actions { display: flex; align-items: center; gap: 8px; }

        .btn-reset {
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.4);
            color: #fff;
            border-radius: 8px;
            padding: 6px 14px;
            font-size: 0.78rem;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-reset:hover { background: rgba(255,255,255,0.28); }

        .messages {
            flex: 1;
            overflow-y: auto;
            padding: 18px 16px;
            display: flex;
            flex-direction: column;
            gap: 11px;
        }

        .message { display: flex; flex-direction: column; max-width: 78%; }
        .message.user  { align-self: flex-end;   align-items: flex-end; }
        .message.bot   { align-self: flex-start; align-items: flex-start; }

        .bubble {
            padding: 10px 14px;
            border-radius: 16px;
            font-size: 0.91rem;
            line-height: 1.5;
            word-break: break-word;
        }

        .message.user .bubble {
            background: #4f46e5;
            color: #fff;
            border-bottom-right-radius: 4px;
        }

        .message.bot .bubble {
            background: #f1f5f9;
            color: #1e293b;
            border-bottom-left-radius: 4px;
        }

        .sender-label {
            font-size: 0.7rem;
            color: #94a3b8;
            margin-bottom: 3px;
            padding: 0 4px;
        }

        .typing-indicator { display: none; align-self: flex-start; }
        .typing-indicator .bubble {
            background: #f1f5f9;
            color: #94a3b8;
            font-style: italic;
            font-size: 0.84rem;
        }

        .chat-input-area {
            border-top: 1px solid #e2e8f0;
            padding: 12px 14px;
            display: flex;
            gap: 10px;
            background: #fff;
        }

        #messageInput {
            flex: 1;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 10px 13px;
            font-size: 0.91rem;
            resize: none;
            outline: none;
            font-family: inherit;
            transition: border-color 0.2s;
            max-height: 100px;
        }
        #messageInput:focus { border-color: #4f46e5; }

        #sendBtn {
            background: #4f46e5;
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-size: 0.91rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        #sendBtn:hover    { background: #4338ca; }
        #sendBtn:disabled { background: #a5b4fc; cursor: not-allowed; }

        @media (max-width: 640px) {
            .history-sidebar { display: none; }
            .app-wrapper { gap: 0; }
        }
    </style>
</head>
<body>

<div class="app-wrapper">

    {{-- ── History Sidebar ── --}}
    <div class="history-sidebar" id="historySidebar">
        <div class="sidebar-header">
            <span>🕐 Chat History</span>
            <button class="btn-clear-history" id="clearHistoryBtn">Clear</button>
        </div>
        <div class="history-list" id="historyList">
            <div class="history-empty" id="historyEmpty">No history yet.</div>
        </div>
    </div>

    {{-- ── Chat Panel ── --}}
    <div class="chat-container">
        <div class="chat-header">
            <div class="chat-header-left">
                <button class="btn-toggle-history" id="toggleHistoryBtn" title="Toggle history panel">
                    📋 History
                </button>
                <div>
                    <h1>🎓 EduHelperAgent</h1>
                    <p>Your friendly AI tutor</p>
                    <div class="topics-badge">
                        <span class="badge">🪐 Solar System</span>
                        <span class="badge">➗ Fractions</span>
                        <span class="badge">💧 Water Cycle</span>
                    </div>
                </div>
            </div>
            <div class="header-actions">
                <button class="btn-reset" id="resetBtn">New Chat</button>
            </div>
        </div>

        <div class="messages" id="messages">
            <div class="typing-indicator" id="typingIndicator">
                <div class="bubble">EduHelper is typing…</div>
            </div>
        </div>

        <div class="chat-input-area">
            <textarea id="messageInput" rows="1" placeholder="Ask about Solar System, Fractions, or Water Cycle…"></textarea>
            <button id="sendBtn">Send</button>
        </div>
    </div>

</div>

<script>
    const messagesEl    = document.getElementById('messages');
    const inputEl       = document.getElementById('messageInput');
    const sendBtn       = document.getElementById('sendBtn');
    const resetBtn      = document.getElementById('resetBtn');
    const typingEl      = document.getElementById('typingIndicator');
    const historyList   = document.getElementById('historyList');
    const historyEmpty  = document.getElementById('historyEmpty');
    const historySidebar= document.getElementById('historySidebar');
    const toggleBtn     = document.getElementById('toggleHistoryBtn');
    const clearBtn      = document.getElementById('clearHistoryBtn');
    const csrfToken     = document.querySelector('meta[name="csrf-token"]').content;

    let sidebarOpen = true;

    // ── Helpers ──────────────────────────────────────────────

    function scrollBottom() {
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function appendMessage(role, text) {
        const div = document.createElement('div');
        div.className = 'message ' + role;

        const label = document.createElement('span');
        label.className = 'sender-label';
        label.textContent = role === 'user' ? 'You' : 'EduHelper';

        const bubble = document.createElement('div');
        bubble.className = 'bubble';
        bubble.textContent = text;

        div.appendChild(label);
        div.appendChild(bubble);
        messagesEl.insertBefore(div, typingEl);
        scrollBottom();
    }

    function showTyping(show) {
        typingEl.style.display = show ? 'flex' : 'none';
        scrollBottom();
    }

    // ── History Sidebar ───────────────────────────────────────

    function addHistoryItem(role, content) {
        historyEmpty.style.display = 'none';

        const item = document.createElement('div');
        item.className = 'history-item ' + (role === 'user' ? 'user' : 'assistant');

        const roleLabel = document.createElement('div');
        roleLabel.className = 'history-role';
        roleLabel.textContent = role === 'user' ? 'You' : 'EduHelper';

        const text = document.createElement('div');
        text.textContent = content.length > 120 ? content.slice(0, 120) + '…' : content;

        item.appendChild(roleLabel);
        item.appendChild(text);
        historyList.appendChild(item);
        historyList.scrollTop = historyList.scrollHeight;
    }

    function clearHistorySidebar() {
        historyList.querySelectorAll('.history-item').forEach(el => el.remove());
        historyEmpty.style.display = 'block';
    }

    async function loadHistory() {
        try {
            const res  = await fetch('{{ route("chat.history") }}', {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();

            if (data.history && data.history.length > 0) {
                clearHistorySidebar();
                data.history.forEach(msg => addHistoryItem(msg.role, msg.content));

                // Restore messages in the chat window
                data.history.forEach(msg => {
                    appendMessage(msg.role === 'user' ? 'user' : 'bot', msg.content);
                });
            } else {
                // No history — show welcome message
                appendMessage('bot', '👋 Hello! I\'m EduHelper, your friendly tutor. I can help you learn about the Solar System, Fractions, or the Water Cycle. What would you like to explore today?');
            }
        } catch (e) {
            appendMessage('bot', '👋 Hello! I\'m EduHelper. Ask me about the Solar System, Fractions, or the Water Cycle!');
        }
    }

    toggleBtn.addEventListener('click', () => {
        sidebarOpen = !sidebarOpen;
        historySidebar.classList.toggle('collapsed', !sidebarOpen);
        toggleBtn.style.opacity = sidebarOpen ? '1' : '0.6';
    });

    clearBtn.addEventListener('click', async () => {
        await fetch('{{ route("chat.reset") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        });
        clearHistorySidebar();
        messagesEl.querySelectorAll('.message').forEach(m => m.remove());
        appendMessage('bot', '👋 Hello! I\'m EduHelper. Ask me about the Solar System, Fractions, or the Water Cycle!');
    });

    // ── Send Message ─────────────────────────────────────────

    async function sendMessage() {
        const text = inputEl.value.trim();
        if (!text) return;

        appendMessage('user', text);
        addHistoryItem('user', text);
        inputEl.value = '';
        inputEl.style.height = 'auto';
        sendBtn.disabled = true;
        showTyping(true);

        try {
            const res  = await fetch('{{ route("chat.send") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ message: text }),
            });

            const data = await res.json();
            showTyping(false);

            const reply = data.reply ?? 'Sorry, something went wrong.';
            appendMessage('bot', reply);
            addHistoryItem('assistant', reply);
        } catch (e) {
            showTyping(false);
            appendMessage('bot', '⚠️ Could not reach the server. Please try again.');
        } finally {
            sendBtn.disabled = false;
            inputEl.focus();
        }
    }

    resetBtn.addEventListener('click', async () => {
        await fetch('{{ route("chat.reset") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        });
        clearHistorySidebar();
        messagesEl.querySelectorAll('.message').forEach(m => m.remove());
        appendMessage('bot', '👋 Hello! I\'m EduHelper. Ask me about the Solar System, Fractions, or the Water Cycle!');
    });

    sendBtn.addEventListener('click', sendMessage);

    inputEl.addEventListener('keydown', e => {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMessage(); }
    });

    inputEl.addEventListener('input', () => {
        inputEl.style.height = 'auto';
        inputEl.style.height = Math.min(inputEl.scrollHeight, 100) + 'px';
    });

    // ── Init ─────────────────────────────────────────────────

    loadHistory();
</script>
</body>
</html>
