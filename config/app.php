<?php

return [
    'name' => env('APP_NAME', 'Trade'),
    'base_path' => env('APP_BASE_PATH', ''),
    'admin_email' => env('ADMIN_EMAIL', 'admin@example.com'),
    'mail_from' => env('EMAIL_FROM', env('EMAIL_USER', 'noreply@example.com')),
    'mail_from_name' => env('EMAIL_FROM_NAME', 'Trade'),
    'chat_ws_url' => env('CHAT_WS_URL', 'ws://127.0.0.1:8081'),
    'frontend_url' => env('FRONTEND_URL', ''),
];