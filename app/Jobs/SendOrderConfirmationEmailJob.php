<?php

namespace App\Jobs;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\OutboxMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendOrderConfirmationEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Order $order;
    public ?int $outboxId = null;
    public string $correlationId ;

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
    public function __construct(Order $order, ?int $outboxId = null, string $correlationId)
    {
        $this->order = $order;
        $this->outboxId = $outboxId;
        $this->onQueue('order_emails');
        $this->correlationId=$correlationId;
        Log::info('Job Created',['correlation_id'=>$correlationId]);
    }
    /**
     * Execute the job with Idempotency and Deduplication safeguards.
     */
    public function handle(): void
    {
        Log::info('Job Started',[
            'correlation_id'=>$this->correlationId
        ]);
        Log::withContext([
        'correlation_id' => $this->correlationId,
        'order_id'       => $this->order->id,
        'job'            => self::class,
        ]);
        Log::info("Processing confirmation email for Order #{$this->order->id} (Attempt {$this->attempts()})");

        // Fresh instance with relationships
        $order = Order::with(['orderParts.orderDetails.product', 'user'])->find($this->order->id);

        if (!$order) {
            Log::warning("Order #{$this->order->id} not found when attempting to send email. Aborting job.");
            return;
        }

        // 1. Idempotency Check (Deduplication)
        // If the confirmation email has already been dispatched/sent for this order, skip duplicate delivery!
        if ($order->confirmation_email_sent_at !== null) {
            Log::info("[Deduplication] Confirmation email was already delivered for Order #{$order->id} at {$order->confirmation_email_sent_at}. Skipping redundant send.");

            if ($this->outboxId) {
                OutboxMessage::where('id', $this->outboxId)->update([
                    'status'       => OutboxMessage::STATUS_PUBLISHED,
                    'published_at' => now(),
                ]);
            }
            return;
        }

        // 2. Concurrency Control (Atomic Lock)
        // Ensure that even if duplicate queue workers pick up the same job, only one can execute
        $lockKey = "order_email_lock_{$order->id}";
        $lock = Cache::lock($lockKey, 30);

        if (!$lock->get()) {
            Log::warning("[Deduplication] Concurrent email delivery in progress for Order #{$order->id}. Skipping redundant attempt.");
            return;
        }

        try {
            // 3. Deliver to local Mailpit (for local test inspection and Docker UI at http://localhost:8025)
            try {
                Mail::mailer('mailpit')->to($order->email)->send(new OrderConfirmationMail($order));
                Log::info("Successfully mirrored order confirmation email to Mailpit for Order #{$order->id}");
            } catch (\Throwable $e) {
                Log::warning("Mailpit mirroring skipped: " . $e->getMessage());
            }

            // 4. Deliver via Real Gmail SMTP (external SMTP delivery)
            try {
                Mail::mailer('smtp')->to($order->email)->send(new OrderConfirmationMail($order));
                Log::info("Successfully sent real order confirmation email via Gmail SMTP for Order #{$order->id} to {$order->email}");
            } catch (\Throwable $e) {
                Log::error("Failed to deliver confirmation email via primary Gmail SMTP: " . $e->getMessage());
                throw $e;
            }

            // 5. Mark email timestamp on the order to guarantee Idempotency
            $order->update([
                'confirmation_email_sent_at' => now(),
            ]);

            // 6. Update OutboxMessage status if associated with Outbox record
            if ($this->outboxId) {
                OutboxMessage::where('id', $this->outboxId)->update([
                    'status'       => OutboxMessage::STATUS_PUBLISHED,
                    'published_at' => now(),
                ]);
            }
        } finally {
            $lock->release();
        }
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

        if ($this->outboxId) {
            OutboxMessage::where('id', $this->outboxId)->update([
                'status'     => OutboxMessage::STATUS_FAILED,
                'last_error' => $exception ? $exception->getMessage() : 'Max tries reached',
            ]);
        }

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
