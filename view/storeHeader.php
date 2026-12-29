<?php
$storeCartCount = 0;
if (!empty($_SESSION['loggedIn']) && ($_SESSION['role'] ?? '') === 'customer') {
    foreach (pharmacyCartItems($_SESSION['rememberUser']) as $cartItem) {
        $storeCartCount += (int) $cartItem['quantity'];
    }
}
?>
<header class="store-header">
    <a class="logo" href="home.php">💊 Pharmacy Management</a>
    <form class="search-box" action="home.php" method="GET">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="search" name="search" value="<?php echo htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search medicines">
        <button type="submit">Search</button>
    </form>
    <nav>
        <a href="home.php">Pharmacy</a>
        <?php if (!empty($_SESSION['loggedIn']) && ($_SESSION['role'] ?? '') === 'customer'): ?>
            <a href="user.php">Dashboard</a>
            <a href="orderHistory.php">Orders</a>
            <a class="cart" href="cart.php">Cart <span id="cartCount"><?php echo $storeCartCount; ?></span></a>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a class="signup" href="signup.php">Sign Up</a>
        <?php endif; ?>
    </nav>
</header>
