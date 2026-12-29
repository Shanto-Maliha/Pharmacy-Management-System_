<?php
session_start();
require '../models/Pharmacy.php';
require '../models/security.php';
requireRole('admin', 'login.php');

$stats = pharmacyDashboardStats();
$orders = array_slice(pharmacyAdminOrders(), 0, 8);
$lowStock = pharmacyInventory('low');
$flash = getFlashMessage();
$links = [
    ['Medicine management', 'medicine.php'],
    ['Categories', 'category.php'],
    ['Suppliers', 'supplier.php'],
    ['Record purchase', 'purchase.php'],
    ['Orders', 'orders.php'],
    ['Sales', 'sales.php'],
    ['Customers', 'customers.php'],
    ['Inventory', 'inventory.php'],
    ['Reports', 'reports.php']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Pharmacy</title>
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body class="admin-body">
<aside class="admin-sidebar">
    <div class="admin-logo">💊 Pharmacy</div>
    <nav>
        <a class="active" href="dashboard.php">Dashboard</a>
        <?php foreach ($links as $link): ?><a href="<?php echo htmlspecialchars($link[1], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($link[0], ENT_QUOTES, 'UTF-8'); ?></a><?php endforeach; ?>
        <a href="changePassword.php">Change Password</a>
        <a href="home.php">Customer Store</a>
        <a href="logout.php">Logout</a>
    </nav>
</aside>
<main class="admin-main">
    <header class="admin-topbar">
        <div><h1>Dashboard</h1><p>Live pharmacy operations overview</p></div>
        <span><?php echo htmlspecialchars($_SESSION['name'] ?? 'Administrator', ENT_QUOTES, 'UTF-8'); ?></span>
    </header>
    <?php if ($flash): ?><p class="admin-notice <?php echo $flash['type'] === 'error' ? 'error' : ''; ?>"><?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
    <section class="admin-stat-grid">
        <article><span>Total medicines</span><strong><?php echo $stats['medicines']; ?></strong></article>
        <article><span>Customers</span><strong><?php echo $stats['customers']; ?></strong></article>
        <article><span>Suppliers</span><strong><?php echo $stats['suppliers']; ?></strong></article>
        <article><span>Orders</span><strong><?php echo $stats['orders']; ?></strong></article>
        <article><span>Paid sales</span><strong>৳<?php echo number_format($stats['sales'], 2); ?></strong></article>
        <article><span>Low-stock items</span><strong><?php echo $stats['low_stock']; ?></strong></article>
    </section>
    <section class="admin-panel">
        <h2>Management pages</h2>
        <div class="admin-quick-links">
            <?php foreach ($links as $link): ?><a href="<?php echo htmlspecialchars($link[1], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($link[0], ENT_QUOTES, 'UTF-8'); ?> →</a><?php endforeach; ?>
        </div>
    </section>
    <section class="admin-panel">
        <div class="admin-panel-heading"><h2>Recent orders</h2><a href="orders.php">View all orders</a></div>
        <div class="table-wrap"><table><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th></tr></thead><tbody>
            <?php foreach ($orders as $order): ?><tr><td><?php echo htmlspecialchars($order['order_number'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8'); ?></td><td>৳<?php echo number_format((float) $order['total'], 2); ?></td><td><?php echo htmlspecialchars($order['payment_status'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo htmlspecialchars($order['created_at'], ENT_QUOTES, 'UTF-8'); ?></td></tr><?php endforeach; ?>
            <?php if (!$orders): ?><tr><td colspan="6">No orders have been placed.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
    <section class="admin-panel">
        <div class="admin-panel-heading"><h2>Low-stock alerts</h2><a href="inventory.php?filter=low">Open inventory</a></div>
        <div class="table-wrap"><table><thead><tr><th>Medicine</th><th>Current stock</th><th>Alert threshold</th></tr></thead><tbody>
            <?php foreach ($lowStock as $medicine): ?><tr><td><?php echo htmlspecialchars($medicine['name'], ENT_QUOTES, 'UTF-8'); ?></td><td><?php echo (int) $medicine['stock_quantity']; ?></td><td><?php echo (int) $medicine['low_stock_threshold']; ?></td></tr><?php endforeach; ?>
            <?php if (!$lowStock): ?><tr><td colspan="3">No low-stock medicines.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</main>
</body>
</html>
