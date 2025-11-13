<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\User;
use App\Jobs\SendOtpJob;
use App\Services\SmsService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class OtpService
{
    protected $smsService;

    public function __construct(SmsService $smsService)
    {
        $this->smsService = $smsService; // Inject SmsService
    }

    public function generateOtp(User $user)
{
    Log::info("[OTPService] Starting OTP generation for user: " . $user->email);

    $otp = rand(100000, 999999);
    Log::debug("[OTPService] Generated OTP: {$otp}");

    Session::put('otp', $otp);
    Session::put('email', $user->email);
    Session::put('otp_expires_at', Carbon::now()->addMinutes(10));

    $verificationLink = route('otp.verify.page', ['email' => $user->email]);
    Log::debug("[OTPService] Verification link: {$verificationLink}");

    // Queue email
    try {
        SendOtpJob::dispatch($user, $otp, $verificationLink)->onQueue('emails');
        Log::info("[OTPService] OTP email queued to: {$user->email}");
    } catch (\Exception $e) {
        Log::error("[OTPService] Failed to dispatch SendOtpJob: " . $e->getMessage());
    }

    // Send SMS
    if (!empty($user->phone)) {
        $message = "Your OTP is: $otp. This code will expire in 10 minutes.";
        $formattedPhone = $user->phone;

        // Normalize number to +63 format if it looks like PH number
        if (!str_starts_with($formattedPhone, '+')) {
            $formattedPhone = '+63' . ltrim($formattedPhone, '0');
        }

        Log::info("[OTPService] Attempting to send SMS to: {$formattedPhone}");

        try {
            $this->smsService->sendSms($formattedPhone, $message);
            Log::info("[OTPService] OTP SMS sent to: {$formattedPhone}");
        } catch (\Exception $e) {
            Log::error("[OTPService] Failed to send OTP SMS to {$formattedPhone}: " . $e->getMessage());
        }
    } else {
        Log::warning("[OTPService] Phone number missing for user {$user->email}, SMS not sent.");
    }

    Log::info("[OTPService] OTP process completed for user: " . $user->email);
}

    public function verifyOtp($email, $otp)
    {
        if (!session()->has('otp') || session('otp') != $otp || now()->greaterThan(session('otp_expires_at'))) {
            return false;
        }
    
        $user = User::where('email', $email)->first();
        if (!$user) return false;
    
        // clear OTP from session after successful verification
        session()->forget(['otp', 'otp_expires_at']);
    
        $user->update([
            'email_verified_at' => now(),
        ]);

        return $user;
    }
}
