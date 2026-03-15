<?php
require_once __DIR__ . '/common.php';

$con = db();

if (isset($_POST['patsub1'])) {
    require_csrf();

    $petName = (string) post('pet_name', '');
    $species = (string) post('species', '');
    $breed = (string) post('breed', '');
    $ownerEmail = (string) post('owner_email', (string) post('email', ''));
    $ownerContact = (string) post('owner_contact', (string) post('contact', ''));
    $password = (string) post('password', '');
    $confirmPassword = (string) post('cpassword', '');

    if ($petName === '' || $species === '' || $ownerEmail === '' || $ownerContact === '' || $password === '') {
        echo "<script>alert('All required fields must be filled.');window.location.href='registration.php';</script>";
        exit;
    }

    if ($password !== $confirmPassword) {
        redirect('error1.php');
    }

    $dup = mysqli_prepare($con, "SELECT pet_id FROM petreg WHERE owner_email = ? LIMIT 1");
    mysqli_stmt_bind_param($dup, "s", $ownerEmail);
    mysqli_stmt_execute($dup);
    $dupRes = mysqli_stmt_get_result($dup);
    if (mysqli_fetch_assoc($dupRes)) {
        echo "<script>alert('Email already registered. Please login instead.');window.location.href='index1.php';</script>";
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($con, "INSERT INTO petreg (pet_name, species, breed, owner_email, owner_contact, password, confirm_password) VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssssss", $petName, $species, $breed, $ownerEmail, $ownerContact, $hash, $hash);
    $ok = mysqli_stmt_execute($stmt);
    if (!$ok) {
        echo "<script>alert('Registration failed. Please try again.');window.location.href='registration.php';</script>";
        exit;
    }

    $petId = mysqli_insert_id($con);
    secure_login_session();
    $_SESSION['pet_id'] = $petId;
    $_SESSION['username'] = $petName . " " . $species;
    $_SESSION['pet_name'] = $petName;
    $_SESSION['species'] = $species;
    $_SESSION['breed'] = $breed;
    $_SESSION['owner_contact'] = $ownerContact;
    $_SESSION['owner_email'] = $ownerEmail;

    redirect('admin-panel.php');
}
