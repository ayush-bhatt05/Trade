<?php
    $activeId = (int) ($activeConversationId ?? 0);
    $currentUserId = (int) ($user['id'] ?? 0);
?>

<section class="chat-shell-section">
    <div class="container-fluid chat-shell-container">
        <div class="chat-app" data-chat-app>
            <aside class="chat-sidebar">
                <div class="chat-sidebar-head">
                    <div>
                        <p class="eyebrow">Messages</p>
                        <h1>My Chats</h1>
                    </div>
                    <span class="chat-live-pill"><i class="fa fa-circle"></i> Live</span>
                </div>

                <div class="chat-search">
                    <i class="fa fa-search"></i>
                    <input type="search" data-chat-search placeholder="Search conversations" aria-label="Search conversations">
                </div>

                <div class="chat-conversation-list" data-conversation-list>
                    <?php if (empty($conversations)): ?>
                        <div class="chat-empty-list">
                            <i class="fa fa-comments-o"></i>
                            <strong>No conversations yet</strong>
                            <span>Open any listing and start a chat with the seller.</span>
                        </div>
                    <?php else: ?>
                        <?php foreach ($conversations as $conversation): ?>
                            <?php $isActive = (int) $conversation['id'] === $activeId; ?>
                            <a class="chat-thread <?= $isActive ? 'active' : '' ?>"
                               href="<?= route_url('/chats?conversation=' . (int) $conversation['id']) ?>"
                               data-conversation-link
                               data-conversation-id="<?= e((string) $conversation['id']) ?>"
                               data-other-user-id="<?= e((string) $conversation['other_user_id']) ?>">
                                <span class="chat-avatar"><?= e($conversation['other_avatar'] ?? 'U') ?></span>
                                <span class="chat-thread-main">
                                    <span class="chat-thread-top">
                                        <strong><?= e($conversation['other_name'] ?? 'User') ?></strong>
                                        <time><?= !empty($conversation['last_message_at']) ? e(date('d M', strtotime((string) $conversation['last_message_at']))) : '' ?></time>
                                    </span>
                                    <span class="chat-thread-ad"><?= e($conversation['ad_title'] ?? 'Marketplace chat') ?></span>
                                    <span class="chat-thread-preview" data-thread-preview><?= e($conversation['last_message'] ?: 'Start the conversation') ?></span>
                                </span>
                                <?php if ((int) ($conversation['unread_count'] ?? 0) > 0): ?>
                                    <span class="chat-unread-badge" data-unread-badge><?= e((string) $conversation['unread_count']) ?></span>
                                <?php else: ?>
                                    <span class="chat-unread-badge" data-unread-badge hidden>0</span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </aside>

            <main class="chat-main <?= $activeId === 0 ? 'empty' : '' ?>">
                <?php if ($activeId === 0 || empty($activeConversation)): ?>
                    <div class="chat-empty-state">
                        <div class="chat-empty-icon"><i class="fa fa-comments-o"></i></div>
                        <h2>Select a conversation</h2>
                        <p>Your buyer and seller messages will appear here in real time.</p>
                        <a class="btn btn-brand" href="<?= route_url('/') ?>"><i class="fa fa-search"></i> Browse Listings</a>
                    </div>
                <?php else: ?>
                    <header class="chat-main-head">
                        <button class="chat-mobile-back" type="button" data-chat-back aria-label="Back to conversations">
                            <i class="fa fa-angle-left"></i>
                        </button>
                        <span class="chat-avatar large"><?= e(strtoupper(substr((string) ($otherUser['name'] ?? 'U'), 0, 1))) ?></span>
                        <div class="chat-peer">
                            <strong><?= e($otherUser['name'] ?? 'User') ?></strong>
                            <span data-presence-label>
                                <?= !empty($otherUser['last_seen_at']) ? 'Last seen ' . e(date('d M, h:i A', strtotime((string) $otherUser['last_seen_at']))) : 'Offline' ?>
                            </span>
                        </div>
                        <div class="chat-ad-chip">
                            <i class="fa fa-tag"></i>
                            <span><?= e($activeConversation['ad_title'] ?? 'Listing') ?></span>
                        </div>
                    </header>

                    <div class="chat-message-zone" data-message-zone>
                        <button class="chat-history-btn" type="button" data-load-history>
                            <i class="fa fa-clock-o"></i> Load older messages
                        </button>
                        <div class="chat-skeleton-stack" data-chat-skeleton hidden>
                            <span></span><span></span><span></span>
                        </div>
                        <div class="chat-messages" data-message-list>
                            <?php foreach ($messages as $message): ?>
                                <article class="message-bubble <?= $message['is_mine'] ? 'mine' : 'theirs' ?>"
                                         data-message-id="<?= e((string) $message['id']) ?>">
                                    <?php if ((string) ($message['message'] ?? '') !== ''): ?>
                                        <div class="message-content"><?= e($message['message']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($message['attachment'])): ?>
                                        <?php $attachment = $message['attachment']; ?>
                                        <?php if (!empty($attachment['is_image'])): ?>
                                            <a class="message-attachment image" href="<?= e($attachment['url']) ?>" target="_blank" rel="noopener">
                                                <img src="<?= e($attachment['url']) ?>" alt="<?= e($attachment['name'] ?? 'Chat image') ?>">
                                            </a>
                                        <?php else: ?>
                                            <a class="message-attachment file" href="<?= e($attachment['url']) ?>" download>
                                                <i class="fa fa-file-o"></i>
                                                <span>
                                                    <strong><?= e($attachment['name'] ?? 'Attachment') ?></strong>
                                                    <small><?= e($attachment['size_label'] ?? 'Download') ?></small>
                                                </span>
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <footer>
                                        <time><?= e($message['time_label']) ?></time>
                                        <?php if ($message['is_mine']): ?>
                                            <span class="message-status" data-message-status>
                                                <?= $message['seen'] ? 'Seen' : ($message['delivered'] ? 'Delivered' : 'Sent') ?>
                                            </span>
                                        <?php endif; ?>
                                    </footer>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        <div class="typing-indicator" data-typing-indicator hidden>
                            <span></span><span></span><span></span>
                            <em><?= e($otherUser['name'] ?? 'User') ?> is typing</em>
                        </div>
                    </div>

                    <form class="chat-composer" data-chat-form autocomplete="off" enctype="multipart/form-data">
                        <input type="hidden" name="conversation_id" value="<?= e((string) $activeId) ?>">
                        <button class="chat-tool-btn chat-emoji-btn" type="button" title="Emoji support ready">
                            <i class="fa fa-smile-o"></i>
                        </button>
                        <textarea name="message" data-chat-input rows="1" placeholder="Type a message" maxlength="2000"></textarea>
                        <input type="file"
                               name="attachment"
                               data-chat-file
                               accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif"
                               hidden>
                        <button class="chat-tool-btn" type="button" title="Attach image" data-attach-trigger>
                            <i class="fa fa-paperclip"></i>
                        </button>
                        <button class="chat-send-btn" type="submit" aria-label="Send message">
                            <i class="fa fa-paper-plane"></i>
                        </button>
                        <div class="chat-attachment-draft" data-attachment-draft hidden>
                            <i class="fa fa-paperclip"></i>
                            <span data-attachment-name></span>
                            <button type="button" data-attachment-clear aria-label="Remove attachment"><i class="fa fa-times"></i></button>
                        </div>
                    </form>
                <?php endif; ?>
            </main>
        </div>
    </div>
