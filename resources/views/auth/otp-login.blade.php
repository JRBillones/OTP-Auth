@if (session('message'))
    <p>{{ session('message') }}</p>
@endif

<form method="POST" action="{{ route('otp.request') }}">
    @csrf
    <label>Email</label>
    <input type="email" name="email" required>
    <button type="submit">Request OTP</button>
</form>
