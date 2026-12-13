@extends('layouts.app')

@section('title', 'Page Not Found — Moza')
@section('page', '404')

@section('content')
  <main>
    <section class="error-page">
      <div class="error-content">
        <svg class="error-candle" viewBox="0 0 64 96" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <!-- Drifting smoke -->
          <path d="M32 6c5 4 1 8 0 12" opacity="0.4" />
          <path d="M32 2c-5 4 -1 8 0 12" opacity="0.25" />
          <!-- Flame -->
          <path class="candle-flame" d="M32 20c4.5 5 6.5 8 6.5 11.5a6.5 6.5 0 0 1-13 0C25.5 28 27.5 25 32 20z" stroke="none" />
          <line x1="32" y1="32" x2="32" y2="40" />
          <!-- Jar -->
          <rect x="16" y="40" width="32" height="48" rx="6" />
          <line x1="16" y1="52" x2="48" y2="52" />
        </svg>

        <div class="error-code">404</div>
        <h1 class="error-title">This scent seems to have drifted away.</h1>
        <p class="error-message">
          The page you are looking for doesn’t exist or may have been moved.
          Let’s get you back to something warm and familiar.
        </p>

        <div class="error-actions">
          <a href="{{ route('home') }}" class="btn btn-primary btn-lg">Back to Home Page</a>
          <a href="{{ route('home') }}#shop" class="btn btn-outline btn-lg">Continue Shopping</a>
        </div>
      </div>
    </section>
  </main>
@endsection
