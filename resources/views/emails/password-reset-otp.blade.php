
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Password Reset OTP</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f4f6f9; padding: 30px;">

    <div style="max-width: 500px; margin: auto; background: #ffffff; padding: 30px; border-radius: 10px;">

        <h2 style="color: #1e293b;">Company Supplies Inventory System</h2>

        <p>Hello,</p>

        <p>We received a request to reset your account password.</p>

        <p>Your six-digit verification code is:</p>

        <h1 style="text-align: center; letter-spacing: 8px; color: #2563eb;">
            {{ $otp }}
        </h1>

        <p>This code expires in <strong>5 minutes</strong>.</p>

        <p>If you did not request a password reset, you can safely ignore this email.</p>

        <hr>

        <p style="font-size: 12px; color: #64748b;">
            This is an automated message. Please do not reply.
        </p>

    </div>

</body>
</html>
