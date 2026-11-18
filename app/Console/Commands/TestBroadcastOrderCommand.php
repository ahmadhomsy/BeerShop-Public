<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\User;
use App\Modules\Orders\Events\OrderCreatedRealtimeEvent;
use Illuminate\Console\Command;

class TestBroadcastOrderCommand extends Command
{
    protected $signature = 'order:broadcast-test {--name=Live Instant Customer} {--total=75.0}';
    protected $description = 'Dispatches a new order and broadcasts OrderCreatedRealtimeEvent to admin.orders';

    public function handle(): int
    {
        $user = User::where('role', 'user')->first() ?? User::first();

        $name = $this->option('name');
        $total = (float) $this->option('total');

        $order = Order::create([
            'user_id' => $user->id,
            'name'    => $name,
            'email'   => $user->email,
            'address' => 'Live Demo Street 101',
            'phone'   => '0555987654',
            'note'    => 'Real-time test order',
            'total'   => $total,
            'status'  => '0',
        ]);

        $this->info("Created Order #{$order->id} for '{$order->name}'. Broadcasting event to private-admin.orders...");

        broadcast(new OrderCreatedRealtimeEvent($order));

        $this->info("Successfully broadcasted OrderCreatedRealtimeEvent! Check /showdash in your browser.");

        return 0;
    }
}

