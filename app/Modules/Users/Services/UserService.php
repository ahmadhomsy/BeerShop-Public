<?php

namespace App\Modules\Users\Services;

use App\Models\User;
use App\Modules\Users\Contracts\UserProviderInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class UserService implements UserProviderInterface
{
    /**
     * Authenticate user and return JWT token and user info.
     */
    public function login(array $credentials): ?array
    {
        if (!$token = auth('api')->attempt($credentials)) {
            return null;
        }

        $user = auth('api')->user();

        return [
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user'       => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ],
        ];
    }

    /**
     * Register a new user and generate token.
     */
    public function register(array $data): array
    {
        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => $data['role'] ?? 'user',
        ]);

        $token = auth('api')->login($user);

        return [
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
            'user'       => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ],
        ];
    }

    /**
     * Invalidate current token (logout).
     */
    public function logout(): void
    {
        auth('api')->logout();
    }

    /**
     * Get current authenticated user profile.
     */
    public function profile(): ?User
    {
        return auth('api')->user();
    }

    /**
     * UserProviderInterface: Get user by ID.
     */
    public function getUserById(int $userId): ?array
    {
        $user = User::select(['id', 'name', 'email', 'role'])->find($userId);
        return $user ? $user->toArray() : null;
    }

    /**
     * UserProviderInterface: Get multiple users by IDs.
     */
    public function getUsersByIds(array $userIds): Collection
    {
        return User::select(['id', 'name', 'email', 'role'])
            ->whereIn('id', $userIds)
            ->get()
            ->keyBy('id');
    }

    /**
     * UserProviderInterface: Check if user is admin.
     */
    public function isAdmin(int $userId): bool
    {
        $user = User::select(['id', 'role'])->find($userId);
        return $user ? ($user->role === 'admin') : false;
    }

    /**
     * UserProviderInterface: Get all sellers.
     */
    public function getSellers(): Collection
    {
        return User::select(['id', 'name', 'email', 'role'])
            ->where('role', 'seller')
            ->get();
    }
}
