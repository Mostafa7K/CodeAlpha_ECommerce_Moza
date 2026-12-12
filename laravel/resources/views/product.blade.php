@extends('layouts.app')

@section('title', 'Product Details — Moza')
@section('page', 'product.html')

@section('content')
  <main>
    <section class="section">
      <div class="container">
        <div id="product-detail">
          <div class="loading-row">
            <span class="spinner"></span>
            <span>Loading candle details...</span>
          </div>
        </div>
      </div>
    </section>
  </main>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('assets/js/product.js') }}"></script>
@endpush
