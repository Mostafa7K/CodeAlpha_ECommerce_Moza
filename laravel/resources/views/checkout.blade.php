@extends('layouts.app')

@section('title', 'Checkout — Moza')
@section('page', 'checkout.html')

@section('content')
  <main>
    <section class="section">
      <div class="container">
        <div class="section-header" style="text-align:left; align-items:flex-start;">
          <h2>Checkout</h2>
          <p>Review your order before placing it.</p>
        </div>

        <div id="checkout-content"></div>
      </div>
    </section>
  </main>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('assets/js/checkout.js') }}"></script>
@endpush
