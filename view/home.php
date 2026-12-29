<?php
session_start();
require '../models/Pharmacy.php';
require '../models/security.php';

$search = trim($_GET['search'] ?? '');
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;
$medicines = pharmacyCatalog($search, $categoryId);
$categories = pharmacyCategories();
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy | Pharmacy Management System</title>
    <link rel="stylesheet" href="../css/home.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>
<body>
<?php require 'storeHeader.php'; ?>

<section class="page-title">
    <h1>Find the medicine you need</h1>
    <p>Browse current pharmacy products and stock availability.</p>
</section>

<main class="medicine-section">
    <?php if ($flash): ?>
        <p class="notice <?php echo $flash['type'] === 'error' ? 'notice-error' : ''; ?>">
            <?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
        </p>
    <?php endif; ?>

    <form class="catalog-filters" method="GET" action="home.php">
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="0">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?php echo (int) $category['id']; ?>" <?php echo $categoryId === (int) $category['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="search" name="search" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Medicine, description, or manufacturer">
        <button type="submit">Apply filters</button>
        <a href="home.php">Clear</a>
    </form>

    <div class="section-heading">
        <h2><?php echo $search !== '' ? 'Search results' : 'Available medicines'; ?></h2>
        <span><?php echo count($medicines); ?> product(s)</span>
    </div>

    <?php if (!$medicines): ?>
        <div class="empty-state">
            <h2>No medicines are listed yet</h2>
            <p>Products and stock are maintained by the pharmacy administrator. Please check back later.</p>
        </div>
    <?php else: ?>
        <div class="medicine-container">
            <?php foreach ($medicines as $medicine): ?>
                <article class="medicine-card">
                    <a class="medicine-image-link" href="medicineDetails.php?id=<?php echo (int) $medicine['id']; ?>">
                        <img src="<?php echo !empty($medicine['image_path'])
                            ? '../' . htmlspecialchars($medicine['image_path'], ENT_QUOTES, 'UTF-8')
                            : '../Images/medicine1.jpg'; ?>"
                            alt="<?php echo htmlspecialchars($medicine['name'], ENT_QUOTES, 'UTF-8'); ?>">
                    </a>
                    <p class="category"><?php echo htmlspecialchars($medicine['category'] ?? 'Other', ENT_QUOTES, 'UTF-8'); ?></p>
                    <h3><a href="medicineDetails.php?id=<?php echo (int) $medicine['id']; ?>"><?php echo htmlspecialchars($medicine['name'], ENT_QUOTES, 'UTF-8'); ?></a></h3>
                    <p class="medicine-description"><?php echo htmlspecialchars($medicine['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="availability <?php echo (int) $medicine['stock_quantity'] > 0 ? 'in-stock' : 'out-stock'; ?>">
                        <?php echo (int) $medicine['stock_quantity'] > 0
                            ? 'In stock: ' . (int) $medicine['stock_quantity']
                            : 'Out of stock'; ?>
                    </p>
                    <div class="bottom">
                        <strong>৳<?php echo number_format((float) $medicine['selling_price'], 2); ?></strong>
                        <?php if ((int) $medicine['stock_quantity'] > 0): ?>
                            <?php if (!empty($_SESSION['loggedIn']) && ($_SESSION['role'] ?? '') === 'customer'): ?>
                                <form action="../controllers/userCart.php" method="POST">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="medicine_id" value="<?php echo (int) $medicine['id']; ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit">Add</button>
                                </form>
                            <?php else: ?>
                                <a class="button-link" href="login.php">Login to order</a>
                            <?php endif; ?>
                        <?php else: ?>
                            <button type="button" disabled>Unavailable</button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require 'storeFooter.php'; ?>
<script src="../js/home.js"></script>
</body>
</html>
