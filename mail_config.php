<?php
// mail_config.php — SMTP settings used by process_auth.php
// Update these values with your Brevo SMTP credentials.

return [
    'smtp' => [
        'host' => 'smtp-relay.brevo.com',
        'port' => 587,
        'username' => 'b492b0001@smtp-brevo.com',
        'password' => 'bsk8lXIrQ440C7k',
        'encryption' => 'tls', // or 'ssl'
        'from_email' => 'yashiroyaduka@gmail.com',
        'from_name' => 'Wavechat',
    ],
];
