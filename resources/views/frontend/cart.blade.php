@extends('frontend.layout')
@section('title', 'Your cart')
@section('content')
<main class="container py-5" style="min-height:60vh;max-width:900px">
  <h1>Your cart</h1>
  <p>Review your products before paying once with NL Bank sandbox.</p>
  @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
  @forelse($products as $product)
    <article class="border rounded p-3 mb-3">
      <h2 class="h5">{{ $product->proName }}</h2>
      <p>${{ number_format($product->sale_price, 2) }} each</p>
      <form method="post" action="{{ route('cart.update', $product->id) }}" class="d-flex align-items-center gap-2">@csrf
        <label for="quantity-{{ $product->id }}">Quantity</label>
        <input id="quantity-{{ $product->id }}" name="quantity" type="number" min="1" max="100" value="{{ $cart[$product->id] }}" class="form-control" style="max-width:100px" required>
        <button class="btn btn-outline-primary">Update</button>
        <button class="btn btn-outline-danger" formaction="{{ route('cart.remove', $product->id) }}" formnovalidate>Remove</button>
      </form>
    </article>
  @empty<p>Your cart is empty.</p>@endforelse
  @if($products->isNotEmpty())
    <p><strong>Total: ${{ number_format($products->sum(fn($product) => round((float) $product->sale_price, 2) * $cart[$product->id]), 2) }}</strong></p>
    <form method="post" action="{{ route('cart.checkout') }}">@csrf<button class="btn btn-primary">Continue to payment</button></form>
  @endif
  <p class="mt-3"><a href="{{ route('shop') }}">Continue shopping</a></p>
</main>
@endsection
