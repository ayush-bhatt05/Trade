(function() {
    var cfg = window.TradeChat || {};
    var socket = null;
    var reconnectTimer = null;
    var pollTimer = null;
    var reconnectAttempts = 0;
    var typingTimer = null;
    var pollInFlight = false;
    var currentConversationId = Number(cfg.conversationId || 0);
    var searchTerm = '';
    var lastSeenPostAt = 0;
    var messageList = document.querySelector('[data-message-list]');
    var messageZone = document.querySelector('[data-message-zone]');
    var form = document.querySelector('[data-chat-form]');
    var input = document.querySelector('[data-chat-input]');
    var fileInput = document.querySelector('[data-chat-file]');
    var attachTrigger = document.querySelector('[data-attach-trigger]');
    var attachmentDraft = document.querySelector('[data-attachment-draft]');
    var attachmentName = document.querySelector('[data-attachment-name]');
    var attachmentClear = document.querySelector('[data-attachment-clear]');
    var typingIndicator = document.querySelector('[data-typing-indicator]');
    var presenceLabel = document.querySelector('[data-presence-label]');
    var sendButton = document.querySelector('.chat-send-btn');
    var lastMessageId = readLastMessageId();

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function(char) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char];
        });
    }

    function buildUrl(url, params) {
        var target = new URL(url, window.location.href);
        Object.keys(params || {}).forEach(function(key) {
            var value = params[key];
            if (value !== null && value !== undefined && value !== '') {
                target.searchParams.set(key, value);
            }
        });
        return target.toString();
    }

    function normalizeMessage(message) {
        var normalized = Object.assign({}, message || {});
        normalized.sender_id = Number(normalized.sender_id || normalized.senderId || 0);
        normalized.receiver_id = Number(normalized.receiver_id || normalized.receiverId || 0);
        normalized.conversation_id = Number(normalized.conversation_id || normalized.conversationId || currentConversationId || 0);
        normalized.id = Number(normalized.id || normalized.message_id || normalized.messageId || 0);
        normalized.message = normalized.message || normalized.body || '';
        normalized.attachment = normalized.attachment || null;
        normalized.is_mine = normalized.sender_id === Number(cfg.userId || 0);
        return normalized;
    }

    function readLastMessageId() {
        if (!messageList) return 0;
        var nodes = messageList.querySelectorAll('[data-message-id]');
        var max = 0;
        nodes.forEach(function(node) {
            var id = Number(node.dataset.messageId || 0);
            if (id > max) max = id;
        });
        return max;
    }

    function isNearBottom() {
        if (!messageZone) return true;
        return messageZone.scrollHeight - messageZone.scrollTop - messageZone.clientHeight < 120;
    }

    function get(url) {
        return fetch(url, {
            headers: {'Accept': 'application/json'},
            credentials: 'same-origin'
        }).then(function(response) {
            return response.json().then(function(payload) {
                if (!response.ok) throw payload;
                return payload;
            });
        });
    }

    function post(url, data) {
        var body = new URLSearchParams(data || {});
        body.set('_csrf', cfg.csrf || '');

        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                'X-CSRF-TOKEN': cfg.csrf || '',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            body: body.toString()
        }).then(function(response) {
            return response.json().then(function(payload) {
                if (!response.ok) throw payload;
                return payload;
            });
        });
    }

    function postFormData(url, data) {
        data.set('_csrf', cfg.csrf || '');

        return fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': cfg.csrf || '',
                'Accept': 'application/json'
            },
            credentials: 'same-origin',
            body: data
        }).then(function(response) {
            return response.json().then(function(payload) {
                if (!response.ok) throw payload;
                return payload;
            });
        });
    }

    function connect() {
        if (!cfg.wsUrl || !cfg.wsToken || !('WebSocket' in window)) return;

        var separator = cfg.wsUrl.indexOf('?') === -1 ? '?' : '&';
        socket = new WebSocket(cfg.wsUrl + separator + 'token=' + encodeURIComponent(cfg.wsToken));

        socket.addEventListener('open', function() {
            reconnectAttempts = 0;
            sendSocket({ type: 'join', conversation_id: currentConversationId });
            markSeen(true);
        });

        socket.addEventListener('message', function(event) {
            var payload = {};
            try { payload = JSON.parse(event.data); } catch (e) { return; }
            handleSocketEvent(payload);
        });

        socket.addEventListener('close', scheduleReconnect);
        socket.addEventListener('error', function() {
            if (socket) socket.close();
        });
    }

    function scheduleReconnect() {
        window.clearTimeout(reconnectTimer);
        reconnectAttempts += 1;
        var delay = Math.min(12000, 700 * reconnectAttempts);

        // Fetch a fresh WS token before reconnecting so expired tokens don't
        // permanently break real-time updates.
        if (cfg.endpoints && cfg.endpoints.wsTokenRefresh) {
            reconnectTimer = window.setTimeout(function() {
                fetch(cfg.endpoints.wsTokenRefresh, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                })
                    .then(function(r) { return r.ok ? r.json() : Promise.reject(); })
                    .then(function(data) {
                        if (data.ws_token) cfg.wsToken = data.ws_token;
                        if (data.ws_url)   cfg.wsUrl   = data.ws_url;
                    })
                    .catch(function() {})
                    .finally(connect);
            }, delay);
        } else {
            reconnectTimer = window.setTimeout(connect, delay);
        }
    }

    function sendSocket(payload) {
        if (!socket || socket.readyState !== WebSocket.OPEN) return false;
        socket.send(JSON.stringify(payload));
        return true;
    }

    function handleSocketEvent(payload) {
        if (payload.type === 'message') {
            var socketMessage = normalizeMessage(payload.message);
            updateThreadPreview(socketMessage.conversation_id, previewText(socketMessage));

            if (socketMessage.conversation_id !== currentConversationId) {
                queuePoll(350);
                return;
            }

            if (socketMessage.is_mine) removePendingMine();
            appendMessage(socketMessage, false, socketMessage.is_mine);
            if (!socketMessage.is_mine) markSeen();
            return;
        }

        if (payload.type === 'typing' && Number(payload.conversation_id) === currentConversationId && Number(payload.user_id) !== Number(cfg.userId)) {
            showTyping();
            return;
        }

        if (payload.type === 'seen' && Number(payload.conversation_id) === currentConversationId) {
            applyStatusUpdates([{seen: true, delivered: true}]);
            return;
        }

        if (payload.type === 'presence' && presenceLabel && Number(payload.user_id) !== Number(cfg.userId)) {
            presenceLabel.textContent = payload.online ? 'Online now' : 'Last seen just now';
        }
    }

    function attachmentHtml(attachment) {
        if (!attachment) return '';

        var name = escapeHtml(attachment.name || 'Attachment');
        var url = escapeHtml(attachment.url || '#');

        if (attachment.is_image) {
            return '<a class="message-attachment image" href="' + url + '" target="_blank" rel="noopener">' +
                '<img src="' + url + '" alt="' + name + '"></a>';
        }

        return '<a class="message-attachment file" href="' + url + '" download>' +
            '<i class="fa fa-file-o"></i><span><strong>' + name + '</strong><small>' +
            escapeHtml(attachment.size_label || 'Download') + '</small></span></a>';
    }

    function messageHtml(message, pending) {
        var text = message.message ? '<div class="message-content">' + escapeHtml(message.message) + '</div>' : '';
        var status = pending ? 'Sending' : (message.seen ? 'Seen' : (message.delivered ? 'Delivered' : 'Sent'));

        return text + attachmentHtml(message.attachment) +
            '<footer><time>' + escapeHtml(message.time_label || new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'})) + '</time>' +
            (message.is_mine ? '<span class="message-status" data-message-status>' + status + '</span>' : '') +
            '</footer>';
    }

    function appendMessage(message, pending, forceScroll) {
        if (!messageList) return;
        message = normalizeMessage(message);

        if (!pending && message.id && messageList.querySelector('[data-message-id="' + message.id + '"]')) {
            return;
        }

        var shouldScroll = forceScroll !== undefined ? !!forceScroll : (message.is_mine || isNearBottom());
        var mine = message.is_mine;
        var node = document.createElement('article');
        node.className = 'message-bubble ' + (mine ? 'mine' : 'theirs') + (pending ? ' pending' : '');
        node.dataset.messageId = pending ? 'pending-' + Date.now() : String(message.id);
        node.innerHTML = messageHtml(message, pending);

        messageList.appendChild(node);
        if (!pending && message.id > lastMessageId) lastMessageId = message.id;
        if (shouldScroll) scrollToBottom();
    }

    function renderMessage(message) {
        message = normalizeMessage(message);
        var node = document.createElement('article');
        node.className = 'message-bubble ' + (message.is_mine ? 'mine' : 'theirs');
        node.dataset.messageId = String(message.id);
        node.innerHTML = messageHtml(message, false);
        return node;
    }

    function removePendingMine() {
        var pending = messageList ? messageList.querySelector('.message-bubble.mine.pending') : null;
        if (pending) pending.remove();
    }

    function failPendingMine(message) {
        var pending = messageList ? messageList.querySelector('.message-bubble.mine.pending') : null;
        var status = pending ? pending.querySelector('[data-message-status]') : null;
        if (pending) pending.classList.remove('pending');
        if (status) status.textContent = message || 'Failed';
    }

    function scrollToBottom() {
        if (!messageZone) return;
        requestAnimationFrame(function() {
            messageZone.scrollTop = messageZone.scrollHeight;
        });
    }

    function showTyping() {
        if (!typingIndicator) return;
        var shouldScroll = isNearBottom();
        typingIndicator.hidden = false;
        window.clearTimeout(typingTimer);
        typingTimer = window.setTimeout(function() {
            typingIndicator.hidden = true;
        }, 1600);
        if (shouldScroll) scrollToBottom();
    }

    function markSeen(force) {
        if (!currentConversationId) return;

        var now = Date.now();
        if (!force && now - lastSeenPostAt < 1200) return;
        lastSeenPostAt = now;

        post(cfg.endpoints.seen, { conversation_id: currentConversationId })
            .then(function(payload) {
                updateNavUnread(payload.total_unread || 0);
            })
            .catch(function() {});

        sendSocket({ type: 'seen', conversation_id: currentConversationId });
        setThreadUnread(currentConversationId, 0);
    }

    function previewText(message) {
        message = normalizeMessage(message);
        if (message.message) return message.message;
        if (!message.attachment) return '';
        return message.attachment.is_image ? 'Photo attachment' : 'Attachment: ' + (message.attachment.name || 'file');
    }

    function updateThreadPreview(conversationId, text) {
        var thread = document.querySelector('[data-conversation-id="' + conversationId + '"]');
        if (!thread) return;
        var preview = thread.querySelector('[data-thread-preview]');
        if (preview) preview.textContent = text || 'Attachment';
        var list = thread.parentNode;
        if (list) list.prepend(thread);
    }

    function setThreadUnread(conversationId, count) {
        var badge = document.querySelector('[data-conversation-id="' + conversationId + '"] [data-unread-badge]');
        if (!badge) return;

        count = Math.max(0, Number(count || 0));
        badge.hidden = count <= 0;
        badge.textContent = count > 99 ? '99+' : String(count);
    }

    function applyStatusUpdates(statuses) {
        if (!messageList || !statuses) return;

        if (statuses.length === 1 && statuses[0].id === undefined) {
            messageList.querySelectorAll('.message-bubble.mine [data-message-status]').forEach(function(node) {
                node.textContent = statuses[0].seen ? 'Seen' : (statuses[0].delivered ? 'Delivered' : 'Sent');
            });
            return;
        }

        statuses.forEach(function(status) {
            var node = messageList.querySelector('[data-message-id="' + Number(status.id || 0) + '"] [data-message-status]');
            if (!node) return;
            node.textContent = status.seen ? 'Seen' : (status.delivered ? 'Delivered' : 'Sent');
        });
    }

    function updateNavUnread(total) {
        if (window.TradeChatNotifications && typeof window.TradeChatNotifications.setUnread === 'function') {
            window.TradeChatNotifications.setUnread(total);
        }

        window.dispatchEvent(new CustomEvent('trade-chat-unread-change', {
            detail: { totalUnread: Number(total || 0) }
        }));
    }

    function queuePoll(delay) {
        window.clearTimeout(pollTimer);
        pollTimer = window.setTimeout(pollUpdates, delay || 2500);
    }

    function pollUpdates() {
        if (!cfg.endpoints || !cfg.endpoints.updates) return;
        if (pollInFlight) {
            queuePoll(1200);
            return;
        }

        if (document.hidden) {
            queuePoll(8000);
            return;
        }

        pollInFlight = true;
        get(buildUrl(cfg.endpoints.updates, {
            conversation_id: currentConversationId || '',
            after_id: lastMessageId || 0,
            search: searchTerm
        }))
            .then(function(payload) {
                var receivedUnread = false;

                (payload.messages || []).forEach(function(message) {
                    message = normalizeMessage(message);
                    appendMessage(message, false);
                    updateThreadPreview(message.conversation_id, previewText(message));
                    if (!message.is_mine) receivedUnread = true;
                });

                if (receivedUnread) markSeen();
                applyStatusUpdates(payload.statuses || []);
                mergeConversations(payload.conversations || []);
                updateNavUnread(payload.total_unread || 0);
            })
            .catch(function() {})
            .finally(function() {
                pollInFlight = false;
                var wsOpen = socket && socket.readyState === WebSocket.OPEN;
                // When WS is healthy use a longer safety-net poll interval (30s).
                // Without WS, poll aggressively: 2.5s for an open chat, 8s otherwise.
                queuePoll(wsOpen ? 30000 : (currentConversationId ? 2500 : 8000));
            });
    }

    function createThread(item) {
        var template = document.createElement('div');
        template.innerHTML = conversationHtml(item);
        return template.firstElementChild;
    }

    function conversationHtml(item) {
        var active = Number(item.id) === currentConversationId ? ' active' : '';
        var unread = Number(item.id) === currentConversationId ? 0 : Number(item.unread_count || 0);
        var href = buildUrl(cfg.chatUrl || '/chats', {conversation: item.id});

        return '<a class="chat-thread' + active + '" href="' + escapeHtml(href) + '" data-conversation-link data-conversation-id="' + escapeHtml(item.id) + '" data-other-user-id="' + escapeHtml(item.other_user_id || '') + '">' +
            '<span class="chat-avatar">' + escapeHtml(item.other_avatar || 'U') + '</span>' +
            '<span class="chat-thread-main"><span class="chat-thread-top"><strong>' + escapeHtml(item.other_name || 'User') + '</strong><time>' + escapeHtml(formatThreadTime(item.last_message_at)) + '</time></span>' +
            '<span class="chat-thread-ad">' + escapeHtml(item.ad_title || 'Marketplace chat') + '</span>' +
            '<span class="chat-thread-preview" data-thread-preview>' + escapeHtml(item.last_message || 'Start the conversation') + '</span></span>' +
            '<span class="chat-unread-badge" data-unread-badge' + (unread ? '' : ' hidden') + '>' + (unread > 99 ? '99+' : unread) + '</span></a>';
    }

    function updateThreadNode(thread, item) {
        var active = Number(item.id) === currentConversationId;
        var unread = active ? 0 : Number(item.unread_count || 0);
        var name = thread.querySelector('.chat-thread-top strong');
        var time = thread.querySelector('.chat-thread-top time');
        var ad = thread.querySelector('.chat-thread-ad');
        var preview = thread.querySelector('[data-thread-preview]');
        var avatar = thread.querySelector('.chat-avatar');

        thread.classList.toggle('active', active);
        thread.href = buildUrl(cfg.chatUrl || '/chats', {conversation: item.id});
        thread.dataset.otherUserId = item.other_user_id || '';
        if (name) name.textContent = item.other_name || 'User';
        if (time) time.textContent = formatThreadTime(item.last_message_at);
        if (ad) ad.textContent = item.ad_title || 'Marketplace chat';
        if (preview) preview.textContent = item.last_message || 'Start the conversation';
        if (avatar) avatar.textContent = item.other_avatar || 'U';
        setThreadUnread(item.id, unread);
    }

    function mergeConversations(conversations, fromSearch) {
        var list = document.querySelector('[data-conversation-list]');
        if (!list) return;

        if (!conversations.length) {
            // Only replace the list content with "no results" when the user
            // has typed a search query; an empty array from a background poll
            // should never wipe out an existing conversation list.
            if (fromSearch) {
                list.innerHTML = '<div class="chat-empty-list"><i class="fa fa-search"></i><strong>No conversations</strong><span>Try another search.</span></div>';
            }
            return;
        }

        if (!list.querySelector('[data-conversation-id]')) {
            list.innerHTML = '';
        }

        var seen = {};
        conversations.forEach(function(item) {
            var id = String(item.id);
            var thread = list.querySelector('[data-conversation-id="' + id + '"]');
            if (!thread) {
                thread = createThread(item);
            } else {
                updateThreadNode(thread, item);
            }
            list.appendChild(thread);
            seen[id] = true;
        });

        list.querySelectorAll('[data-conversation-id]').forEach(function(thread) {
            if (!seen[String(thread.dataset.conversationId)]) thread.remove();
        });
    }

    function formatThreadTime(value) {
        if (!value) return '';
        var parsed = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(parsed.getTime())) return '';

        var now = new Date();
        if (parsed.toDateString() === now.toDateString()) {
            return parsed.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
        }

        return parsed.toLocaleDateString([], {day:'2-digit', month:'short'});
    }

    function setSending(isSending) {
        if (!form) return;
        form.classList.toggle('is-sending', isSending);
        if (sendButton) sendButton.disabled = isSending;
    }

    function selectedAttachment() {
        return fileInput && fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
    }

    function validateAttachment(file) {
        if (!file) return '';
        var max = Number(cfg.maxAttachmentBytes || 10485760);
        var extension = (file.name.split('.').pop() || '').toLowerCase();
        var allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        var allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

        if (file.size > max) return 'Images must be 10 MB or smaller.';
        if (allowedExtensions.indexOf(extension) === -1 ||
            (file.type && allowedMimes.indexOf(file.type.toLowerCase()) === -1)) {
            return 'Only JPG, PNG, WEBP, or GIF images can be uploaded.';
        }
        return '';
    }

    function pendingAttachment(file) {
        if (!file) return null;
        var isImage = /^image\//.test(file.type || '');

        return {
            name: file.name,
            size_label: formatBytes(file.size),
            url: isImage ? URL.createObjectURL(file) : '#',
            is_image: isImage
        };
    }

    function formatBytes(bytes) {
        var units = ['B', 'KB', 'MB', 'GB'];
        var value = Number(bytes || 0);
        var unit = 0;
        while (value >= 1024 && unit < units.length - 1) {
            value /= 1024;
            unit++;
        }
        return (unit === 0 ? value : value.toFixed(1)) + ' ' + units[unit];
    }

    function showComposerError(message) {
        if (!form || !message) return;
        var node = form.querySelector('[data-composer-error]');
        if (!node) {
            node = document.createElement('div');
            node.className = 'chat-composer-error';
            node.dataset.composerError = 'true';
            form.appendChild(node);
        }
        node.textContent = message;
        node.hidden = false;
        window.setTimeout(function() {
            node.hidden = true;
        }, 4500);
    }

    function clearAttachment() {
        if (fileInput) fileInput.value = '';
        if (attachmentDraft) attachmentDraft.hidden = true;
        if (attachmentName) attachmentName.textContent = '';
    }

    function updateAttachmentDraft() {
        var file = selectedAttachment();
        if (!attachmentDraft || !attachmentName) return;

        if (!file) {
            clearAttachment();
            return;
        }

        var error = validateAttachment(file);
        if (error) {
            clearAttachment();
            showComposerError(error);
            return;
        }

        attachmentName.textContent = file.name + ' (' + formatBytes(file.size) + ')';
        attachmentDraft.hidden = false;
    }

    function sendHttpMessage(text, file) {
        var data = new FormData();
        data.set('conversation_id', String(currentConversationId));
        data.set('message', text);
        if (file) data.set('attachment', file, file.name);

        return postFormData(cfg.endpoints.send, data)
            .then(function(payload) {
                removePendingMine();
                appendMessage(payload.message, false, true);
                updateThreadPreview(currentConversationId, previewText(payload.message));
                if (payload.total_unread !== undefined) updateNavUnread(payload.total_unread || 0);

                // Notify the WS room so the receiver sees the new message
                // instantly without waiting for their next poll cycle.
                sendSocket({
                    type: 'http_message_sent',
                    conversation_id: currentConversationId,
                    message_id: payload.message ? payload.message.id : 0
                });

                queuePoll(300);
                return payload;
            });
    }

    function handleSubmit(event) {
        event.preventDefault();

        var text = (input && input.value ? input.value : '').trim();
        var file = selectedAttachment();
        var fileError = validateAttachment(file);

        if (fileError) {
            showComposerError(fileError);
            return;
        }

        if ((!text && !file) || !currentConversationId) return;

        var pending = {
            sender_id: cfg.userId,
            conversation_id: currentConversationId,
            message: text,
            attachment: pendingAttachment(file),
            time_label: new Date().toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'}),
            is_mine: true
        };

        if (input) {
            input.value = '';
            autosize();
        }
        clearAttachment();
        appendMessage(pending, true, true);
        updateThreadPreview(currentConversationId, previewText(pending));

        if (!file && sendSocket({ type: 'message', conversation_id: currentConversationId, message: text })) {
            return;
        }

        setSending(true);
        sendHttpMessage(text, file)
            .catch(function(error) {
                failPendingMine(error.message || 'Failed');
                showComposerError(error.message || 'Could not send message.');
            })
            .finally(function() {
                setSending(false);
            });
    }

    function autosize() {
        if (!input) return;
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 130) + 'px';
    }

    function initInput() {
        if (!input) return;
        input.addEventListener('input', function() {
            autosize();
            sendSocket({ type: 'typing', conversation_id: currentConversationId });
        });
        input.addEventListener('keydown', function(event) {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                if (form) form.requestSubmit();
            }
        });
    }

    function initAttachmentPicker() {
        if (attachTrigger && fileInput) {
            fileInput.setAttribute('accept', '.jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif');
            attachTrigger.addEventListener('click', function() {
                fileInput.click();
            });
            fileInput.addEventListener('change', updateAttachmentDraft);
        }

        if (attachmentClear) {
            attachmentClear.addEventListener('click', clearAttachment);
        }
    }

    function initHistory() {
        var button = document.querySelector('[data-load-history]');
        if (!button || !messageList) return;
        button.addEventListener('click', function() {
            var first = messageList.querySelector('[data-message-id]');
            var beforeId = first ? Number(first.dataset.messageId || 0) : 0;
            var previousHeight = messageZone ? messageZone.scrollHeight : 0;

            button.classList.add('btn-loading');
            get(buildUrl(cfg.endpoints.messages, {
                conversation_id: currentConversationId,
                before_id: beforeId
            })).then(function(payload) {
                (payload.messages || []).reverse().forEach(function(message) {
                    message = normalizeMessage(message);
                    if (messageList.querySelector('[data-message-id="' + message.id + '"]')) return;
                    messageList.prepend(renderMessage(message));
                });
                applyStatusUpdates(payload.statuses || []);
                if (messageZone) {
                    messageZone.scrollTop = messageZone.scrollHeight - previousHeight + messageZone.scrollTop;
                }
                if (!payload.messages || payload.messages.length === 0) button.hidden = true;
            }).finally(function() {
                button.classList.remove('btn-loading');
            });
        });
    }

    function initSearch() {
        var search = document.querySelector('[data-chat-search]');
        if (!search) return;
        var timer = null;
        search.addEventListener('input', function() {
            window.clearTimeout(timer);
            timer = window.setTimeout(function() {
                searchTerm = search.value.trim();
                get(buildUrl(cfg.endpoints.conversations, {search: searchTerm}))
                    .then(function(payload) {
                        mergeConversations(payload.conversations || [], true);
                        updateNavUnread(payload.total_unread || 0);
                    });
            }, 220);
        });
    }

    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) queuePoll(150);
    });

    document.addEventListener('DOMContentLoaded', function() {
        scrollToBottom();
        connect();
        initInput();
        initAttachmentPicker();
        initHistory();
        initSearch();
        markSeen(true);
        queuePoll(600);

        if (form) form.addEventListener('submit', handleSubmit);

        var back = document.querySelector('[data-chat-back]');
        if (back) back.addEventListener('click', function() { document.querySelector('.chat-app').classList.remove('mobile-open'); });
        if (window.innerWidth < 768 && currentConversationId) {
            document.querySelector('.chat-app').classList.add('mobile-open');
        }
    });
})();
