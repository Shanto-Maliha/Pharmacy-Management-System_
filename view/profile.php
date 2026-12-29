<?php
session_start();
require '../models/User.php';
require '../models/security.php';
requireRole('customer', 'login.php');
$user = getUser($_SESSION['rememberUser']);
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Pharmacy</title>
    <link rel="stylesheet" href="../css/payment.css">
    <link rel="stylesheet" href="../css/home.css">
</head>
<body>
<main class="profile-layout">
    <section class="payment-box">
        <a href="user.php">← Dashboard</a>
        <h1>My Profile</h1>
        <?php if ($flash): ?>
            <p class="notice <?php echo $flash['type'] === 'error' ? 'notice-error' : ''; ?>"><?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <?php if ($user): ?>
            <form action="../controllers/customerAction.php" method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="profile">
                <label for="fullname">Full name</label>
                <input id="fullname" name="fullname" maxlength="100" value="<?php echo htmlspecialchars($user['fullname'], ENT_QUOTES, 'UTF-8'); ?>" required>
                <label for="email">Email</label>
                <input id="email" type="email" name="email" maxlength="150" value="<?php echo htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8'); ?>" required>
                <label for="phone">Phone</label>
                <input id="phone" name="phone" maxlength="30" value="<?php echo htmlspecialchars($user['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                <label for="address">Delivery address</label>
                <textarea id="address" name="address" maxlength="255"><?php echo htmlspecialchars($user['address'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                <button type="submit">Save profile</button>
            </form>
            <hr>
            <form action="../controllers/customerAction.php" method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="password">
                <h2>Change password</h2>
                <label for="current_password">Current password</label>
                <input id="current_password" type="password" name="current_password" required>
                <label for="new_password">New password</label>
                <input id="new_password" type="password" name="new_password" required>
                <label for="confirm_password">Confirm new password</label>
                <input id="confirm_password" type="password" name="confirm_password" required>
                <button type="submit">Change password</button>
            </form>
        <?php else: ?>
            <p>Your profile could not be found.</p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
