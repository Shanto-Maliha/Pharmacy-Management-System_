<?php
require '../models/Pharmacy.php';
require '../models/security.php';
session_start();
requireRole('customer', '../view/login.php');
requireCsrfToken();

try {
    $medicineId = filter_input(INPUT_POST, 'medicine_id', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    if (!$medicineId || !$quantity || $quantity < 1 || $quantity > 1000) {
        throw new RuntimeException('Choose a valid medicine quantity.');
    }

    pharmacyAddToCart($_SESSION['rememberUser'], $medicineId, $quantity);
    setFlashMessage('Medicine added to your cart.');
} catch (RuntimeException $error) {
    setFlashMessage($error->getMessage(), 'error');
}

header("Location: ../view/cart.php");
exit();
