<?php

// Response Codes & other global configurations
// $techConfig = require app_path('Yantrana/__Laraware/Config/tech-config.php');
$techConfig = [];

$techAppConfig = [
    /* Account related
    ------------------------------------------------------------------------- */
    'account' => [
        'expiry' => 24 * 2, // 48 Hours
        'password_reminder_expiry' => 24 * 2, // hours
        'app_password_reminder_expiry' => 2, // minutes
        'change_email_expiry' => 24 * 2, // hours
    ],

    /* Login Otp valid minutes
    ------------------------------------------------------------------------- */
    'otp_expiry' => 60 * 2,

    /* There is defined the key for social login providers
    ------------------------------------------------------------------------- */
    'social_login_driver' => [
        'via-facebook' => 'facebook',
        'via-google' => 'google',
    ],

    /* There is defined the key for social login providers
    ------------------------------------------------------------------------- */
    'social_login_driver_keys' => [
        'facebook' => 'via-facebook',
        'google' => 'via-google',
    ],

    /* Status Code Multiple Uses
    ------------------------------------------------------------------------- */
    'status_codes' => [
        0 => 'Inactive', // Inactive), // in negative manner
        1 => 'Active',
        2 => 'Inactive',
        3 => 'Blocked',
        4 => 'Never Activated',
        5 => 'Soft Deleted', // Soft Deleted), // Archived
        6 => 'Suspended',
        7 => 'On Hold',
        8 => 'Completed',
        9 => 'Invite',
    ],
    'subscription_status' => [
        'active' => 'Active',
        'cancelled' => 'Cancelled',
        'pending' => 'Pending',
        'initiated' => 'Initiated',
        'canceled' => 'Cancelled', // managed to translation status for subscription table
    ],
    'subscription_methods' => [
        'auto' => 'Auto',
        'manual' => 'Manual/Prepaid',
    ],
    'subscription_payments_methods' => [
        'paypal' => 'PalPal',
        'stripe' => 'Stripe',
        'razorpay' => 'Razorpay',
    ],

    'theme_options' => [
        'system_default' => 'System',
        'dark' => 'Dark',
        'light' => 'Light',
    ],
    /* Payment Status Code Multiple Uses
    ------------------------------------------------------------------------- */
    'payments' => [
        'methods' => [
            1 => 'PayPal',
            2 => 'Stripe',
            3 => 'Razorpay',
            4 => 'Cash',
        ],
        'status_codes' => [
            1 => 'Unpaid', // PayPal IPN Payments
            2 => 'Paid',
            3 => 'Failed',
            4 => 'Pending',
            5 => 'Refunded',
        ],
        // status codes in which the amounts get debited from system transaction
        // if it already paid if any
        'debit_status_codes' => [
            1,
            3,
            4,
            5,
        ],
        'payment_checkout_modes' => [
            1 => 'Test',
            2 => 'Live',
        ],
    ],

    "paypal_checkout_urls" => [
        "production" => "https://api-m.paypal.com",
        "sandbox" => "https://api-m.sandbox.paypal.com",
    ],

    /**
     * Make sure you find the items like {language_code} and add the newly added values
     */
    'contact_data_mapping' => [
        'dynamic_contact_full_name' => 'Contact Full Name',
        'dynamic_contact_first_name' => 'Contact First Name',
        'dynamic_contact_last_name' => 'Contact Last Name',
        'dynamic_contact_wa_id' => 'Contact Phone',
        'dynamic_contact_language_code' => 'Language Code',
        'dynamic_contact_country' => 'Contact Country',
        'dynamic_contact_email' => 'Contact Email',
    ],
    'contact_custom_input_types' => [
        'text' => 'Text',
        'number' => 'Number',
        'email' => 'Email',
        'url' => 'URL',
        'date' => 'Date',
        'time' => 'Time',
        'datetime-local' => 'Date and Time Local',
    ],
    'bot_reply_trigger_types' => [
        'welcome' => [
            'title' => 'Welcome',
            'description' => 'First time message sender will get this message',
            'priority_index' => 1,
        ],
        'is' => [
            'title' => 'Is',
            'description' => 'It will trigger when message exactly match with trigger subject will match in sender message.',
            'priority_index' => 2,
        ],
        'starts_with' => [
            'title' => 'Starts with',
            'description' => 'It will trigger when message starts with trigger subject in sender message.',
            'priority_index' => 3,
        ],
        'ends_with' => [
            'title' => 'Ends with',
            'description' => 'It will trigger when message ends with trigger subject in sender message.',
            'priority_index' => 4,
        ],
        'contains_word' => [
            'title' => 'Contains whole word',
            'description' => 'It will trigger when contains subject will match in sender message.',
            'priority_index' => 5,
        ],
        'contains' => [
            'title' => 'Contains',
            'description' => 'It will trigger when contains subject will match in sender message',
            'priority_index' => 6,
        ],
        'stop_promotional' => [
            'title' => 'Stop Promotional',
            'description' => 'This trigger subject will stop promotional/marketing template messages using campaigns.',
            'priority_index' => 7,
        ],
        'start_promotional' => [
            'title' => 'Start Promotional',
            'description' => 'This trigger subject will start promotional/marketing template messages using campaigns.',
            'priority_index' => 8,
        ],
        'start_ai_bot' => [
            'title' => 'Start AI Bot',
            'description' => 'This trigger subject will enable AI chat for this contact.',
            'priority_index' => 9,
        ],
        'stop_ai_bot' => [
            'title' => 'Stop AI Bot',
            'description' => 'This trigger subject will disable AI chat for this contact.',
            'priority_index' => 10,
        ],
    ],
    /* Mail Drivers
    ------------------------------------------------------------------------- */
    'mail_drivers' => [
        'smtp' => [
            'id' => 'smtp',
            'name' => 'SMTP',
            'config_data' => [
                'port' => 'smtp_mail_port',
                'host' => 'smtp_mail_host',
                'username' => 'smtp_mail_username',
                'encryption' => 'smtp_mail_encryption',
                'password' => 'smtp_mail_password_or_apikey',
            ],
        ],
        'sparkpost' => [
            'id' => 'sparkpost',
            'name' => 'Sparkpost',
            'config_data' => [
                'sparkpost_mail_password_or_apikey',
            ],
        ],
        'mailgun' => [
            'id' => 'mailgun',
            'name' => 'Mailgun',
            'config_data' => [
                'mailgun_domain',
                'mailgun_mail_password_or_apikey',
                'mailgun_endpoint',
            ],
        ],
    ],

    /* Mail encryption types
    ------------------------------------------------------------------------- */
    'mail_encryption_types' => [
        'ssl' => 'SSL',
        'tls' => 'TLS',
        'starttls' => 'STARTTLS',
    ],

    /* Define logo name of application
    ------------------------------------------------------------------------- */
    'logo_name' => 'logo.svg',

    /* Define small logo name of application
    ------------------------------------------------------------------------- */
    'small_logo_name' => 'logo-short.svg',

    /* Define favicon name of application
    ------------------------------------------------------------------------- */
    'favicon_name' => 'favicon.png',
    /* Define logo name of application
    ------------------------------------------------------------------------- */
    'dark_theme_logo_name' => 'logo.svg',

    /* Define small logo name of application
    ------------------------------------------------------------------------- */
    'dark_theme_small_logo_name' => 'logo-short.svg',

    /* Define favicon name of application
    ------------------------------------------------------------------------- */
    'dark_theme_favicon_name' => 'favicon.png',
    /* Default paginate count
    ------------------------------------------------------------------------- */
    'paginate_count' => 12,

    /*
        Default translations
    */
    'default_translation_language' => [
        'id' => 'en',
        'name' => 'English',
        'is_rtl' => false,
        'status' => true,
    ],
    // message queue statues
    'message_queue_status_codes' => [
        1 => 'In Queue',
        2 => 'Failed',
        3 => 'Processing',
        4 => 'Processed',
        5 => 'Expired',
        6 => 'Processed but Response Awaited',
        7 => 'Aborted',
    ],
    // Chat history string messages
    'system_message_actions' => [
        'ASSIGN_TEAM_MEMBER' => 'Assigned __dynamicTitle__ as a Team Member.',
        'UNASSIGN_TEAM_MEMBER' => 'Team member unassigned.',
        'LABEL_ADDED' => '__dynamicTitle__ label added to this chat.',
        'LABEL_REMOVED' => '__dynamicTitle__ label deleted from this chat.',
        'ENABLE_AI_BOT' => 'Enabled AI Bot for this chat.',
        'ENABLE_REPLY_BOT' => 'Enabled Reply Bot for this chat.',
        'DISABLE_AI_BOT' => 'Disable AI Bot for this chat.',
        'DISABLE_REPLY_BOT' => 'Disable Reply Bot for this chat.',
        'ERROR' => '__dynamicTitle__',
    ],
    // SSL Configuration for local development
    'disable_ssl_verification' => env('DISABLE_SSL_VERIFICATION', false),
];

$appTechConfig = [];
if (file_exists(base_path('user-tech-config.php'))) {
    $appTechConfig = require base_path('user-tech-config.php');
}

return array_merge($techConfig, $techAppConfig, $appTechConfig);
