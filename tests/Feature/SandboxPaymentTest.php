<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SandboxOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SandboxPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_is_paid_only_after_server_verifies_matching_bank_payment(): void
    {
        config(['nlbank.api_url' => 'https://bank.test', 'nlbank.checkout_origin' => 'https://checkout.test', 'nlbank.api_key' => 'test-key']);
        $user = User::factory()->create(['profile' => 'fake.png']);
        $product = Product::create(['user_id' => $user->id, 'cate_id' => 1, 'proName' => 'Test product', 'regular_price' => 20, 'sale_price' => 12.5, 'qty' => 5, 'color' => 'black', 'size' => 'M', 'thumbnail' => 'x.png', 'description' => 'Example', 'views' => 0]);
        $orderId = null;
        $verifiedAmount = 1;
        Http::fake(function ($request) use (&$orderId, &$verifiedAmount) {
            if ($request->method() === 'POST') {
                $orderId = $request['external_order_id'];
                return Http::response(['id' => 'intent-1', 'merchant_id' => 'merchant-1', 'external_order_id' => $orderId, 'amount_minor' => $request['amount_minor'], 'currency' => 'USD', 'checkout_url' => 'https://checkout.test/checkout/'.str_repeat('a', 64)], 201);
            }
            return Http::response(['id' => 'intent-1', 'merchant_id' => 'merchant-1', 'external_order_id' => $orderId, 'amount_minor' => $verifiedAmount, 'currency' => 'USD', 'status' => 'succeeded']);
        });
        $this->actingAs($user)->post(route('buy-product-submit', $product->id), ['quantity' => 2])->assertRedirect();
        $order = SandboxOrder::firstOrFail();
        $this->assertSame(2500, $order->amount_minor);
        $this->assertSame('pending', $order->status);
        $this->actingAs($user)->get(route('sandbox-orders.show', $order->id))->assertOk()->assertSee('Open NL Bank checkout');
        $this->actingAs($user)->get(route('sandbox-orders.index'))->assertOk()->assertSee($order->product_name);
        $this->actingAs($user)->getJson(route('sandbox-orders.status', $order->id))->assertStatus(503);
        $this->assertSame('pending', $order->fresh()->status);
        $verifiedAmount = 2500;
        $this->actingAs($user)->getJson(route('sandbox-orders.status', $order->id))->assertOk()->assertJsonPath('status', 'paid');
        $this->assertSame('paid', $order->fresh()->status);
        $other = User::factory()->create(['profile' => 'fake.png']);
        $this->actingAs($other)->get(route('sandbox-orders.index'))->assertOk()->assertDontSee($order->product_name);
        $this->actingAs($other)->get(route('sandbox-orders.show', $order->id))->assertNotFound();
        $this->actingAs($other)->getJson(route('sandbox-orders.status', $order->id))->assertNotFound();
    }

    public function test_failed_gateway_leaves_pending_order_with_safe_retry(): void
    {
        config(['nlbank.api_url' => 'https://bank.test', 'nlbank.checkout_origin' => 'https://checkout.test', 'nlbank.api_key' => 'test-key']);
        $user = User::factory()->create(['profile' => 'fake.png']);
        $product = Product::create(['user_id' => $user->id, 'cate_id' => 1, 'proName' => 'Test', 'regular_price' => 10, 'sale_price' => 10, 'qty' => 1, 'color' => 'black', 'size' => 'M', 'thumbnail' => 'x.png', 'description' => 'Example', 'views' => 0]);
        Http::fake(['*' => Http::response([], 503)]);
        $this->actingAs($user)->post(route('buy-product-submit', $product->id), ['quantity' => 1])->assertRedirect();
        $order = SandboxOrder::firstOrFail();
        $this->assertSame('pending', $order->status);
        Http::assertSent(fn ($request) => $request->hasHeader('Idempotency-Key', 'shop-order-'.$order->id));
        $this->actingAs($user)->post(route('sandbox-orders.retry', $order->id))->assertRedirect();
        $this->assertDatabaseCount('sandbox_orders', 1);
    }
}
