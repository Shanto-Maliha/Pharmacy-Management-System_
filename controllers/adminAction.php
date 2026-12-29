<?php
require '../models/Pharmacy.php';
require '../models/security.php';
session_start();
requireRole('admin', '../view/login.php');
requireCsrfToken();

function adminUploadMedicineImage()
{
    if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK || $_FILES['image']['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Image upload failed or exceeds the 2 MB limit.');
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($_FILES['image']['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mimeType])) {
        throw new RuntimeException('Upload a JPG, PNG, or WebP medicine image.');
    }

    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Images' . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create the image upload folder.');
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $directory . DIRECTORY_SEPARATOR . $fileName)) {
        throw new RuntimeException('Could not save the uploaded image.');
    }

    return 'Images/uploads/' . $fileName;
}

$action = $_POST['action'] ?? '';
$redirects = [
    'medicine_save' => 'medicine.php',
    'medicine_archive' => 'medicine.php',
    'category_save' => 'category.php',
    'category_delete' => 'category.php',
    'supplier_save' => 'supplier.php',
    'supplier_delete' => 'supplier.php',
    'purchase_save' => 'purchase.php',
    'order_update' => 'orders.php',
    'customer_active' => 'customers.php',
    'customer_password' => 'customers.php',
    'stock_adjust' => 'inventory.php'
];
$redirect = $redirects[$action] ?? 'dashboard.php';

