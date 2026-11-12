<?php
if (!defined('ABSPATH')) {
    exit;
}

class MindSite_AI_Shortcode {

    public function __construct() {
        add_shortcode('mindsite_ai_chat', array($this, 'render_chat_widget'));
    }

    public function render_chat_widget() {
        // Generate secure nonce for AJAX requests on frontend
        $ajax_nonce = wp_create_nonce('mindsite_chat_nonce');
        $ajax_url   = admin_url('admin-ajax.php');

        ob_start();
        ?>
        <div id="mindsite-ai-widget-container" class="mindsite-widget-closed">
            <!-- Floating Toggle Button -->
            <button id="mindsite-toggle-btn" aria-label="Open AI Assistant">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="path d='21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z'"></path></svg>
                <span>AI Assistant</span>
            </button>

            <!-- Chat Box Container -->
            <div id="mindsite-chat-box">
                <div class="mindsite-chat-header">
                    <h3>MindSite AI Assistant</h3>
                    <button id="mindsite-close-btn">&times;</button>
                </div>
                
                <div id="mindsite-chat-messages">
                    <div class="mindsite-message ai-message">
                        Hello! I am your AI assistant powered by Groq. How can I help you with our products or content today?
                    </div>
                </div>

                <div class="mindsite-chat-input-area">
                    <input type="text" id="mindsite-user-input" placeholder="Type your message here..." />
                    <button id="mindsite-send-btn">Send</button>
                </div>
            </div>
        </div>

        <style>
            #mindsite-ai-widget-container {
                position: fixed;
                bottom: 20px;
                right: 20px;
                z-index: 999999;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            }
            #mindsite-toggle-btn {
                background: #2563eb;
                color: #fff;
                border: none;
                padding: 12px 20px;
                border-radius: 30px;
                cursor: pointer;
                font-size: 14px;
                font-weight: 600;
                display: flex;
                align-items: center;
                gap: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                transition: background 0.2s;
            }
            #mindsite-toggle-btn:hover { background: #1d4ed8; }
            #mindsite-chat-box {
                display: none;
                width: 350px;
                height: 480px;
                background: #fff;
                border-radius: 12px;
                box-shadow: 0 5px 25px rgba(0,0,0,0.2);
                flex-direction: column;
                overflow: hidden;
                border: 1px solid #e5e7eb;
            }
            .mindsite-widget-open #mindsite-chat-box { display: flex; }
            .mindsite-widget-open #mindsite-toggle-btn { display: none; }
            .mindsite-chat-header {
                background: #2563eb;
                color: #fff;
                padding: 15px;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            .mindsite-chat-header h3 { margin: 0; font-size: 16px; }
            #mindsite-close-btn { background: none; border: none; color: #fff; font-size: 20px; cursor: pointer; }
            #mindsite-chat-messages {
                flex: 1;
                padding: 15px;
                overflow-y: auto;
                display: flex;
                flex-direction: column;
                gap: 10px;
                background: #f9fafb;
            }
            .mindsite-message {
                max-width: 80%;
                padding: 10px 14px;
                border-radius: 8px;
                font-size: 14px;
                line-height: 1.4;
            }
            .ai-message { background: #e5e7eb; color: #1f2937; align-self: flex-start; }
            .user-message { background: #2563eb; color: #fff; align-self: flex-end; }
            .mindsite-chat-input-area {
                padding: 10px;
                background: #fff;
                border-top: 1px solid #e5e7eb;
                display: flex;
                gap: 8px;
            }
            #mindsite-user-input {
                flex: 1;
                padding: 8px 12px;
                border: 1px solid #d1d5db;
                border-radius: 6px;
                outline: none;
                font-size: 14px;
            }
            #mindsite-send-btn {
                background: #2563eb;
                color: #fff;
                border: none;
                padding: 8px 14px;
                border-radius: 6px;
                cursor: pointer;
                font-weight: 600;
            }
            #mindsite-send-btn:hover { background: #1d4ed8; }
            .ai-message { 
                background: #e5e7eb; 
                color: #1f2937; 
                align-self: flex-start;
                line-height: 1.5;
                word-break: break-word;
            }
            .ai-message p {
                margin: 0 0 8px 0;
            }
            .ai-message ul {
                margin: 0 0 0 15px;
                padding: 0;
            }
            .ai-message li {
                margin-bottom: 4px;
            }
        </style>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const container = document.getElementById('mindsite-ai-widget-container');
                const toggleBtn = document.getElementById('mindsite-toggle-btn');
                const closeBtn = document.getElementById('mindsite-close-btn');
                const sendBtn = document.getElementById('mindsite-send-btn');
                const userInput = document.getElementById('mindsite-user-input');
                const messagesContainer = document.getElementById('mindsite-chat-messages');

                const ajaxUrl = '<?php echo esc_url($ajax_url); ?>';
                const securityNonce = '<?php echo esc_js($ajax_nonce); ?>';

                // Load chat history from localStorage
                const savedHistory = localStorage.getItem('mindsite_chat_history');
                if (savedHistory) {
                    messagesContainer.innerHTML = savedHistory;
                    messagesContainer.scrollTop = messagesContainer.scrollHeight;
                }

                // Toggle chat box open/close
                toggleBtn.addEventListener('click', () => {
                    container.classList.remove('mindsite-widget-closed');
                    container.classList.add('mindsite-widget-open');
                });

                closeBtn.addEventListener('click', () => {
                    container.classList.remove('mindsite-widget-open');
                    container.classList.add('mindsite-widget-closed');
                });

                // Send message logic
                function sendMessage() {
                    const text = userInput.value.trim();
                    if (!text) return;

                    // Append user message
                    appendMessage(text, 'user-message');
                    userInput.value = '';

                    // Show typing indicator or temporary loading
                    const loadingId = 'loading-' + Date.now();
                    appendMessage('Thinking...', 'ai-message', loadingId);

                    // AJAX request to backend
                    const formData = new URLSearchParams();
                    formData.append('action', 'mindsite_chat_action');
                    formData.append('security', securityNonce);
                    formData.append('message', text);

                    fetch(ajaxUrl, {
                        method: 'POST',
                        body: formData
                    })
                    .then(res => res.json())
                    .then(response => {
                        const loadingElem = document.getElementById(loadingId);
                        if (loadingElem) loadingElem.remove();

                        if (response.success) {
                            appendMessage(response.data.reply, 'ai-message');
                        } else {
                            appendMessage('Error: ' + (response.data.message || 'Something went wrong.'), 'ai-message');
                        }
                    })
                    .catch(err => {
                        const loadingElem = document.getElementById(loadingId);
                        if (loadingElem) loadingElem.remove();
                        appendMessage('Connection error. Please try again.', 'ai-message');
                    });
                }

                sendBtn.addEventListener('click', sendMessage);
                userInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        sendMessage();
                    }
                });

             function appendMessage(text, className, id = '') {
    const msgDiv = document.createElement('div');
    msgDiv.className = 'mindsite-message ' + className;
    if (id) msgDiv.id = id;
    if (className.includes('ai-message')) {
        msgDiv.innerHTML = text; 
    } else {
        msgDiv.textContent = text; // User message ke liye safe plain text
    }

    messagesContainer.appendChild(msgDiv);
    messagesContainer.scrollTop = messagesContainer.scrollHeight;
    if (!id) {
        localStorage.setItem('mindsite_chat_history', messagesContainer.innerHTML);
    }
}
            });
        </script>
        <?php
        return ob_get_clean();
    }
}

new MindSite_AI_Shortcode();