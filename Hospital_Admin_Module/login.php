<?php
// login.php - Admin login form। Form submit হয় process_login.php-তে।
require_once 'config.php';

$conn = requireReadyDatabase();
mysqli_close($conn);

if (isAdminLoggedIn()) {
    redirectTo('index.php');
}

$flashMessage = consumeFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - CarePoint</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main>
    <h1>CarePoint - Admin Login</h1>
    <p>শুধু সক্রিয় Admin account দিয়ে লগইন করা যাবে।</p>
    <?php if (!empty($flashMessage)): ?>
        <p role="alert"><strong><?php echo h(strtoupper($flashMessage['type'])); ?>:</strong> <?php echo h($flashMessage['message']); ?></p>
    <?php endif; ?>
    <form method="POST" action="process_login.php">
        <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
        <p>
            <label for="email">Email address</label><br>
            <input type="email" id="email" name="email" maxlength="150" value="<?php echo h($_COOKIE['carepoint_remember_email'] ?? ''); ?>" required>
        </p>
        <p>
            <label for="password">Password</label><br>
            <input type="password" id="password" name="password" required>
        </p>
        <p>
            <label><input type="checkbox" name="remember_email" value="1"> Remember my email for 7 days</label>
        </p>
        <button type="submit">Log in</button>
    </form>
</main>
</body>
</html>
