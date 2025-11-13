<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use App\Services\SmsService;
use App\Http\Requests\VerifyOtpPageRequest;
use App\Http\Requests\ResendOtpRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\Registered;

class OtpAuthController extends Controller
{
    protected $otpService;
    protected $smsService;

    public function __construct(OtpService $otpService, SmsService $smsService)
    {
        $this->otpService = $otpService;
        $this->smsService = $smsService;
    }

    // Registration - Step 1: Show Registration Form
    public function showRegisterForm()
    {
        return view('auth.register');
    }

    // Registration - Step 2: Process Registration and Redirect to OTP Page
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,NULL,id,email_verified_at,NULL',
            'password' => 'required|string|confirmed|min:8',
        ]);
    
        $user = User::where('email', $request->email)->first();
    
        if (!$user) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);
        } else {
            // If user exists but is unverified, allow updating details
            if (is_null($user->email_verified_at)) {
                $user->update([
                    'name' => $request->name,
                    'password' => Hash::make($request->password),
                ]);
            } else {
                // If user is already verified, prevent re-registration
                return back()->withErrors(['email' => 'This email is already registered. Please log in.']);
            }
        }

        event(new Registered($user));

        $this->otpService->generateOtp($user);

        return redirect()->route('otp.verify.page', ['email' => $user->email]);
    }

    // Login - Step 1: Show Login Form
    public function showLoginForm()
    {
        return view('auth.login');
    }

    // Login - Step 2: Process Login and Redirect to OTP Page
    public function login(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors(['email' => 'User not found.']);
        }

        return $this->sendOtpWithCooldown($user);
    }

    private function sendOtpWithCooldown($user)
    {
        /*$otpCooldownKey = 'otp_requested_at_' . $user->id;
        $lastOtpTime = session($otpCooldownKey);

        if ($lastOtpTime && now()->diffInMinutes($lastOtpTime) < 1) {
            $remainingTime = 1 - now()->diffInSeconds($lastOtpTime);
            return back()->with('otp_timer', $remainingTime)
                ->with('status', 'Please wait before requesting a new OTP.');
        }

        // Store OTP request timestamp
        session([$otpCooldownKey => now()]);*/

        \Log::info("Generating OTP for user: " . $user->email);

        // Generate OTP and send email
        $this->otpService->generateOtp($user);

        return redirect()->route('otp.verify.page', ['email' => $user->email])
            ->with('otp_timer', 1)
            ->with('status', 'An OTP has been sent to your email.');
    }

    // Step 3: Show OTP Verification Page
    public function showOtpVerificationPage(Request $request)
{
    return view('auth.otp-verify', ['email' => $request->email]);
}

    // Step 4: Verify OTP
    public function verifyOtp(VerifyOtpPageRequest $request)
    {
        /*$request->validate([
            'email' => 'required|email',
            'otp' => 'required|numeric',
        ]);*/

        $user = $this->otpService->verifyOtp($request->email, $request->otp);

        if (!$user) {
            return back()->withErrors(['otp' => 'Invalid code or expired OTP.']);
        }

        if (is_null($user->email_verified_at)) {
            $user->email_verified_at = now();
            $user->save();
        }

        Auth::login($user);
        return redirect()->route('dashboard');
    }

    public function resendOtp(ResendOtpRequest $request)
{
    //$request->validate(['email' => 'required|email']);

    $user = User::where('email', $request->email)->first();

    return $this->sendOtpWithCooldown($user);
}

public function sendOtpSms()
{
    $phoneNumber = "+639277665895"; // user's phone number
    $otp = rand(100000, 999999); // Generate a 6-digit OTP
    session(['otp' => $otp]); // Store OTP in session

    $message = "Your OTP code is: $otp";

    $this->smsService->sendSms($phoneNumber, $message);

    return response()->json(['message' => 'OTP sent successfully.']);
}
}
