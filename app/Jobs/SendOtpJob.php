<?php

namespace App\Jobs;

use App\Mail\OtpMail;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class SendOtpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $user;
    public $otp;
    public $verificationLink;

    /**
     * Create a new job instance.
     */
    public function __construct(User $user, $otp, $verificationLink)
    {
        $this->user = $user;
        $this->otp = $otp;
        $this->verificationLink = $verificationLink;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        //Send for email
        Mail::to($this->user->email)->send(new OtpMail($this->user->email, $this->otp, $this->verificationLink));

        //Send for SMS
        $message = "Your OTP is: {$this->otp}";
        $smsService = new SmsService();
        $smsService->sendSms($this->user->phone_number, $message);
    }
}
