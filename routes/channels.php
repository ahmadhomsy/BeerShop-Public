<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

/**
 * Admin Real-Time Orders Channel.
 * Strictly restricted to administrators.
 */
Broadcast::channel('admin.orders', function ($user) {
    return $user && $user->role === 'admin';
});

/**
 * Seller Orders Channel.
 * Strictly restricted to the seller who owns the orders or administrators.
 */
Broadcast::channel('seller.orders.{sellerId}', function ($user, $sellerId) {
    if (!$user) {
        return false;
    }
    if ($user->role === 'admin') {
        return true;
    }
    return (int) $user->id === (int) $sellerId && in_array($user->role, ['seller', 'admin']);
});

/**
 * Customer Specific Order Tracking Channel.
 * Strictly restricted to the order owner or administrators.
 */
Broadcast::channel('order.{orderId}', function ($user, $orderId) {
    if (!$user) {
        return false;
    }
    if ($user->role === 'admin') {
        return true;
    }
    $order = \App\Models\Order::find((int) $orderId);
    if (!$order) {
        return false;
    }
    return (int) $user->id === (int) $order->user_id;
});
