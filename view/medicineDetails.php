<?php
session_start();
require '../models/Pharmacy.php';
require '../models/security.php';

$medicineId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$medicine = $medicineId ? pharmacyMedicine($medicineId) : null;
if (!$medicine) {
    http_response_code(404);
}
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $medicine ? htmlspecialchars($medicine['name'], ENT_QUOTES, 'UTF-8') : 'Medicine not found'; ?> | Pharmacy</title>
    <link rel="stylesheet" href="../css/home.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>
<body>
<?php require 'storeHeader.php'; ?>
<main class="medicine-section">
    <p><a href="home.php">← Back to pharmacy</a></p>
    <?php if ($flash): ?>
        <p class="notice <?php echo $flash['type'] === 'error' ? 'notice-error' : ''; ?>"><?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
    <?php if (!$medicine): ?>
        <div class="empty-state"><h1>Medicine not found</h1><p>This medicine may no longer be available.</p></div>
    <?php else: ?>
        <article class="medicine-detail">
            <img src="<?php echo !empty($medicine['image_path'])
                ? '../' . htmlspecialchars($medicine['image_path'], ENT_QUOTES, 'UTF-8')
                : '../Images/medicine1.jpg'; ?>"
                alt="<?php echo htmlspecialchars($medicine['name'], ENT_QUOTES, 'UTF-8'); ?>">
            <div>
                <p class="category"><?php echo htmlspecialchars($medicine['category'] ?? 'Other', ENT_QUOTES, 'UTF-8'); ?></p>
                <h1><?php echo htmlspecialchars($medicine['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
                <p><?php echo nl2br(htmlspecialchars($medicine['description'] ?? 'No description provided.', ENT_QUOTES, 'UTF-8')); ?></p>
                <p><strong>Manufacturer:</strong> <?php echo htmlspecialchars($medicine['manufacturer'] ?: 'Not specified', ENT_QUOTES, 'UTF-8'); ?></p>
                <p><strong>Available stock:</strong> <?php echo (int) $medicine['stock_quantity']; ?></p>
                <p><strong>Expiry date:</strong> <?php echo $medicine['expiry_date'] ? htmlspecialchars($medicine['expiry_date'], ENT_QUOTES, 'UTF-8') : 'Not specified'; ?></p>
                <h2>৳<?php echo number_format((float) $medicine['selling_price'], 2); ?></h2>
                <?php if ((int) $medicine['stock_quantity'] > 0): ?>
                    <?php if (!empty($_SESSION['loggedIn']) && ($_SESSION['role'] ?? '') === 'customer'): ?>
                        <form class="detail-add-form" action="../controllers/userCart.php" method="POST">
                            <?php echo csrfField(); ?>
                            <input type="hidden" name="medicine_id" value="<?php echo (int) $medicine['id']; ?>">
                            <label for="quantity">Quantity</label>
                            <input id="quantity" type="number" name="quantity" min="1" max="<?php echo (int) $medicine['stock_quantity']; ?>" value="1" required>
                            <button type="submit">Add to Cart</button>
                        </form>
                    <?php else: ?>
                        <a class="button-link" href="login.php">Login to order</a>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="availability out-stock">Currently out of stock</p>
                <?php endif; ?>
            </div>
        </article>
    <?php endif; ?>
</main>
<?php require 'storeFooter.php'; ?>
</body>
</html>
