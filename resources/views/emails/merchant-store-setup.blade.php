<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to {{ $platformName }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f1f5f9; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px; background-color:#ffffff; border-radius:20px; overflow:hidden; border:1px solid #e2e8f0; box-shadow:0 8px 24px rgba(15,23,42,0.06);">
                    <!-- Header -->
                    <tr>
                        <td style="background-color:#0f172a; padding:28px 32px; text-align:center;">
                            <img src="{{ $logoUrl }}" alt="{{ $platformName }}" style="height:36px; width:auto; display:inline-block; background:#ffffff; padding:6px 12px; border-radius:10px;">
                            <h1 style="margin:18px 0 6px; font-size:22px; line-height:1.3; font-weight:800; color:#ffffff;">
                                Your store is live, {{ $tenant->name }}!
                            </h1>
                            <p style="margin:0; font-size:14px; color:#cbd5e1;">
                                Welcome to {{ $platformName }} — your POS, online storefront &amp; inventory system is ready.
                            </p>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 18px; font-size:15px; line-height:1.6; color:#334155;">
                                Hello <strong>{{ $tenant->name }}</strong>,
                            </p>
                            <p style="margin:0 0 22px; font-size:15px; line-height:1.6; color:#334155;">
                                We have set up your <strong>{{ $platformName }}</strong> merchant account so you can start recording sales, printing receipts, and sharing your online store right away.
                            </p>

                            <!-- Credentials Box -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:14px; margin-bottom:24px;">
                                <tr>
                                    <td style="padding:20px 24px;">
                                        <div style="font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.08em; color:#2563eb; margin-bottom:12px;">
                                            Your Account &amp; Store Details
                                        </div>
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:14px; color:#1e293b;">
                                            <tr>
                                                <td style="padding:6px 0; color:#64748b; width:140px;">Admin Login:</td>
                                                <td style="padding:6px 0; font-weight:700;">
                                                    <a href="{{ $loginUrl }}" style="color:#2563eb; text-decoration:none;">{{ $loginUrl }}</a>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding:6px 0; color:#64748b;">Login Email:</td>
                                                <td style="padding:6px 0; font-weight:700;">{{ $user->email }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:6px 0; color:#64748b;">Temporary Password:</td>
                                                <td style="padding:6px 0; font-weight:800; font-family:monospace; font-size:15px; color:#0f172a;">{{ $temporaryPassword }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:6px 0; color:#64748b;">Public Store Link:</td>
                                                <td style="padding:6px 0; font-weight:700;">
                                                    <a href="{{ $storefrontUrl }}" style="color:#059669; text-decoration:none;">{{ $storefrontUrl }}</a>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding:6px 0; color:#64748b;">Active Plan:</td>
                                                <td style="padding:6px 0; font-weight:700; text-transform:capitalize;">{{ $tenant->plan ?? 'Starter' }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            @if (! empty($paymentUrl) || ($tenant->status ?? '') === 'pending')
                                <!-- Paystack Activation Box -->
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#fef3c7; border:1px solid #fcd34d; border-radius:14px; margin-bottom:24px;">
                                    <tr>
                                        <td style="padding:20px 24px; text-align:center;">
                                            <div style="font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:0.08em; color:#92400e; margin-bottom:6px;">
                                                Complete Payment to Activate Your Store
                                            </div>
                                            <p style="margin:0 0 16px; font-size:14px; line-height:1.5; color:#78350f;">
                                                Click below to pay for your <strong style="text-transform:capitalize;">{{ $tenant->plan ?? 'Starter' }}</strong> subscription securely via Paystack. Your store unlocks automatically right after payment.
                                            </p>
                                            <a href="{{ $paymentUrl ?: $billingUrl }}" style="display:inline-block; background-color:#2563eb; color:#ffffff; font-size:15px; font-weight:700; text-decoration:none; padding:14px 28px; border-radius:999px;">
                                                Pay &amp; Activate with Paystack &rarr;
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            <!-- Primary CTA -->
                            <div style="text-align:center; margin-bottom:28px;">
                                <a href="{{ $loginUrl }}" style="display:inline-block; background-color:#0f172a; color:#ffffff; font-size:14px; font-weight:700; text-decoration:none; padding:12px 26px; border-radius:999px;">
                                    Log In to Your Dashboard &rarr;
                                </a>
                            </div>

                            <!-- Quick Start Checklist -->
                            <div style="margin-bottom:26px;">
                                <div style="font-size:14px; font-weight:800; color:#0f172a; margin-bottom:10px;">
                                    Quick 4-step setup checklist:
                                </div>
                                <ol style="margin:0; padding-left:20px; font-size:14px; line-height:1.7; color:#475569;">
                                    <li>Log in and update your password under <strong>Profile</strong>.</li>
                                    <li>Add your store logo, tagline, and bank transfer details under <strong>Storefront Customization</strong>.</li>
                                    <li>Add your first products with photos and prices.</li>
                                    <li>Share your store link (<a href="{{ $storefrontUrl }}" style="color:#2563eb; text-decoration:none;">{{ $storefrontUrl }}</a>) or individual items directly to <strong>WhatsApp Status</strong>!</li>
                                </ol>
                            </div>

                            <!-- Social Media Box -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#eff6ff; border:1px solid #bfdbfe; border-radius:14px; margin-bottom:24px;">
                                <tr>
                                    <td style="padding:20px 24px; text-align:center;">
                                        <div style="font-size:14px; font-weight:800; color:#1e3a8a; margin-bottom:6px;">
                                            Follow {{ $platformName }} for tips, updates &amp; merchant spotlights
                                        </div>
                                        <p style="margin:0 0 14px; font-size:13px; color:#3b82f6;">
                                            Stay connected with us on social media — we also feature active stores on our pages!
                                        </p>
                                        <div>
                                            <a href="{{ $instagramUrl }}" style="display:inline-block; background-color:#e1306c; color:#ffffff; font-size:13px; font-weight:700; text-decoration:none; padding:10px 18px; border-radius:999px; margin:4px;">
                                                Follow @shopmanager19 on Instagram
                                            </a>
                                            <a href="{{ $twitterUrl }}" style="display:inline-block; background-color:#0f172a; color:#ffffff; font-size:13px; font-weight:700; text-decoration:none; padding:10px 18px; border-radius:999px; margin:4px;">
                                                Follow @ShopManager19 on X
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Need Help -->
                            <p style="margin:0; font-size:13px; line-height:1.6; color:#64748b; text-align:center;">
                                Need help uploading products or setting up your shop? Reply to
                                <a href="mailto:{{ $supportEmail }}" style="color:#2563eb; text-decoration:none; font-weight:600;">{{ $supportEmail }}</a>
                                or chat with us on
                                <a href="{{ $whatsappSupportUrl }}" style="color:#059669; text-decoration:none; font-weight:600;">WhatsApp (+234 904 668 6176)</a>.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#f8fafc; border-top:1px solid #e2e8f0; padding:18px 32px; text-align:center; font-size:12px; color:#94a3b8;">
                            &copy; {{ date('Y') }} {{ $platformName }}. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
