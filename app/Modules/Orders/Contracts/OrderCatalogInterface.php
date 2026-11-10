<?php

namespace App\Modules\Orders\Contracts;

use Illuminate\Support\Collection;

interface OrderCatalogInterface
{
    /**
     * Get total earnings for a seller from completed orders.
     */
    public function getSellerEarnings(int $sellerId): float;

    /**
     * Get count of orders associated with a seller.
     */
    public function getSellerOrdersCount(int $sellerId): int;

    /**
     * Get paginated orders for a specific seller.
     */
    public function getSellerOrderParts(int $sellerId, int $perPage = 10);
}