<?php
session_start();
require '../models/security.php';
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html>

<head>
	<meta charset="UTF-8">
	<title>Forgot Password</title>
	<link rel="stylesheet" href="../css/forgot.css">
</head>

<body>

<div class="container">

	<div class="left">
		<h1>Reset Password</h1>
		<p>Enter your account username and choose a new password.</p>
	</div>

	<div class="right">
		<form action="../controllers/forgotPassword.php" method="POST" onsubmit="return validateForgot(this);" novalidate>
			<?php echo csrfField(); ?>
			<h2>Forgot Password</h2>

			<p class="description">Use the username from your registered customer account.</p>

			<?php if ($flash): ?>
				<p class="form-message <?php echo $flash['type'] === 'error' ? 'error' : ''; ?>"><?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?></p>
			<?php endif; ?>

			<div class="input-box">
				<span>👤</span>
				<input type="text" name="username" placeholder="Username" autocomplete="username" required>
			</div>

			<div class="input-box">
				<span>🔒</span>
				<input type="password" name="newPassword" placeholder="New Password" autocomplete="new-password" required>
			</div>

			<div class="input-box">
				<span>🔒</span>
				<input type="password" name="confirmPassword" placeholder="Confirm Password" autocomplete="new-password" required>
			</div>

			<p class="password-hint">At least 8 characters, including uppercase and lowercase letters, a number, and a symbol.</p>

			<button type="submit">Reset Password</button>
			<p class="back-login">
				Remember your password?
				<a href="login.php">Login</a>
			</p>
		</form>
	</div>

</div>

<script src="../js/forgot.js"></script>
</body>
</html>
