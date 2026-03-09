<?php
require_once __DIR__ . '/common.php';

$con = db();

if (isset($_POST['btnSubmit'])) {
    $name = (string) post('txtName', '');
    $email = (string) post('txtEmail', '');
    $contact = (string) post('txtPhone', '');
    $message = (string) post('txtMsg', '');

    if ($name !== '' && $email !== '' && $contact !== '' && $message !== '') {
        $stmt = mysqli_prepare($con, "INSERT INTO contact (name, email, contact, message) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $contact, $message);
        $ok = mysqli_stmt_execute($stmt);
        if ($ok) {
            echo '<script>alert("Message sent successfully!");window.location.href="contact.html";</script>';
            exit;
        }
    }

    echo '<script>alert("Unable to send message. Please try again.");window.location.href="contact.html";</script>';
    exit;
}

redirect('contact.html');

