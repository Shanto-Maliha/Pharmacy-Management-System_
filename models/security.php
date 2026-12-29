<?php

function requireRole($role, $loginUrl = 'login.php')
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (
        empty($_SESSION['loggedIn'])
        || !isset($_SESSION['role'])
        || $_SESSION['role'] !== $role
    ) {
        header("Location: " . $loginUrl);
        exit();
    }
}

function csrfToken()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8')
        . '">';
}

function verifyCsrfToken($token)
{
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

function requireCsrfToken()
{
    if (
        $_SERVER['REQUEST_METHOD'] !== 'POST'
        || !verifyCsrfToken($_POST['csrf_token'] ?? null)
    ) {
        http_response_code(419);
        exit('The form expired. Please reload the page and try again.');
    }
}

function setFlashMessage($message, $type = 'success')
{
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

function getFlashMessage()
{
    if (!isset($_SESSION['flash_message'])) {
        return null;
    }

    $flash = [
        'message' => $_SESSION['flash_message'],
        'type' => $_SESSION['flash_type'] ?? 'success'
    ];
    unset($_SESSION['flash_message'], $_SESSION['flash_type']);
    return $flash;
}