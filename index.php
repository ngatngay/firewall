<?php

use Nightmare\Firewall;

// Chỉ dùng làm ví dụ.
exit;

require __DIR__ . '/vendor/autoload.php';

session_start();

$firewall = new Firewall();
$firewall->set_domains([
    'example.com',
    'www.example.com',
    'localhost',
]);

$firewall->set_second_layer(true);
$firewall->set_wait_time(20);
$firewall->set_penalty_allow(5);
$firewall->set_request_to_block_in_min(200);
$firewall->set_wait_allow(3000);

$firewall->run();

echo 'ok';
