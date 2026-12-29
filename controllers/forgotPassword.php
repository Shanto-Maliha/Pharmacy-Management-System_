<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/security.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(419);
    exit('The form expired. Please reload the page and try again.');
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['newPassword'] ?? '';
$confirm = $_POST['confirmPassword'] ?? '';

try {
    if ($username === '' || strlen($username) > 50 || $password === '' || $confirm === '') {
        throw new RuntimeException('Please fill in all fields.');
    }
    if (strlen($password) < 8
        || !preg_match('/[A-Z]/', $password)
        || !preg_match('/[a-z]/', $password)
        || !preg_match('/[0-9]/', $password)
        || !preg_match('/[^A-Za-z0-9]/', $password)
    ) {
        throw new RuntimeException('Password must be at least 8 characters and include uppercase and lowercase letters, a number, and a symbol.');
    }
    if ($password !== $confirm) {
        throw new RuntimeException('Passwords do not match.');
    }
    if (!usernameExists($username) || !updatePassword($username, $password)) {
        throw new RuntimeException('No customer account was found for that username.');
    }

    $_SESSION['rememberUser'] = $username;
    setFlashMessage('Password updated. You can now log in.');
    header('Location: ../view/login.php');
    exit();
} catch (mysqli_sql_exception $error) {
    setFlashMessage('Password could not be reset. Please try again.', 'error');
} catch (RuntimeException $error) {
    setFlashMessage($error->getMessage(), 'error');
}

header('Location: ../view/forgot.php');
exit();
