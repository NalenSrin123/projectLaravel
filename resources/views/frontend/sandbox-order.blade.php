@extends('frontend.layout')
@section('title', 'Sandbox order')
@section('content')
<main class="container py-5" style="min-height:60vh;max-width:700px">
  <div class="alert alert-warning">Sandbox payment · virtual money only</div>
  <h1>Your order</h1>
  @forelse($order->items as $item)
    <p>{{ $item->product_name }} × {{ $item->quantity }} · ${{ number_format($item->unit_amount_minor * $item->quantity / 100, 2) }}</p>
  @empty
    <p>{{ $order->product_name }} × {{ $order->quantity }}</p>
  @endforelse
  <p>Total: <strong>${{ number_format($order->amount_minor / 100, 2) }}</strong></p>
  <p>Order reference: {{ $order->id }}</p>
  <p id="payment-status" role="status">Payment status: {{ $order->status }}</p>
  @if(session('payment_error'))<div class="alert alert-danger">{{ session('payment_error') }}</div>@endif
  @if($order->status === 'pending' && $checkoutUrl)
    <section class="bank-payment" aria-labelledby="bank-payment-title">
      <h2 id="bank-payment-title">Pay with NL Bank</h2>
      <p>Scan this QR code with your phone camera or the NL Bank scanner, then confirm your virtual payment.</p>
      <div id="bank-payment-qr" class="bank-payment-qr" data-checkout-url="{{ $checkoutUrl }}" role="img" aria-label="NL Bank checkout QR code"></div>
      <p id="bank-payment-qr-error" class="text-danger" role="status" hidden>Unable to display the QR code. Use the payment link below.</p>
      <p class="text-muted">Keep this page open to see the payment status.</p>
      <a class="btn btn-outline-primary" href="{{ $checkoutUrl }}" target="_blank" rel="noopener noreferrer">Pay on this device</a>
    </section>
  @elseif($order->status === 'pending')
    <form method="post" action="{{ route('sandbox-orders.retry', $order->id) }}">@csrf<button class="btn btn-primary">Retry sandbox checkout</button></form>
  @endif
  <p class="mt-3"><a href="{{ route('shop') }}">Back to shop</a></p>
</main>
@if($order->status === 'pending' && $checkoutUrl)
<style>
  .bank-payment { margin: 1.5rem 0; padding: 1.5rem; border: 1px solid #dce4f0; border-radius: 12px; background: #f8fafc; text-align: center; }
  .bank-payment h2 { font-size: 1.35rem; }
  .bank-payment-qr { width: min(280px, 100%); margin: 1rem auto; }
  .bank-payment-qr svg { display: block; width: 100%; height: auto; }
</style>
<script type="module">
  import { renderSVG } from '{{ asset('vendor/uqr/index.mjs') }}';

  const qr = document.getElementById('bank-payment-qr');
  try {
    qr.innerHTML = renderSVG(qr.dataset.checkoutUrl, { ecc: 'M', border: 4 });
  } catch (_) {
    document.getElementById('bank-payment-qr-error').hidden = false;
  }
</script>
<noscript><p class="text-danger text-center">JavaScript is required to display the QR code. Use the payment link above.</p></noscript>
<script>
(() => {
  let timer;
  async function check() {
    if (document.hidden) { timer = setTimeout(check, 5000); return; }
    try {
      const response = await fetch(@json(route('sandbox-orders.status', $order->id)), { credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (response.status === 401) { document.getElementById('payment-status').textContent = 'Session expired. Sign in again to check this order.'; return; }
      if (response.ok) { const data = await response.json(); document.getElementById('payment-status').textContent = 'Payment status: ' + data.status; if (data.status !== 'pending') { location.reload(); return; } }
    } catch (_) { /* The order remains pending; the next check can retry. */ }
    timer = setTimeout(check, 5000);
  }
  timer = setTimeout(check, 5000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) { clearTimeout(timer); check(); } });
})();
</script>
@endif
@endsection
