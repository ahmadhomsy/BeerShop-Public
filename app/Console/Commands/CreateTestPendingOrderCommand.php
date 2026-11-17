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
    protected $signature = 'order:create-test-pending';
    protected $description = 'Creates a single pending order for testing real-time WebSocket status updates';

    public function handle(): int
    {
        $user = User::where('email', 'cc@gmail.com')->first() ?? User::where('role', 'user')->first();
        $seller = User::where('email', 'bb@gmail.com')->first() ?? User::where('role', 'seller')->first();
        $product = Product::first();
        $price = $product ? (float) $product->price : 45.0;

        $order = Order::create([
            'user_id' => $user->id,
            'name'    => 'Realtime Test Order ' . time(),
            'email'   => $user->email,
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

        $this->line("ORDER_CREATED:{$order->id}:{$part->id}");

        return 0;
    }
}
