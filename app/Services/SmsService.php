<?php

namespace App\Services;

use Twilio\Rest\Client;

class SmsService
{
    protected $client;

    public function __construct()
    {
        $this->client = new Client(env('TWILIO_SID'), env('TWILIO_AUTH_TOKEN'));
    }

    public function sendSms($to, $message)
{
    if (empty($to)) {
        \Log::error('SMS failed: recipient phone number is missing.');
        return false;
    }

    try {
        \Log::info("Sending SMS to {$to}: {$message}");
        
        return $this->client->messages->create(
            $to,
            [
                'from' => env('TWILIO_PHONE_NUMBER'),
                'body' => $message
            ]
        );
    } catch (\Exception $e) {
        \Log::error("SMS sending failed: " . $e->getMessage());
        return false;
    }
}
}