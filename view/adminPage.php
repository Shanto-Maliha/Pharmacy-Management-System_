<?php
require '../models/Pharmacy.php';
require '../models/security.php';
session_start();
requireRole('admin', 'login.php');

$adminLinks = [
    'dashboard' => ['Dashboard', 'dashboard.php'],
    'medicine' => ['Medicines', 'medicine.php'],
    'category' => ['Categories', 'category.php'],
    'supplier' => ['Suppliers', 'supplier.php'],
    'purchase' => ['Purchases', 'purchase.php'],
    'sales' => ['Sales', 'sales.php'],
    'orders' => ['Orders', 'orders.php'],
    'customers' => ['Customers', 'customers.php'],
    'inventory' => ['Inventory', 'inventory.php'],
    'reports' => ['Reports', 'reports.php']
];
$section = isset($adminSection, $adminLinks[$adminSection]) ? $adminSection : 'dashboard';
$title = $adminLinks[$section][0];
$flash = getFlashMessage();
$search = trim($_GET['search'] ?? '');
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;
$categories = pharmacyCategories();
$records = [];
$editingMedicine = null;
$editingCategory = null;
$editingSupplier = null;
$suppliers = [];
$stats = [];
$report = null;
$resetCustomer = null;
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

switch ($section) {
    case 'medicine':
        $records = pharmacyAdminMedicines($search, $categoryId);
        $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
        $editingMedicine = $editId ? pharmacyAdminMedicine($editId) : null;
        break;
    case 'category':
        $records = $categories;
        $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
        foreach ($categories as $category) {
            if ($editId && (int) $category['id'] === $editId) {
                $editingCategory = $category;
                break;
            }
        }
        break;
    case 'supplier':
        $records = pharmacySuppliers();
        $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
        foreach ($records as $supplier) {
            if ($editId && (int) $supplier['id'] === $editId) {
                $editingSupplier = $supplier;
                break;
            }
        }
        break;
    case 'purchase':
        $suppliers = pharmacySuppliers();
        $records = pharmacyPurchases();
        $medicines = pharmacyAdminMedicines();
        $medicines = array_values(array_filter($medicines, function ($medicine) {
            return (int) $medicine['is_active'] === 1;
        }));
        break;
    case 'orders':
        $records = pharmacyAdminOrders($search);
        break;
    case 'sales':
        $from = DateTime::createFromFormat('Y-m-d', $from) ? $from : date('Y-m-01');
        $to = DateTime::createFromFormat('Y-m-d', $to) ? $to : date('Y-m-d');
        $records = pharmacySales($from, $to);
        break;
    case 'customers':
        $records = pharmacyCustomers($search);
        $resetId = filter_input(INPUT_GET, 'reset_password', FILTER_VALIDATE_INT);
        if ($resetId && $search === '') {
            foreach ($records as $customer) {
                if ((int) $customer['id'] === $resetId) {
                    $resetCustomer = $customer;
                    break;
                }
            }
        }
        break;
    case 'inventory':
        $filter = $_GET['filter'] ?? '';
        $records = pharmacyInventory($filter);
        $history = pharmacyStockHistory();
        break;
    case 'reports':
        $from = DateTime::createFromFormat('Y-m-d', $from) ? $from : date('Y-m-01');
        $to = DateTime::createFromFormat('Y-m-d', $to) ? $to : date('Y-m-d');
        $report = pharmacyReport($from, $to);
        $lowStock = pharmacyInventory('low');
        break;
}

function adminEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo adminEscape($title); ?> | Pharmacy Admin</title>
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/admin.css">
    <script src="../js/admin.js" defer></script>
</head>
<body class="admin-body">
<aside class="admin-sidebar">
    <div class="admin-logo">💊 Pharmacy</div>
    <nav>
        <?php foreach ($adminLinks as $key => $link): ?>
            <a class="<?php echo $key === $section ? 'active' : ''; ?>" href="<?php echo adminEscape($link[1]); ?>"><?php echo adminEscape($link[0]); ?></a>
        <?php endforeach; ?>
        <a href="changePassword.php">Change Password</a>
        <a href="home.php">Customer Store</a>
        <a href="logout.php">Logout</a>
    </nav>
