@extends('layouts.app')

@section('title', 'Order #'.$order->order_number.' — Moza')
@section('page', 'account.html')

@section('content')
  <main>
    <section class="section">
      <div class="container">
        <a href="{{ route('account.index') }}" class="btn btn-ghost btn-sm mb-3">&larr; Back to my orders</a>

        <div class="section-header" style="text-align:left; align-items:flex-start;">
          <h2>Order #{{ $order->order_number }}</h2>
          <p>
            Placed on {{ $order->created_at->timezone(config('moza.display_timezone'))->format('M j, Y \a\t g:i A') }}
            &nbsp;<span class="badge {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
          </p>
        </div>

        <div class="checkout-layout">
          <div class="card card-content">
            <h3 class="card-title mb-2">Items</h3>
            <div class="cart-items">
              @foreach ($order->items as $item)
              <div class="cart-item" style="grid-template-columns: 70px 1fr auto; padding: 0.75rem 0; border-bottom: 1px solid hsl(var(--border));">
                <div class="cart-item-media" style="width:70px; height:70px;">
                  @if ($item->product)
                  <img src="{{ $item->product->image }}" alt="{{ $item->product_name }}" />
                  @endif
                </div>
                <div class="cart-item-info">
                  @if ($item->product && $item->product->is_active)
                  <a href="{{ route('products.show', $item->product) }}" class="cart-item-title">{{ $item->product_name }}</a>
                  @else
                  <span class="cart-item-title">{{ $item->product_name }}</span>
                  @endif
                  <span class="cart-item-price">{{ \App\Support\Money::format($item->unit_price) }} &times; {{ $item->quantity }}</span>
                </div>
                <span class="cart-item-line-total">{{ \App\Support\Money::format($item->line_total) }}</span>
              </div>
              @endforeach
            </div>

            <h3 class="card-title mt-3 mb-1">Shipping To</h3>
            <p class="form-hint">
              {{ $order->customer_name }} &mdash; {{ $order->phone }}<br />
              {{ $order->address }}, {{ $order->city }}
            </p>
            @if ($order->notes)
            <p class="form-hint">Notes: {{ $order->notes }}</p>
            @endif
          </div>

          <div class="cart-summary card card-content">
            <h3 class="card-title">Order Summary</h3>
            <div class="summary-row">
              <span>Subtotal</span>
              <span>{{ \App\Support\Money::format($order->subtotal) }}</span>
            </div>
            <div class="summary-row">
              <span>Shipping</span>
              <span>{{ (float) $order->shipping > 0 ? \App\Support\Money::format($order->shipping) : 'Free' }}</span>
            </div>
            <div class="summary-row total">
              <span>Total</span>
              <span>{{ \App\Support\Money::format($order->total) }}</span>
            </div>
            <p class="form-hint">Payment: {{ $order->paymentLabel() }}</p>
          </div>
        </div>
      </div>
    </section>
  </main>
@endsection
