@extends('frontend.layout')

@section('title', 'Checkout | NL Shopping')
@section('content')
@php
    $maxQuantity = min(100, (int) $product->qty);
    $selectedQuantity = min(max(1, (int) old('quantity', $quantity)), max(1, $maxQuantity));
    $unitCents = (int) round((float) $product->sale_price * 100);
@endphp
<main class="container checkout-page">
    <a class="checkout-back" href="{{ route('product', $product->id) }}">← Back to product</a>
    <h1>Checkout</h1>

    @if (session('message'))
        <p class="alert alert-info" role="status">{{ session('message') }}</p>
    @endif
    @if ($errors->any())
        <p class="alert alert-danger" role="alert">{{ $errors->first() }}</p>
    @endif

    <form class="checkout-grid" method="post" action="{{ route('buy-product-submit', $product->id) }}">
        @csrf
        <section class="checkout-panel" aria-labelledby="checkout-item">
            <h2 id="checkout-item">Your item</h2>
            <div class="checkout-item">
                @if (filled($product->thumbnail))
                    <img src="{{ asset('images/' . $product->thumbnail) }}" width="88" height="112" alt="">
                @endif
                <div>
                    <h3>{{ $product->proName }}</h3>
                    @if (filled($product->color))
                        <p class="text-muted mb-2">{{ $product->color }}</p>
                    @endif
                    <p class="mb-0">
                        <strong>${{ number_format($unitCents / 100, 2) }}</strong>
                        @if ($discountAmount > 0)
                            <del class="text-muted ms-1">${{ number_format($product->regular_price, 2) }}</del>
                        @endif
                    </p>
                </div>
            </div>
            @if ($maxQuantity > 0)
                <label for="quantity" class="form-label fw-semibold">Quantity</label>
                <input id="quantity" class="form-control checkout-quantity" name="quantity" type="number" min="1" max="{{ $maxQuantity }}" value="{{ $selectedQuantity }}" required>
            @else
                <p class="mb-0 fw-semibold">Out of stock</p>
            @endif
        </section>

        <section class="checkout-panel" aria-labelledby="checkout-summary">
            <h2 id="checkout-summary">Order summary</h2>
            <p class="checkout-total"><span>Total</span> <output id="checkout-total" for="quantity" data-unit-cents="{{ $unitCents }}">${{ number_format(($maxQuantity > 0 ? $unitCents * $selectedQuantity : 0) / 100, 2) }}</output></p>
            <p class="checkout-note">NL Bank sandbox uses virtual money. @guest You’ll need to sign in before paying. @endguest</p>
            <div class="d-grid gap-2">
                <button class="btn btn-primary" type="submit" @disabled($maxQuantity < 1)>Continue to NL Bank</button>
                <button class="btn btn-outline-primary" type="submit" formaction="{{ route('cart.add', $product->id) }}" @disabled($maxQuantity < 1)>Add to cart</button>
            </div>
        </section>
    </form>
</main>
@if ($maxQuantity > 0)
<script>
    const checkoutQuantity = document.getElementById('quantity');
    const checkoutTotal = document.getElementById('checkout-total');
    const checkoutCurrency = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });

    checkoutQuantity.addEventListener('input', () => {
        checkoutTotal.value = checkoutQuantity.validity.valid
            ? checkoutCurrency.format(checkoutQuantity.valueAsNumber * Number(checkoutTotal.dataset.unitCents) / 100)
            : '—';
    });
</script>
@endif
@endsection
