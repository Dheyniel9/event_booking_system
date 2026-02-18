@extends('layouts.app')

@section('title', 'Login - Event Booking System')

@section('content')
<div class="container">
  <h1>Welcome Back</h1>
  <p class="subtitle">Sign in to your account</p>

  <div id="alertBox"></div>

  <form id="loginForm">
    @csrf
    <div class="form-group">
      <label for="email">Email Address</label>
      <input type="email"
             id="email"
             name="email"
             required
             placeholder="john@example.com"
             autocomplete="email">
    </div>

    <div class="form-group">
      <label for="password">Password</label>
      <input type="password"
             id="password"
             name="password"
             required
             placeholder="••••••••"
             autocomplete="current-password">
    </div>

    <button type="submit"
            class="btn"
            id="submitBtn">Sign In</button>
  </form>

  <div class="link">
    Don't have an account? <a href="{{ route('register') }}">Create Account</a>
  </div>
</div>
@endsection

@push('scripts')
<script>
  if (localStorage.getItem('auth_token')) {
        window.location.href = '{{ route("dashboard") }}';
    }

    document.getElementById('loginForm').addEventListener('submit', async (e) => {
        e.preventDefault();

        const alertBox = document.getElementById('alertBox');
        const submitBtn = document.getElementById('submitBtn');

        alertBox.innerHTML = '';

        const formData = {
            email: document.getElementById('email').value,
            password: document.getElementById('password').value
        };

        submitBtn.disabled = true;
        submitBtn.textContent = 'Signing In...';

        try {
            const response = await fetch(`${API_BASE_URL}/login`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(formData)
            });

            const data = await response.json();

            if (response.ok && data.success) {
                localStorage.setItem('auth_token', data.data.token);
                localStorage.setItem('user', JSON.stringify(data.data.user));

                showAlert('Login successful! Redirecting...', 'success');

                setTimeout(() => {
                    window.location.href = '{{ route("dashboard") }}';
                }, 1000);
            } else {
                showAlert(data.message || 'Invalid credentials', 'error');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Sign In';
            }
        } catch (error) {
            showAlert('Network error. Please check your connection and try again.', 'error');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Sign In';
        }
    });

    function showAlert(message, type) {
        const alertBox = document.getElementById('alertBox');
        alertBox.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
    }
</script>
@endpush
