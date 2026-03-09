<?php
require_once __DIR__ . '/common.php';

$con = db();

if (isset($_POST['adsub'])) {
    $username = (string) post('username1', '');
    $password = (string) post('password2', '');

    if ($username === '' || $password === '') {
        echo "<script>alert('Username and password are required.');window.location.href='index.php';</script>";
        exit;
    }

    $stmt = mysqli_prepare($con, "SELECT username, password FROM admintb WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if ($row && verify_password_with_legacy_support($password, (string) $row['password'])) {
        if (!is_password_hashed((string) $row['password'])) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $update = mysqli_prepare($con, "UPDATE admintb SET password = ? WHERE username = ?");
            mysqli_stmt_bind_param($update, "ss", $newHash, $username);
            mysqli_stmt_execute($update);
        }

        $_SESSION['admin_username'] = $row['username'];
        redirect('admin-panel1.php');
    }

    echo "<script>alert('Invalid Username or Password. Try Again!');window.location.href='index.php';</script>";
    exit;
}

