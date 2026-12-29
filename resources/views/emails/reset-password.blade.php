<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Reset Your Password - Sea Breeze Resort</title>
</head>
<body style="margin:0;padding:0;background-color:#FAF8F5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#182026;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#FAF8F5;padding:40px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background-color:#FFFFFF;border:1px solid #E5DFD5;border-radius:20px;overflow:hidden;box-shadow:0 8px 30px rgba(9,18,23,0.06);">
          <!-- Header -->
          <tr>
            <td style="background-color:#091217;padding:28px 32px;text-align:center;">
              <div style="font-family:Georgia,'Times New Roman',serif;font-size:24px;font-weight:600;color:#FFFFFF;letter-spacing:0.5px;">
                Sea Breeze Resort
              </div>
              <div style="font-size:11px;letter-spacing:2.5px;text-transform:uppercase;color:#C89B4B;margin-top:6px;">
                Coastal Sanctuary · Kep
              </div>
            </td>
          </tr>

          <!-- Body -->
          <tr>
            <td style="padding:36px 32px 28px;">
              <h1 style="margin:0 0 12px;font-family:Georgia,'Times New Roman',serif;font-size:24px;font-weight:600;color:#182026;">
                Reset Your Password
              </h1>
              <p style="margin:0 0 18px;font-size:14px;line-height:1.65;color:#475569;">
                Hello <strong>{{ $name }}</strong>,
              </p>
              <p style="margin:0 0 26px;font-size:14px;line-height:1.65;color:#475569;">
                We received a request to reset the password for your Sea Breeze Resort account. Click the button below to choose a new password.
              </p>

              <!-- CTA Button -->
              <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                  <td align="center" style="padding:4px 0 26px;">
                    <a href="{{ $resetUrl }}"
                       style="display:inline-block;background-color:#C89B4B;color:#091217;font-size:14px;font-weight:700;text-decoration:none;padding:14px 32px;border-radius:12px;">
                      Reset My Password
                    </a>
                  </td>
                </tr>
              </table>

              <!-- Security Notice -->
              <div style="background-color:#FAF8F5;border:1px solid #E5DFD5;border-radius:12px;padding:14px 16px;font-size:12px;line-height:1.6;color:#64748B;">
                <strong style="color:#182026;">Security Notice:</strong> This link expires in <strong>30 minutes</strong> and can only be used once. If you did not request a password reset, you can safely ignore this email—your account remains secure.
              </div>

              <!-- Fallback URL -->
              <p style="margin:22px 0 0;font-size:11px;line-height:1.6;color:#94A3B8;word-break:break-all;">
                If the button doesn't work, copy and paste this link into your browser:<br />
                <a href="{{ $resetUrl }}" style="color:#C89B4B;text-decoration:underline;">{{ $resetUrl }}</a>
              </p>
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="padding:20px 32px;border-top:1px solid #F1ECE3;text-align:center;font-size:11px;color:#94A3B8;">
              © {{ date('Y') }} Sea Breeze Resort. All rights reserved.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
