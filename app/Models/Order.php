<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'address',
        'phone',
        'note',
        'user_id',
        'total',
        'status',
        'confirmation_email_sent_at',
    ];

    protected $casts = [
        'confirmation_email_sent_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orderParts()
    {
        return $this->hasMany(OrderPart::class);
    }
}