try {
    if ($action === 'medicine_save') {
        $medicineId = filter_var($_POST['medicine_id'] ?? 0, FILTER_VALIDATE_INT);
        $categoryId = filter_var($_POST['category_id'] ?? 0, FILTER_VALIDATE_INT);
        $name = trim($_POST['name'] ?? '');
        $sellingPrice = filter_var($_POST['selling_price'] ?? null, FILTER_VALIDATE_FLOAT);
        $purchasePrice = filter_var($_POST['purchase_price'] ?? null, FILTER_VALIDATE_FLOAT);
        $threshold = filter_var($_POST['low_stock_threshold'] ?? 5, FILTER_VALIDATE_INT);
        $expiry = trim($_POST['expiry_date'] ?? '');

        if (
            $medicineId === false
            || $medicineId < 0
            || $categoryId === false
            || $name === ''
            || strlen($name) > 150
            || $sellingPrice === false
            || $purchasePrice === false
            || $sellingPrice < 0
            || $purchasePrice < 0
            || $threshold === false
            || $threshold < 0
        ) {
            throw new RuntimeException('Enter a valid name, category, prices, and low-stock threshold.');
        }
        if ($expiry !== '' && !DateTime::createFromFormat('Y-m-d', $expiry)) {
            throw new RuntimeException('Enter a valid expiry date.');
        }

        $existing = $medicineId > 0 ? pharmacyAdminMedicine($medicineId) : null;
        if ($medicineId > 0 && !$existing) {
            throw new RuntimeException('Medicine not found.');
        }
        $imagePath = adminUploadMedicineImage();
        $data = [
            'category_id' => $categoryId ?: null,
            'name' => $name,
            'description' => trim($_POST['description'] ?? ''),
            'manufacturer' => trim($_POST['manufacturer'] ?? ''),
            'purchase_price' => $purchasePrice,
            'selling_price' => $sellingPrice,
            'low_stock_threshold' => $threshold,
            'expiry_date' => $expiry,
            'batch_number' => trim($_POST['batch_number'] ?? ''),
            'image_path' => $imagePath ?: ($existing['image_path'] ?? null)
        ];
        pharmacySaveMedicine($data, $medicineId);
        setFlashMessage($medicineId > 0 ? 'Medicine updated.' : 'Medicine added.');
    } elseif ($action === 'medicine_archive') {
        $medicineId = filter_var($_POST['medicine_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$medicineId || !pharmacyDeleteMedicine($medicineId)) {
            throw new RuntimeException('Medicine could not be archived.');
        }
        setFlashMessage('Medicine archived and removed from the customer catalog.');
    } elseif ($action === 'category_save') {
        $categoryId = filter_var($_POST['category_id'] ?? 0, FILTER_VALIDATE_INT);
        $name = trim($_POST['name'] ?? '');
        if ($categoryId === false || $name === '' || strlen($name) > 100) {
            throw new RuntimeException('Enter a category name up to 100 characters.');
        }
        pharmacySaveCategory($name, trim($_POST['description'] ?? ''), $categoryId);
        setFlashMessage($categoryId > 0 ? 'Category updated.' : 'Category added.');
    } elseif ($action === 'category_delete') {
        $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$categoryId || !pharmacyDeleteCategory($categoryId)) {
            throw new RuntimeException('Category could not be deleted.');
        }
        setFlashMessage('Category deleted.');
    } elseif ($action === 'supplier_save') {
        $supplierId = filter_var($_POST['supplier_id'] ?? 0, FILTER_VALIDATE_INT);
        $name = trim($_POST['supplier_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($supplierId === false || $name === '' || strlen($name) > 150) {
            throw new RuntimeException('Enter a supplier name up to 150 characters.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Enter a valid supplier email address.');
        }
        pharmacySaveSupplier([
            'supplier_name' => $name,
            'company_name' => trim($_POST['company_name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'email' => $email,
            'address' => trim($_POST['address'] ?? '')
        ], $supplierId);
        setFlashMessage($supplierId > 0 ? 'Supplier updated.' : 'Supplier added.');
    } elseif ($action === 'supplier_delete') {
        $supplierId = filter_var($_POST['supplier_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$supplierId || !pharmacyDeleteSupplier($supplierId)) {
            throw new RuntimeException('Supplier could not be deleted. Suppliers used by purchases must be retained.');
        }
        setFlashMessage('Supplier deleted.');
    } elseif ($action === 'purchase_save') {
        $supplierId = filter_var($_POST['supplier_id'] ?? null, FILTER_VALIDATE_INT);
        $medicineIds = $_POST['medicine_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $prices = $_POST['purchase_price'] ?? [];
        if (!$supplierId || !is_array($medicineIds) || !is_array($quantities) || !is_array($prices)) {
            throw new RuntimeException('Select a supplier and valid purchase items.');
        }

        $items = [];
        foreach (array_values($medicineIds) as $index => $medicineIdValue) {
            $medicineId = filter_var($medicineIdValue, FILTER_VALIDATE_INT);
            $quantity = filter_var($quantities[$index] ?? null, FILTER_VALIDATE_INT);
            $price = filter_var($prices[$index] ?? null, FILTER_VALIDATE_FLOAT);
            if (!$medicineId || !$quantity || $quantity > 100000 || $price === false || $price < 0) {
                throw new RuntimeException('Enter a medicine, positive quantity, and valid purchase price for each row.');
            }
            $items[] = [
                'medicine_id' => $medicineId,
                'quantity' => $quantity,
                'purchase_price' => $price
            ];
        }

        pharmacyCreatePurchase(
            $supplierId,
            trim($_POST['invoice_number'] ?? ''),
            trim($_POST['notes'] ?? ''),
            (int) $_SESSION['user_id'],
            $items
        );
        setFlashMessage('Purchase saved and stock updated.');
    } elseif ($action === 'order_update') {
        $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$orderId) {
            throw new RuntimeException('Select a valid order.');
        }
        pharmacyUpdateOrder($orderId, $_POST['status'] ?? '', $_POST['payment_status'] ?? '');
        setFlashMessage('Order status updated.');
    } elseif ($action === 'customer_active') {
        $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $active = filter_var($_POST['is_active'] ?? null, FILTER_VALIDATE_INT);
        if (!$userId || !in_array($active, [0, 1], true) || !pharmacySetCustomerActive($userId, $active)) {
            throw new RuntimeException('Customer account could not be updated.');
        }
        setFlashMessage('Customer account status updated.');
    } elseif ($action === 'customer_password') {
        require '../models/User.php';
        $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $password = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (
            !$userId
            || strlen($password) < 8
            || !preg_match('/[A-Z]/', $password)
            || !preg_match('/[a-z]/', $password)
            || !preg_match('/[0-9]/', $password)
            || !preg_match('/[^A-Za-z0-9]/', $password)
        ) {
            throw new RuntimeException('Temporary password must have at least 8 characters, uppercase and lowercase letters, a number, and a symbol.');
        }
        if ($password !== $confirm) {
            throw new RuntimeException('Temporary passwords do not match.');
        }
        if (!resetCustomerPassword($userId, $password)) {
            throw new RuntimeException('Customer password could not be reset.');
        }
        setFlashMessage('Customer password reset. Share the temporary password with the customer using a trusted channel.');
    } elseif ($action === 'stock_adjust') {
        $medicineId = filter_var($_POST['medicine_id'] ?? null, FILTER_VALIDATE_INT);
        $change = filter_var($_POST['quantity_change'] ?? null, FILTER_VALIDATE_INT);
        if (!$medicineId || $change === false || abs($change) > 100000) {
            throw new RuntimeException('Enter a valid stock adjustment.');
        }
        pharmacyAdjustStock(
            $medicineId,
            $change,
            (int) $_SESSION['user_id'],
            trim($_POST['notes'] ?? '')
        );
        setFlashMessage('Stock adjustment saved.');
    } else {
        throw new RuntimeException('Unknown admin action.');
    }
} catch (RuntimeException $error) {
    setFlashMessage($error->getMessage(), 'error');
} catch (mysqli_sql_exception $error) {
    setFlashMessage('Database action failed. Check for duplicate or related records.', 'error');
}

header("Location: ../view/" . $redirect);
exit();
