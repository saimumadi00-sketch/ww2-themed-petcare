<?php
require_once __DIR__ . '/common.php';

$con = db();

if (isset($_POST['docsub1'])) {
    require_csrf();

    $username = (string) post('username3', '');
    $password = (string) post('password3', '');

    if ($username === '' || $password === '') {
        echo "<script>alert('Username and password are required.');window.location.href='registration.php';</script>";
        exit;
    }

    $pushback = pushback_status('vet_login', $username);
    if (!empty($pushback['blocked'])) {
        $waitSeconds = (int) ($pushback['wait_seconds'] ?? 0);
        echo "<script>alert('Too many failed attempts. Try again in {$waitSeconds} seconds.');window.location.href='registration.php';</script>";
        exit;
    }

    $stmt = mysqli_prepare($con, "SELECT username, password FROM doctb WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if ($row && verify_password_with_legacy_support($password, (string) $row['password'])) {
        clear_pushback('vet_login', $username);
        secure_login_session();

        if (!is_password_hashed((string) $row['password'])) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $update = mysqli_prepare($con, "UPDATE doctb SET password = ? WHERE username = ?");
            mysqli_stmt_bind_param($update, "ss", $newHash, $username);
            mysqli_stmt_execute($update);
        }

        $_SESSION['dname'] = $row['username'];
        redirect('veterinarian-panel.php');
    }

    $failures = register_pushback_failure('vet_login', $username);
    apply_pushback_delay($failures);
    echo "<script>alert('Invalid Username or Password. Try Again!');window.location.href='registration.php';</script>";
    exit;
}
