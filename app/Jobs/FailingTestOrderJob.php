<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Throwable;

class FailingTestOrderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Order $order;
    public int $tries = 1;

    public function __construct(Order $order)
    {
        $this->order = $order;
        $this->onQueue('order_emails');
    }

    public function handle(): void
    {
        Log::warning("FailingTestOrderJob simulating mail server down for Order #{$this->order->id}");
        throw new \RuntimeException("Simulated Unrecoverable Mail Transport Failure for DLQ proof");
    }

    public function failed(?Throwable $exception): void
    {
        Log::error("FailingTestOrderJob permanently failed. Routing to order_emails_dlq.");
        Queue::connection('rabbitmq')->pushRaw(json_encode([
            'failed_at' => now()->toISOString(),
            'order_id'  => $this->order->id,
            'email'     => $this->order->email,
            'job'       => static::class,
            'error'     => $exception ? $exception->getMessage() : 'Simulated failure',
        ]), 'order_emails_dlq');
    }
}

