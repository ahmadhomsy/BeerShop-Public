<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Jobs\SendOrderConfirmationEmailJob;
use App\Models\Order;

$order = Order::latest()->first();

if (!$order) {
    echo "ERROR: No order found in database.\n";
    exit(1);
}

// Override email temporarily to user's real email for verification
$originalEmail = $order->email;
$order->email = 'abdullrazak.moj@gmail.com';
$order->save();

echo "Testing SendOrderConfirmationEmailJob for Order #{$order->id} to {$order->email}...\n";

try {
    $job = new SendOrderConfirmationEmailJob($order);
    $job->handle();
    echo "SUCCESS: Job executed successfully!\n";
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
} finally {
    // Restore email
    $order->email = $originalEmail;
    $order->save();
}
