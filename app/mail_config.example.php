<?php
/*
 * Email notification settings.
 *
 * 1. Copy this file to app/mail_config.php (same folder).
 * 2. Fill in the mailbox password and the recipient addresses.
 * app/mail_config.php is ignored by git, so the password never goes to GitHub.
 * The app/ folder is blocked from the web by app/.htaccess.
 */
return [
    // false = turn notifications off without deleting this file
    'enabled'    => true,

    // Outgoing mail server (Hostatom Plesk)
    'host'       => 'thsv47.hostatom.com',
    'port'       => 465,
    'secure'     => 'ssl',            // 465 = 'ssl', 587 = 'tls'
    'username'   => 'studstock@kawnatech.com',
    'password'   => '',               // <-- mailbox password

    // Sender shown in the email
    'from_email' => 'studstock@kawnatech.com',
    'from_name'  => 'StudBolt Stock',

    // Who receives the alerts (usually the managers). One or more addresses.
    'to'         => [
        // 'manager@kawnatech.com',
    ],

    // Copied on every alert. Without this line the default in app/mailer.php is used.
    'cc'         => ['technical@kawnatech.co.th', 'kewalee.t@kawnatech.co.th', 'team@kawnatech.co.th'],

    // Address of the website, used for the "open approvals" button
    'site_url'   => 'https://stock.kawnatech.com/',
];