</aside>
<main class="admin-main">
    <header class="admin-topbar">
        <div><h1><?php echo adminEscape($title); ?></h1><p>Pharmacy Management System</p></div>
        <span>Administrator</span>
    </header>
    <?php if ($flash): ?>
        <p class="admin-notice <?php echo $flash['type'] === 'error' ? 'error' : ''; ?>"><?php echo adminEscape($flash['message']); ?></p>
    <?php endif; ?>

    <?php if ($section === 'medicine'): ?>
        <section class="admin-panel">
            <h2><?php echo $editingMedicine ? 'Edit Medicine' : 'Add Medicine'; ?></h2>
            <form class="admin-form" action="../controllers/adminAction.php" method="POST" enctype="multipart/form-data">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="medicine_save">
                <input type="hidden" name="medicine_id" value="<?php echo (int) ($editingMedicine['id'] ?? 0); ?>">
                <label>Medicine name<input name="name" maxlength="150" value="<?php echo adminEscape($editingMedicine['name'] ?? ''); ?>" required></label>
                <label>Category<select name="category_id"><option value="0">Other / uncategorized</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo (int) $category['id']; ?>" <?php echo isset($editingMedicine['category_id']) && (int) $editingMedicine['category_id'] === (int) $category['id'] ? 'selected' : ''; ?>><?php echo adminEscape($category['name']); ?></option>
                    <?php endforeach; ?>
                </select></label>
                <label>Manufacturer<input name="manufacturer" maxlength="150" value="<?php echo adminEscape($editingMedicine['manufacturer'] ?? ''); ?>"></label>
                <label>Purchase price<input type="number" min="0" step="0.01" name="purchase_price" value="<?php echo adminEscape($editingMedicine['purchase_price'] ?? '0.00'); ?>" required></label>
                <label>Selling price<input type="number" min="0" step="0.01" name="selling_price" value="<?php echo adminEscape($editingMedicine['selling_price'] ?? '0.00'); ?>" required></label>
                <label>Low-stock threshold<input type="number" min="0" name="low_stock_threshold" value="<?php echo (int) ($editingMedicine['low_stock_threshold'] ?? 5); ?>" required></label>
                <label>Expiry date<input type="date" name="expiry_date" value="<?php echo adminEscape($editingMedicine['expiry_date'] ?? ''); ?>"></label>
                <label>Batch number<input name="batch_number" maxlength="80" value="<?php echo adminEscape($editingMedicine['batch_number'] ?? ''); ?>"></label>
                <label class="wide-field">Description<textarea name="description" rows="3"><?php echo adminEscape($editingMedicine['description'] ?? ''); ?></textarea></label>
                <label>Image (JPG, PNG, WebP; max 2 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-preview></label>
                <div class="image-preview" data-preview-container>
                    <?php if (!empty($editingMedicine['image_path'])): ?><img src="../<?php echo adminEscape($editingMedicine['image_path']); ?>" alt="Current medicine image"><?php endif; ?>
                </div>
                <button type="submit">Save medicine</button>
                <?php if ($editingMedicine): ?><a class="admin-button secondary" href="medicine.php">Cancel edit</a><?php endif; ?>
                <p class="wide-field">Stock is recorded through purchases and inventory adjustments; product edits do not overwrite stock.</p>
            </form>
        </section>
        <section class="admin-panel">
            <div class="admin-panel-heading"><h2>Medicine list</h2>
                <form class="admin-inline-form" method="GET"><input name="search" value="<?php echo adminEscape($search); ?>" placeholder="Search medicine">
                    <select name="category"><option value="0">All categories</option><?php foreach ($categories as $category): ?><option value="<?php echo (int) $category['id']; ?>" <?php echo $categoryId === (int) $category['id'] ? 'selected' : ''; ?>><?php echo adminEscape($category['name']); ?></option><?php endforeach; ?></select>
                    <button type="submit">Filter</button></form>
            </div>
            <div class="table-wrap"><table><thead><tr><th>Medicine</th><th>Category</th><th>Manufacturer</th><th>Purchase</th><th>Selling</th><th>Stock</th><th>Expiry</th><th>State</th><th>Actions</th></tr></thead><tbody>
                <?php foreach ($records as $medicine): ?>
                    <tr>
                        <td><?php echo adminEscape($medicine['name']); ?></td><td><?php echo adminEscape($medicine['category'] ?? 'Other'); ?></td>
                        <td><?php echo adminEscape($medicine['manufacturer'] ?? ''); ?></td>
                        <td>৳<?php echo number_format((float) $medicine['purchase_price'], 2); ?></td><td>৳<?php echo number_format((float) $medicine['selling_price'], 2); ?></td>
                        <td><?php echo (int) $medicine['stock_quantity']; ?></td><td><?php echo adminEscape($medicine['expiry_date'] ?? '—'); ?></td>
                        <td><?php echo (int) $medicine['is_active'] ? 'Active' : 'Archived'; ?></td>
                        <td class="actions"><a href="medicine.php?edit=<?php echo (int) $medicine['id']; ?>">Edit</a>
                            <?php if ((int) $medicine['is_active']): ?><form action="../controllers/adminAction.php" method="POST" data-confirm="Archive this medicine from the customer store?">
                                <?php echo csrfField(); ?><input type="hidden" name="action" value="medicine_archive"><input type="hidden" name="medicine_id" value="<?php echo (int) $medicine['id']; ?>"><button class="text-button danger" type="submit">Archive</button>
                            </form><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$records): ?><tr><td colspan="9">No medicines have been entered.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>

    <?php elseif ($section === 'category'): ?>
        <section class="admin-panel"><h2><?php echo $editingCategory ? 'Edit Category' : 'Add Category'; ?></h2>
            <form class="admin-form" action="../controllers/adminAction.php" method="POST">
                <?php echo csrfField(); ?><input type="hidden" name="action" value="category_save"><input type="hidden" name="category_id" value="<?php echo (int) ($editingCategory['id'] ?? 0); ?>">
                <label>Name<input name="name" maxlength="100" value="<?php echo adminEscape($editingCategory['name'] ?? ''); ?>" required></label>
                <label>Description<input name="description" maxlength="255" value="<?php echo adminEscape($editingCategory['description'] ?? ''); ?>"></label>
                <button type="submit">Save category</button><?php if ($editingCategory): ?><a class="admin-button secondary" href="category.php">Cancel</a><?php endif; ?>
            </form>
        </section>
        <section class="admin-panel"><h2>Categories</h2><div class="table-wrap"><table><thead><tr><th>Name</th><th>Description</th><th>Actions</th></tr></thead><tbody>
            <?php foreach ($records as $category): ?><tr><td><?php echo adminEscape($category['name']); ?></td><td><?php echo adminEscape($category['description'] ?? ''); ?></td><td class="actions"><a href="category.php?edit=<?php echo (int) $category['id']; ?>">Edit</a>
                <form action="../controllers/adminAction.php" method="POST" data-confirm="Delete this category? It must not be assigned to any medicine."><?php echo csrfField(); ?><input type="hidden" name="action" value="category_delete"><input type="hidden" name="category_id" value="<?php echo (int) $category['id']; ?>"><button class="text-button danger" type="submit">Delete</button></form></td></tr><?php endforeach; ?>
        </tbody></table></div></section>

    <?php elseif ($section === 'supplier'): ?>
        <section class="admin-panel"><h2><?php echo $editingSupplier ? 'Edit Supplier' : 'Add Supplier'; ?></h2>
            <form class="admin-form" action="../controllers/adminAction.php" method="POST">
                <?php echo csrfField(); ?><input type="hidden" name="action" value="supplier_save"><input type="hidden" name="supplier_id" value="<?php echo (int) ($editingSupplier['id'] ?? 0); ?>">
                <label>Supplier name<input name="supplier_name" maxlength="150" value="<?php echo adminEscape($editingSupplier['supplier_name'] ?? ''); ?>" required></label>
                <label>Company<input name="company_name" maxlength="150" value="<?php echo adminEscape($editingSupplier['company_name'] ?? ''); ?>"></label>
                <label>Phone<input name="phone" maxlength="30" value="<?php echo adminEscape($editingSupplier['phone'] ?? ''); ?>"></label>
                <label>Email<input type="email" name="email" maxlength="150" value="<?php echo adminEscape($editingSupplier['email'] ?? ''); ?>"></label>
                <label>Address<input name="address" maxlength="255" value="<?php echo adminEscape($editingSupplier['address'] ?? ''); ?>"></label>
                <button type="submit">Save supplier</button><?php if ($editingSupplier): ?><a class="admin-button secondary" href="supplier.php">Cancel</a><?php endif; ?>
            </form>
        </section>
        <section class="admin-panel"><h2>Suppliers</h2><div class="table-wrap"><table><thead><tr><th>Name</th><th>Company</th><th>Phone</th><th>Email</th><th>Address</th><th>Actions</th></tr></thead><tbody>
            <?php foreach ($records as $supplier): ?><tr><td><?php echo adminEscape($supplier['supplier_name']); ?></td><td><?php echo adminEscape($supplier['company_name'] ?? ''); ?></td><td><?php echo adminEscape($supplier['phone'] ?? ''); ?></td><td><?php echo adminEscape($supplier['email'] ?? ''); ?></td><td><?php echo adminEscape($supplier['address'] ?? ''); ?></td><td class="actions"><a href="supplier.php?edit=<?php echo (int) $supplier['id']; ?>">Edit</a><form action="../controllers/adminAction.php" method="POST" data-confirm="Delete this supplier? Suppliers linked to purchases cannot be deleted."><?php echo csrfField(); ?><input type="hidden" name="action" value="supplier_delete"><input type="hidden" name="supplier_id" value="<?php echo (int) $supplier['id']; ?>"><button class="text-button danger" type="submit">Delete</button></form></td></tr><?php endforeach; ?>
            <?php if (!$records): ?><tr><td colspan="6">No suppliers added.</td></tr><?php endif; ?>
        </tbody></table></div></section>

    <?php elseif ($section === 'purchase'): ?>
        <section class="admin-panel"><h2>Record a Purchase</h2>
            <?php if (!$suppliers || !$medicines): ?><p>Add at least one supplier and active medicine before recording stock purchases.</p><?php else: ?>
            <form class="admin-form" action="../controllers/adminAction.php" method="POST">
                <?php echo csrfField(); ?><input type="hidden" name="action" value="purchase_save">
                <label>Supplier<select name="supplier_id" required><option value="">Select supplier</option><?php foreach ($suppliers as $supplier): ?><option value="<?php echo (int) $supplier['id']; ?>"><?php echo adminEscape($supplier['supplier_name']); ?></option><?php endforeach; ?></select></label>
                <label>Invoice number<input name="invoice_number" maxlength="80"></label>
                <label class="wide-field">Notes<input name="notes" maxlength="255"></label>
                <div class="wide-field purchase-items" id="purchaseItems">
                    <div class="purchase-item-row">
                        <label>Medicine<select name="medicine_id[]" required><option value="">Select medicine</option><?php foreach ($medicines as $medicine): ?><option value="<?php echo (int) $medicine['id']; ?>"><?php echo adminEscape($medicine['name']); ?> (stock <?php echo (int) $medicine['stock_quantity']; ?>)</option><?php endforeach; ?></select></label>
                        <label>Quantity<input type="number" name="quantity[]" min="1" max="100000" required></label>
                        <label>Unit purchase price<input type="number" name="purchase_price[]" min="0" step="0.01" required></label>
                        <button class="button-secondary remove-purchase-item" type="button">Remove</button>
                    </div>
                </div>
                <button class="button-secondary wide-field" id="addPurchaseItem" type="button">Add another medicine</button>
                <button type="submit">Save purchase and add stock</button>
            </form><?php endif; ?>
        </section>
        <section class="admin-panel"><h2>Purchase history</h2><div class="table-wrap"><table><thead><tr><th>Purchase</th><th>Supplier</th><th>Invoice</th><th>Total</th><th>Date</th></tr></thead><tbody>
            <?php foreach ($records as $purchase): ?><tr><td><?php echo (int) $purchase['id']; ?></td><td><?php echo adminEscape($purchase['supplier_name']); ?></td><td><?php echo adminEscape($purchase['invoice_number'] ?? ''); ?></td><td>৳<?php echo number_format((float) $purchase['total'], 2); ?></td><td><?php echo adminEscape($purchase['created_at']); ?></td></tr><?php endforeach; ?>
            <?php if (!$records): ?><tr><td colspan="5">No purchases recorded.</td></tr><?php endif; ?>
        </tbody></table></div></section>

    <?php elseif ($section === 'orders'): ?>
        <section class="admin-panel"><div class="admin-panel-heading"><h2>Customer Orders</h2><form class="admin-inline-form"><input name="search" value="<?php echo adminEscape($search); ?>" placeholder="Order, customer, or username"><button>Search</button></form></div>
            <div class="table-wrap"><table><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Order status</th><th>Update</th><th>Details</th></tr></thead><tbody>
            <?php foreach ($records as $order): ?><tr><td><?php echo adminEscape($order['order_number']); ?><br><?php echo adminEscape($order['created_at']); ?></td><td><?php echo adminEscape($order['customer_name']); ?><br><?php echo adminEscape($order['username']); ?></td><td>৳<?php echo number_format((float) $order['total'], 2); ?></td><td><?php echo adminEscape($order['payment_method']); ?><br><?php echo adminEscape($order['payment_status']); ?></td><td><?php echo adminEscape($order['status']); ?></td><td>
                <form class="admin-inline-form" action="../controllers/adminAction.php" method="POST"><?php echo csrfField(); ?><input type="hidden" name="action" value="order_update"><input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                    <select name="status"><?php foreach (['pending','confirmed','processing','shipped','delivered','cancelled'] as $status): ?><option value="<?php echo $status; ?>" <?php echo $order['status'] === $status ? 'selected' : ''; ?>><?php echo ucfirst($status); ?></option><?php endforeach; ?></select>
                    <select name="payment_status"><?php foreach (['pending','paid','refunded'] as $paymentStatus): ?><option value="<?php echo $paymentStatus; ?>" <?php echo $order['payment_status'] === $paymentStatus ? 'selected' : ''; ?>><?php echo ucfirst($paymentStatus); ?></option><?php endforeach; ?></select><button>Save</button>
                </form></td><td><a href="orderDetails.php?id=<?php echo (int) $order['id']; ?>&admin=1">View</a></td></tr><?php endforeach; ?>
            <?php if (!$records): ?><tr><td colspan="7">No orders found.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>

    <?php elseif ($section === 'sales'): ?>
        <section class="admin-panel"><form class="admin-inline-form date-filter"><label>From<input type="date" name="from" value="<?php echo adminEscape($from); ?>"></label><label>To<input type="date" name="to" value="<?php echo adminEscape($to); ?>"></label><button>Filter</button><button type="button" onclick="window.print()">Print</button></form>
            <div class="table-wrap"><table><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th>Invoice</th></tr></thead><tbody>
            <?php foreach ($records as $sale): ?><tr><td><?php echo adminEscape($sale['order_number']); ?></td><td><?php echo adminEscape($sale['customer_name']); ?></td><td>৳<?php echo number_format((float) $sale['total'], 2); ?></td><td><?php echo adminEscape($sale['payment_method'] . ' / ' . $sale['payment_status']); ?></td><td><?php echo adminEscape($sale['status']); ?></td><td><?php echo adminEscape($sale['created_at']); ?></td><td><a href="orderDetails.php?id=<?php echo (int) $sale['id']; ?>&admin=1">Print invoice</a></td></tr><?php endforeach; ?>
            <?php if (!$records): ?><tr><td colspan="7">No sales in this date range.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>

    <?php elseif ($section === 'customers'): ?>
        <?php if ($resetCustomer): ?>
            <section class="admin-panel">
                <h2>Reset password for <?php echo adminEscape($resetCustomer['fullname']); ?></h2>
                <p>Set a temporary password and share it with the customer using a trusted channel.</p>
                <form class="admin-form" action="../controllers/adminAction.php" method="POST">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="customer_password">
                    <input type="hidden" name="user_id" value="<?php echo (int) $resetCustomer['id']; ?>">
                    <label>Temporary password<input type="password" name="new_password" minlength="8" autocomplete="new-password" required></label>
                    <label>Confirm temporary password<input type="password" name="confirm_password" minlength="8" autocomplete="new-password" required></label>
                    <p class="wide-field">Use at least 8 characters with uppercase and lowercase letters, a number, and a symbol.</p>
                    <button type="submit">Reset customer password</button>
                    <a class="admin-button secondary" href="customers.php">Cancel</a>
                </form>
            </section>
        <?php endif; ?>
        <section class="admin-panel"><div class="admin-panel-heading"><h2>Customer Accounts</h2><form class="admin-inline-form"><input name="search" value="<?php echo adminEscape($search); ?>" placeholder="Search customers"><button>Search</button></form></div>
            <div class="table-wrap"><table><thead><tr><th>Name</th><th>Username</th><th>Email</th><th>Phone</th><th>Address</th><th>Joined</th><th>Account</th><th>Actions</th></tr></thead><tbody>
            <?php foreach ($records as $customer): ?><tr><td><?php echo adminEscape($customer['fullname']); ?></td><td><?php echo adminEscape($customer['username']); ?></td><td><?php echo adminEscape($customer['email']); ?></td><td><?php echo adminEscape($customer['phone'] ?? ''); ?></td><td><?php echo adminEscape($customer['address'] ?? ''); ?></td><td><?php echo adminEscape($customer['created_at']); ?></td><td><form action="../controllers/adminAction.php" method="POST"><?php echo csrfField(); ?><input type="hidden" name="action" value="customer_active"><input type="hidden" name="user_id" value="<?php echo (int) $customer['id']; ?>"><input type="hidden" name="is_active" value="<?php echo (int) $customer['is_active'] ? 0 : 1; ?>"><button class="<?php echo (int) $customer['is_active'] ? 'button-secondary' : ''; ?>" type="submit"><?php echo (int) $customer['is_active'] ? 'Disable' : 'Enable'; ?></button></form></td><td><a href="customers.php?reset_password=<?php echo (int) $customer['id']; ?>">Reset password</a></td></tr><?php endforeach; ?>
            <?php if (!$records): ?><tr><td colspan="8">No customers found.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>

    <?php elseif ($section === 'inventory'): ?>
        <section class="admin-panel"><div class="admin-panel-heading"><h2>Stock and expiry</h2><form class="admin-inline-form"><select name="filter"><option value="">All active medicines</option><?php foreach (['low'=>'Low stock','out'=>'Out of stock','expired'=>'Expired','expiring'=>'Expiring soon'] as $key => $label): ?><option value="<?php echo $key; ?>" <?php echo ($_GET['filter'] ?? '') === $key ? 'selected' : ''; ?>><?php echo $label; ?></option><?php endforeach; ?></select><button>Filter</button></form></div>
            <div class="table-wrap"><table><thead><tr><th>Medicine</th><th>Stock</th><th>Threshold</th><th>Expiry</th><th>Status</th><th>Adjustment</th></tr></thead><tbody>
            <?php foreach ($records as $medicine): ?><tr><td><?php echo adminEscape($medicine['name']); ?></td><td><?php echo (int) $medicine['stock_quantity']; ?></td><td><?php echo (int) $medicine['low_stock_threshold']; ?></td><td><?php echo adminEscape($medicine['expiry_date'] ?? '—'); ?></td><td><?php echo adminEscape($medicine['stock_status']); ?></td><td><form class="admin-inline-form" action="../controllers/adminAction.php" method="POST"><?php echo csrfField(); ?><input type="hidden" name="action" value="stock_adjust"><input type="hidden" name="medicine_id" value="<?php echo (int) $medicine['id']; ?>"><input type="number" name="quantity_change" value="0" step="1" required aria-label="Stock change"><input name="notes" maxlength="255" placeholder="Reason" required><button>Adjust</button></form></td></tr><?php endforeach; ?>
            <?php if (!$records): ?><tr><td colspan="6">No medicines match this filter.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>
        <section class="admin-panel"><h2>Recent stock movements</h2><div class="table-wrap"><table><thead><tr><th>Date</th><th>Medicine</th><th>Type</th><th>Change</th><th>Notes</th></tr></thead><tbody>
            <?php foreach ($history as $movement): ?><tr><td><?php echo adminEscape($movement['created_at']); ?></td><td><?php echo adminEscape($movement['name']); ?></td><td><?php echo adminEscape($movement['movement_type']); ?></td><td><?php echo (int) $movement['quantity_change']; ?></td><td><?php echo adminEscape($movement['notes'] ?? ''); ?></td></tr><?php endforeach; ?>
            <?php if (!$history): ?><tr><td colspan="5">No stock movements yet.</td></tr><?php endif; ?>
        </tbody></table></div></section>

    <?php elseif ($section === 'reports'): ?>
        <section class="admin-panel"><div class="admin-panel-heading"><h2>Sales and purchase report</h2><div><button type="button" onclick="window.print()">Print report</button></div></div>
            <form class="admin-inline-form date-filter"><label>From<input type="date" name="from" value="<?php echo adminEscape($from); ?>"></label><label>To<input type="date" name="to" value="<?php echo adminEscape($to); ?>"></label><button>Run report</button></form>
            <div class="report-summary"><div><span>Orders</span><strong><?php echo (int) $report['totals']['orders']; ?></strong></div><div><span>Paid revenue</span><strong>৳<?php echo number_format((float) $report['totals']['revenue'], 2); ?></strong></div><div><span>Low-stock products</span><strong><?php echo count($lowStock); ?></strong></div></div>
            <h3>Best-selling medicines</h3><div class="table-wrap"><table><thead><tr><th>Medicine</th><th>Units</th><th>Revenue</th></tr></thead><tbody><?php foreach ($report['best_sellers'] as $item): ?><tr><td><?php echo adminEscape($item['medicine_name']); ?></td><td><?php echo (int) $item['units']; ?></td><td>৳<?php echo number_format((float) $item['revenue'], 2); ?></td></tr><?php endforeach; ?><?php if (!$report['best_sellers']): ?><tr><td colspan="3">No orders in this date range.</td></tr><?php endif; ?></tbody></table></div>
            <h3>Purchases</h3><div class="table-wrap"><table><thead><tr><th>Purchase</th><th>Supplier</th><th>Total</th><th>Date</th></tr></thead><tbody><?php foreach ($report['purchases'] as $purchase): ?><tr><td><?php echo (int) $purchase['id']; ?></td><td><?php echo adminEscape($purchase['supplier_name']); ?></td><td>৳<?php echo number_format((float) $purchase['total'], 2); ?></td><td><?php echo adminEscape($purchase['created_at']); ?></td></tr><?php endforeach; ?><?php if (!$report['purchases']): ?><tr><td colspan="4">No purchases in this date range.</td></tr><?php endif; ?></tbody></table></div>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
