<?php

use App\Mail\OrderCompletedMail;
use App\Mail\OrderCreatedMail;
use App\Models\Basket;
use App\Models\Price;
use App\Models\Service;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('registers, logs in, and logs out with sanctum tokens', function (): void {
    $registerResponse = $this->postJson('/api/register', [
        'name' => 'Test User',
        'email' => 'user@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])
        ->assertCreated()
        ->assertJsonPath('data.email', 'user@example.com')
        ->assertJsonPath('data.role', 'user')
        ->assertJsonStructure(['data' => ['id', 'name', 'email', 'role', 'created_at'], 'token']);

    $this->withToken($registerResponse->json('token'))
        ->postJson('/api/logout')
        ->assertNoContent();

    $this->postJson('/api/login', [
        'email' => 'user@example.com',
        'password' => 'password123',
    ])
        ->assertOk()
        ->assertJsonStructure(['data' => ['id', 'name', 'email', 'role', 'created_at'], 'token']);
});

it('creates an order from the basket and lets an admin complete it with accounts', function (): void {
    Mail::fake();

    $user = User::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);
    $service = Service::query()->create([
        'name' => 'Netflix',
        'description' => 'Shared Netflix premium account subscription.',
        'tag' => 'streaming',
    ]);
    $subscription = Subscription::query()->create([
        'name' => 'Premium Shared',
        'service_id' => $service->id,
        'VPN' => 'global',
        'account_type' => 'shared',
    ]);
    $price = Price::query()->create([
        'subscription_id' => $subscription->id,
        'duration' => '1 month',
        'price' => 9.99,
    ]);

    Basket::query()->create([
        'user_id' => $user->id,
        'price_id' => $price->id,
        'quantity' => 2,
    ]);

    $orderResponse = $this->withToken($user->createToken('token')->plainTextToken)
        ->postJson('/api/orders')
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.ordered_items.0.quantity', 2);

    $this->assertDatabaseMissing('baskets', [
        'user_id' => $user->id,
        'price_id' => $price->id,
    ]);

    Mail::assertSent(OrderCreatedMail::class);

    $adminToken = $admin->createToken('token')->plainTextToken;
    $this->app['auth']->forgetGuards();

    $this->flushHeaders()
        ->withHeader('Authorization', "Bearer {$adminToken}")
        ->postJson("/api/orders/{$orderResponse->json('data.id')}/complete", [
            'accounts' => [
                [
                    'email' => 'shared-login@example.com',
                    'password' => 'secret123',
                    'link' => 'https://service.example.com/login',
                    'profile' => 'Profile 1',
                    'pin_code' => '1234',
                ],
            ],
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'finished')
        ->assertJsonPath('data.accounts.0.email', 'shared-login@example.com');

    Mail::assertSent(OrderCompletedMail::class);
});
