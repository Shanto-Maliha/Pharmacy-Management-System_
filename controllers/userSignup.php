<?php
require '../models/User.php';
require '../models/security.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(419);
    exit('The form expired. Please reload the page and try again.');
}

$fullname = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm'] ?? '';
$error = '';

if ($fullname === '' || $email === '' || $username === '' || $password === '' || $confirm === '') {
    $error = 'Please fill up all fields properly.';
} elseif (!preg_match("/^[\\p{L}]+(?:[ '\\-][\\p{L}]+)*$/u", $fullname)) {
    $error = 'Enter a valid name.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Enter a valid email address.';
} elseif (strlen($username) < 3 || strlen($username) > 50) {
    $error = 'Username must contain 3 to 50 characters.';
} elseif (
    strlen($password) < 8
    || !preg_match('/[A-Z]/', $password)
    || !preg_match('/[a-z]/', $password)
    || !preg_match('/[0-9]/', $password)
    || !preg_match('/[^A-Za-z0-9]/', $password)
) {
    $error = 'Password must be at least 8 characters and include upper/lowercase letters, a number, and a symbol.';
} elseif ($password !== $confirm) {
    $error = 'Passwords do not match.';
} elseif (userExists($email, $username)) {
    $error = 'That email or username is already registered.';
} else {
    try {
        if (registerUser($fullname, $email, $username, $password)) {
            $_SESSION['rememberUser'] = $username;
            header("Location: ../view/login.php");
            exit();
        }
        $error = 'The account could not be created.';
    } catch (mysqli_sql_exception $exception) {
        $error = 'That email or username is already registered.';
    }
}

$_SESSION['signupErrMsg'] = $error;
header("Location: ../view/signup.php");
exit();
