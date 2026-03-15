<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=UTF-8');

$homeFile = __DIR__ . '/home.html';
if (!is_file($homeFile)) {
    http_response_code(500);
    exit('Home page file is missing.');
}

readfile($homeFile);
exit;
