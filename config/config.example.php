<?php
return [
    'site_url' => 'SITE_URL',
    'dsn' => 'mysql:host=MYSQL_HOST;dbname=MYSQL_DBNAME;charset=utf8mb4',
    'user' => 'MYSQL_USERNAME',
    'password' => 'MYSQL_PASSWORD',
    'contact_to' => 'TO_EMAIL_ADDRESS',
    'mail_from' => 'FROM_EMAIL_ADDRESS',
    'mail_transport' => 'smtp',
    'smtp' => [
        'host' => 'smtps.interhost.it',
        'port' => 465,
        'security' => 'ssl',
        'username' => 'NO_REPLY_EMAIL',
        'password' => 'EMAIL_PASSWORD',
    ],
];
