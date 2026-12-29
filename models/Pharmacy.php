<?php
require_once __DIR__ . '/dbconn.php';

function pharmacyStatement($conn, $sql, $types = '', $params = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        throw new RuntimeException(mysqli_error($conn));
    }

    if ($types !== '') {
        $arguments = [$types];
        foreach ($params as $index => &$value) {
            $arguments[] = &$value;
        }
        unset($value);

        if (!call_user_func_array([$stmt, 'bind_param'], $arguments)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            throw new RuntimeException($error);
        }
    }

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException($error);
    }

    return $stmt;
}

function pharmacyRows($conn, $sql, $types = '', $params = [])
{
    $stmt = pharmacyStatement($conn, $sql, $types, $params);
    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException($error);
    }

    $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

function pharmacyRow($conn, $sql, $types = '', $params = [])
{
    $rows = pharmacyRows($conn, $sql, $types, $params);
    return $rows ? $rows[0] : null;
}

function pharmacyExecute($conn, $sql, $types = '', $params = [])
{
    $stmt = pharmacyStatement($conn, $sql, $types, $params);
    $result = [
        'affected_rows' => mysqli_stmt_affected_rows($stmt),
        'insert_id' => mysqli_stmt_insert_id($stmt)
    ];
    mysqli_stmt_close($stmt);
    return $result;
}

function pharmacyCategories()
{
    return pharmacyRows(connect(), "SELECT id, name, description FROM categories ORDER BY name");
}

function pharmacyCatalog($search = '', $categoryId = 0)
{
    $sql = "SELECT m.id, m.name, m.description, m.manufacturer, m.selling_price,
                   m.stock_quantity, m.expiry_date, m.image_path, c.name AS category
            FROM medicines m
            LEFT JOIN categories c ON c.id = m.category_id
            WHERE m.is_active = 1
              AND (m.expiry_date IS NULL OR m.expiry_date >= CURDATE())";
    $types = '';
    $params = [];

    if ($search !== '') {
        $sql .= " AND (m.name LIKE ? OR m.description LIKE ? OR m.manufacturer LIKE ?)";
        $term = '%' . $search . '%';
        $types .= 'sss';
        array_push($params, $term, $term, $term);
    }
    if ($categoryId > 0) {
        $sql .= " AND m.category_id = ?";
        $types .= 'i';
        $params[] = $categoryId;
    }

    return pharmacyRows(connect(), $sql . " ORDER BY m.name", $types, $params);
}

function pharmacyMedicine($medicineId)
{
    return pharmacyRow(
        connect(),
        "SELECT m.*, c.name AS category
         FROM medicines m LEFT JOIN categories c ON c.id = m.category_id
         WHERE m.id = ? AND m.is_active = 1
           AND (m.expiry_date IS NULL OR m.expiry_date >= CURDATE())",
        'i',
        [$medicineId]
    );
}

function pharmacyCartItems($username)
{
    return pharmacyRows(
        connect(),
        "SELECT c.id AS cart_id, c.medicine_id, c.medicine, c.price AS cart_price,
                c.quantity, m.name AS current_name, m.selling_price,
                m.stock_quantity, m.image_path
         FROM cart c LEFT JOIN medicines m ON m.id = c.medicine_id AND m.is_active = 1
             AND (m.expiry_date IS NULL OR m.expiry_date >= CURDATE())
         WHERE c.username = ? ORDER BY c.id",
        's',
        [$username]
    );
}

