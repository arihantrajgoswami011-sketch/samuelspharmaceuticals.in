<?php
// backend configuration - fill these values and secure this file
return [
    // MySQL
    'db_host' => '127.0.0.1',
    'db_name' => 'samuels_db',
    'db_user' => 'db_user',
    'db_pass' => 'db_password',

    // Email (SMTP) - recommended: use environment variables or a separate protected file
    'mail_host' => 'smtp.gmail.com',
    'mail_username' => 'your-email@gmail.com',
    'mail_password' => 'your-smtp-password-or-app-password',
    'mail_port' => 587,
    'mail_from' => 'your-email@gmail.com',
    'mail_from_name' => 'Samuels Pharmaceuticals',
    'mail_to' => 'samuelspharmaceuticals@gmail.com',

    // Admin login - generate a password hash with: php -r "echo password_hash('yourpassword', PASSWORD_DEFAULT);"
    'admin_user' => 'admin',
    'admin_pass_hash' => '', // paste the hash here

    // Rate limiter (per IP)
    'rate_limit' => 10, // requests
    'rate_window' => 3600, // seconds

    // Optional reCAPTCHA (server-side secret required)
    'recaptcha_secret' => ''
];
