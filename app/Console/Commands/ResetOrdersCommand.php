<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderPart;
use App\Models\Product;
use App\Models\User;
use App\Models\InventoryReconciliation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetOrdersCommand extends Command
{
    protected $signature = 'orders:reset-to-50';
    protected $description = 'Deletes all existing orders and seeds exactly 50 fresh realistic orders';

    public function handle(): int
    {
        $this->info('Disabling foreign key checks and clearing all existing order data...');

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        OrderDetail::truncate();
        OrderPart::truncate();
        Order::truncate();
        InventoryReconciliation::truncate();
        if (Schema::hasTable('failed_jobs')) {
            DB::table('failed_jobs')->truncate();
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->info('Existing orders deleted. Seeding 50 realistic test orders...');

        $customer = User::where('email', 'cc@gmail.com')->first() ?? User::where('role', 'user')->first();
        $sellers = User::where('role', 'seller')->get();
        if ($sellers->isEmpty()) {
            $sellers = collect([$customer]);
        }
        $products = Product::take(10)->get();

        if ($products->isEmpty()) {
            $this->error('No products found to attach to orders.');
            return 1;
        }

        $statuses = [
            '0', '0', '0', '0', // with seller (pending)
            '1', '1',           // with delivery corp
            '2',                // with customer
            '3', '3',           // order finished
        ];

        for ($i = 1; $i <= 50; $i++) {
            $status = $statuses[($i - 1) % count($statuses)];
            $seller = $sellers[($i - 1) % count($sellers)];
            $product = $products[($i - 1) % count($products)];

            $qty = rand(1, 3);
            $itemTotal = (float) $product->price * $qty;
            $shipping = 15.0;
            $grandTotal = $itemTotal + $shipping;

            $createdDate = now()->subMinutes(51 - $i);

            $order = Order::create([
                'user_id'    => $customer->id,
                'name'       => "Customer Order #{$i}",
                'email'      => $customer->email,
                'address'    => "Street #{$i}, City Center",
                'phone'      => "099" . str_pad($i, 7, "0", STR_PAD_LEFT),
                'note'       => "Order note for order #{$i}",
                'total'      => $grandTotal,
                'status'     => $status,
                'created_at' => $createdDate,
                'updated_at' => $createdDate,
            ]);

            $orderPart = OrderPart::create([
                'order_id'   => $order->id,
                'seller_id'  => $seller->id,
                'total'      => $itemTotal,
                'quantity'   => $qty,
                'status'     => $status,
                'created_at' => $createdDate,
                'updated_at' => $createdDate,
            ]);

            OrderDetail::create([
                'orderpart_id' => $orderPart->id,
                'product_id'   => $product->id,
                'quantity'     => $qty,
                'price'        => $product->price,
                'created_at'   => $createdDate,
                'updated_at'   => $createdDate,
            ]);
        }

        $this->info('Successfully seeded 50 fresh orders!');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Orders', Order::count()],
                ['Completed Orders (status 3)', Order::where('status', '3')->count()],
                ['Pending Orders (status 0,1,2)', Order::whereIn('status', ['0', '1', '2'])->count()],
                ['Order Parts', OrderPart::count()],
                ['Order Details', OrderDetail::count()],
            ]
        );

        return 0;
    }
}
