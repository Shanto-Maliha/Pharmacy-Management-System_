<?php
require '../models/Pharmacy.php';
require '../models/security.php';
session_start();
requireRole('customer', '../view/login.php');
requireCsrfToken();

$customer = trim($_POST['customer_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$method = $_POST['payment_method'] ?? '';

try {
    if (
        $customer === ''
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || $phone === ''
        || $address === ''
    ) {
        throw new RuntimeException('Complete all delivery and contact fields with valid information.');
    }
    if (strlen($customer) > 100 || strlen($phone) > 30 || strlen($address) > 255) {
        throw new RuntimeException('A delivery field exceeds its maximum length.');
    }

    $orderNumber = pharmacyCreateOrder(
        $_SESSION['rememberUser'],
        $customer,
        $email,
        $phone,
        $address,
        $method
    );
    setFlashMessage('Order ' . $orderNumber . ' was placed. Payment is manual and is not processed online.');
    header("Location: ../view/orderHistory.php");
    exit();
} catch (RuntimeException $error) {
    setFlashMessage($error->getMessage(), 'error');
    header("Location: ../view/checkout.php");
    exit();
}
