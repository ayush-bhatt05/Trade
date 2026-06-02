<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\ChatToken;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\UserPresence;

require dirname(__DIR__, 2) . '/app/Core/helpers.php';
require dirname(__DIR__, 2) . '/vendor/autoload.php';

new Conversation();
new Message();
new UserPresence();
new ChatToken();

$columns = [
    'attachment_type' => 'ALTER TABLE messages ADD COLUMN attachment_type VARCHAR(24) DEFAULT NULL AFTER deleted_status',
    'attachment_url' => 'ALTER TABLE messages ADD COLUMN attachment_url VARCHAR(500) DEFAULT NULL AFTER attachment_type',
    'attachment_name' => 'ALTER TABLE messages ADD COLUMN attachment_name VARCHAR(255) DEFAULT NULL AFTER attachment_url',
    'attachment_mime' => 'ALTER TABLE messages ADD COLUMN attachment_mime VARCHAR(120) DEFAULT NULL AFTER attachment_name',
    'attachment_size' => 'ALTER TABLE messages ADD COLUMN attachment_size INT DEFAULT NULL AFTER attachment_mime',
    'read_at' => 'ALTER TABLE messages ADD COLUMN read_at DATETIME DEFAULT NULL AFTER attachment_size',
    'delivered_at' => 'ALTER TABLE messages ADD COLUMN delivered_at DATETIME DEFAULT NULL AFTER read_at',
];

foreach ($columns as $column => $sql) {
    if (!columnExists('messages', $column)) {
        Database::query($sql);
    }
}

echo "Chat real-time, unread, and attachment migration completed.\n";

function columnExists(string $table, string $column): bool
{
    return (bool) Database::query(
        'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
        [$table, $column]
    )->fetch();
}
