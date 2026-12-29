<?php
session_start();
if (empty($_SESSION['loggedIn']) || ($_SESSION['role'] ?? '') !== 'customer') {
    header("Location: login.php");
} else {
    header("Location: checkout.php");
}
exit();
