<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SandboxOrder;
use App\Services\NlBankGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Throwable;

class SandboxPaymentController extends Controller
{
    public function index(Request $request)
    {
        if (! $request->user()) return redirect()->route('frontend-login');
        $orders = SandboxOrder::where('user_id', $request->user()->id)->orderByDesc('created_at')->paginate(20);

        return response()->view('frontend.sandbox-orders', compact('orders'))->header('Cache-Control', 'no-store');
    }

    public function create(Request $request, Product $product, NlBankGateway $gateway)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:100']]);
        if (! $request->user()) {
            $request->session()->put('url.intended', route('buy-product', [
                'product' => $product,
                'quantity' => $data['quantity'],
            ]));
            return redirect()->route('frontend-login')->with('message', 'Sign in before paying.');
        }
        if ($product->qty < $data['quantity']) return back()->withErrors(['quantity' => 'The requested quantity is unavailable.'])->withInput();
        // Products currently store floating point prices; normalize the saved price to cents.
        $price = number_format((float) $product->sale_price, 2, '.', '');
        if (! preg_match('/\A(\d{1,9})\.(\d{2})\z/D', $price, $parts)) return back()->withErrors(['quantity' => 'This product price cannot be used for sandbox checkout.']);
        $minor = ((int) $parts[1] * 100 + (int) $parts[2]) * (int) $data['quantity'];
        if ($minor < 1 || $minor > 1000000000000) return back()->withErrors(['quantity' => 'The order amount is invalid.']);
        $order = SandboxOrder::create(['id' => (string) Str::uuid(), 'user_id' => $request->user()->id, 'product_id' => $product->id, 'product_name' => $product->proName, 'quantity' => $data['quantity'], 'amount_minor' => $minor, 'currency' => 'USD', 'status' => 'pending']);
        try { $gateway->create($order); } catch (Throwable $e) { report($e); return redirect()->route('sandbox-orders.show', $order->id)->with('payment_error', 'Sandbox checkout is unavailable. You can retry safely.'); }
        return redirect()->route('sandbox-orders.show', $order->id);
    }

    public function show(Request $request, SandboxOrder $order)
    {
        if (! $request->user()) return redirect()->route('frontend-login');
        abort_unless($order->user_id === $request->user()->id, 404);
        $checkoutUrl = $order->status === 'pending' && $order->checkout_url_encrypted ? Crypt::decryptString($order->checkout_url_encrypted) : null;
        return response()->view('frontend.sandbox-order', compact('order', 'checkoutUrl'))->header('Cache-Control', 'no-store');
    }

    public function retry(Request $request, SandboxOrder $order, NlBankGateway $gateway)
    {
        if (! $request->user()) return redirect()->route('frontend-login');
        abort_unless($order->user_id === $request->user()->id, 404);
        if ($order->status !== 'pending' || $order->bank_payment_id) return redirect()->route('sandbox-orders.show', $order->id);
        try { $gateway->create($order); } catch (Throwable $e) { report($e); return back()->with('payment_error', 'Sandbox checkout is unavailable. You can retry safely.'); }
        return redirect()->route('sandbox-orders.show', $order->id);
    }

    public function status(Request $request, SandboxOrder $order, NlBankGateway $gateway)
    {
        if (! $request->user()) return response()->json(['message' => 'Unauthenticated.'], 401);
        abort_unless($order->user_id === $request->user()->id, 404);
        try { $gateway->refresh($order); } catch (Throwable $e) { report($e); return response()->json(['message' => 'Unable to check sandbox payment.'], 503)->header('Cache-Control', 'no-store'); }
        return response()->json(['status' => $order->status])->header('Cache-Control', 'no-store');
    }
}
