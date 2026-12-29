<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/security.php';
session_start();
requireRole('admin', '../view/login.php');
requireCsrfToken();

$currentPassword = $_POST['current_password'] ?? '';
$newPassword = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

try {
    if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
        throw new RuntimeException('Complete all password fields.');
    }
    if (strlen($newPassword) < 8
        || !preg_match('/[A-Z]/', $newPassword)
        || !preg_match('/[a-z]/', $newPassword)
        || !preg_match('/[0-9]/', $newPassword)
        || !preg_match('/[^A-Za-z0-9]/', $newPassword)
    ) {
        throw new RuntimeException('Password must be at least 8 characters and include uppercase and lowercase letters, a number, and a symbol.');
    }
    if ($newPassword !== $confirmPassword) {
        throw new RuntimeException('New passwords do not match.');
    }
    if (!updateUserPasswordWithCurrent($_SESSION['rememberUser'], $currentPassword, $newPassword)) {
        throw new RuntimeException('Current password is incorrect.');
    }

    setFlashMessage('Administrator password changed.');
} catch (mysqli_sql_exception $error) {
    setFlashMessage('Password could not be changed. Please try again.', 'error');
} catch (RuntimeException $error) {
    setFlashMessage($error->getMessage(), 'error');
}

header('Location: ../view/changePassword.php');
exit();
