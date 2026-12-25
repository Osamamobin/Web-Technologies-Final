<?php
// process_login.php - login.php-র form এখানে আসে। যাচাই করে session তৈরি করে।
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('login.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlash('error', 'ফর্মের নিরাপত্তা যাচাই ব্যর্থ হয়েছে। আবার চেষ্টা করো।');
    redirectTo('login.php');
}

$conn = requireReadyDatabase();

$email = trim((string)($_POST['email'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$user = null;

if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $stmt = mysqli_prepare($conn, 'SELECT id, name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);
    }
}
mysqli_close($conn);

if (!$user || $user['role'] !== 'Admin' || (int)$user['status'] !== 1 || !password_verify($password, $user['password_hash'])) {
    setFlash('error', 'ইমেইল অথবা পাসওয়ার্ড সঠিক নয়।');
    redirectTo('login.php');
}

session_regenerate_id(true);
$_SESSION['auth_user'] = [
    'id' => (int)$user['id'],
    'name' => $user['name'],
    'email' => $user['email'],
    'role' => 'Admin'
];

// Cookie-তে শুধু email মনে রাখা হয় (optional)। Password বা login state রাখা হয় না।
$cookieOptions = [
    'path' => '/',
    'secure' => isSecureRequest(),
    'httponly' => true,
    'samesite' => 'Lax'
];
if (isset($_POST['remember_email']) && $_POST['remember_email'] === '1') {
    setcookie('carepoint_remember_email', $email, ['expires' => time() + (7 * 24 * 60 * 60)] + $cookieOptions);
} else {
    setcookie('carepoint_remember_email', '', ['expires' => time() - 3600] + $cookieOptions);
}

setFlash('success', 'স্বাগতম। তুমি সফলভাবে লগইন করেছ।');
redirectTo('index.php');
