<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OutboxMessage extends Model
{
    use HasFactory;

    public const STATUS_PENDING   = 'pending';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_FAILED    = 'failed';

    protected $fillable = [
        'event_type',
        'aggregate_type',
        'aggregate_id',
        'payload',
        'status',
        'attempts',
        'last_error',
        'published_at',
    ];

    protected $casts = [
        'payload'      => 'array',
        'attempts'     => 'integer',
        'published_at' => 'datetime',
    ];

    /**
     * Scope to fetch messages ready for relay to broker.
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING)
                     ->orWhere(function ($q) {
                         $q->where('status', self::STATUS_FAILED)
                           ->where('attempts', '<', 5);
                     })
                     ->orderBy('id', 'asc');
    }
}
