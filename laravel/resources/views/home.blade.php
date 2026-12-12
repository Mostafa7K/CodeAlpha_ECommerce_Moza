@extends('layouts.app')

@section('title', 'Moza — Hand-Poured Candles')
@section('page', 'index.html')

@section('content')
  <main>
    <section class="hero">
      <div class="container hero-content">
        <span class="hero-eyebrow">Hand-poured in small batches</span>
        <h1>Bring warmth home with Moza candles.</h1>
        <p>
          Crafted from natural soy wax and premium fragrance oils, every Moza candle
          is poured by hand and designed to fill your space with a slow, clean burn
          and a scent that feels like coming home.
        </p>
        <div class="hero-actions">
          <a href="#shop" class="btn btn-primary btn-lg">Shop Candles</a>
          <a href="#about" class="btn btn-outline btn-lg">Our Story</a>
        </div>
        <div id="hero-stats">
          @if ($candlesSold > 0)
          <div class="hero-stats">
            <span class="pulse-dot"></span>
            <span>{{ number_format($candlesSold) }}+ candles already lit by happy customers — grab yours today!</span>
          </div>
          @endif
        </div>
      </div>
    </section>

    <section class="section" id="shop">
      <div class="container">
        <div class="section-header">
          <h2>Our Candle Collection</h2>
          <p>Each scent is thoughtfully blended and poured into reusable glass jars.</p>
        </div>

        <div id="product-list" data-products="{{ $productsJson }}">
          @if ($products->isEmpty())
          <div class="empty-state">
            <div class="empty-state-icon">🕯️</div>
            <h3>No candles available right now</h3>
            <p>Please check back soon — new scents are on the way.</p>
          </div>
          @else
          <div class="product-grid">
            @foreach ($products as $product)
              @include('partials.product-card', ['product' => $product])
            @endforeach
          </div>
          @endif
        </div>
      </div>
    </section>

    <section class="section" id="about">
      <div class="container">
        <div class="section-header">
          <h2>Why Moza?</h2>
          <p>The little details that make a big difference.</p>
        </div>

        <div class="product-grid">
          <div class="card">
            <div class="card-content">
              <h3 class="card-title">Natural Soy Wax</h3>
              <p class="card-description">
                Cleaner burning and longer lasting than traditional paraffin, our soy wax
                blend is sourced from American-grown soybeans.
              </p>
            </div>
          </div>
          <div class="card">
            <div class="card-content">
              <h3 class="card-title">Hand-Poured Batches</h3>
              <p class="card-description">
                Every candle is poured in small batches and inspected by hand before it
                ever reaches your door.
              </p>
            </div>
          </div>
          <div class="card">
            <div class="card-content">
              <h3 class="card-title">Reusable Glass Jars</h3>
              <p class="card-description">
                Once your candle is finished, wash the jar and repurpose it for storage,
                planters, or your next favorite candle refill.
              </p>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('assets/js/home.js') }}"></script>
@endpush
