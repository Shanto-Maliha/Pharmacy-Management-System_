<?php
require '../models/User.php';
require '../models/security.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(419);
    exit('The form expired. Please reload the page and try again.');
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    $_SESSION['globalErrMsg'] = 'Enter your username and password.';
    header("Location: ../view/login.php");
    exit();
}

$user = loginUser($username, $password);
if (!$user) {
    $_SESSION['globalErrMsg'] = 'Username or password does not match.';
    header("Location: ../view/login.php");
    exit();
}

session_regenerate_id(true);
$_SESSION = [];
$_SESSION['loggedIn'] = true;
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['role'] = $user['role'];
$_SESSION['rememberUser'] = $user['username'];
$_SESSION['name'] = $user['fullname'];
$_SESSION['email'] = $user['email'];
$_SESSION['phone'] = $user['phone'];
$_SESSION['address'] = $user['address'];

setcookie('remember_username', $user['username'], [
    'expires' => time() + (86400 * 30),
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);

if ($user['role'] === 'admin') {
    header("Location: ../view/dashboard.php");
} else {
    header("Location: ../view/user.php");
}
exit();
