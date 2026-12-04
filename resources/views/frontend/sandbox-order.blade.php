@extends('frontend.layout')
@section('title', 'Sandbox order')
@section('content')
<main class="container checkout-page">
    <a class="checkout-back" href="{{ route('sandbox-orders.index') }}">← My orders</a>
    <h1>{{ $order->status === 'pending' ? 'Order payment' : 'Order details' }}</h1>

    @if (session('payment_error'))
        <p class="alert alert-danger" role="alert">{{ session('payment_error') }}</p>
    @endif

    <div class="checkout-grid">
        <section class="checkout-panel" aria-labelledby="order-summary">
            <h2 id="order-summary">Order summary</h2>
            @forelse ($order->items as $item)
                <p class="checkout-line">
                    <span>{{ $item->product_name }} × {{ $item->quantity }}</span>
                    <strong>${{ number_format($item->unit_amount_minor * $item->quantity / 100, 2) }}</strong>
                </p>
            @empty
                <p>{{ $order->product_name }} × {{ $order->quantity }}</p>
            @endforelse
            <p class="checkout-total"><span>Total</span> <strong>${{ number_format($order->amount_minor / 100, 2) }}</strong></p>
            <p class="checkout-reference"><strong>Order reference</strong><br>{{ $order->id }}</p>
        </section>

        <section class="checkout-panel checkout-payment" aria-labelledby="bank-payment-title">
            <h2 id="bank-payment-title">NL Bank payment</h2>
            <p id="payment-status" class="checkout-status" data-status="{{ $order->status }}" role="status">
                Payment status: {{ ucfirst($order->status) }}
            </p>
            @if ($order->status === 'pending' && $checkoutUrl)
                <p>Scan the QR code with your phone or open checkout on this device.</p>
                <div id="bank-payment-qr" class="bank-payment-qr" data-checkout-url="{{ $checkoutUrl }}" role="img" aria-label="NL Bank checkout QR code"></div>
                <p id="bank-payment-qr-error" class="text-danger" role="status" hidden>Unable to display the QR code. Use the payment link below.</p>
                <noscript><p>Use the payment link below to open NL Bank.</p></noscript>
                <a class="btn btn-primary w-100" href="{{ $checkoutUrl }}" target="_blank" rel="noopener noreferrer">Open NL Bank checkout</a>
                <p class="checkout-note mt-3 mb-0">Virtual money only. Keep this page open to see your payment status update.</p>
            @elseif ($order->status === 'pending')
                <form method="post" action="{{ route('sandbox-orders.retry', $order->id) }}" class="d-grid">
                    @csrf
                    <button class="btn btn-primary">Retry sandbox checkout</button>
                </form>
            @elseif ($order->status === 'paid')
                <p class="mb-0">NL Bank confirmed your payment.</p>
            @else
                <a class="btn btn-outline-primary" href="{{ route('shop') }}">Return to shop</a>
            @endif
        </section>
    </div>
</main>
@if ($order->status === 'pending' && $checkoutUrl)
<script type="module">
  import { renderSVG } from '{{ asset('vendor/uqr/index.mjs') }}';

  const qr = document.getElementById('bank-payment-qr');
  try {
    qr.innerHTML = renderSVG(qr.dataset.checkoutUrl, { ecc: 'M', border: 4 });
  } catch (_) {
    document.getElementById('bank-payment-qr-error').hidden = false;
  }
</script>
<script>
(() => {
  let timer;
  async function check() {
    if (document.hidden) { timer = setTimeout(check, 5000); return; }
    try {
      const response = await fetch(@json(route('sandbox-orders.status', $order->id)), { credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (response.status === 401) { document.getElementById('payment-status').textContent = 'Session expired. Sign in again to check this order.'; return; }
      if (response.ok) { const data = await response.json(); if (data.status !== 'pending') { location.reload(); return; } }
    } catch (_) { /* The order remains pending; the next check can retry. */ }
    timer = setTimeout(check, 5000);
  }
  timer = setTimeout(check, 5000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) { clearTimeout(timer); check(); } });
})();
</script>
@endif
@endsection
