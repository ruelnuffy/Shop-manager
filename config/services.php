<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'paystack' => [
        'public_key' => env('PAYSTACK_PUBLIC_KEY', 'pk_test_placeholder'),
        'secret_key' => env('PAYSTACK_SECRET_KEY', 'sk_test_placeholder'),
        'payment_url' => env('PAYSTACK_PAYMENT_URL', 'https://api.paystack.co'),
        'merchant_email' => env('MERCHANT_EMAIL', 'info@shopmanager.name.ng'),
        'plans' => [
            'starter' => [
                'name' => 'Starter',
                'monthly' => [
                    'code' => env('PAYSTACK_PLAN_STARTER_MONTHLY', 'PLN_xpaovuqq7gh58og'),
                    'amount' => 500000,
                    'display' => '₦5,000 / month',
                ],
                'annual' => [
                    'code' => env('PAYSTACK_PLAN_STARTER_ANNUAL', 'PLN_31ccqie33yaw8h3'),
                    'amount' => 4800000,
                    'display' => '₦48,000 / year',
                ],
            ],
            'pro' => [
                'name' => 'Pro',
                'monthly' => [
                    'code' => env('PAYSTACK_PLAN_PRO_MONTHLY', 'PLN_mvjk67r94fr7d47'),
                    'amount' => 1000000,
                    'display' => '₦10,000 / month',
                ],
                'annual' => [
                    'code' => env('PAYSTACK_PLAN_PRO_ANNUAL', 'PLN_30c0u1gw4snnedc'),
                    'amount' => 9600000,
                    'display' => '₦96,000 / year',
                ],
            ],
            'enterprise' => [
                'name' => 'Multi-Store',
                'monthly' => [
                    'code' => env('PAYSTACK_PLAN_ENTERPRISE_MONTHLY', 'PLN_lutty0r7y9hn3bk'),
                    'amount' => 2500000,
                    'display' => '₦25,000 / month',
                ],
                'annual' => [
                    'code' => env('PAYSTACK_PLAN_ENTERPRISE_ANNUAL', 'PLN_lzip7kma57rw6n8'),
                    'amount' => 24000000,
                    'display' => '₦240,000 / year',
                ],
            ],
        ],
    ],

];
