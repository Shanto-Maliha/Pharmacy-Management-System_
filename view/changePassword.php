<?php
session_start();
require '../models/security.php';
requireRole('admin', 'login.php');
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password | Pharmacy Admin</title>
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body class="admin-body">
<aside class="admin-sidebar">
    <div class="admin-logo">💊 Pharmacy</div>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a class="active" href="changePassword.php">Change Password</a>
        <a href="home.php">Customer Store</a>
        <a href="logout.php">Logout</a>
    </nav>
</aside>
<main class="admin-main">
    <header class="admin-topbar">
        <div><h1>Change Password</h1><p>Update your administrator account password</p></div>
        <span><?php echo htmlspecialchars($_SESSION['name'] ?? 'Administrator', ENT_QUOTES, 'UTF-8'); ?></span>
    </header>
    <?php if ($flash): ?><p class="admin-notice <?php echo $flash['type'] === 'error' ? 'error' : ''; ?>"><?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
    <section class="admin-panel">
        <form class="admin-form password-change-form" action="../controllers/adminPassword.php" method="POST">
            <?php echo csrfField(); ?>
            <label class="wide-field">Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
            <label>New password<input type="password" name="new_password" minlength="8" autocomplete="new-password" required></label>
            <label>Confirm new password<input type="password" name="confirm_password" minlength="8" autocomplete="new-password" required></label>
            <p class="wide-field">Use at least 8 characters with uppercase and lowercase letters, a number, and a symbol.</p>
            <button type="submit">Update password</button>
        </form>
    </section>
</main>
</body>
</html>
