@extends('frontend.layout')

@section('title', 'Your cart')
@section('content')
<main class="container checkout-page">
    <a class="checkout-back" href="{{ route('shop') }}">← Continue shopping</a>
    <h1>Your cart</h1>

    @if ($errors->any())
        <p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>
    @endif

    @if ($products->isEmpty())
        <div class="checkout-panel">
            <p class="mb-0">Your cart is empty.</p>
        </div>
    @else
        <div class="checkout-grid">
            <div class="checkout-panel">
                <h2>Your items</h2>
                @foreach ($products as $product)
                    <article class="checkout-cart-item">
                        <div class="checkout-item">
                            @if (filled($product->thumbnail))
                                <img src="{{ asset('images/' . $product->thumbnail) }}" width="64" height="80" alt="">
                            @endif
                            <div>
                                <h3>{{ $product->proName }}</h3>
                                <p class="text-muted mb-0">${{ number_format($product->sale_price, 2) }} each</p>
                            </div>
                        </div>
                        <form method="post" action="{{ route('cart.update', $product->id) }}" class="d-flex flex-wrap align-items-center gap-2">
                            @csrf
                            <label for="quantity-{{ $product->id }}">Quantity</label>
                            <input id="quantity-{{ $product->id }}" name="quantity" type="number" min="1" max="100" value="{{ $cart[$product->id] }}" class="form-control checkout-quantity" required>
                            <button class="btn btn-outline-primary">Update</button>
                            <button class="btn btn-outline-danger" formaction="{{ route('cart.remove', $product->id) }}" formnovalidate>Remove</button>
                        </form>
                    </article>
                @endforeach
            </div>
            <section class="checkout-panel" aria-labelledby="cart-summary">
                <h2 id="cart-summary">Order summary</h2>
                <p class="checkout-total">
                    <span>Total</span>
                    <strong>${{ number_format($products->sum(fn ($product) => round((float) $product->sale_price, 2) * $cart[$product->id]), 2) }}</strong>
                </p>
                <p class="checkout-note">Pay for all items in one NL Bank sandbox payment. @guest You’ll need to sign in before paying. @endguest</p>
                <form method="post" action="{{ route('cart.checkout') }}" class="d-grid">
                    @csrf
                    <button class="btn btn-primary">Continue to NL Bank</button>
                </form>
            </section>
        </div>
    @endif
</main>
@endsection
