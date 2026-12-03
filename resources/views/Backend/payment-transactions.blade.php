@extends('Backend.master')
@section('site-title', 'Admin | Payment Transactions')
@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
  <h4>Payment Transactions</h4>
  <p class="text-muted">NL Bank sandbox orders · virtual payments</p>
  @if(session('payment_success')) <div class="alert alert-success">{{ session('payment_success') }}</div> @endif
  @if(session('payment_error')) <div class="alert alert-danger">{{ session('payment_error') }}</div> @endif
  <div class="card">
    <div class="card-body">
      <form method="get" class="row g-2 mb-3">
        <div class="col-md-5"><input class="form-control" name="search" value="{{ request('search') }}" placeholder="Order, payment ID or customer" aria-label="Search transactions"></div>
        <div class="col-md-3"><select class="form-select" name="status" aria-label="Payment status"><option value="">All statuses</option>@foreach(['pending', 'paid', 'failed', 'expired', 'canceled'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-primary">Filter</button> <a class="btn btn-outline-secondary" href="{{ route('admin.payments.index') }}">Clear</a></div>
      </form>
      <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>Order / Bank ID</th><th>Customer</th><th>Product</th><th>Amount</th><th>Status</th><th>Created / Paid</th><th>Action</th></tr></thead>
        <tbody>@forelse($orders as $order)
          <tr><td>{{ $order->id }}<br><small class="text-muted">{{ $order->bank_payment_id ?: 'No bank payment yet' }}</small></td>
            <td>{{ $order->customer_name }}<br><small>{{ $order->customer_email }}</small></td>
            <td>{{ $order->product_name }} × {{ $order->quantity }}</td>
            <td>{{ $order->currency }} {{ number_format($order->amount_minor / 100, 2) }}</td>
            <td>{{ ucfirst($order->status) }}</td><td>{{ $order->created_at }}<br><small>{{ $order->paid_at ? 'Paid: '.$order->paid_at : '' }}</small></td>
            <td>@if($order->bank_payment_id && $order->status === 'pending')<form method="post" action="{{ route('admin.payments.refresh', $order->id) }}">@csrf<button class="btn btn-sm btn-outline-primary">Check status</button></form>@else — @endif</td></tr>
        @empty<tr><td colspan="7" class="text-center">No transactions found.</td></tr>@endforelse</tbody>
      </table></div>
      <div class="mt-3">{{ $orders->links() }}</div>
    </div>
  </div>
</div>
@endsection
