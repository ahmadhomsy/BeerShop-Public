<?php

namespace App\Modules\Users\Contracts;

use Illuminate\Support\Collection;

interface UserProviderInterface
{
    /**
     * Get a user's safe public data by ID.
     */
    public function getUserById(int $userId): ?array;

    /**
     * Get multiple users by IDs as a Collection keyed by ID.
     */
    public function getUsersByIds(array $userIds): Collection;

    /**
     * Check if a specific user has the admin role.
     */
    public function isAdmin(int $userId): bool;

    /**
     * Get all sellers.
     */
    public function getSellers(): Collection;
}