<?php
require '../models/Pharmacy.php';
require '../models/security.php';
session_start();
requireRole('customer', '../view/login.php');
requireCsrfToken();

$username = $_SESSION['rememberUser'];
$action = $_POST['action'] ?? '';

try {
    if ($action === 'remove') {
        $cartId = filter_input(INPUT_POST, 'cart_id', FILTER_VALIDATE_INT);
        if (!$cartId || !pharmacyRemoveCartItem($username, $cartId)) {
            throw new RuntimeException('Cart item not found.');
        }
        setFlashMessage('Cart item removed.');
    } elseif ($action === 'update') {
        $quantities = $_POST['quantity'] ?? [];
        if (!is_array($quantities)) {
            throw new RuntimeException('Invalid cart quantities.');
        }
        foreach ($quantities as $cartId => $quantity) {
            $cartId = filter_var($cartId, FILTER_VALIDATE_INT);
            $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
            if (!$cartId || $quantity === false || $quantity > 1000) {
                throw new RuntimeException('Enter valid quantities for your cart.');
            }
            pharmacyUpdateCartQuantity($username, $cartId, $quantity);
        }
        setFlashMessage('Cart updated.');
    } else {
        throw new RuntimeException('Unknown cart action.');
    }
} catch (RuntimeException $error) {
    setFlashMessage($error->getMessage(), 'error');
}

header("Location: ../view/cart.php");
exit();
