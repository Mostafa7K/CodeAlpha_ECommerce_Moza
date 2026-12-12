@extends('layouts.app')

@section('title', 'My Account — Moza')
@section('page', 'account.html')

@section('content')
  <main>
    <section class="section">
      <div class="container">
        <div class="section-header" style="text-align:left; align-items:flex-start;">
          <h2>My Account</h2>
          <p>Your details and every order you have placed with Moza.</p>
        </div>

        <div class="card admin-section-card">
          <div class="card-header">
            <h3 class="card-title">Your Details</h3>
          </div>
          <div class="card-content">
            <div class="product-meta-list">
              <div class="product-meta-item">
                <span class="product-meta-label">Name</span>
                <span class="product-meta-value">{{ $user->name }}</span>
              </div>
              <div class="product-meta-item">
                <span class="product-meta-label">Email</span>
                <span class="product-meta-value">{{ $user->email }}</span>
              </div>
              <div class="product-meta-item">
                <span class="product-meta-label">Phone</span>
                <span class="product-meta-value">{{ $user->phone ?: 'Added at your first checkout' }}</span>
              </div>
              <div class="product-meta-item">
                <span class="product-meta-label">Member Since</span>
                <span class="product-meta-value">{{ $user->created_at->timezone(config('moza.display_timezone'))->format('M j, Y') }}</span>
              </div>
            </div>
          </div>
        </div>

        <div class="card admin-section-card">
          <div class="card-header">
            <h3 class="card-title">Order History</h3>
            <p class="card-description">Most recent first.</p>
          </div>

          @if ($orders->isEmpty())
          <div class="card-content">
            <div class="empty-state">
              <div class="empty-state-icon">🕯️</div>
              <h3>No orders yet</h3>
              <p>When you place an order it will show up here.</p>
              <a href="{{ route('home') }}#shop" class="btn btn-primary">Browse Candles</a>
            </div>
          </div>
          @else
          <div class="card-content admin-table-wrap">
            <table class="admin-table admin-table-orders">
              <thead>
                <tr>
                  <th>Order</th>
                  <th>Date</th>
                  <th>Items</th>
                  <th>Total</th>
                  <th>Status</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                @foreach ($orders as $order)
                <tr>
                  <td class="cell-order" data-label="Order">#{{ $order->order_number }}</td>
                  <td data-label="Date">{{ $order->created_at->timezone(config('moza.display_timezone'))->format('M j, Y') }}</td>
                  <td data-label="Items">
                    @foreach ($order->items as $item)
                      {{ $item->quantity }} × {{ $item->product_name }}@unless ($loop->last)<br />@endunless
                    @endforeach
                  </td>
                  <td data-label="Total">{{ \App\Support\Money::format($order->total) }}</td>
                  <td data-label="Status"><span class="badge {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span></td>
                  <td data-label=""><a href="{{ route('account.orders.show', $order) }}" class="btn btn-outline btn-sm">View</a></td>
                </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          @endif
        </div>
      </div>
    </section>
  </main>
@endsection
