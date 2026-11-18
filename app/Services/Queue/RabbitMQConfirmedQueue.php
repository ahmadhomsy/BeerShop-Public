<?php

namespace App\Services\Queue;

use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Exception\AMQPRuntimeException;
use VladimirYuldashev\LaravelQueueRabbitMQ\Queue\RabbitMQQueue;
use Illuminate\Support\Facades\Log;

class RabbitMQConfirmedQueue extends RabbitMQQueue
{
    protected bool $lastPublishNacked = false;

    /**
     * Create channel and put it into Publisher Confirms mode.
     */
    protected function createChannel(): AMQPChannel
    {
        $channel = parent::createChannel();

        // 1. Enable AMQP Publisher Confirms mode
        $channel->confirm_select();

        // 2. Register callbacks for broker ACK / NACK
        $channel->set_nack_handler(function ($message) {
            $this->lastPublishNacked = true;
            Log::error("[RabbitMQ Publisher Confirms] Broker returned NACK for message!");
        });

        $channel->set_ack_handler(function ($message) {
            $this->lastPublishNacked = false;
        });

        return $channel;
    }

    /**
     * Publish basic message and synchronously wait for RabbitMQ ACK.
     */
    protected function publishBasic($msg, $exchange = '', $destination = '', $mandatory = false, $immediate = false, $ticket = null): void
    {
        $this->lastPublishNacked = false;

        parent::publishBasic($msg, $exchange, $destination, $mandatory, $immediate, $ticket);

        // Wait up to 5 seconds for broker confirmation (basic.ack)
        $channel = $this->getChannel();
        $channel->wait_for_pending_acks(5.0);

        if ($this->lastPublishNacked) {
            throw new AMQPRuntimeException("Message was rejected by RabbitMQ broker (NACK received during Publisher Confirms).");
        }
    }
}
