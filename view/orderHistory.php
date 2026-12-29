<?php
session_start();
require '../models/Pharmacy.php';
require '../models/security.php';
requireRole('customer', 'login.php');
$orders = pharmacyOrdersForCustomer($_SESSION['rememberUser']);
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order History | Pharmacy</title>
    <link rel="stylesheet" href="../css/home.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>
<body>
<?php require 'storeHeader.php'; ?>
<main class="medicine-section">
    <div class="section-heading"><h1>Order History</h1><a href="home.php">Continue shopping</a></div>
    <?php if ($flash): ?>
        <p class="notice <?php echo $flash['type'] === 'error' ? 'notice-error' : ''; ?>"><?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
    <?php if (!$orders): ?>
        <div class="empty-state"><h2>No orders yet</h2><p>Your completed and pending orders will appear here.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Payment</th><th>Payment status</th><th>Order status</th><th>Details</th></tr></thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>৳<?php echo number_format((float) $order['total'], 2); ?></td>
                        <td><?php echo htmlspecialchars($order['payment_method'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst($order['payment_status']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars(ucfirst($order['status']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><a href="orderDetails.php?id=<?php echo (int) $order['id']; ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
<?php require 'storeFooter.php'; ?>
</body>
</html>
