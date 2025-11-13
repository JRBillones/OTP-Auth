<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OTP Verification</title>
</head>
<body>
    <h1>Verify Your Account</h1>
    <p>Hello,</p>
    <p>Your One-Time Password (OTP) for verification is: <strong>{{ $otp }}</strong></p>
    <p>Please enter this code on the verification page to complete your authentication.</p>

    <p>
        <a href="{{ $verificationLink }}" 
           style="display: inline-block; padding: 10px 20px; color: #fff; background-color: #28a745; text-decoration: none; border-radius: 5px;">
            Verify Your Account
        </a>
    </p>

    <script>
    document.getElementById('verify-link').addEventListener('click', function (e) {
        e.preventDefault();
        this.style.pointerEvents = 'none';
        this.style.opacity = '0.5';
        window.location.href = this.href;
    });

    </script>

    <p>If you did not request this, please ignore this email.</p>

    <p>Thank you!</p>
</body>
</html>
