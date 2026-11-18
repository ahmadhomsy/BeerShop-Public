<?php

namespace App\Console\Commands;

use App\Jobs\SendOrderConfirmationEmailJob;
use App\Models\Order;
use App\Models\OutboxMessage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RelayOutboxMessagesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'outbox:relay {--watch : Run continuously in a daemon loop} {--interval=3 : Poll interval in seconds for watch mode}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Relays pending Outbox messages to RabbitMQ broker guaranteeing zero message loss';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $watch = (bool) $this->option('watch');
        $interval = (int) $this->option('interval');

        $this->info('Starting Transactional Outbox Relay...');

        do {
            $this->processPendingMessages();

            if ($watch) {
                sleep($interval);
            }
        } while ($watch);

        return Command::SUCCESS;
    }

    /**
     * Process a batch of pending messages.
     */
    protected function processPendingMessages(): void
    {
        $messages = OutboxMessage::pending()->limit(50)->get();

        if ($messages->isEmpty()) {
            return;
        }

        $this->info("Found {$messages->count()} pending Outbox messages to relay.");

        foreach ($messages as $message) {
            $message->increment('attempts');

            try {
                if ($message->event_type === 'order.confirmation_email') {
                    $orderId = $message->aggregate_id ?? ($message->payload['order_id'] ?? null);
                    $order = Order::find($orderId);

                    if (!$order) {
                        $this->warn("Order #{$orderId} not found for Outbox message #{$message->id}. Marking as failed.");
                        $message->update([
                            'status'     => OutboxMessage::STATUS_FAILED,
                            'last_error' => 'Associated order not found',
                        ]);
                        continue;
                    }

                    // Dispatch job to RabbitMQ with Publisher Confirms
                    SendOrderConfirmationEmailJob::dispatch($order, $message->id)->onQueue('order_emails');

                    $message->update([
                        'status'       => OutboxMessage::STATUS_PUBLISHED,
                        'published_at' => now(),
                        'last_error'   => null,
                    ]);

                    $this->info("Successfully relayed Outbox message #{$message->id} for Order #{$order->id} to RabbitMQ.");
                }
            } catch (\Throwable $e) {
                $this->error("Failed to relay Outbox message #{$message->id}: " . $e->getMessage());
                Log::warning("Outbox Relay failure for message #{$message->id}: " . $e->getMessage());

                $message->update([
                    'last_error' => $e->getMessage(),
                    'status'     => ($message->attempts >= 5) ? OutboxMessage::STATUS_FAILED : OutboxMessage::STATUS_PENDING,
                ]);
            }
        }
    }
}
