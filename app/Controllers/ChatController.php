<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\ChatToken;
use App\Models\Conversation;
use App\Models\UserPresence;
use App\Services\ChatAttachmentService;
use App\Services\MessageService;
use RuntimeException;

class ChatController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();

        $userId = (int) Auth::user()['id'];
        $conversationId = (int) ($_GET['conversation'] ?? 0);
        $conversationModel = new Conversation();
        $messageService = new MessageService();
        $conversations = $conversationModel->forUser($userId);

        if ($conversationId === 0 && $conversations) {
            $conversationId = (int) $conversations[0]['id'];
        }

        $activeConversation = $conversationId > 0
            ? $conversationModel->findForUser($conversationId, $userId)
            : false;

        if ($activeConversation) {
            $messageService->markSeen($conversationId, $userId);
            $conversations = $conversationModel->forUser($userId);
        }

        (new UserPresence())->touch($userId);
        $tokenModel = new ChatToken();
        $tokenModel->prune();

        $this->view('chat/index', [
            'title' => 'My Chats',
            'hideFooter' => true,
            'user' => Auth::user(),
            'conversations' => $conversations,
            'activeConversation' => $activeConversation ?: null,
            'activeConversationId' => $activeConversation ? $conversationId : 0,
            'messages' => $activeConversation ? $messageService->history($conversationId, $userId) : [],
            'otherUser' => $activeConversation ? $conversationModel->otherParticipant($conversationId, $userId) : null,
            'wsToken' => $tokenModel->issue($userId),
            'wsUrl' => config('app.chat_ws_url', 'ws://127.0.0.1:8081'),
        ]);
    }

    public function start(): void
    {
        $this->requireAuth();
        $this->verifyCsrf();

        $adId = (int) ($_POST['ad_id'] ?? 0);
        $conversation = (new Conversation())->findOrCreateForAd($adId, (int) Auth::user()['id']);

        if (!$conversation) {
            flash('error', 'You cannot start a chat for this listing.');
            $this->redirect(\ad_path($adId));
        }

        $this->redirect('/chats?conversation=' . (int) $conversation['id']);
    }

    public function conversations(): void
    {
        if (!$this->requireJsonAuth()) {
            return;
        }

        $search = trim((string) ($_GET['search'] ?? ''));
        $userId = (int) Auth::user()['id'];
        $conversationModel = new Conversation();

        $this->json([
            'conversations' => $conversationModel->forUser($userId, $search),
            'total_unread' => $conversationModel->unreadTotal($userId),
        ]);
    }

    public function messages(): void
    {
        if (!$this->requireJsonAuth()) {
            return;
        }

        $conversationId = (int) ($_GET['conversation_id'] ?? 0);
        $beforeId = (int) ($_GET['before_id'] ?? 0);
        $afterId = (int) ($_GET['after_id'] ?? 0);
        $userId = (int) Auth::user()['id'];
        $service = new MessageService();

        if ($afterId > 0) {
            $service->markDelivered($conversationId, $userId);
            $this->json([
                'messages' => $service->historyAfter($conversationId, $userId, $afterId),
                'statuses' => $service->statusUpdates($conversationId, $userId),
            ]);
            return;
        }

        $this->json([
            'messages' => $service->history($conversationId, $userId, $beforeId),
            'statuses' => $service->statusUpdates($conversationId, $userId),
        ]);
    }

    public function updates(): void
    {
        if (!$this->requireJsonAuth()) {
            return;
        }

        $userId = (int) Auth::user()['id'];
        $conversationId = (int) ($_GET['conversation_id'] ?? 0);
        $afterId = (int) ($_GET['after_id'] ?? 0);
        $search = trim((string) ($_GET['search'] ?? ''));
        $conversationModel = new Conversation();
        $service = new MessageService();
        $messages = [];
        $statuses = [];

        if ($conversationId > 0) {
            $service->markDelivered($conversationId, $userId);
            $messages = $service->historyAfter($conversationId, $userId, $afterId);
            $statuses = $service->statusUpdates($conversationId, $userId);
        }

        $this->json([
            'messages' => $messages,
            'statuses' => $statuses,
            'conversations' => $conversationModel->forUser($userId, $search),
            'total_unread' => $conversationModel->unreadTotal($userId),
            'server_time' => date('c'),
        ]);
    }

    public function unread(): void
    {
        if (!$this->requireJsonAuth()) {
            return;
        }

        $this->json([
            'total_unread' => (new Conversation())->unreadTotal((int) Auth::user()['id']),
        ]);
    }

    public function sendMessage(): void
    {
        if (!$this->requireJsonAuth()) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->json(['message' => 'Invalid request token.'], 419);
            return;
        }

        if (!$this->allowRate('chat_send', 30, 60)) {
            $this->json(['message' => 'You are sending messages too quickly.'], 429);
            return;
        }

        try {
            $attachment = (new ChatAttachmentService())->store($_FILES['attachment'] ?? []);
            $message = (new MessageService())->send(
                (int) ($_POST['conversation_id'] ?? 0),
                (int) Auth::user()['id'],
                (string) ($_POST['message'] ?? ''),
                $attachment
            );

            $this->json(['message' => $message]);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function refreshWsToken(): void
    {
        if (!$this->requireJsonAuth()) {
            return;
        }

        $userId = (int) Auth::user()['id'];
        $tokenModel = new ChatToken();
        $tokenModel->prune();

        $this->json([
            'ws_token' => $tokenModel->issue($userId),
            'ws_url'   => config('app.chat_ws_url', 'ws://127.0.0.1:8081'),
        ]);
    }

    public function seen(): void
    {
        if (!$this->requireJsonAuth()) {
            return;
        }

        if (!$this->validCsrf()) {
            $this->json(['message' => 'Invalid request token.'], 419);
            return;
        }

        try {
            $userId = (int) Auth::user()['id'];
            (new MessageService())->markSeen((int) ($_POST['conversation_id'] ?? 0), $userId);
            $this->json([
                'ok' => true,
                'total_unread' => (new Conversation())->unreadTotal($userId),
            ]);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 403);
        }
    }

    private function requireJsonAuth(): bool
    {
        if (Auth::check()) {
            return true;
        }

        $this->json(['message' => 'Login required.', 'login_url' => route_url('/login')], 401);

        return false;
    }

    private function validCsrf(): bool
    {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');

        return is_string($token) && $token !== '' && hash_equals($_SESSION['_csrf'] ?? '', $token);
    }

    private function allowRate(string $key, int $limit, int $seconds): bool
    {
        $now = time();
        $_SESSION['_rate'][$key] = array_values(array_filter(
            $_SESSION['_rate'][$key] ?? [],
            fn (int $time): bool => $time > $now - $seconds
        ));

        if (count($_SESSION['_rate'][$key]) >= $limit) {
            return false;
        }

        $_SESSION['_rate'][$key][] = $now;

        return true;
    }

    private function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_THROW_ON_ERROR);
    }
}
