@extends('layouts.app')

@section('title', 'Log In — Moza')
@section('page', 'login.html')

@section('content')
  <main>
    <div class="container auth-wrapper">
      <div class="card auth-card">
        <div class="auth-card-header">
          <h1>Welcome back</h1>
          <p>Log in to your Moza account to check out faster.</p>
        </div>

        <div id="form-alert"></div>

        <form id="login-form" class="form" novalidate>
          <div class="form-field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="you@example.com" required />
          </div>

          <div class="form-field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="••••••••" required minlength="6" />
          </div>

          <button type="submit" class="btn btn-primary btn-lg btn-block" id="submit-btn">
            Log In
          </button>
        </form>

        <p class="auth-switch">
          Don't have an account? <a href="{{ route('register') }}">Create one</a>
        </p>
      </div>
    </div>
  </main>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('assets/js/login.js') }}"></script>
@endpush
