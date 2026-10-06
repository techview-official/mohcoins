<?php

namespace App\Notifications;

use App\Services\ResendMailService;
use Illuminate\Support\Facades\URL;

class VerifyEmailNotification
{
    /**
     * مدت اعتبار لینک تأیید ایمیل.
     */
    protected int $expireMinutes = 60;

    /**
     * Send the verification email.
     */
    public function send(object $notifiable): void
    {
        $email = $notifiable->getEmailForVerification();

        if (!$email) {
            return;
        }

        $url = $this->verificationUrl($notifiable);

        $html = $this->buildHtml(
            $notifiable,
            $url
        );

        ResendMailService::send(
            $email,
            'Verify Your Email Address',
            $html
        );
    }

    /**
     * Generate Laravel's signed verification URL.
     */
    protected function verificationUrl(object $notifiable): string
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes($this->expireMinutes),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1(
                    $notifiable->getEmailForVerification()
                ),
            ]
        );
    }

    /**
     * Build the verification email HTML.
     */
    protected function buildHtml(
        object $notifiable,
        string $url
    ): string {
        $name = e(
            $notifiable->name ?: 'User'
        );

        $appName = e(
            config('app.name', 'MOHCoins')
        );

        $expireMinutes = $this->expireMinutes;

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="color-scheme"
        content="light"
    >

    <meta
        name="supported-color-schemes"
        content="light"
    >

    <title>Verify Your Email Address</title>
</head>

<body style="
    margin: 0;
    padding: 0;
    width: 100%;
    background-color: #f1f5f9;
    font-family: Arial, Helvetica, sans-serif;
    color: #0f172a;
">

    <!-- Preheader -->
    <div style="
        display: none;
        max-height: 0;
        overflow: hidden;
        opacity: 0;
        color: transparent;
    ">
        Verify your email address to secure your {$appName} account.
    </div>

    <table
        role="presentation"
        width="100%"
        cellspacing="0"
        cellpadding="0"
        border="0"
        style="
            width: 100%;
            margin: 0;
            padding: 0;
            background-color: #f1f5f9;
        "
    >
        <tr>
            <td
                align="center"
                style="
                    padding: 40px 16px;
                "
            >

                <!-- Main Container -->
                <table
                    role="presentation"
                    width="100%"
                    cellspacing="0"
                    cellpadding="0"
                    border="0"
                    style="
                        width: 100%;
                        max-width: 560px;
                        margin: 0 auto;
                    "
                >

                    <!-- Brand -->
                    <tr>
                        <td
                            align="center"
                            style="
                                padding: 0 0 24px;
                            "
                        >
                            <div style="
                                display: inline-block;
                                font-size: 22px;
                                font-weight: 800;
                                letter-spacing: -0.5px;
                                color: #0f172a;
                            ">
                                {$appName}
                            </div>
                        </td>
                    </tr>

                    <!-- Card -->
                    <tr>
                        <td
                            style="
                                background-color: #ffffff;
                                border: 1px solid #e2e8f0;
                                border-radius: 16px;
                                padding: 40px 36px;
                            "
                        >

                            <!-- Icon -->
                            <table
                                role="presentation"
                                cellspacing="0"
                                cellpadding="0"
                                border="0"
                                align="center"
                            >
                                <tr>
                                    <td
                                        align="center"
                                        valign="middle"
                                        width="56"
                                        height="56"
                                        style="
                                            width: 56px;
                                            height: 56px;
                                            background-color: #eff6ff;
                                            border: 1px solid #dbeafe;
                                            border-radius: 50%;
                                            font-size: 24px;
                                            line-height: 56px;
                                        "
                                    >
                                        ✓
                                    </td>
                                </tr>
                            </table>

                            <!-- Heading -->
                            <h1 style="
                                margin: 28px 0 12px;
                                padding: 0;
                                text-align: center;
                                font-size: 26px;
                                line-height: 1.25;
                                font-weight: 800;
                                letter-spacing: -0.5px;
                                color: #0f172a;
                            ">
                                Verify your email
                            </h1>

                            <!-- Intro -->
                            <p style="
                                margin: 0 0 24px;
                                padding: 0;
                                text-align: center;
                                font-size: 15px;
                                line-height: 1.7;
                                color: #64748b;
                            ">
                                Hello {$name},<br>
                                Please verify your email address to
                                keep your {$appName} account secure.
                            </p>

                            <!-- Button -->
                            <table
                                role="presentation"
                                cellspacing="0"
                                cellpadding="0"
                                border="0"
                                align="center"
                            >
                                <tr>
                                    <td
                                        align="center"
                                        style="
                                            border-radius: 10px;
                                            background-color: #2563eb;
                                        "
                                    >
                                        <a
                                            href="{$url}"
                                            style="
                                                display: inline-block;
                                                padding: 14px 28px;
                                                border-radius: 10px;
                                                background-color: #2563eb;
                                                color: #ffffff;
                                                font-size: 14px;
                                                line-height: 20px;
                                                font-weight: 700;
                                                text-decoration: none;
                                            "
                                        >
                                            Verify Email Address
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Expiration Notice -->
                            <table
                                role="presentation"
                                width="100%"
                                cellspacing="0"
                                cellpadding="0"
                                border="0"
                                style="
                                    margin-top: 30px;
                                "
                            >
                                <tr>
                                    <td
                                        style="
                                            padding: 14px 16px;
                                            background-color: #f8fafc;
                                            border: 1px solid #e2e8f0;
                                            border-radius: 10px;
                                        "
                                    >
                                        <p style="
                                            margin: 0;
                                            padding: 0;
                                            text-align: center;
                                            font-size: 12px;
                                            line-height: 1.6;
                                            color: #64748b;
                                        ">
                                            This verification link will
                                            expire in
                                            <strong style="
                                                color: #334155;
                                            ">
                                                {$expireMinutes} minutes
                                            </strong>.
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <!-- Divider -->
                            <div style="
                                height: 1px;
                                margin: 30px 0;
                                background-color: #e2e8f0;
                            "></div>

                            <!-- Fallback Link -->
                            <p style="
                                margin: 0 0 8px;
                                padding: 0;
                                font-size: 12px;
                                line-height: 1.6;
                                color: #64748b;
                            ">
                                If the button does not work, copy and paste
                                the following link into your browser:
                            </p>

                            <p style="
                                margin: 0;
                                padding: 12px;
                                background-color: #f8fafc;
                                border: 1px solid #e2e8f0;
                                border-radius: 8px;
                                font-size: 11px;
                                line-height: 1.6;
                                color: #475569;
                                word-break: break-all;
                            ">
                                {$url}
                            </p>

                            <!-- Security Note -->
                            <p style="
                                margin: 28px 0 0;
                                padding: 0;
                                text-align: center;
                                font-size: 11px;
                                line-height: 1.6;
                                color: #94a3b8;
                            ">
                                If you did not create this account,
                                you can safely ignore this email.
                            </p>

                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td
                            align="center"
                            style="
                                padding: 24px 16px 0;
                            "
                        >
                            <p style="
                                margin: 0 0 6px;
                                padding: 0;
                                font-size: 12px;
                                line-height: 1.5;
                                color: #94a3b8;
                            ">
                                © {$appName}
                            </p>

                            <p style="
                                margin: 0;
                                padding: 0;
                                font-size: 11px;
                                line-height: 1.5;
                                color: #cbd5e1;
                            ">
                                This is an automated message.
                                Please do not reply.
                            </p>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>
HTML;
    }
}