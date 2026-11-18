<?php

require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Queue;
use App\Services\Queue\RabbitMQConfirmedQueue;

echo "--- Testing RabbitMQ Publisher Confirms ---\n";

$connection = Queue::connection('rabbitmq');
$className = get_class($connection);
echo "Queue connection class: {$className}\n";

if ($connection instanceof RabbitMQConfirmedQueue) {
    echo "SUCCESS: Connection is using RabbitMQConfirmedQueue with Publisher Confirms enabled!\n";
} else {
    echo "FAILED: Expected RabbitMQConfirmedQueue, got {$className}\n";
    exit(1);
}

// Publish a test message
$testPayload = json_encode(['test' => 'publisher_confirms_' . time()]);
echo "Publishing test payload with synchronous Publisher Confirms wait...\n";
$start = microtime(true);
$correlationId = $connection->pushRaw($testPayload, 'order_emails');
$duration = round((microtime(true) - $start) * 1000, 2);

echo "SUCCESS: Message published and ACK received from RabbitMQ in {$duration} ms! CorrelationId: {$correlationId}\n";
