<?php
require_once dirname(__DIR__) . '/common.php';

function check_login(): void
{
    if (empty($_SESSION['login'])) {
        redirect('registration.php');
    }
}

