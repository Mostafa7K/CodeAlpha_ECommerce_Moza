@extends('layouts.app')

@section('title', 'Your Cart — Moza')
@section('page', 'cart.html')

@section('content')
  <main>
    <section class="section">
      <div class="container">
        <div class="section-header" style="text-align:left; align-items:flex-start;">
          <h2>Your Cart</h2>
          <p>Review your selections before checking out.</p>
        </div>

        <div id="cart-content"></div>
      </div>
    </section>
  </main>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('assets/js/cart-page.js') }}"></script>
@endpush
