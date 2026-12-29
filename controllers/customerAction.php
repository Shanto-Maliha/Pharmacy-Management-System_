<?php
require '../models/User.php';
require '../models/security.php';
session_start();
requireRole('customer', '../view/login.php');
requireCsrfToken();

$username = $_SESSION['rememberUser'];
$action = $_POST['action'] ?? '';

try {
    if ($action === 'profile') {
        $fullname = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($fullname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Enter a valid name and email address.');
        }
        if (strlen($phone) > 30 || strlen($address) > 255) {
            throw new RuntimeException('Phone or address is too long.');
        }
        if (emailExists($email) && $email !== $_SESSION['email']) {
            throw new RuntimeException('That email address is already in use.');
        }
        if (!updateCustomerProfile($username, $fullname, $email, $phone, $address)) {
            throw new RuntimeException('Could not save your profile.');
        }

        $_SESSION['name'] = $fullname;
        $_SESSION['email'] = $email;
        $_SESSION['phone'] = $phone;
        $_SESSION['address'] = $address;
        setFlashMessage('Profile updated.');
    } elseif ($action === 'password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (
            strlen($newPassword) < 8
            || !preg_match('/[A-Z]/', $newPassword)
            || !preg_match('/[a-z]/', $newPassword)
            || !preg_match('/[0-9]/', $newPassword)
            || !preg_match('/[^A-Za-z0-9]/', $newPassword)
        ) {
            throw new RuntimeException('New password must contain at least 8 characters, upper/lowercase letters, a number, and a symbol.');
        }
        if ($newPassword !== $confirm) {
            throw new RuntimeException('Passwords do not match.');
        }
        if (!updateUserPasswordWithCurrent($username, $currentPassword, $newPassword)) {
            throw new RuntimeException('Current password is incorrect.');
        }
        setFlashMessage('Password changed.');
    } else {
        throw new RuntimeException('Unknown profile action.');
    }
} catch (RuntimeException $error) {
    setFlashMessage($error->getMessage(), 'error');
}

header("Location: ../view/profile.php");
exit();
