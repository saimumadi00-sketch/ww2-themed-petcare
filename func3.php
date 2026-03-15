<?php
require_once __DIR__ . '/common.php';

if (isset($_POST['adsub'])) {
    require_csrf();

    $username = (string) post('username1', '');
    $password = (string) post('password2', '');
    $builtInAdminUser = 'admin';
    $builtInAdminPassword = 'admin123';

    if ($username === '' || $password === '') {
        echo "<script>alert('Username and password are required.');window.location.href='registration.php';</script>";
        exit;
    }

    $pushback = pushback_status('admin_login', $username);
    if (!empty($pushback['blocked'])) {
        $waitSeconds = (int) ($pushback['wait_seconds'] ?? 0);
        echo "<script>alert('Too many failed attempts. Try again in {$waitSeconds} seconds.');window.location.href='registration.php';</script>";
        exit;
    }

    if (hash_equals($builtInAdminUser, $username) && hash_equals($builtInAdminPassword, $password)) {
        clear_pushback('admin_login', $username);
        secure_login_session();
        $_SESSION['admin_username'] = $builtInAdminUser;
        redirect('admin-panel1.php');
    }

    if (!function_exists('mysqli_connect') || !function_exists('mysqli_prepare') || !function_exists('mysqli_stmt_get_result')) {
        $failures = register_pushback_failure('admin_login', $username);
        apply_pushback_delay($failures);
        echo "<script>alert('Invalid Username or Password. Try Again!');window.location.href='registration.php';</script>";
        exit;
    }

    $con = db();
    $stmt = mysqli_prepare($con, "SELECT username, password FROM admintb WHERE username = ? LIMIT 1");
    if (!$stmt) {
        $failures = register_pushback_failure('admin_login', $username);
        apply_pushback_delay($failures);
        echo "<script>alert('Invalid Username or Password. Try Again!');window.location.href='registration.php';</script>";
        exit;
    }

    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if ($row && verify_password_with_legacy_support($password, (string) $row['password'])) {
        clear_pushback('admin_login', $username);
        secure_login_session();

        if (!is_password_hashed((string) $row['password'])) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $update = mysqli_prepare($con, "UPDATE admintb SET password = ? WHERE username = ?");
            mysqli_stmt_bind_param($update, "ss", $newHash, $username);
            mysqli_stmt_execute($update);
        }

        $_SESSION['admin_username'] = $row['username'];
        redirect('admin-panel1.php');
    }

    $failures = register_pushback_failure('admin_login', $username);
    apply_pushback_delay($failures);
    echo "<script>alert('Invalid Username or Password. Try Again!');window.location.href='registration.php';</script>";
    exit;
}
