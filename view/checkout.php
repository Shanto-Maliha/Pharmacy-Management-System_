<?php
session_start();
require '../models/Pharmacy.php';
require '../models/security.php';
requireRole('customer', 'login.php');

$items = pharmacyCartItems($_SESSION['rememberUser']);
$validCart = count($items) > 0;
foreach ($items as $item) {
    if (
        $item['medicine_id'] === null
        || $item['current_name'] === null
        || (int) $item['quantity'] < 1
        || (int) $item['quantity'] > (int) $item['stock_quantity']
    ) {
        $validCart = false;
    }
}
if (!$validCart) {
    setFlashMessage('Update your cart and remove unavailable items before checkout.', 'error');
    header("Location: cart.php");
    exit();
}
$total = pharmacyCartTotal($items);
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Pharmacy</title>
    <link rel="stylesheet" href="../css/payment.css">
</head>
<body>
<main class="checkout-layout">
    <section class="payment-box">
        <a href="cart.php">← Back to cart</a>
        <h1>Checkout</h1>
        <p>Enter the delivery details for your order.</p>
        <?php if ($flash): ?>
            <p class="notice notice-error"><?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <form action="../controllers/placeOrder.php" method="POST" onsubmit="return validatePayment(this);" novalidate>
            <?php echo csrfField(); ?>
            <label for="customer_name">Customer name</label>
            <input id="customer_name" type="text" name="customer_name" maxlength="100" value="<?php echo htmlspecialchars($_SESSION['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>

            <label for="email">Email</label>
            <input id="email" type="email" name="email" maxlength="150" value="<?php echo htmlspecialchars($_SESSION['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>

            <label for="phone">Phone number</label>
            <input id="phone" type="tel" name="phone" maxlength="30" value="<?php echo htmlspecialchars($_SESSION['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>

            <label for="address">Delivery address</label>
            <textarea id="address" name="address" maxlength="255" required><?php echo htmlspecialchars($_SESSION['address'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>

            <label for="payment_method">Payment method</label>
            <select id="payment_method" name="payment_method" required>
                <option value="">Select a method</option>
                <option value="Cash">Cash on delivery</option>
                <option value="bKash">bKash (manual)</option>
                <option value="Nagad">Nagad (manual)</option>
                <option value="Card">Card (manual)</option>
            </select>
            <p class="manual-payment-note">Demo/manual payment only. No online payment is processed.</p>

            <h2>Order summary</h2>
            <ul class="checkout-items">
                <?php foreach ($items as $item): ?>
                    <li>
                        <span><?php echo htmlspecialchars($item['current_name'], ENT_QUOTES, 'UTF-8'); ?> × <?php echo (int) $item['quantity']; ?></span>
                        <strong>৳<?php echo number_format((float) $item['selling_price'] * (int) $item['quantity'], 2); ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
            <h2>Total: ৳<?php echo number_format($total, 2); ?></h2>
            <button type="submit">Place Order</button>
        </form>
    </section>
</main>
<script src="../js/payment.js"></script>
</body>
</html>
