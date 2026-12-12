<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Password reset verification code</title>
</head>
<body style="margin:0; padding:0; background-color:#f3f6fb; color:#172b4d; font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f3f6fb; padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px; background-color:#ffffff; border:1px solid #e4eaf2; border-radius:14px; overflow:hidden;">
                    <tr>
                        <td style="padding:22px 28px; background-color:#075985; color:#ffffff;">
                            <p style="margin:0; font-size:12px; line-height:18px; letter-spacing:1.2px; text-transform:uppercase; color:#dbeafe;">{{ config('app.name') }}</p>
                            <p style="margin:5px 0 0; font-size:20px; line-height:26px; font-weight:700;">Password reset</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 10px; color:#102a43; font-size:24px; line-height:32px;">Your verification code</h1>
                            <p style="margin:0 0 22px; color:#526579; font-size:15px; line-height:23px;">We received a request to reset your password. Enter this code on the verification page:</p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #bfdbfe; border-radius:12px; background-color:#eff6ff;">
                                <tr>
                                    <td align="center" style="padding:22px 16px;">
                                        <p style="margin:0 0 8px; color:#526579; font-size:12px; line-height:18px; letter-spacing:1px; text-transform:uppercase;">Six-digit code</p>
                                        <p style="margin:0; color:#075985; font-family:Consolas,'Courier New',monospace; font-size:32px; line-height:40px; font-weight:700; letter-spacing:8px;">{{ $otp }}</p>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:18px 0 0; color:#526579; font-size:14px; line-height:22px;">This code expires in <strong style="color:#102a43;">5 minutes</strong>.</p>
                            <p style="margin:12px 0 0; color:#526579; font-size:14px; line-height:22px;">For your security, do not share this code with anyone. Company Supplies staff will never ask you for it.</p>
                            <p style="margin:18px 0 0; color:#718096; font-size:13px; line-height:21px;">If you did not request a password reset, you can ignore this email. Your password will not change.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px; border-top:1px solid #e4eaf2; background-color:#f8fafc; color:#718096; font-size:12px; line-height:18px;">This is an automatic security message from {{ config('app.name') }}. Please do not reply.</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