function pharmacyAddToCart($username, $medicineId, $quantity)
{
    $conn = connect();
    mysqli_begin_transaction($conn);

    try {
        $medicine = pharmacyRow(
            $conn,
            "SELECT id, name, selling_price, stock_quantity FROM medicines
             WHERE id = ? AND is_active = 1
               AND (expiry_date IS NULL OR expiry_date >= CURDATE()) FOR UPDATE",
            'i',
            [$medicineId]
        );
        if (!$medicine || (int) $medicine['stock_quantity'] < 1) {
            throw new RuntimeException('This medicine is currently out of stock.');
        }

        $cartItem = pharmacyRow(
            $conn,
            "SELECT id, quantity FROM cart WHERE username = ? AND medicine_id = ? LIMIT 1 FOR UPDATE",
            'si',
            [$username, $medicineId]
        );
        $newQuantity = $quantity + ($cartItem ? (int) $cartItem['quantity'] : 0);
        if ($newQuantity > (int) $medicine['stock_quantity']) {
            throw new RuntimeException('The requested quantity exceeds available stock.');
        }

        if ($cartItem) {
            pharmacyExecute(
                $conn,
                "UPDATE cart SET quantity = ?, price = ?, medicine = ? WHERE id = ? AND username = ?",
                'idsis',
                [$newQuantity, $medicine['selling_price'], $medicine['name'], $cartItem['id'], $username]
            );
        } else {
            pharmacyExecute(
                $conn,
                "INSERT INTO cart (username, medicine_id, medicine, price, quantity) VALUES (?, ?, ?, ?, ?)",
                'sisdi',
                [$username, $medicineId, $medicine['name'], $medicine['selling_price'], $quantity]
            );
        }

        mysqli_commit($conn);
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function pharmacyUpdateCartQuantity($username, $cartId, $quantity)
{
    if ($quantity < 1) {
        return pharmacyRemoveCartItem($username, $cartId);
    }

    $conn = connect();
    $item = pharmacyRow(
        $conn,
        "SELECT m.stock_quantity
         FROM cart c JOIN medicines m ON m.id = c.medicine_id
         WHERE c.id = ? AND c.username = ? AND m.is_active = 1
           AND (m.expiry_date IS NULL OR m.expiry_date >= CURDATE())",
        'is',
        [$cartId, $username]
    );
    if (!$item) {
        throw new RuntimeException('This cart item is no longer available.');
    }
    if ($quantity > (int) $item['stock_quantity']) {
        throw new RuntimeException('The requested quantity exceeds available stock.');
    }

    pharmacyExecute($conn, "UPDATE cart SET quantity = ? WHERE id = ? AND username = ?", 'iis', [
        $quantity,
        $cartId,
        $username
    ]);
}

function pharmacyRemoveCartItem($username, $cartId)
{
    return pharmacyExecute(
        connect(),
        "DELETE FROM cart WHERE id = ? AND username = ?",
        'is',
        [$cartId, $username]
    )['affected_rows'] > 0;
}

function pharmacyCartTotal($items)
{
    $total = 0.0;
    foreach ($items as $item) {
        $unitPrice = $item['medicine_id'] === null
            ? (float) $item['cart_price']
            : (float) $item['selling_price'];
        $total += $unitPrice * (int) $item['quantity'];
    }
    return $total;
}

function pharmacyCreateOrder($username, $customer, $email, $phone, $address, $method)
{
    if (!in_array($method, ['Cash', 'bKash', 'Nagad', 'Card'], true)) {
        throw new RuntimeException('Choose a supported payment method.');
    }

    $conn = connect();
    mysqli_begin_transaction($conn);

    try {
        $items = pharmacyRows(
            $conn,
            "SELECT c.id AS cart_id, c.medicine_id, c.quantity, m.name,
                    m.selling_price, m.stock_quantity
             FROM cart c LEFT JOIN medicines m ON m.id = c.medicine_id AND m.is_active = 1
                 AND (m.expiry_date IS NULL OR m.expiry_date >= CURDATE())
             WHERE c.username = ? FOR UPDATE",
            's',
            [$username]
        );
        if (!$items) {
            throw new RuntimeException('Your cart is empty.');
        }

        $total = 0.0;
        foreach ($items as $item) {
            if ($item['medicine_id'] === null || $item['name'] === null) {
                throw new RuntimeException('Remove an old unavailable cart item before checkout.');
            }
            if ((int) $item['quantity'] < 1 || (int) $item['quantity'] > (int) $item['stock_quantity']) {
                throw new RuntimeException('Stock changed for ' . $item['name'] . '. Update your cart and try again.');
            }
            $total += (float) $item['selling_price'] * (int) $item['quantity'];
        }

        $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $order = pharmacyExecute(
            $conn,
            "INSERT INTO orders
                (order_number, username, customer_name, email, phone, address, total, payment_method)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            'ssssssds',
            [$orderNumber, $username, $customer, $email, $phone, $address, $total, $method]
        );
        $orderId = $order['insert_id'];

        foreach ($items as $item) {
            pharmacyExecute(
                $conn,
                "INSERT INTO order_items
                    (order_id, medicine_id, medicine_name, quantity, unit_price, line_total)
                 VALUES (?, ?, ?, ?, ?, ?)",
                'iisidd',
                [
                    $orderId,
                    $item['medicine_id'],
                    $item['name'],
                    $item['quantity'],
                    $item['selling_price'],
                    (float) $item['selling_price'] * (int) $item['quantity']
                ]
            );
            pharmacyExecute(
                $conn,
                "UPDATE medicines SET stock_quantity = stock_quantity - ?
                 WHERE id = ? AND stock_quantity >= ?",
                'iii',
                [$item['quantity'], $item['medicine_id'], $item['quantity']]
            );
            pharmacyExecute(
                $conn,
                "INSERT INTO stock_history (medicine_id, movement_type, quantity_change, reference_type, reference_id, notes)
                 VALUES (?, 'sale', ?, 'order', ?, ?)",
                'iiis',
                [$item['medicine_id'], -(int) $item['quantity'], $orderId, $orderNumber]
            );
        }

        pharmacyExecute(
            $conn,
            "INSERT INTO payment (order_id, username, customer, amount, method, phone, payment_status)
             VALUES (?, ?, ?, ?, ?, ?, 'manual_pending')",
            'issdss',
            [$orderId, $username, $customer, $total, $method, $phone]
        );
        pharmacyExecute($conn, "DELETE FROM cart WHERE username = ?", 's', [$username]);
        mysqli_commit($conn);
        return $orderNumber;
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function pharmacyOrdersForCustomer($username)
{
    return pharmacyRows(
        connect(),
        "SELECT id, order_number, total, payment_method, payment_status, status, created_at
         FROM orders WHERE username = ? ORDER BY created_at DESC",
        's',
        [$username]
    );
}

function pharmacyOrderDetails($orderId, $username = null)
{
    $conn = connect();
    if ($username === null) {
        $order = pharmacyRow($conn, "SELECT * FROM orders WHERE id = ?", 'i', [$orderId]);
    } else {
        $order = pharmacyRow($conn, "SELECT * FROM orders WHERE id = ? AND username = ?", 'is', [
            $orderId,
            $username
        ]);
    }
    if (!$order) {
        return null;
    }

    $order['items'] = pharmacyRows(
        $conn,
        "SELECT medicine_name, quantity, unit_price, line_total
         FROM order_items WHERE order_id = ? ORDER BY id",
        'i',
        [$orderId]
    );
    return $order;
}

function pharmacyAdminMedicines($search = '', $categoryId = 0)
{
    $sql = "SELECT m.*, c.name AS category
            FROM medicines m LEFT JOIN categories c ON c.id = m.category_id
            WHERE 1 = 1";
    $types = '';
    $params = [];
    if ($search !== '') {
        $term = '%' . $search . '%';
        $sql .= " AND (m.name LIKE ? OR m.manufacturer LIKE ? OR m.batch_number LIKE ?)";
        $types .= 'sss';
        array_push($params, $term, $term, $term);
    }
    if ($categoryId > 0) {
        $sql .= " AND m.category_id = ?";
        $types .= 'i';
        $params[] = $categoryId;
    }

    return pharmacyRows(connect(), $sql . " ORDER BY m.is_active DESC, m.name", $types, $params);
}

function pharmacyAdminMedicine($medicineId)
{
    return pharmacyRow(
        connect(),
        "SELECT * FROM medicines WHERE id = ?",
        'i',
        [$medicineId]
    );
}

function pharmacySaveMedicine($data, $medicineId = 0)
{
    $conn = connect();
    if ($medicineId > 0) {
        pharmacyExecute(
            $conn,
            "UPDATE medicines
             SET category_id = ?, name = ?, description = ?, manufacturer = ?,
                 purchase_price = ?, selling_price = ?, low_stock_threshold = ?,
                 expiry_date = NULLIF(?, ''), batch_number = ?, image_path = ?, is_active = 1
             WHERE id = ?",
            'isssddisssi',
            [
                $data['category_id'] ?: null,
                $data['name'],
                $data['description'],
                $data['manufacturer'],
                $data['purchase_price'],
                $data['selling_price'],
                $data['low_stock_threshold'],
                $data['expiry_date'],
                $data['batch_number'],
                $data['image_path'],
                $medicineId
            ]
        );
        return $medicineId;
    }

    return pharmacyExecute(
        $conn,
        "INSERT INTO medicines
            (category_id, name, description, manufacturer, purchase_price, selling_price,
             low_stock_threshold, expiry_date, batch_number, image_path)
         VALUES (?, ?, ?, ?, ?, ?, ?, NULLIF(?, ''), ?, ?)",
        'isssddisss',
        [
            $data['category_id'] ?: null,
            $data['name'],
            $data['description'],
            $data['manufacturer'],
            $data['purchase_price'],
            $data['selling_price'],
            $data['low_stock_threshold'],
            $data['expiry_date'],
            $data['batch_number'],
            $data['image_path']
        ]
    )['insert_id'];
}

function pharmacyDeleteMedicine($medicineId)
{
    $conn = connect();
    return pharmacyExecute(
        $conn,
        "UPDATE medicines SET is_active = 0 WHERE id = ? AND is_active = 1",
        'i',
        [$medicineId]
    )['affected_rows'] > 0;
}

function pharmacySaveCategory($name, $description, $categoryId = 0)
{
    $conn = connect();
    if ($categoryId > 0) {
        pharmacyExecute(
            $conn,
            "UPDATE categories SET name = ?, description = ? WHERE id = ?",
            'ssi',
            [$name, $description, $categoryId]
        );
        return $categoryId;
    }

    return pharmacyExecute(
        $conn,
        "INSERT INTO categories (name, description) VALUES (?, ?)",
        'ss',
        [$name, $description]
    )['insert_id'];
}

function pharmacyDeleteCategory($categoryId)
{
    $conn = connect();
    $used = pharmacyRow(
        $conn,
        "SELECT COUNT(*) AS count FROM medicines WHERE category_id = ?",
        'i',
        [$categoryId]
    );
    if ((int) $used['count'] > 0) {
        throw new RuntimeException('This category is assigned to medicines and cannot be deleted.');
    }

    return pharmacyExecute(
        $conn,
        "DELETE FROM categories WHERE id = ?",
        'i',
        [$categoryId]
    )['affected_rows'] > 0;
}

function pharmacySaveSupplier($data, $supplierId = 0)
{
    $conn = connect();
    if ($supplierId > 0) {
        pharmacyExecute(
            $conn,
            "UPDATE suppliers
             SET supplier_name = ?, company_name = ?, phone = ?, email = ?, address = ?
             WHERE id = ?",
            'sssssi',
            [
                $data['supplier_name'],
                $data['company_name'],
                $data['phone'],
                $data['email'],
                $data['address'],
                $supplierId
            ]
        );
        return $supplierId;
    }

    return pharmacyExecute(
        $conn,
        "INSERT INTO suppliers (supplier_name, company_name, phone, email, address)
         VALUES (?, ?, ?, ?, ?)",
        'sssss',
        [
            $data['supplier_name'],
            $data['company_name'],
            $data['phone'],
            $data['email'],
            $data['address']
        ]
    )['insert_id'];
}

function pharmacySuppliers()
{
    return pharmacyRows(connect(), "SELECT * FROM suppliers ORDER BY supplier_name");
}

function pharmacyDeleteSupplier($supplierId)
{
    return pharmacyExecute(connect(), "DELETE FROM suppliers WHERE id = ?", 'i', [$supplierId])['affected_rows'] > 0;
}

function pharmacyCreatePurchase($supplierId, $invoice, $notes, $userId, $items)
{
    if (!$items) {
        throw new RuntimeException('Add at least one medicine to this purchase.');
    }

    $conn = connect();
    mysqli_begin_transaction($conn);
    try {
        $purchase = pharmacyExecute(
            $conn,
            "INSERT INTO purchases (supplier_id, invoice_number, notes, created_by)
             VALUES (?, ?, ?, ?)",
            'issi',
            [$supplierId, $invoice, $notes, $userId]
        );
        $purchaseId = $purchase['insert_id'];
        $total = 0.0;

        foreach ($items as $item) {
            $medicine = pharmacyRow(
                $conn,
                "SELECT id, name FROM medicines WHERE id = ? AND is_active = 1 FOR UPDATE",
                'i',
                [$item['medicine_id']]
            );
            if (!$medicine || $item['quantity'] < 1 || $item['purchase_price'] < 0) {
                throw new RuntimeException('One of the purchase items is invalid.');
            }

            $lineTotal = $item['quantity'] * $item['purchase_price'];
            $total += $lineTotal;
            pharmacyExecute(
                $conn,
                "INSERT INTO purchase_items
                    (purchase_id, medicine_id, quantity, purchase_price, line_total)
                 VALUES (?, ?, ?, ?, ?)",
                'iiidd',
                [$purchaseId, $item['medicine_id'], $item['quantity'], $item['purchase_price'], $lineTotal]
            );
            pharmacyExecute(
                $conn,
                "UPDATE medicines SET stock_quantity = stock_quantity + ?, purchase_price = ? WHERE id = ?",
                'idi',
                [$item['quantity'], $item['purchase_price'], $item['medicine_id']]
            );
            pharmacyExecute(
                $conn,
                "INSERT INTO stock_history
                    (medicine_id, user_id, movement_type, quantity_change, reference_type, reference_id, notes)
                 VALUES (?, ?, 'purchase', ?, 'purchase', ?, ?)",
                'iiiis',
                [$item['medicine_id'], $userId, $item['quantity'], $purchaseId, $medicine['name']]
            );
        }

        pharmacyExecute($conn, "UPDATE purchases SET total = ? WHERE id = ?", 'di', [$total, $purchaseId]);
        mysqli_commit($conn);
        return $purchaseId;
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function pharmacyPurchases()
{
    return pharmacyRows(
        connect(),
        "SELECT p.id, p.invoice_number, p.total, p.created_at, s.supplier_name
         FROM purchases p JOIN suppliers s ON s.id = p.supplier_id
         ORDER BY p.created_at DESC"
    );
}

function pharmacyDashboardStats()
{
    $conn = connect();
    return [
        'medicines' => (int) pharmacyRow($conn, "SELECT COUNT(*) AS value FROM medicines WHERE is_active = 1")['value'],
        'customers' => (int) pharmacyRow($conn, "SELECT COUNT(*) AS value FROM users WHERE role = 'customer'")['value'],
        'suppliers' => (int) pharmacyRow($conn, "SELECT COUNT(*) AS value FROM suppliers")['value'],
        'orders' => (int) pharmacyRow($conn, "SELECT COUNT(*) AS value FROM orders")['value'],
        'sales' => (float) pharmacyRow(
            $conn,
            "SELECT COALESCE(SUM(total), 0) AS value FROM orders
             WHERE payment_status = 'paid' AND status <> 'cancelled'"
        )['value'],
        'low_stock' => (int) pharmacyRow(
            $conn,
            "SELECT COUNT(*) AS value FROM medicines
             WHERE is_active = 1 AND stock_quantity <= low_stock_threshold"
        )['value']
    ];
}

function pharmacyAdminOrders($search = '')
{
    $sql = "SELECT id, order_number, username, customer_name, total, payment_method,
                   payment_status, status, created_at FROM orders";
    if ($search !== '') {
        $term = '%' . $search . '%';
        return pharmacyRows(
            connect(),
            $sql . " WHERE order_number LIKE ? OR username LIKE ? OR customer_name LIKE ? ORDER BY created_at DESC",
            'sss',
            [$term, $term, $term]
        );
    }
    return pharmacyRows(connect(), $sql . " ORDER BY created_at DESC");
}

function pharmacyUpdateOrder($orderId, $status, $paymentStatus)
{
    $statuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
    if (!in_array($status, $statuses, true) || !in_array($paymentStatus, ['pending', 'paid', 'refunded'], true)) {
        throw new RuntimeException('Choose a valid order and payment status.');
    }

    $conn = connect();
    mysqli_begin_transaction($conn);
    try {
        $order = pharmacyRow(
            $conn,
            "SELECT status, payment_status FROM orders WHERE id = ? FOR UPDATE",
            'i',
            [$orderId]
        );
        if (!$order) {
            throw new RuntimeException('Order not found.');
        }

        if ($order['status'] === 'cancelled' && $status !== 'cancelled') {
            throw new RuntimeException('Cancelled orders cannot be reopened.');
        }

        if ($status === 'cancelled' && $order['payment_status'] === 'paid' && $paymentStatus !== 'refunded') {
            throw new RuntimeException('Refund a paid order when cancelling it.');
        }

        if ($status === 'cancelled' && $paymentStatus === 'paid') {
            throw new RuntimeException('A cancelled order cannot have paid status.');
        }

        if ($status === 'cancelled' && $order['status'] !== 'cancelled') {
            if (in_array($order['status'], ['shipped', 'delivered'], true)) {
                throw new RuntimeException('Shipped or delivered orders cannot be cancelled automatically.');
            }

            $items = pharmacyRows(
                $conn,
                "SELECT medicine_id, quantity FROM order_items WHERE order_id = ?",
                'i',
                [$orderId]
            );
            foreach ($items as $item) {
                if ($item['medicine_id'] !== null) {
                    pharmacyExecute(
                        $conn,
                        "UPDATE medicines SET stock_quantity = stock_quantity + ? WHERE id = ?",
                        'ii',
                        [$item['quantity'], $item['medicine_id']]
                    );
                    pharmacyExecute(
                        $conn,
                        "INSERT INTO stock_history
                            (medicine_id, movement_type, quantity_change, reference_type, reference_id, notes)
                         VALUES (?, 'cancellation', ?, 'order', ?, 'Order cancelled')",
                        'iii',
                        [$item['medicine_id'], $item['quantity'], $orderId]
                    );
                }
            }
        }

        pharmacyExecute(
            $conn,
            "UPDATE orders SET status = ?, payment_status = ? WHERE id = ?",
            'ssi',
            [$status, $paymentStatus, $orderId]
        );
        pharmacyExecute(
            $conn,
            "UPDATE payment SET payment_status = ? WHERE order_id = ?",
            'si',
            [$paymentStatus, $orderId]
        );
        mysqli_commit($conn);
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function pharmacyCustomers($search = '')
{
    $sql = "SELECT id, fullname, username, email, phone, address, is_active, created_at
            FROM users WHERE role = 'customer'";
    if ($search !== '') {
        $term = '%' . $search . '%';
        return pharmacyRows(
            connect(),
            $sql . " AND (fullname LIKE ? OR username LIKE ? OR email LIKE ?) ORDER BY created_at DESC",
            'sss',
            [$term, $term, $term]
        );
    }
    return pharmacyRows(connect(), $sql . " ORDER BY created_at DESC");
}

function pharmacySetCustomerActive($userId, $active)
{
    return pharmacyExecute(
        connect(),
        "UPDATE users SET is_active = ? WHERE id = ? AND role = 'customer'",
        'ii',
        [$active ? 1 : 0, $userId]
    )['affected_rows'] > 0;
}

function pharmacySales($from = '', $to = '')
{
    $sql = "SELECT id, order_number, customer_name, username, total, payment_method,
                   payment_status, status, created_at FROM orders
            WHERE status <> 'cancelled'";
    if ($from !== '' && $to !== '') {
        return pharmacyRows(
            connect(),
            $sql . " AND payment_status = 'paid' AND DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC",
            'ss',
            [$from, $to]
        );
    }
    return pharmacyRows(connect(), $sql . " AND payment_status = 'paid' ORDER BY created_at DESC");
}

function pharmacyInventory($filter = '')
{
    $sql = "SELECT id, name, stock_quantity, low_stock_threshold, expiry_date,
                   CASE
                       WHEN expiry_date < CURDATE() THEN 'Expired'
                       WHEN expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 'Expiring soon'
                       WHEN stock_quantity = 0 THEN 'Out of stock'
                       WHEN stock_quantity <= low_stock_threshold THEN 'Low stock'
                       ELSE 'In stock'
                   END AS stock_status
            FROM medicines WHERE is_active = 1";
    if ($filter === 'expired') {
        $sql .= " AND expiry_date < CURDATE()";
    } elseif ($filter === 'expiring') {
        $sql .= " AND expiry_date >= CURDATE() AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
    } elseif ($filter === 'out') {
        $sql .= " AND stock_quantity = 0";
    } elseif ($filter === 'low') {
        $sql .= " AND stock_quantity <= low_stock_threshold";
    }
    return pharmacyRows(connect(), $sql . " ORDER BY stock_quantity, name");
}

function pharmacyAdjustStock($medicineId, $change, $userId, $notes)
{
    if ($change === 0) {
        throw new RuntimeException('Enter a non-zero stock adjustment.');
    }

    $conn = connect();
    mysqli_begin_transaction($conn);
    try {
        $medicine = pharmacyRow($conn, "SELECT stock_quantity FROM medicines WHERE id = ? FOR UPDATE", 'i', [
            $medicineId
        ]);
        if (!$medicine || (int) $medicine['stock_quantity'] + $change < 0) {
            throw new RuntimeException('The adjustment would result in invalid stock.');
        }

        pharmacyExecute($conn, "UPDATE medicines SET stock_quantity = stock_quantity + ? WHERE id = ?", 'ii', [
            $change,
            $medicineId
        ]);
        pharmacyExecute(
            $conn,
            "INSERT INTO stock_history (medicine_id, user_id, movement_type, quantity_change, notes)
             VALUES (?, ?, 'adjustment', ?, ?)",
            'iiis',
            [$medicineId, $userId, $change, $notes]
        );
        mysqli_commit($conn);
    } catch (Throwable $error) {
        mysqli_rollback($conn);
        throw $error;
    }
}

function pharmacyStockHistory()
{
    return pharmacyRows(
        connect(),
        "SELECT h.created_at, m.name, h.movement_type, h.quantity_change, h.notes
         FROM stock_history h JOIN medicines m ON m.id = h.medicine_id
         ORDER BY h.created_at DESC LIMIT 100"
    );
}

function pharmacyReport($from, $to)
{
    $conn = connect();
    return [
        'totals' => pharmacyRow(
            $conn,
            "SELECT COUNT(*) AS orders,
                    COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total ELSE 0 END), 0) AS revenue
             FROM orders WHERE status <> 'cancelled' AND DATE(created_at) BETWEEN ? AND ?",
            'ss',
            [$from, $to]
        ),
        'best_sellers' => pharmacyRows(
            $conn,
            "SELECT oi.medicine_name, SUM(oi.quantity) AS units, SUM(oi.line_total) AS revenue
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE o.status <> 'cancelled' AND o.payment_status = 'paid'
               AND DATE(o.created_at) BETWEEN ? AND ?
             GROUP BY oi.medicine_name ORDER BY units DESC LIMIT 10",
            'ss',
            [$from, $to]
        ),
        'purchases' => pharmacyRows(
            $conn,
            "SELECT p.id, p.total, p.created_at, s.supplier_name
             FROM purchases p JOIN suppliers s ON s.id = p.supplier_id
             WHERE DATE(p.created_at) BETWEEN ? AND ? ORDER BY p.created_at DESC",
            'ss',
            [$from, $to]
        )
    ];
}
