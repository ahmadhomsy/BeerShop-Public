<?php

namespace App\Modules\Products\Contracts;

use Illuminate\Support\Collection;

interface ProductCatalogInterface
{
    /**
     * Get a collection of products by their IDs for checkout and pricing calculations.
     *
     * @param array<int> $productIds
     * @return Collection
     */
    public function getProductsByIds(array $productIds): Collection;

    /**
     * Find single product by ID.
     */
    public function getProductById(int $productId);

    /**
     * Verify whether all provided product IDs exist in the catalog.
     */
    public function validateProductsExist(array $productIds): bool;

    /**
     * Get all categories.
     */
    public function getAllCategories(): Collection;

    /**
     * Get all second categories.
     */
    public function getAllSecondCategories(): Collection;

    /**
     * Get products for a specific seller.
     */
    public function getSellerProducts(int $sellerId): Collection;
}

