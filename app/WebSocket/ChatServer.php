<?php

namespace App\WebSocket;

use App\Models\ChatToken;
use App\Models\Conversation;
use App\Models\UserPresence;
use App\Services\MessageService;
use Ratchet\ConnectionInterface;
use Ratchet\MessageComponentInterface;
use SplObjectStorage;
use Throwable;

class ChatServer implements MessageComponentInterface
{
    private SplObjectStorage $clients;
    private array $users = [];
    private array $rooms = [];
    private array $rate = [];

    public function __construct()
    {
        $this->clients = new SplObjectStorage(); //store websocket connections to remember who is connected
    }

    public function onOpen(ConnectionInterface $conn): void   // Connection establish → verify user → save connection → mark online → notify others
    {
        $user = $this->authenticate($conn);
        if (!$user) {
            $conn->send(json_encode(['type' => 'error', 'message' => 'Unauthorized'], JSON_THROW_ON_ERROR));
            $conn->close();
            return;
        }

        $conn->user = $user;
        $this->clients->attach($conn);
        $this->users[$user['id']][$conn->resourceId] = $conn;
        (new UserPresence())->markOnline((int) $user['id']);
        $this->broadcastPresence((int) $user['id'], true);
    }

    public function onMessage(ConnectionInterface $from, $msg): void
    {
        if (empty($from->user)) {
            $from->close();
            return;
        }

        $payload = json_decode((string) $msg, true);
        if (!is_array($payload)) {
            return;
        }

        $type = (string) ($payload['type'] ?? '');
        $conversationId = (int) ($payload['conversation_id'] ?? 0);
        $userId = (int) $from->user['id'];

        try {
            if ($type === 'join') {
                $this->joinRoom($from, $conversationId);
                return;
            }

            if (!$this->authorized($conversationId, $userId)) {
                $from->send(json_encode(['type' => 'error', 'message' => 'Room access denied'], JSON_THROW_ON_ERROR));
                return;
            }

            if ($type === 'typing') {
                $this->broadcastToRoom($conversationId, [
                    'type' => 'typing',
                    'conversation_id' => $conversationId,
                    'user_id' => $userId,
                ], $from);
                return;
            }

            if ($type === 'seen') {
                (new MessageService())->markSeen($conversationId, $userId);
                $this->broadcastToRoom($conversationId, [
                    'type' => 'seen',
                    'conversation_id' => $conversationId,
                    'user_id' => $userId,
                ], $from);
                return;
            }

            if ($type === 'message') {
                if (!$this->allowRate($from, 30, 60)) {
                    $from->send(json_encode(['type' => 'error', 'message' => 'Slow down before sending more messages.'], JSON_THROW_ON_ERROR));
                    return;
                }

                $message = (new MessageService())->send($conversationId, $userId, (string) ($payload['message'] ?? ''));
                $receiverId = (int) $message['receiver_id'];
                if (!empty($this->users[$receiverId])) {
                    (new MessageService())->markDelivered($conversationId, $receiverId);
                    $message['delivered'] = true;
                }

                $this->broadcastToParticipants($conversationId, [
                    'type' => 'message',
                    'message' => $message,
                ]);
            }

            // A message was saved via the HTTP API (e.g. with an attachment).
            // Look it up by ID and broadcast it to all room participants so the
            // receiver sees it instantly without waiting for their next poll.
            if ($type === 'http_message_sent') {
                $messageId = (int) ($payload['message_id'] ?? 0);
                if ($messageId <= 0) {
                    return;
                }

                $messageService = new MessageService();
                $row = $messageService->findById($messageId, $conversationId, $userId);
                if ($row === null) {
                    return;
                }

                $receiverId = (int) $row['receiver_id'];
                if (!empty($this->users[$receiverId])) {
                    $messageService->markDelivered($conversationId, $receiverId);
                    $row['delivered'] = true;
                }

                $this->broadcastToParticipants($conversationId, [
                    'type' => 'message',
                    'message' => $row,
                ]);
            }
        } catch (Throwable $exception) {
            $from->send(json_encode(['type' => 'error', 'message' => $exception->getMessage()], JSON_THROW_ON_ERROR));
        }
    }

    public function onClose(ConnectionInterface $conn): void
    {
        $this->clients->detach($conn);
        $userId = (int) ($conn->user['id'] ?? 0);

        foreach ($this->rooms as $roomId => $connections) {
            unset($this->rooms[$roomId][$conn->resourceId]);
        }

        if ($userId > 0) {
            unset($this->users[$userId][$conn->resourceId]);
            if (empty($this->users[$userId])) {
                unset($this->users[$userId]);
                (new UserPresence())->markOffline($userId);
                $this->broadcastPresence($userId, false);
            }
        }

        unset($this->rate[$conn->resourceId]);
    }

    public function onError(ConnectionInterface $conn, \Exception $e): void
    {
        $conn->close();
    }

    private function authenticate(ConnectionInterface $conn): ?array
    {
        $query = '';
        if (isset($conn->httpRequest)) {
            $query = parse_url((string) $conn->httpRequest->getUri(), PHP_URL_QUERY) ?: '';
        }

        parse_str($query, $params);

        return (new ChatToken())->validate((string) ($params['token'] ?? ''));
    }

    private function joinRoom(ConnectionInterface $conn, int $conversationId): void
    {
        if ($conversationId <= 0) {
            return;
        }

        if (!$this->authorized($conversationId, (int) $conn->user['id'])) {
            return;
        }

        $this->rooms[$conversationId][$conn->resourceId] = $conn;
        (new MessageService())->markDelivered($conversationId, (int) $conn->user['id']);
    }

    private function authorized(int $conversationId, int $userId): bool
    {
        return $conversationId > 0 && (bool) (new Conversation())->findForUser($conversationId, $userId);
    }

    private function broadcastToRoom(int $conversationId, array $payload, ?ConnectionInterface $except = null): void
    {
        foreach ($this->rooms[$conversationId] ?? [] as $client) {
            if ($except && $client === $except) {
                continue;
            }
            $client->send(json_encode($payload, JSON_THROW_ON_ERROR));
        }
    }

    private function broadcastToParticipants(int $conversationId, array $payload): void
    {
        $participants = (new Conversation())->participantIds($conversationId);
        $encoded = json_encode($payload, JSON_THROW_ON_ERROR);

        foreach ($participants as $userId) {
            foreach ($this->users[$userId] ?? [] as $client) {
                $client->send($encoded);
            }
        }
    }

    private function broadcastPresence(int $userId, bool $online): void
    {
        $payload = json_encode([
            'type' => 'presence',
            'user_id' => $userId,
            'online' => $online,
        ], JSON_THROW_ON_ERROR);

        foreach ($this->clients as $client) {
            if ((int) ($client->user['id'] ?? 0) !== $userId) {
                $client->send($payload);
            }
        }
    }

    private function allowRate(ConnectionInterface $conn, int $limit, int $seconds): bool
    {
        $now = time();
        $id = $conn->resourceId;
        $this->rate[$id] = array_values(array_filter(
            $this->rate[$id] ?? [],
            fn (int $time): bool => $time > $now - $seconds
        ));

        if (count($this->rate[$id]) >= $limit) {
            return false;
        }

        $this->rate[$id][] = $now;

        return true;
    }
}
