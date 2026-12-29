<?php
session_start();
require '../models/Pharmacy.php';
require '../models/security.php';

$isAdmin = ($_SESSION['role'] ?? '') === 'admin' && isset($_GET['admin']);
requireRole($isAdmin ? 'admin' : 'customer', $isAdmin ? 'login.php' : 'login.php');
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$order = $orderId
    ? pharmacyOrderDetails($orderId, $isAdmin ? null : $_SESSION['rememberUser'])
    : null;
if (!$order) {
    http_response_code(404);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order details | Pharmacy</title>
    <link rel="stylesheet" href="../css/home.css">
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>
<main class="medicine-section invoice">
    <p class="no-print"><a href="<?php echo $isAdmin ? 'orders.php' : 'orderHistory.php'; ?>">← Back to orders</a></p>
    <?php if (!$order): ?>
        <div class="empty-state"><h1>Order not found</h1></div>
    <?php else: ?>
        <div class="section-heading">
            <h1>Order <?php echo htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8'); ?></h1>
            <button class="no-print" type="button" onclick="window.print()">Print invoice</button>
        </div>
        <p>Placed: <?php echo htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p>Customer: <?php echo htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p>Address: <?php echo htmlspecialchars($order['address'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p>Phone: <?php echo htmlspecialchars($order['phone'], ENT_QUOTES, 'UTF-8'); ?></p>
        <p>Payment: <?php echo htmlspecialchars($order['payment_method'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($order['payment_status'], ENT_QUOTES, 'UTF-8'); ?>)</p>
        <p>Status: <?php echo htmlspecialchars(ucfirst($order['status']), ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Medicine</th><th>Quantity</th><th>Unit price</th><th>Total</th></tr></thead>
                <tbody>
                <?php foreach ($order['items'] as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['medicine_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo (int) $item['quantity']; ?></td>
                        <td>৳<?php echo number_format((float) $item['unit_price'], 2); ?></td>
                        <td>৳<?php echo number_format((float) $item['line_total'], 2); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <h2 class="total">Total: ৳<?php echo number_format((float) $order['total'], 2); ?></h2>
        <p class="manual-payment-note">Manual/demo order record. This invoice does not confirm an online payment.</p>
    <?php endif; ?>
</main>
</body>
</html>
