<?php
session_start();
require '../models/Pharmacy.php';
require '../models/User.php';
require '../models/security.php';
requireRole('customer', 'login.php');

$cartItems = pharmacyCartItems($_SESSION['rememberUser']);
$orders = pharmacyOrdersForCustomer($_SESSION['rememberUser']);
$userName = $_SESSION['name'] ?? getUserFullname($_SESSION['rememberUser']);
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard | Pharmacy</title>
    <link rel="stylesheet" href="../css/user.css">
</head>
<body>
<aside class="sidebar">
    <h2>💊 Pharmacy</h2>
    <a href="user.php">🏠 Dashboard</a>
    <a href="home.php">💊 Browse Pharmacy</a>
    <a href="cart.php">🛒 Cart (<?php echo count($cartItems); ?>)</a>
    <a href="orderHistory.php">📦 My Orders</a>
    <a href="profile.php">👤 My Profile</a>
    <a href="logout.php">🚪 Logout</a>
</aside>
<main class="main">
    <header class="header">
        <h1>Welcome, <?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?></h1>
        <p>Browse medicines, manage your cart, and review your orders.</p>
    </header>
    <?php if ($flash): ?>
        <p class="notice <?php echo $flash['type'] === 'error' ? 'notice-error' : ''; ?>"><?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
    <section class="section dashboard-actions">
        <h2>Quick actions</h2>
        <a class="button-link" href="home.php">Browse medicines</a>
        <a class="button-link" href="cart.php">View cart (<?php echo count($cartItems); ?>)</a>
        <a class="button-link" href="orderHistory.php">Order history (<?php echo count($orders); ?>)</a>
        <a class="button-link" href="profile.php">Update profile</a>
    </section>
    <section class="section">
        <h2>Recent orders</h2>
        <?php if (!$orders): ?>
            <p>You have not placed an order yet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th><th>Details</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($orders, 0, 5) as $order): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>৳<?php echo number_format((float) $order['total'], 2); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($order['status']), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><a href="orderDetails.php?id=<?php echo (int) $order['id']; ?>">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
