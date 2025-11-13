<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use App\Services\OtpService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    protected $otpService;

    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);
    
        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->withErrors(['email' => __('These credentials do not match our records.')]);
        }

        //OTP cooldown set to 5 mins
        $otpCooldownKey = 'otp_requested_at_' . $user->id;
        $lastOtpTime = session($otpCooldownKey);

        if ($lastOtpTime && now()->diffInMinutes($lastOtpTime) < 5) {
            return back()->with('status', 'Please wait before requesting a new OTP.');
        }
    
        // Store OTP request timestamp
        session([$otpCooldownKey => now()]);
    
    
        if (is_null($user->email_verified_at)) {
            $this->otpService->generateOtp($user);
            return redirect()->route('otp.verify.page', ['email' => $user->email])
                ->with('status', 'Your email is not verified. A new OTP has been sent.');
        }
    
        $this->otpService->generateOtp($user);
    
        // Redirect to OTP page
        return redirect()->route('otp.verify.page', ['email' => $user->email]);
        
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
