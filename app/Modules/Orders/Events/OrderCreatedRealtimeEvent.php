<?php

namespace App\Modules\Orders\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderCreatedRealtimeEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Order $order;

    /**
     * Create a new event instance.
     */
    public function __construct(Order $order)
    {
        $this->order = $order->loadMissing(['orderParts.orderDetails.product', 'user']);
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'order.created';
    }

    /**
     * Get the channels the event should broadcast on.
     * Broadcasts to administrators and all sellers involved in this order.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('admin.orders'),
        ];

        foreach ($this->order->orderParts as $part) {
            if ($part->seller_id) {
                $channels[] = new PrivateChannel('seller.orders.' . $part->seller_id);
            }
        }

        return $channels;
    }

    /**
     * Data to broadcast with the event.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $quantity = 0;
        $orderPartsData = [];
        foreach ($this->order->orderParts as $part) {
            $details = [];
            foreach ($part->orderDetails as $detail) {
                $quantity += (int) $detail->quantity;
                $details[] = [
                    'product_id'   => $detail->product_id,
                    'product_name' => $detail->product ? $detail->product->name : 'Product',
                    'quantity'     => (int) $detail->quantity,
                    'price'        => (float) $detail->price,
                ];
            }
            $orderPartsData[] = [
                'id'        => $part->id,
                'seller_id' => $part->seller_id,
                'total'     => (float) $part->total,
                'quantity'  => (int) $part->quantity,
                'status'    => (string) $part->status,
                'details'   => $details,
            ];
        }

        return [
            'id'           => $this->order->id,
            'name'         => $this->order->name,
            'email'        => $this->order->email,
            'address'      => $this->order->address,
            'phone'        => $this->order->phone,
            'note'         => $this->order->note ?? '',
            'total'        => (float) $this->order->total,
            'status'       => (string) $this->order->status,
            'status_label' => match ((string) $this->order->status) {
                '0'     => 'with seller',
                '1'     => 'with driver corporation',
                '2'     => 'with costemer',
                '3'     => 'orderfinished',
                default => 'pending',
            },
            'quantity'     => $quantity,
            'order_parts'  => $orderPartsData,
            'created_at'   => $this->order->created_at ? $this->order->created_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
        ];
    }
}

