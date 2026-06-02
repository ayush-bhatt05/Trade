<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\UserPresence;
use RuntimeException;

class MessageService
{
    public function findById(int $messageId, int $conversationId, int $requestingUserId): ?array
    {
        $conversation = (new Conversation())->findForUser($conversationId, $requestingUserId);
        if (!$conversation) {
            return null;
        }

        $row = (new Message())->find($messageId);
        if (!$row || (int) $row['conversation_id'] !== $conversationId) {
            return null;
        }

        return $this->serializeMessage($row, $requestingUserId);
    }

    public function send(int $conversationId, int $senderId, string $message, ?array $attachment = null): array
    {
        $message = trim(preg_replace('/\s+/u', ' ', $message) ?? '');

        if ($message === '' && $attachment === null) {
            throw new RuntimeException('Message cannot be empty.');
        }

        $length = function_exists('mb_strlen') ? mb_strlen($message) : strlen($message);
        if ($length > 2000) {
            throw new RuntimeException('Message is too long.');
        }

        $conversationModel = new Conversation();
        $conversation = $conversationModel->findForUser($conversationId, $senderId);
        if (!$conversation) {
            throw new RuntimeException('You cannot access this conversation.');
        }

        $receiver = $conversationModel->otherParticipant($conversationId, $senderId);
        if (!$receiver) {
            throw new RuntimeException('Receiver not found.');
        }

        (new UserPresence())->touch($senderId);

        return $this->serializeMessage(
            (new Message())->create($conversationId, $senderId, (int) $receiver['id'], $message, $attachment),
            $senderId
        );
    }

    public function history(int $conversationId, int $userId, int $beforeId = 0): array
    {
        $messages = (new Message())->forConversation($conversationId, $userId, $beforeId);

        return array_map(fn (array $message): array => $this->serializeMessage($message, $userId), $messages);
    }

    public function historyAfter(int $conversationId, int $userId, int $afterId = 0): array
    {
        $messages = (new Message())->afterId($conversationId, $userId, $afterId);

        return array_map(fn (array $message): array => $this->serializeMessage($message, $userId), $messages);
    }

    public function statusUpdates(int $conversationId, int $userId): array
    {
        return (new Message())->statusesForSender($conversationId, $userId);
    }

    public function markSeen(int $conversationId, int $userId): void
    {
        $conversation = (new Conversation())->findForUser($conversationId, $userId);
        if (!$conversation) {
            throw new RuntimeException('You cannot access this conversation.');
        }

        (new Message())->markSeen($conversationId, $userId);
    }

    public function markDelivered(int $conversationId, int $userId): void
    {
        $conversation = (new Conversation())->findForUser($conversationId, $userId);
        if (!$conversation) {
            return;
        }

        (new Message())->markDelivered($conversationId, $userId);
    }

    public function serializeMessage(array $message, int $viewerId): array
    {
        return [
            'id' => (int) $message['id'],
            'message_id' => $message['message_id'] ?? '',
            'conversation_id' => (int) $message['conversation_id'],
            'sender_id' => (int) $message['sender_id'],
            'receiver_id' => (int) $message['receiver_id'],
            'sender_name' => $message['sender_name'] ?? '',
            'message' => $message['message'] ?? '',
            'created_at' => $message['created_at'] ?? date('Y-m-d H:i:s'),
            'time_label' => date('h:i A', strtotime((string) ($message['created_at'] ?? 'now'))),
            'is_mine' => (int) $message['sender_id'] === $viewerId,
            'seen' => (int) ($message['seen_status'] ?? 0) === 1 || !empty($message['read_at']),
            'delivered' => (int) ($message['delivered_status'] ?? 0) === 1 || !empty($message['delivered_at']),
            'attachment' => $this->serializeAttachment($message),
        ];
    }

    private function serializeAttachment(array $message): ?array
    {
        $url = (string) ($message['attachment_url'] ?? '');
        if ($url === '') {
            return null;
        }

        $type = (string) ($message['attachment_type'] ?? 'file');
        $mime = (string) ($message['attachment_mime'] ?? '');
        $size = (int) ($message['attachment_size'] ?? 0);

        return [
            'type' => $type,
            'url' => \asset_url($url),
            'name' => $message['attachment_name'] ?: basename($url),
            'mime' => $mime,
            'size' => $size,
            'size_label' => $this->formatBytes($size),
            'is_image' => $type === 'image' || str_starts_with($mime, 'image/'),
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $value = (float) $bytes;
        $unit = 0;

        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        return round($value, $unit === 0 ? 0 : 1) . ' ' . $units[$unit];
    }
}
