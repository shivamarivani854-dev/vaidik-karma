<?php

return [
    'timezone' => 'Asia/Kolkata',

    // Only honoured outside production, see OtpService.
    'test_otp' => env('VKK_TEST_OTP'),

    'payment_driver' => env('VKK_PAYMENT_DRIVER', 'test'),
    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    'web_app_url' => env('VKK_WEB_APP_URL', 'http://localhost:8081'),
    'min_app_version' => env('VKK_MIN_APP_VERSION', '0.1.0'),

    // Shown in the app and on invoices. Fill these in before launch.
    'company' => [
        'legal_name' => env('VKK_LEGAL_NAME') ?: 'Legal name to be added',
        'address' => env('VKK_ADDRESS') ?: 'Registered address to be added',
        'gstin' => env('VKK_GSTIN'),
        'fssai' => env('VKK_FSSAI'),
        'support_phone' => env('VKK_SUPPORT_PHONE'),
        'support_email' => env('VKK_SUPPORT_EMAIL'),
        'grievance_officer' => env('VKK_GRIEVANCE_OFFICER') ?: 'To be appointed',
    ],
];
