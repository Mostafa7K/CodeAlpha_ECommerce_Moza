@extends('layouts.app')

@section('title', 'Create Account — Moza')
@section('page', 'register.html')

@section('content')
  <main>
    <div class="container auth-wrapper">
      <div class="card auth-card">
        <div class="auth-card-header">
          <h1>Create your account</h1>
          <p>Sign up to save your details and track your orders.</p>
        </div>

        <div id="form-alert"></div>

        <form id="register-form" class="form" novalidate>
          <div class="form-field">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" placeholder="Jane Doe" required minlength="2" />
          </div>

          <div class="form-field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="you@example.com" required />
          </div>

          <div class="form-field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="••••••••" required minlength="6" />
            <span class="form-hint">Must be at least 6 characters long.</span>
          </div>

          <div class="form-field">
            <label for="confirm-password">Confirm Password</label>
            <input type="password" id="confirm-password" name="confirm-password" placeholder="••••••••" required minlength="6" />
          </div>

          <button type="submit" class="btn btn-primary btn-lg btn-block" id="submit-btn">
            Create Account
          </button>
        </form>

        <p class="auth-switch">
          Already have an account? <a href="{{ route('login') }}">Log in</a>
        </p>
      </div>
    </div>
  </main>
@endsection

@push('scripts')
  <script type="module" src="{{ asset('assets/js/register.js') }}"></script>
@endpush
