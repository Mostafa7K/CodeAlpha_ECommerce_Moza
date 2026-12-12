@extends('layouts.app')

@section('title', $product->name.' — Moza')
@section('page', 'product.html')

@section('content')
  <main>
    <section class="section">
      <div class="container">
        <div id="product-detail" data-product="{{ $productJson }}">
    <a href="{{ route('home') }}" class="btn btn-ghost btn-sm mb-3">&larr; Back to all candles</a>

    <div class="product-detail">
      <div class="product-detail-media">
        <img src="{{ $product->image }}" alt="{{ $product->name }}" />
      </div>

      <div class="product-detail-info">
        <div>
          @include('partials.stock-badge', ['stock' => $product->stock, 'suffix' => 'left in stock'])
          <h1>{{ $product->name }}</h1>
        </div>

        <div class="product-detail-price">{{ \App\Support\Money::format($product->price) }}</div>

        <p class="product-detail-desc">{{ $product->description }}</p>

        <div class="product-meta-list">
          <div class="product-meta-item">
            <span class="product-meta-label">Burn Time</span>
            <span class="product-meta-value">{{ $product->burn_time }}</span>
          </div>
          <div class="product-meta-item">
            <span class="product-meta-label">Stock Available</span>
            <span class="product-meta-value">{{ $product->stock }} units</span>
          </div>
          <div class="product-meta-item">
            <span class="product-meta-label">Wax Type</span>
            <span class="product-meta-value">Natural Soy Blend</span>
          </div>
          <div class="product-meta-item">
            <span class="product-meta-label">Vessel</span>
            <span class="product-meta-value">Reusable Glass Jar</span>
          </div>
        </div>

        <div class="product-actions-row">
          <div class="quantity-selector">
            <button type="button" id="qty-decrease" aria-label="Decrease quantity">&minus;</button>
            <input type="number" id="qty-input" value="1" min="1" max="{{ $product->stock }}" @disabled($product->stock <= 0) />
            <button type="button" id="qty-increase" aria-label="Increase quantity">+</button>
          </div>
          <button class="btn btn-primary btn-lg" id="add-to-cart-btn" @disabled($product->stock <= 0)>
            {{ $product->stock <= 0 ? 'Out of Stock' : 'Add to Cart' }}
          </button>
          <span id="add-to-cart-feedback" class="form-hint hidden">Added to cart!</span>
        </div>
      </div>
    </div>
        </div>
      </div>
    </section>
  </main>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('assets/js/product.js') }}"></script>
@endpush
