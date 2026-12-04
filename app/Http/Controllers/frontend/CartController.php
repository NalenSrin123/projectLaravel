<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SandboxOrder;
use App\Services\NlBankGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $cart = $request->session()->get('cart', []);
        $products = Product::whereIn('id', array_keys($cart))->get();
        return view('frontend.cart', compact('cart', 'products'));
    }

    public function add(Request $request, Product $product)
    {
        $data = $request->validate(['quantity' => 'required|integer|min:1|max:100']);
        $cart = $request->session()->get('cart', []);
        $quantity = ($cart[$product->id] ?? 0) + $data['quantity'];
        if ($quantity > 100 || $quantity > $product->qty) return back()->withErrors(['quantity' => 'The requested quantity is unavailable.']);
        $cart[$product->id] = $quantity;
        $request->session()->put('cart', $cart);
        return redirect()->route('cart.index');
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate(['quantity' => 'required|integer|min:1|max:100']);
        $cart = $request->session()->get('cart', []);
        if (! array_key_exists($product->id, $cart)) return redirect()->route('cart.index');
        if ($data['quantity'] > $product->qty) return back()->withErrors(['quantity' => 'The requested quantity is unavailable.']);
        $cart[$product->id] = $data['quantity'];
        $request->session()->put('cart', $cart);
        return back();
    }

    public function remove(Request $request, Product $product)
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[$product->id]);
        $request->session()->put('cart', $cart);
        return back();
    }

    public function checkout(Request $request, NlBankGateway $gateway)
    {
        if (! $request->user()) {
            $request->session()->put('url.intended', route('cart.index'));
            return redirect()->route('frontend-login')->with('message', 'Sign in before paying.');
        }
        $cart = $request->session()->get('cart', []);
        if (! $cart) return redirect()->route('cart.index')->withErrors(['cart' => 'Your cart is empty.']);
        $products = Product::whereIn('id', array_keys($cart))->get();
        if ($products->count() !== count($cart)) return back()->withErrors(['cart' => 'A product is no longer available.']);
        $items = []; $total = 0; $quantity = 0;
        foreach ($products as $product) {
            $count = (int) $cart[$product->id];
            $price = number_format((float) $product->sale_price, 2, '.', '');
            if ($count < 1 || $count > 100 || $count > $product->qty || ! preg_match('/\A(\d{1,9})\.(\d{2})\z/D', $price, $parts)) return back()->withErrors(['cart' => 'Check the quantity and price of each product.']);
            $unit = (int) $parts[1] * 100 + (int) $parts[2];
            $total += $unit * $count; $quantity += $count;
            $items[] = ['product_id' => $product->id, 'product_name' => $product->proName, 'quantity' => $count, 'unit_amount_minor' => $unit];
        }
        if ($total < 1 || $total > 1000000000000) return back()->withErrors(['cart' => 'The order amount is invalid.']);
        $order = DB::transaction(function () use ($request, $items, $total, $quantity) {
            $order = SandboxOrder::create(['id' => (string) Str::uuid(), 'user_id' => $request->user()->id, 'product_id' => null, 'product_name' => 'Cart order', 'quantity' => $quantity, 'amount_minor' => $total, 'currency' => 'USD', 'status' => 'pending']);
            $order->items()->createMany($items);
            return $order;
        });
        $request->session()->forget('cart');
        try { $gateway->create($order); } catch (Throwable $e) { report($e); return redirect()->route('sandbox-orders.show', $order->id)->with('payment_error', 'Sandbox checkout is unavailable. You can retry safely.'); }
        return redirect()->route('sandbox-orders.show', $order->id);
    }
}
