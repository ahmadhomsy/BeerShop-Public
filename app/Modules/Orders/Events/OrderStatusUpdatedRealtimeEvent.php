<?php

namespace App\Modules\Orders\Events;

use App\Models\Order;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdatedRealtimeEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Order $order;
    public string $newStatus;

    /**
     * Create a new event instance.
     */
    public function __construct(Order $order, string $newStatus)
    {
        $this->order = $order->fresh(['orderParts']) ?? $order->loadMissing('orderParts');
        $this->newStatus = $newStatus;
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'order.status.updated';
    }

    /**
     * Get the channels the event should broadcast on.
     * Broadcasts to customer, administrator, and relevant sellers.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('order.' . $this->order->id),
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
        $statusLabels = [
            '0' => 'With Seller',
            '1' => 'With Delivery Corp',
            '2' => 'With Customer',
            '3' => 'Order Finished',
            'cancelled' => 'Cancelled',
        ];

        return [
            'order_id'       => (int) $this->order->id,
            'order_part_ids' => $this->order->orderParts->pluck('id')->map(fn($id) => (int)$id)->values()->all(),
            'order_parts'    => $this->order->orderParts->map(fn($p) => [
                'id'        => (int) $p->id,
                'seller_id' => (int) $p->seller_id,
                'status'    => (string) $p->status,
            ])->values()->all(),
            'status'         => (string) $this->newStatus,
            'status_label'   => $statusLabels[(string) $this->newStatus] ?? 'Updated',
            'updated_at'     => now()->format('Y-m-d H:i:s'),
        ];
    }
}

