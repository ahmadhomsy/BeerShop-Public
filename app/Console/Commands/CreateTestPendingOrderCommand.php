<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderPart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Console\Command;

class CreateTestPendingOrderCommand extends Command
{
    protected $signature = 'order:create-test-pending {email?}';
    protected $description = 'Creates a single pending order for testing real-time WebSocket status updates';

    public function handle(): int
    {
        $user = User::where('email', 'cc@gmail.com')->first() ?? User::where('role', 'user')->first();
        $seller = User::where('email', 'bb@gmail.com')->first() ?? User::where('role', 'seller')->first();
        $product = Product::first();
        $price = $product ? (float) $product->price : 45.0;

        $targetEmail = $this->argument('email') ?: ($user ? $user->email : 'king.raptor.ready.to.takeoff@gmail.com');

        $order = Order::create([
            'user_id' => $user ? $user->id : 1,
            'name'    => 'Realtime Test Order ' . time(),
            'email'   => $targetEmail,
            'address' => '123 Live Street',
            'phone'   => '0555112233',
            'total'   => $price,
            'status'  => '0',
            'note'    => 'Real-time test order',
        ]);

        $part = OrderPart::create([
            'order_id'  => $order->id,
            'seller_id' => $seller->id,
            'total'     => $price,
            'quantity'  => 1,
            'status'    => '0',
        ]);

        if ($product) {
            OrderDetail::create([
                'orderpart_id' => $part->id,
                'product_id'   => $product->id,
                'quantity'     => 1,
                'price'        => $price,
            ]);
        }

        // Dispatch async email via RabbitMQ
        \App\Jobs\SendOrderConfirmationEmailJob::dispatch($order)->onQueue('order_emails');

        // Broadcast to Admin Real-time
        try {
            broadcast(new \App\Modules\Orders\Events\OrderCreatedRealtimeEvent($order));
        } catch (\Throwable $e) {}

        $this->line("ORDER_CREATED:{$order->id}:{$part->id}");

        return 0;
    }
}
