<?php
// setup.php - প্রথম Admin account তৈরি করার page।
// অন্য কোনো page-এ database/table/Admin ঠিক না থাকলে এখানে পাঠানো হয়, তাই এই page-ই তিনটা অবস্থা দেখায়:
//   1) Database connect হয়নি  2) Table নেই (database.sql import করা হয়নি)  3) Admin নেই -> form
require_once 'config.php';

$conn = connectDB();
$errors = [];
$state = 'form'; // db_error | schema_required | exists | form

if (!$conn) {
    $state = 'db_error';
} elseif (!databaseSchemaReady($conn)) {
    $state = 'schema_required';
} elseif (adminExists($conn)) {
    $state = 'exists';
}

if ($state === 'form' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে। পেজ refresh করে আবার চেষ্টা করো।';
    }

    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($name === '' || !preg_match('/^[\p{L}\p{M}][\p{L}\p{M}\s.\x27-]{0,99}$/u', $name)) {
        $errors[] = 'সঠিক Admin name দাও।';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'সঠিক Email address দাও।';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
        if (!$stmt) {
            $errors[] = 'Email যাচাই করা যায়নি। Database log পরীক্ষা করো।';
        } else {
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if ($result && mysqli_fetch_assoc($result)) {
                $errors[] = 'এই Email address আগে থেকেই ব্যবহার করা হয়েছে।';
            }
            mysqli_stmt_close($stmt);
        }
    }

    if (strlen($password) < 8) {
        $errors[] = 'Admin password কমপক্ষে ৮ অক্ষরের হতে হবে।';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'দুটি password এক হয়নি।';
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (name, email, password_hash, role, department_id, consultation_fee, status) VALUES (?, ?, ?, 'Admin', NULL, 0, 1)";
        $stmt = mysqli_prepare($conn, $sql);
        $created = false;
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sss', $name, $email, $hash);
            $created = mysqli_stmt_execute($stmt);
            if (!$created) {
                error_log('CarePoint createAdminUser failed: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
        } else {
            error_log('CarePoint prepare createAdminUser failed: ' . mysqli_error($conn));
        }

        if ($created) {
            mysqli_close($conn);
            setFlash('success', 'প্রথম Admin account তৈরি হয়েছে। এখন লগইন করো।');
            redirectTo('login.php');
        }
        $errors[] = 'Admin account তৈরি করা যায়নি। Database log পরীক্ষা করো।';
    }
}

if ($conn) {
    mysqli_close($conn);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>First Admin Setup - CarePoint</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main>
<?php if ($state === 'db_error'): ?>
    <h1>Database Connection Failed</h1>
    <p>CarePoint local database-এ সংযোগ করা যায়নি। XAMPP MySQL চালু আছে কি না এবং <code>config.php</code>-এর database settings ঠিক আছে কি না পরীক্ষা করো।</p>
    <p>নিরাপত্তার জন্য raw database error এখানে দেখানো হচ্ছে না।</p>

<?php elseif ($state === 'schema_required'): ?>
    <h1>CarePoint - Database Setup Required</h1>
    <p>Database connection হয়েছে, কিন্তু প্রয়োজনীয় <code>users</code> এবং <code>departments</code> table পাওয়া যায়নি।</p>
    <ol>
        <li>XAMPP থেকে Apache ও MySQL চালু করো।</li>
        <li><a href="http://localhost/phpmyadmin/">phpMyAdmin</a> খোলো।</li>
        <li>Import থেকে <code>database.sql</code> ফাইলটি import করো।</li>
        <li>তারপর এই পেজ refresh করো।</li>
    </ol>
    <p>এই SQL একটি আলাদা local database <code>carepoint_hospital</code> তৈরি করে; এটি তোমাদের group's shared database নয়।</p>

<?php elseif ($state === 'exists'): ?>
    <h1>Create the First Admin Account</h1>
    <p>Admin account ইতিমধ্যে তৈরি হয়েছে। এই setup বন্ধ।</p>
    <p><a href="login.php">Go to Login</a></p>

<?php else: ?>
    <h1>Create the First Admin Account</h1>
    <p>তোমার নিজের Admin name, email ও password দাও। কোনো default password আগে থেকে সেট করা নেই।</p>
    <?php foreach ($errors as $error): ?>
        <p role="alert"><?php echo h($error); ?></p>
    <?php endforeach; ?>
    <form method="POST" action="setup.php">
        <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
        <p><label for="name">Admin Name</label><br><input type="text" id="name" name="name" maxlength="100" required></p>
        <p><label for="email">Admin Email</label><br><input type="email" id="email" name="email" maxlength="150" required></p>
        <p><label for="password">Password (minimum 8 characters)</label><br><input type="password" id="password" name="password" minlength="8" required autocomplete="new-password"></p>
        <p><label for="confirm-password">Confirm Password</label><br><input type="password" id="confirm-password" name="confirm_password" minlength="8" required autocomplete="new-password"></p>
        <button type="submit">Create Admin Account</button>
    </form>
<?php endif; ?>
</main>
</body>
</html>
