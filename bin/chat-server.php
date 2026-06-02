<?php

declare(strict_types=1);

use App\WebSocket\ChatServer;
use Ratchet\Http\HttpServer;
use Ratchet\Server\IoServer;
use Ratchet\WebSocket\WsServer;
use React\EventLoop\Loop;
use React\Socket\SocketServer;

require dirname(__DIR__) . '/app/Core/helpers.php';
require dirname(__DIR__) . '/vendor/autoload.php';

$host = $argv[1] ?? '0.0.0.0';
$port = (int) ($argv[2] ?? 8081);

$loop = Loop::get();
$socket = new SocketServer($host . ':' . $port, [], $loop);
$server = new IoServer(
    new HttpServer(new WsServer(new ChatServer())),
    $socket,
    $loop
);

echo "Trade chat WebSocket server running at ws://{$host}:{$port}\n";
$server->run();
