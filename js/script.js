document.addEventListener('DOMContentLoaded', () => {
    const chatForm       = document.getElementById('chatForm');
    const userInput      = document.getElementById('userInput');
    const chatWindow     = document.getElementById('chatWindow');
    const typingIndicator= document.getElementById('typingIndicator');
    const micBtn         = document.getElementById('micBtn');

    // ─── DARK / LIGHT MODE ────────────────────────────────────
    const themeIcon = document.getElementById('themeIcon');
    const updateIcon = () => {
        if (!themeIcon) return;
        themeIcon.className = document.documentElement.classList.contains('dark')
            ? 'fas fa-sun text-xl text-yellow-300'
            : 'fas fa-moon text-xl';
    };
    updateIcon();

    window.toggleTheme = () => {
        const isDark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('govbot-theme', isDark ? 'dark' : 'light');
        updateIcon();
    };

    // ─── MOBILE SIDEBAR ───────────────────────────────────────
    window.toggleSidebar = () => {
        const sidebar = document.getElementById('mobileSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (!sidebar) return;
        const isOpen = !sidebar.classList.contains('-translate-x-full');
        sidebar.classList.toggle('-translate-x-full', isOpen);
        overlay.classList.toggle('hidden', isOpen);
    };

    // ─── NOTIFICATIONS ────────────────────────────────────────
    const notifBtn      = document.getElementById('notifBtn');
    const notifBadge    = document.getElementById('notifBadge');
    const notifDropdown = document.getElementById('notifDropdown');
    const notifList     = document.getElementById('notifList');

    if (notifBtn) {
        notifBtn.addEventListener('click', () => {
            notifDropdown.classList.toggle('hidden');
            if (!notifDropdown.classList.contains('hidden')) fetchNotificationsList();
        });
    }

    async function fetchUnreadCount() {
        try {
            const res = await fetch('php/notifications_engine.php?action=get_count');
            const data = await res.json();
            if (data.status === 'success' && parseInt(data.count) > 0) {
                notifBadge.textContent = data.count;
                notifBadge.classList.remove('hidden');
            } else {
                notifBadge.classList.add('hidden');
            }
        } catch (e) { console.error('Notification count error', e); }
    }

    async function fetchNotificationsList() {
        try {
            const res = await fetch('php/notifications_engine.php?action=get_notifications');
            const data = await res.json();
            notifList.innerHTML = '';
            if (data.status === 'success' && data.notifications.length > 0) {
                data.notifications.forEach(n => {
                    const icon = n.type === 'success' ? 'fa-check-circle text-green-500'
                               : n.type === 'warning' ? 'fa-exclamation-triangle text-yellow-500'
                               : n.type === 'error'   ? 'fa-times-circle text-red-500'
                               : 'fa-info-circle text-blue-500';
                    const bg = n.is_read == 0 ? 'bg-blue-50' : 'bg-white';
                    notifList.innerHTML += `
                        <div class="p-3 border-b hover:bg-gray-50 transition cursor-pointer ${bg}" onclick="markNotificationRead(${n.id})">
                            <div class="flex items-start gap-3">
                                <i class="fas ${icon} mt-1"></i>
                                <div>
                                    <h4 class="text-sm font-bold text-gray-800">${n.title}</h4>
                                    <p class="text-xs text-gray-600 mt-1">${n.message}</p>
                                    <span class="text-[10px] text-gray-400 mt-1 block">${n.time_ago}</span>
                                </div>
                            </div>
                        </div>`;
                });
            } else {
                notifList.innerHTML = '<div class="p-4 text-center text-sm text-gray-500">No notifications found.</div>';
            }
        } catch (e) { console.error('Notification list error', e); }
    }

    window.markNotificationRead = async (id = null) => {
        try {
            const formData = new FormData();
            formData.append('action', 'mark_read');
            if (id) formData.append('notification_id', id);
            await fetch('php/notifications_engine.php', { method: 'POST', body: formData });
            fetchUnreadCount();
            fetchNotificationsList();
        } catch (e) { console.error('Mark read error', e); }
    };

    // ─── INIT ─────────────────────────────────────────────────
    fetchHistory();
    fetchUnreadCount();
    setInterval(fetchUnreadCount, 30000);

    // ─── CHAT FORM SUBMIT (only ONE listener) ─────────────────
    chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const message = userInput.value.trim();
        if (!message) return;

        appendMessage('user', message);
        userInput.value = '';
        userInput.focus();

        showTyping(true);
        setTimeout(async () => {
            const data = await queryBot(message);
            showTyping(false);
            appendMessage('bot', data);
        }, 900);
    });

    // ─── QUERY BACKEND ────────────────────────────────────────
    async function queryBot(message) {
        try {
            const formData = new FormData();
            formData.append('message', message);
            const res = await fetch('php/chatbot_engine.php', { method: 'POST', body: formData });
            return await res.json();
        } catch (err) {
            console.error('Chatbot fetch error:', err);
            return { status: 'error', reply: "⚠️ Server connection error. Please try again.", type: 'text', buttons: [], chips: [] };
        }
    }

    // ─── APPEND MESSAGE ───────────────────────────────────────
    function appendMessage(type, data, timestamp = null) {
        const ts = timestamp || new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

        const wrapper = document.createElement('div');
        wrapper.className = `flex ${type === 'user' ? 'justify-end' : 'justify-start'} mb-2`;

        // Bubble classes - dark mode aware
        const bubbleClass = type === 'user'
            ? 'bg-[#dcf8c6] dark:bg-[#2f6a4f] rounded-tr-none'
            : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-tl-none';

        let replyText  = '';
        let buttons    = [];
        let chips      = [];

        if (typeof data === 'string') {
            replyText = data;
        } else {
            replyText = data.reply || '';
            buttons   = Array.isArray(data.buttons) ? data.buttons : [];
            chips     = Array.isArray(data.chips)   ? data.chips   : [];
        }

        // === BUBBLE CONTENT ===
        let html = `<div class="message-bubble ${bubbleClass} p-3 rounded-2xl shadow-sm max-w-[80%]">`;
        html += `<p class="text-sm text-gray-800 dark:text-gray-100 leading-relaxed">${replyText}</p>`;

        // ── Buttons ─────────────────────────────────────────
        if (buttons.length > 0) {
            html += `<div class="flex flex-col gap-2 mt-3 border-t border-gray-200 dark:border-gray-600 pt-2">`;
            buttons.forEach(btn => {
                if (btn.action === 'link') {
                    html += `<a href="${btn.url}" target="_blank"
                        class="flex items-center justify-center gap-2 px-3 py-2 text-xs font-bold rounded-lg
                               bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-100
                               border border-gray-300 dark:border-gray-600 hover:bg-gray-200 dark:hover:bg-gray-600 transition">
                        🌐 ${btn.label}
                    </a>`;
                } else {
                    const btnColor = btn.action === 'apply' ? 'bg-blue-600 hover:bg-blue-700 text-white'
                                   : btn.action === 'book' ? 'bg-green-600 hover:bg-green-700 text-white'
                                   : btn.action === 'track' ? 'bg-purple-600 hover:bg-purple-700 text-white'
                                   : 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-100 border hover:bg-gray-200';
                    const sName = replyText.replace(/<[^>]+>/g, '').split('\n')[0].trim().substring(0, 40);
                    html += `<button onclick="handleBotAction('${btn.action}', ${btn.service_id || 'null'}, '${sName.replace(/'/g, '')}')"
                        class="px-3 py-2 text-xs font-bold rounded-lg transition ${btnColor}">
                        ${btn.label}
                    </button>`;
                }
            });
            html += `</div>`;
        }

        // ── Suggestion Chips ─────────────────────────────────
        if (chips.length > 0) {
            html += `<div class="flex flex-wrap gap-2 mt-3 border-t border-gray-200 dark:border-gray-600 pt-2">`;
            chips.forEach(chip => {
                html += `<button onclick="sendQuickMsg('${chip.replace(/'/g, '').replace(/[🪪🧾🛂📅📢📊🏠🌾📋🚗]/gu, '').trim()}')"
                    class="px-3 py-1 text-xs font-semibold rounded-full
                           bg-blue-50 dark:bg-blue-900 text-blue-700 dark:text-blue-300
                           border border-blue-200 dark:border-blue-700
                           hover:bg-blue-100 dark:hover:bg-blue-800 transition">
                    ${chip}
                </button>`;
            });
            html += `</div>`;
        }

        html += `<span class="text-[10px] text-gray-400 dark:text-gray-500 mt-1 block text-right">${ts}</span>`;
        html += `</div>`;

        wrapper.innerHTML = html;
        chatWindow.appendChild(wrapper);
        chatWindow.scrollTop = chatWindow.scrollHeight;
    }

    // ─── BOT ACTION HANDLER ───────────────────────────────────
    window.handleBotAction = async (action, serviceId, serviceName) => {
        if (action === 'track') {
            sendQuickMsg('track status');
            return;
        }
        if (action === 'apply') {
            openApplyModal(serviceId, serviceName);
            return;
        }
        if (action === 'book') {
            appendMessage('user', `Book appointment for: ${serviceName}`);
            showTyping(true);
            try {
                const fd = new FormData();
                fd.append('action_type', 'book');
                fd.append('service_id', serviceId);
                const res  = await fetch('php/chatbot_engine.php', { method: 'POST', body: fd });
                const data = await res.json();
                setTimeout(() => {
                    showTyping(false);
                    appendMessage('bot', { reply: data.message || data.reply || '📅 Appointment booking initiated.', type: 'text', buttons: [], chips: [] });
                }, 700);
            } catch {
                showTyping(false);
                appendMessage('bot', { reply: '⚠️ Could not complete booking. Please try again.', type: 'text', buttons: [], chips: [] });
            }
            return;
        }
    };

    // ─── APPLY MODAL ──────────────────────────────────────────
    window.openApplyModal = (serviceId, serviceName) => {
        const el = document.getElementById('applyServiceId');
        const tn = document.getElementById('applyServiceName');
        if (el) el.value = serviceId || '';
        if (tn) tn.textContent = serviceName || 'Government Service Application';
        const modal = document.getElementById('applyModal');
        if (modal) { modal.classList.remove('hidden'); modal.classList.add('flex'); }
    };
    window.closeApplyModal = () => {
        const modal = document.getElementById('applyModal');
        if (modal) { modal.classList.add('hidden'); modal.classList.remove('flex'); }
        clearFileSelection(); // clear any selected file on close
    };

    // ─── CAMERA & FILE PREVIEW LOGIC ─────────────────────────────
    let mediaStream = null;

    // File Selection (Gallery)
    window.handleFileSelect = (e) => {
        const file = e.target.files[0];
        if (!file) return;
        showFilePreview(file.name, file.size, URL.createObjectURL(file), file.type);
    };

    // Update Preview UI
    const showFilePreview = (name, bytes, src, type) => {
        const pArea = document.getElementById('filePreviewArea');
        const iPrev = document.getElementById('imagePreview');
        const pIcon = document.getElementById('pdfIcon');
        
        pArea.classList.remove('hidden');
        document.getElementById('fileName').textContent = name;
        document.getElementById('fileSize').textContent = (bytes / 1024 / 1024).toFixed(2) + ' MB';

        if (type === 'application/pdf' || name.toLowerCase().endsWith('.pdf')) {
            iPrev.classList.add('hidden');
            pIcon.classList.remove('hidden');
            pIcon.classList.add('flex');
        } else {
            pIcon.classList.add('hidden');
            pIcon.classList.remove('flex');
            iPrev.classList.remove('hidden');
            iPrev.src = src;
        }
    };

    window.clearFileSelection = () => {
        document.getElementById('applyFile').value = '';
        document.getElementById('filePreviewArea').classList.add('hidden');
    };

    // Camera Logic
    window.openCamera = async () => {
        const cModal = document.getElementById('cameraModal');
        const vStream = document.getElementById('cameraStream');
        cModal.classList.remove('hidden');
        cModal.classList.add('flex');
        
        // Reset controls
        document.getElementById('captureControls').classList.remove('hidden');
        document.getElementById('reviewControls').classList.add('hidden');
        document.getElementById('cameraCanvas').classList.add('hidden');
        vStream.classList.remove('hidden');

        try {
            mediaStream = await navigator.mediaDevices.getUserMedia({ 
                video: { facingMode: "environment" } // Prefer back camera on mobile
            });
            vStream.srcObject = mediaStream;
        } catch (err) {
            alert('Camera access denied or unavailable.');
            closeCamera();
        }
    };

    window.closeCamera = () => {
        if (mediaStream) {
            mediaStream.getTracks().forEach(track => track.stop());
            mediaStream = null;
        }
        document.getElementById('cameraModal').classList.add('hidden');
        document.getElementById('cameraModal').classList.remove('flex');
    };

    let capturedDataUrl = null;

    window.takePhoto = () => {
        const video = document.getElementById('cameraStream');
        const canvas = document.getElementById('cameraCanvas');
        const context = canvas.getContext('2d');

        // Set canvas to video dimensions
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        
        capturedDataUrl = canvas.toDataURL('image/jpeg');

        // Show canvas, hide video
        video.classList.add('hidden');
        canvas.classList.remove('hidden');
        
        // Swap controls
        document.getElementById('captureControls').classList.add('hidden');
        document.getElementById('reviewControls').classList.remove('hidden');
        document.getElementById('reviewControls').classList.add('flex');
    };

    window.retakePhoto = () => {
        document.getElementById('cameraStream').classList.remove('hidden');
        document.getElementById('cameraCanvas').classList.add('hidden');
        document.getElementById('captureControls').classList.remove('hidden');
        
        document.getElementById('reviewControls').classList.add('hidden');
        document.getElementById('reviewControls').classList.remove('flex');
    };

    window.confirmPhoto = () => {
        // Convert base64 to File object to stick it into the HTML5 input flow
        const arr = capturedDataUrl.split(',');
        const mime = arr[0].match(/:(.*?);/)[1];
        const bstr = atob(arr[1]);
        let n = bstr.length;
        const u8arr = new Uint8Array(n);
        while(n--) { u8arr[n] = bstr.charCodeAt(n); }
        const file = new File([u8arr], "camera_capture.jpg", {type: mime});

        // Use DataTransfer to programmatically set the file input
        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(file);
        document.getElementById('applyFile').files = dataTransfer.files;

        // Show preview
        showFilePreview(file.name, file.size, capturedDataUrl, file.type);
        closeCamera();
    };


    const applyForm = document.getElementById('applyForm');
    if (applyForm) {
        applyForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const serviceId   = document.getElementById('applyServiceId').value;
            const serviceName = document.getElementById('applyServiceName').textContent;
            closeApplyModal();
            appendMessage('user', `Submitting application for: ${serviceName}`);
            showTyping(true);
            try {
                const fd = new FormData();
                fd.append('action_type', 'apply');
                fd.append('service_id', serviceId);
                fd.append('applicant_name', document.getElementById('applyName').value);
                fd.append('aadhaar',        document.getElementById('applyAadhaar').value);
                fd.append('dob',            document.getElementById('applyDob').value);
                fd.append('mobile',         document.getElementById('applyMobile').value);
                fd.append('address',        document.getElementById('applyAddress').value);
                
                const fileInput = document.getElementById('applyFile');
                if (fileInput && fileInput.files.length > 0) {
                    fd.append('document', fileInput.files[0]);
                }

                const res  = await fetch('php/chatbot_engine.php', { method: 'POST', body: fd });
                const data = await res.json();
                setTimeout(() => {
                    showTyping(false);
                    appendMessage('bot', { reply: data.message || '✅ Application submitted!', type: 'text', buttons: [], chips: [] });
                    applyForm.reset();
                    clearFileSelection();
                }, 800);
            } catch {
                showTyping(false);
                appendMessage('bot', { reply: '⚠️ Submission failed. Please try again.', type: 'text', buttons: [], chips: [] });
            }
        });
    }

    // ─── CHAT HISTORY ─────────────────────────────────────────
    async function fetchHistory() {
        try {
            const res  = await fetch('php/chatbot_engine.php?action=fetch_history');
            const data = await res.json();
            if (data.status === 'success' && data.history.length > 0) {
                data.history.forEach(chat => {
                    appendMessage('user', chat.message, chat.time);
                    let botButtons = [];
                    let botChips   = [];
                    try { botButtons = JSON.parse(chat.buttons || '[]'); } catch {}
                    appendMessage('bot', {
                        reply:   chat.bot_reply || '',
                        type:    chat.reply_type || 'text',
                        buttons: botButtons,
                        chips:   botChips
                    }, chat.time);
                });
            }
        } catch (err) { console.error('History fetch error:', err); }
    }

    // ─── TYPING INDICATOR ─────────────────────────────────────
    function showTyping(show) {
        if (typingIndicator) typingIndicator.classList.toggle('hidden', !show);
        chatWindow.scrollTop = chatWindow.scrollHeight;
    }

    // ─── QUICK MESSAGE ────────────────────────────────────────
    window.sendQuickMsg = (msg) => {
        if (!msg || !msg.trim()) return;
        userInput.value = msg.trim();
        chatForm.dispatchEvent(new Event('submit'));
    };

    // ─── VOICE INPUT ──────────────────────────────────────────
    window.voiceInput = () => {
        if (!('webkitSpeechRecognition' in window)) {
            alert('Speech recognition not supported in this browser. Try Chrome.');
            return;
        }
        const recognition = new webkitSpeechRecognition();
        recognition.lang = 'en-IN';
        recognition.interimResults = false;
        if (micBtn) micBtn.classList.add('text-red-500', 'animate-pulse');
        recognition.onresult = (e) => {
            userInput.value = e.results[0][0].transcript;
            chatForm.dispatchEvent(new Event('submit'));
        };
        recognition.onend = () => {
            if (micBtn) micBtn.classList.remove('text-red-500', 'animate-pulse');
        };
        recognition.onerror = () => {
            if (micBtn) micBtn.classList.remove('text-red-500', 'animate-pulse');
        };
        recognition.start();
    };
});
