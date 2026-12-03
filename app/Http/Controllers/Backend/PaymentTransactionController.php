<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\SandboxOrder;
use App\Services\NlBankGateway;
use Illuminate\Http\Request;
use Throwable;

class PaymentTransactionController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['status' => 'nullable|in:pending,paid,failed,expired,canceled', 'search' => 'nullable|string|max:100']);
        $orders = SandboxOrder::query()
            ->leftJoin('users', 'users.id', '=', 'sandbox_orders.user_id')
            ->select('sandbox_orders.*', 'users.name as customer_name', 'users.email as customer_email')
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('sandbox_orders.status', $status))
            ->when($data['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('sandbox_orders.id', 'like', "%{$search}%")
                        ->orWhere('sandbox_orders.bank_payment_id', 'like', "%{$search}%")
                        ->orWhere('users.name', 'like', "%{$search}%")
                        ->orWhere('users.email', 'like', "%{$search}%");
                });
            })->orderByDesc('sandbox_orders.created_at')->paginate(20)->withQueryString();

        return view('Backend.payment-transactions', compact('orders'));
    }

    public function refresh(SandboxOrder $order, NlBankGateway $gateway)
    {
        if (! $order->bank_payment_id) {
            return back()->with('payment_error', 'This order does not have a bank payment yet.');
        }
        try {
            $gateway->refresh($order);
        } catch (Throwable $exception) {
            report($exception);
            return back()->with('payment_error', 'Unable to check this payment with NL Bank. Please try again.');
        }

        return back()->with('payment_success', 'Payment status checked: '.$order->status.'.');
    }
}
