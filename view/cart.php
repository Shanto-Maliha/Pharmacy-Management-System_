<?php
session_start();
require '../models/Pharmacy.php';
require '../models/security.php';
requireRole('customer', 'login.php');

$items = pharmacyCartItems($_SESSION['rememberUser']);
$total = pharmacyCartTotal($items);
$hasUnavailable = false;
foreach ($items as $item) {
    if ($item['medicine_id'] === null || $item['current_name'] === null) {
        $hasUnavailable = true;
    }
}
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart | Pharmacy</title>
    <link rel="stylesheet" href="../css/home.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>
<body>
<?php require 'storeHeader.php'; ?>
<main class="medicine-section">
    <div class="section-heading"><h1>Your Cart</h1><a href="home.php">Continue shopping</a></div>
    <?php if ($flash): ?>
        <p class="notice <?php echo $flash['type'] === 'error' ? 'notice-error' : ''; ?>"><?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
    <?php if (!$items): ?>
        <div class="empty-state"><h2>Your cart is empty</h2><p>Browse the pharmacy to add available medicines.</p><a class="button-link" href="home.php">Browse medicines</a></div>
    <?php else: ?>
        <div class="cart-list">
            <?php foreach ($items as $item): ?>
                <?php
                $unavailable = $item['medicine_id'] === null || $item['current_name'] === null;
                $unitPrice = $unavailable ? (float) $item['cart_price'] : (float) $item['selling_price'];
                $overStock = !$unavailable && (int) $item['quantity'] > (int) $item['stock_quantity'];
                ?>
                <article class="cart-item">
                    <div>
                        <h2><?php echo htmlspecialchars($item['current_name'] ?: $item['medicine'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <p>Price: ৳<?php echo number_format($unitPrice, 2); ?></p>
                        <?php if ($unavailable): ?>
                            <p class="availability out-stock">This old cart item is no longer in the catalog.</p>
                        <?php else: ?>
                            <p class="availability <?php echo $overStock ? 'out-stock' : 'in-stock'; ?>">
                                <?php echo $overStock ? 'Stock changed; reduce quantity' : 'Available: ' . (int) $item['stock_quantity']; ?>
                            </p>
                        <?php endif; ?>
                    </div>
                    <?php if (!$unavailable): ?>
                        <form class="cart-item-actions" action="../controllers/cartAction.php" method="POST">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="cart_id" value="<?php echo (int) $item['cart_id']; ?>">
                            <label>
                                Quantity
                                <input type="number" name="quantity[<?php echo (int) $item['cart_id']; ?>]" min="0" max="<?php echo (int) $item['stock_quantity']; ?>" value="<?php echo (int) $item['quantity']; ?>">
                            </label>
                            <button type="submit" name="action" value="update">Update</button>
                            <button class="button-secondary" type="submit" name="action" value="remove">Remove</button>
                        </form>
                    <?php else: ?>
                        <form action="../controllers/cartAction.php" method="POST">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="cart_id" value="<?php echo (int) $item['cart_id']; ?>">
                            <button class="button-secondary" type="submit" name="action" value="remove">Remove unavailable item</button>
                        </form>
                    <?php endif; ?>
                    <strong>৳<?php echo number_format($unitPrice * (int) $item['quantity'], 2); ?></strong>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="cart-total">
            <h2>Subtotal: ৳<?php echo number_format($total, 2); ?></h2>
            <p>Delivery charges, if any, will be confirmed by the pharmacy.</p>
            <?php if ($hasUnavailable): ?>
                <p class="availability out-stock">Remove old unavailable items before checkout.</p>
            <?php else: ?>
                <a class="button-link" href="checkout.php">Proceed to Checkout</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>
<?php require 'storeFooter.php'; ?>
</body>
</html>
