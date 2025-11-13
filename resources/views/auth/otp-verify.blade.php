<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .container {
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
            width: 350px;
        }
        h1 {
            color: #333;
        }
        p {
            color: #555;
        }
        .error {
            color: red;
        }
        .success {
            color: green;
        }
        input {
            width: 90%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 16px;
        }
        button {
            width: 100%;
            padding: 10px;
            background-color: #28a745;
            border: none;
            color: white;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover {
            background-color: #218838;
        }
        .resend-btn {
            background-color: #007bff;
        }
        .resend-btn:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Verify Your OTP</h1>
        <p>Enter the OTP sent to <strong>{{ session('email') }}</strong></p>

        @if ($errors->has('otp'))
            <p class="error">{{ $errors->first('otp') }}</p>
        @endif

        @if (session('success'))
            <p class="success">{{ session('success') }}</p>
        @endif

        <form method="POST" action="{{ route('otp.verify') }}">
            @csrf
            <input type="hidden" name="email" value="{{ session('email') }}">
            <input type="text" name="otp" placeholder="Enter OTP" required>
            <button type="submit">Verify OTP</button>
        </form>
        
          <!-- Resend OTP Section with Timer -->
          <p id="timer-text">You can request a new OTP in <span id="otp-timer">30</span> seconds.</p>

        <form method="POST" action="{{ route('otp.resend') }}">
        @csrf
        <input type="hidden" name="email" value="{{ session('email') }}">
        <button type="submit" class="resend-btn" id="resend-otp-btn" disabled>Resend OTP</button>
        </form>
        </div>
        <script>
        document.addEventListener("DOMContentLoaded", function () {
        let countdown = 30; // Set countdown duration in seconds
        let countdownText = document.getElementById("timer-text");
        let countdownSpan = document.getElementById("otp-timer");
        let resendBtn = document.getElementById("resend-otp-btn");

        // Hide the resend button initially
        resendBtn.style.display = "none"; 

        if (countdownSpan) {
            countdownSpan.textContent = countdown; // Set initial countdown value

            function updateCountdown() {
                if (countdown > 0) {
                    countdown--;
                    countdownSpan.textContent = countdown; // Update countdown number
                    setTimeout(updateCountdown, 1000);
                } else {
                    countdownText.style.display = "none"; // Hide countdown text
                    resendBtn.style.display = "block"; // Show the button
                    resendBtn.removeAttribute("disabled"); // Enable the button
                }
            }

            updateCountdown(); // Start countdown
        }
    });
</script>

</body>
</html>
