<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BroadcastingAuthSecurityTest extends TestCase
{
    /**
     * Guest cannot authenticate for any private channel.
     */
    public function test_guest_cannot_authenticate_private_channels(): void
    {
        $response = $this->post('/broadcasting/auth', [
            'channel_name' => 'private-admin.orders',
            'socket_id'    => '1234.5678',
        ]);

        // Unauthenticated guests should receive 403 or redirect to login
        $this->assertTrue(in_array($response->getStatusCode(), [403, 302, 401]));
    }

    /**
     * Regular customer CANNOT subscribe to admin orders channel (403 Forbidden).
     */
    public function test_customer_cannot_subscribe_to_admin_channel(): void
    {
        $customer = User::factory()->create([
            'role' => 'user',
        ]);

        $response = $this->actingAs($customer)->post('/broadcasting/auth', [
            'channel_name' => 'private-admin.orders',
            'socket_id'    => '1234.5678',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Admin CAN subscribe to admin orders channel (200 OK).
     */
    public function test_admin_can_subscribe_to_admin_channel(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($admin)->post('/broadcasting/auth', [
            'channel_name' => 'private-admin.orders',
            'socket_id'    => '1234.5678',
        ]);

        $response->assertStatus(200);
    }

    /**
     * Customer CANNOT subscribe to another customer's order channel (403 Forbidden).
     */
    public function test_customer_cannot_subscribe_to_other_customer_order(): void
    {
        $customer1 = User::factory()->create(['role' => 'user']);
        $customer2 = User::factory()->create(['role' => 'user']);

        $orderOfCustomer2 = Order::create([
            'user_id' => $customer2->id,
            'name'    => 'Customer 2',
            'email'   => 'c2@example.com',
            'address' => 'Test Address',
            'phone'   => '1234567890',
            'note'    => '',
            'total'   => 50.00,
            'status'  => '0',
        ]);

        // Customer 1 tries to listen to Customer 2's order
        $response = $this->actingAs($customer1)->post('/broadcasting/auth', [
            'channel_name' => 'private-order.' . $orderOfCustomer2->id,
            'socket_id'    => '1234.5678',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Customer CAN subscribe to their own order channel (200 OK).
     */
    public function test_customer_can_subscribe_to_own_order(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        $order = Order::create([
            'user_id' => $customer->id,
            'name'    => 'My Order',
            'email'   => 'me@example.com',
            'address' => 'My Address',
            'phone'   => '1234567890',
            'note'    => '',
            'total'   => 75.00,
            'status'  => '0',
        ]);

        $response = $this->actingAs($customer)->post('/broadcasting/auth', [
            'channel_name' => 'private-order.' . $order->id,
            'socket_id'    => '1234.5678',
        ]);

        $response->assertStatus(200);
    }

    /**
     * Admin CAN subscribe to any customer's order channel (200 OK).
     */
    public function test_admin_can_subscribe_to_any_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'user']);

        $order = Order::create([
            'user_id' => $customer->id,
            'name'    => 'Customer Order',
            'email'   => 'cust@example.com',
            'address' => 'Customer Address',
            'phone'   => '1234567890',
            'note'    => '',
            'total'   => 100.00,
            'status'  => '0',
        ]);

        $response = $this->actingAs($admin)->post('/broadcasting/auth', [
            'channel_name' => 'private-order.' . $order->id,
            'socket_id'    => '1234.5678',
        ]);

        $response->assertStatus(200);
    }

    /**
     * Seller CAN subscribe to own seller orders channel (200 OK).
     */
    public function test_seller_can_subscribe_to_own_channel(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);

        $response = $this->actingAs($seller)->post('/broadcasting/auth', [
            'channel_name' => 'private-seller.orders.' . $seller->id,
            'socket_id'    => '1234.5678',
        ]);

        $response->assertStatus(200);
    }

    /**
     * Seller CANNOT subscribe to another seller's channel (403 Forbidden).
     */
    public function test_seller_cannot_subscribe_to_other_seller_channel(): void
    {
        $seller1 = User::factory()->create(['role' => 'seller']);
        $seller2 = User::factory()->create(['role' => 'seller']);

        $response = $this->actingAs($seller1)->post('/broadcasting/auth', [
            'channel_name' => 'private-seller.orders.' . $seller2->id,
            'socket_id'    => '1234.5678',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Customer CANNOT subscribe to seller orders channel (403 Forbidden).
     */
    public function test_customer_cannot_subscribe_to_seller_channel(): void
    {
        $customer = User::factory()->create(['role' => 'user']);
        $seller = User::factory()->create(['role' => 'seller']);

        $response = $this->actingAs($customer)->post('/broadcasting/auth', [
            'channel_name' => 'private-seller.orders.' . $seller->id,
            'socket_id'    => '1234.5678',
        ]);

        $response->assertStatus(403);
    }
}
