@extends('layouts.app')

@section('title', 'Register - Event Booking System')

@section('content')
<div class="container">
  <h1>Create Account</h1>
  <p class="subtitle">Join our event booking platform</p>

  <div id="alertBox"></div>

  <form id="registerForm">
    @csrf
    <div class="form-group">
      <label for="name">Full Name</label>
      <input type="text"
             id="name"
             name="name"
             required
             placeholder="John Doe">
    </div>

    <div class="form-group">
      <label for="email">Email Address</label>
      <input type="email"
             id="email"
             name="email"
             required
             placeholder="john@example.com">
    </div>

    <div class="form-group">
      <label for="phone">Phone Number (Optional)</label>
      <input type="tel"
             id="phone"
             name="phone"
             placeholder="+1234567890">
    </div>

    <div class="form-group">
      <label for="role">Account Type</label>
      <select id="role"
              name="role"
              required>
        <option value="customer">Customer (Book Events)</option>
        <option value="organizer">Organizer (Create Events)</option>
      </select>
    </div>

    <div class="form-group">
      <label for="password">Password</label>
      <input type="password"
             id="password"
             name="password"
             required
             placeholder="••••••••">
      <p class="password-hint">Minimum 8 characters</p>
    </div>

    <div class="form-group">
      <label for="password_confirmation">Confirm Password</label>
      <input type="password"
             id="password_confirmation"
             name="password_confirmation"
             required
             placeholder="••••••••">
    </div>

    <button type="submit"
            class="btn"
            id="submitBtn">Create Account</button>
  </form>

  <div class="link">
    Already have an account? <a href="{{ route('login') }}">Sign In</a>
  </div>
</div>
@endsection

@push('scripts')
<script>
  document.getElementById('registerForm').addEventListener('submit', async (e) => {
        e.preventDefault();

        const alertBox = document.getElementById('alertBox');
        const submitBtn = document.getElementById('submitBtn');

        alertBox.innerHTML = '';

        const formData = {
            name: document.getElementById('name').value,
            email: document.getElementById('email').value,
            phone: document.getElementById('phone').value || null,
            role: document.getElementById('role').value,
            password: document.getElementById('password').value,
            password_confirmation: document.getElementById('password_confirmation').value
        };

        if (formData.password !== formData.password_confirmation) {
            showAlert('Passwords do not match', 'error');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Creating Account...';

        try {
            const response = await fetch(`${API_BASE_URL}/register`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(formData)
            });

            const data = await response.json();

            if (response.ok && data.success) {
                showAlert('Account created successfully! Redirecting to login...', 'success');

                setTimeout(() => {
                    window.location.href = '{{ route("login") }}';
                }, 2000);
            } else {
                let errorMessage = data.message || 'Registration failed';

                if (data.errors) {
                    const errors = Object.values(data.errors).flat();
                    errorMessage = errors.join('<br>');
                }

                showAlert(errorMessage, 'error');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Create Account';
            }
        } catch (error) {
            showAlert('Network error. Please check your connection and try again.', 'error');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Create Account';
        }
    });

    function showAlert(message, type) {
        const alertBox = document.getElementById('alertBox');
        alertBox.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
    }
</script>
@endpush