</section>

<script>
window.TradeChat = {
    userId: <?= json_encode($currentUserId, JSON_THROW_ON_ERROR) ?>,
    conversationId: <?= json_encode($activeId, JSON_THROW_ON_ERROR) ?>,
    wsUrl: <?= json_encode($wsUrl, JSON_THROW_ON_ERROR) ?>,
    wsToken: <?= json_encode($wsToken, JSON_THROW_ON_ERROR) ?>,
    csrf: <?= json_encode(csrf_token(), JSON_THROW_ON_ERROR) ?>,
    endpoints: {
        conversations: <?= json_encode(route_url('/api/chats/conversations'), JSON_THROW_ON_ERROR) ?>,
        messages: <?= json_encode(route_url('/api/chats/messages'), JSON_THROW_ON_ERROR) ?>,
        updates: <?= json_encode(route_url('/api/chats/updates'), JSON_THROW_ON_ERROR) ?>,
        unread: <?= json_encode(route_url('/api/chats/unread'), JSON_THROW_ON_ERROR) ?>,
        send: <?= json_encode(route_url('/api/chats/messages'), JSON_THROW_ON_ERROR) ?>,
        seen: <?= json_encode(route_url('/api/chats/seen'), JSON_THROW_ON_ERROR) ?>,
        wsTokenRefresh: <?= json_encode(route_url('/api/chats/ws-token'), JSON_THROW_ON_ERROR) ?>
    },
    chatUrl: <?= json_encode(route_url('/chats'), JSON_THROW_ON_ERROR) ?>,
    maxAttachmentBytes: 10485760
};
</script>
<script src="<?= asset('assets/js/chat.js') ?>"></script>
