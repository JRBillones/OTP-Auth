<?php

namespace App\Http\Controllers\Auth;

use App\Services\OtpService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request, OtpService $otpService): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required','string'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
        ]);

        if ($request->phone) {
            // Convert to international format if it starts with 09
            $phone = preg_replace('/^09/', '+63', $request->phone);
            $request->merge(['phone' => $phone]);
        }
    
        event(new Registered($user));

        //$otpService = new OtpService();
        $otpService->generateOtp($user);

        return redirect()->route('otp.verify.page', ['email' => $user->email]);

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
