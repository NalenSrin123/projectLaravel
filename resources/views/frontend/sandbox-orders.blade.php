@extends('frontend.layout')
@section('title', 'My sandbox orders')
@section('content')
<main class="container py-5" style="min-height:60vh;max-width:900px">
  <h1>My sandbox orders</h1>
  <p>Virtual payments only. Open an order to check its latest payment status.</p>
  @forelse($orders as $order)
    <article class="border rounded p-3 mb-3">
      <h2 class="h5">{{ $order->product_name }} × {{ $order->quantity }}</h2>
      <p>${{ number_format($order->amount_minor / 100, 2) }} · {{ $order->status }}</p>
      <a href="{{ route('sandbox-orders.show', $order->id) }}">View order</a>
    </article>
  @empty
    <p>No sandbox orders yet.</p>
  @endforelse
  {{ $orders->links() }}
</main>
@endsection
