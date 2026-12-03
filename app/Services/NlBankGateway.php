<?php

namespace App\Services;

use App\Models\SandboxOrder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class NlBankGateway
{
    private function request()
    {
        $key = config('nlbank.api_key');
        if (! is_string($key) || $key === '') {
            throw new RuntimeException('Sandbox payment is not configured.');
        }
        return Http::withToken($key)->acceptJson()->timeout(12)->connectTimeout(5)->baseUrl(rtrim(config('nlbank.api_url'), '/'));
    }

    public function create(SandboxOrder $order): void
    {
        if ($order->bank_payment_id) return;
        $response = $this->request()->withHeaders(['Idempotency-Key' => 'shop-order-'.$order->id])->post('/api/v1/payment-intents', [
            'amount_minor' => $order->amount_minor, 'currency' => $order->currency,
            'external_order_id' => $order->id, 'description' => 'NL Shopping sandbox order',
        ]);
        if (! $response->successful()) {
            Log::warning('NL Bank rejected checkout creation.', [
                'order_id' => $order->id,
                'http_status' => $response->status(),
                'bank_error_code' => $response->json('error.code'),
            ]);
            throw new RuntimeException('Sandbox checkout is currently unavailable. Please try again.');
        }
        $payment = $response->json();
        $url = $payment['checkout_url'] ?? '';
        $expected = parse_url(config('nlbank.checkout_origin'));
        $actual = is_string($url) ? parse_url($url) : false;
        if (! is_array($actual) || ! is_array($expected) || ($actual['scheme'] ?? '') !== ($expected['scheme'] ?? '') || ($actual['host'] ?? '') !== ($expected['host'] ?? '') || ($actual['port'] ?? null) !== ($expected['port'] ?? null) || isset($actual['user']) || isset($actual['pass']) || ! preg_match('~^/checkout/[a-f0-9]{64}$~D', $actual['path'] ?? '') || isset($actual['query']) || isset($actual['fragment']) || ($payment['external_order_id'] ?? null) !== $order->id || (int) ($payment['amount_minor'] ?? -1) !== $order->amount_minor || ($payment['currency'] ?? null) !== $order->currency || empty($payment['id']) || empty($payment['merchant_id'])) {
            throw new RuntimeException('Sandbox checkout returned an invalid response.');
        }
        $order->update(['bank_payment_id' => $payment['id'], 'bank_merchant_id' => $payment['merchant_id'], 'checkout_url_encrypted' => Crypt::encryptString($url)]);
    }

    public function refresh(SandboxOrder $order): void
    {
        if (! $order->bank_payment_id || $order->status === 'paid') return;
        $response = $this->request()->get('/api/v1/payment-intents/'.$order->bank_payment_id);
        if (! $response->successful()) throw new RuntimeException('Unable to check sandbox payment. Try again shortly.');
        $payment = $response->json();
        if (($payment['id'] ?? null) !== $order->bank_payment_id || ($payment['merchant_id'] ?? null) !== $order->bank_merchant_id || ($payment['external_order_id'] ?? null) !== $order->id || (int) ($payment['amount_minor'] ?? -1) !== $order->amount_minor || ($payment['currency'] ?? null) !== $order->currency) throw new RuntimeException('Sandbox payment details did not match the order.');
        if (($payment['status'] ?? null) === 'succeeded') {
            SandboxOrder::whereKey($order->id)->where('status', 'pending')->update(['status' => 'paid', 'paid_at' => now(), 'updated_at' => now()]);
        } elseif (in_array($payment['status'] ?? null, ['failed', 'expired', 'canceled'], true)) {
            SandboxOrder::whereKey($order->id)->where('status', 'pending')->update(['status' => $payment['status'], 'updated_at' => now()]);
        }
        $order->refresh();
    }
}
