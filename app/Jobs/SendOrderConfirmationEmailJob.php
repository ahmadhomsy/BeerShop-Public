<?php

namespace App\Jobs;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendOrderConfirmationEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Order $order;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     *
     * @var array<int>|int
     */
    public array $backoff = [5, 15, 30];

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public int $timeout = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
        $this->onQueue('order_emails');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info("Processing confirmation email for Order #{$this->order->id} (Attempt {$this->attempts()})");

        // Fresh instance with relationships
        $order = Order::with(['orderParts.orderDetails.product', 'user'])->find($this->order->id);

        if (!$order) {
            Log::warning("Order #{$this->order->id} not found when attempting to send email. Aborting job.");
            return;
        }

        Mail::to($order->email)->send(new OrderConfirmationMail($order));

        Log::info("Successfully sent order confirmation email for Order #{$order->id} to {$order->email}");
    }

    /**
     * Handle a job failure after all retries are exhausted.
     * The message will be routed to Dead Letter Queue (DLQ).
     */
    public function failed(?Throwable $exception): void
    {
        Log::error("SendOrderConfirmationEmailJob permanently failed for Order #{$this->order->id}. Moving to DLQ.", [
            'order_id' => $this->order->id,
            'email'    => $this->order->email,
            'error'    => $exception ? $exception->getMessage() : 'Unknown error',
        ]);

        try {
            \Illuminate\Support\Facades\Queue::connection('rabbitmq')->pushRaw(json_encode([
                'failed_at' => now()->toISOString(),
                'order_id'  => $this->order->id,
                'email'     => $this->order->email,
                'job'       => static::class,
                'attempts'  => $this->attempts(),
                'exception' => $exception ? $exception->getMessage() : 'Max tries reached',
            ]), 'order_emails_dlq');
            Log::info("Successfully pushed permanently failed job for Order #{$this->order->id} to order_emails_dlq.");
        } catch (\Throwable $e) {
            Log::error("Could not push failed job to DLQ: " . $e->getMessage());
        }
    }
}

