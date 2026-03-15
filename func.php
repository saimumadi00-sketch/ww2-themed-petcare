<?php
require_once __DIR__ . '/common.php';

$con = db();

if (isset($_POST['patsub'])) {
    require_csrf();

    $ownerEmail = post('owner_email') ?? post('email');
    $password = (string) post('password2', '');
    $pushbackIdentity = (string) ($ownerEmail ?? '');

    if (!$ownerEmail || $password === '') {
        echo "<script>alert('Email and password are required.');window.location.href='index1.php';</script>";
        exit;
    }

    $pushback = pushback_status('pet_login', $pushbackIdentity);
    if (!empty($pushback['blocked'])) {
        $waitSeconds = (int) ($pushback['wait_seconds'] ?? 0);
        echo "<script>alert('Too many failed attempts. Try again in {$waitSeconds} seconds.');window.location.href='index1.php';</script>";
        exit;
    }

    $stmt = mysqli_prepare($con, "SELECT pet_id, pet_name, species, breed, owner_contact, owner_email, password FROM petreg WHERE owner_email = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $ownerEmail);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if ($row && verify_password_with_legacy_support($password, (string) $row['password'])) {
        clear_pushback('pet_login', $pushbackIdentity);
        secure_login_session();

        if (!is_password_hashed((string) $row['password'])) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $update = mysqli_prepare($con, "UPDATE petreg SET password = ?, confirm_password = ? WHERE pet_id = ?");
            mysqli_stmt_bind_param($update, "ssi", $newHash, $newHash, $row['pet_id']);
            mysqli_stmt_execute($update);
        }

        $_SESSION['pet_id'] = (int) $row['pet_id'];
        $_SESSION['username'] = $row['pet_name'] . " " . $row['species'];
        $_SESSION['pet_name'] = $row['pet_name'];
        $_SESSION['species'] = $row['species'];
        $_SESSION['breed'] = $row['breed'];
        $_SESSION['owner_contact'] = $row['owner_contact'];
        $_SESSION['owner_email'] = $row['owner_email'];
        redirect('admin-panel.php');
    }

    $failures = register_pushback_failure('pet_login', $pushbackIdentity);
    apply_pushback_delay($failures);
    echo "<script>alert('Invalid email or password. Try again.');window.location.href='index1.php';</script>";
    exit;
}

if (isset($_POST['doc_sub'])) {
    require_admin_login();
    require_csrf();

    $username = (string) post('veterinarian', post('username', ''));
    $email = (string) post('demail', '');
    $password = (string) post('dpassword', '');
    $spec = (string) post('special', 'General');
    $fees = (int) post('vet_fees', '0');

    if ($username === '' || $email === '' || $password === '' || $fees <= 0) {
        echo "<script>alert('Missing veterinarian details.');window.location.href='admin-panel1.php#list-settings';</script>";
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($con, "INSERT INTO doctb (username, password, email, spec, vet_fees) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssssi", $username, $hash, $email, $spec, $fees);
    mysqli_stmt_execute($stmt);

    redirect('admin-panel1.php#list-settings');
}
