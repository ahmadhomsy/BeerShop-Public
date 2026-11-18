<?php

require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Order;
use App\Models\OutboxMessage;
use App\Jobs\SendOrderConfirmationEmailJob;

$user = User::first();
$order = Order::create([
    'name' => 'Outage Test User',
    'email' => 'abdullrazak.moj@gmail.com',
    'address' => 'Damascus Syria',
    'phone' => '0912345678',
    'note' => 'Outbox resilience during outage test',
    'user_id' => $user->id,
    'total' => 150,
    'status' => 'pending',
]);

$outbox = OutboxMessage::create([
    'event_type' => 'order.confirmation_email',
    'aggregate_type' => 'Order',
    'aggregate_id' => $order->id,
    'payload' => [
        'order_id' => $order->id,
        'email' => $order->email,
    ],
    'status' => OutboxMessage::STATUS_PENDING,
]);

try {
    SendOrderConfirmationEmailJob::dispatch($order, $outbox->id)->onQueue('order_emails');
    $outbox->update(['status' => OutboxMessage::STATUS_PUBLISHED]);
} catch (\Throwable $e) {
    $outbox->update(['last_error' => $e->getMessage()]);
    echo "CAUGHT_EXPECTED_BROKER_EXCEPTION: " . $e->getMessage() . PHP_EOL;
}

echo "ORDER_ID: " . $order->id . PHP_EOL;
echo "OUTBOX_ID: " . $outbox->id . PHP_EOL;
echo "OUTBOX_STATUS: " . $outbox->status . PHP_EOL;
