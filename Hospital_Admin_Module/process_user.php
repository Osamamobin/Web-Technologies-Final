<?php
// process_user.php - Activate / Deactivate button-এর form এখানে আসে (staff.php ও users.php থেকে)।
// Admin account-এর status বদলানো যায় না।
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('users.php');
}

$conn = requireReadyDatabase();
requireAdmin();

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    mysqli_close($conn);
    setFlash('error', 'ফর্মের নিরাপত্তা যাচাই ব্যর্থ হয়েছে। আবার চেষ্টা করো।');
    redirectTo('index.php');
}

// কোন page-এ ফিরে যাবে (শুধু নিচের তালিকার page-ই চলবে)
$returnPages = [
    'staff' => 'staff.php',
    'users' => 'users.php',
    'departments' => 'departments.php',
    'dashboard' => 'index.php'
];
$returnKey = (string)($_POST['return_page'] ?? '');
$returnUrl = $returnPages[$returnKey] ?? 'users.php';

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
$status = filter_var($_POST['status'] ?? '', FILTER_VALIDATE_INT);

if (!$id || $id < 1 || !in_array($status, [0, 1], true)) {
    mysqli_close($conn);
    setFlash('error', 'Status পরিবর্তনের জন্য সঠিক তথ্য পাওয়া যায়নি।');
    redirectTo($returnUrl);
}
$id = (int)$id;
$status = (int)$status;

// User আছে কি না এবং Admin নয় তো?
$user = null;
$stmt = mysqli_prepare($conn, 'SELECT id, role FROM users WHERE id = ? LIMIT 1');
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);
}

if (!$user || $user['role'] === 'Admin') {
    mysqli_close($conn);
    setFlash('error', 'এই account-এর status পরিবর্তন করা যাবে না।');
    redirectTo($returnUrl);
}

$ok = false;
$stmt = mysqli_prepare($conn, "UPDATE users SET status = ? WHERE id = ? AND role <> 'Admin'");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'ii', $status, $id);
    $ok = mysqli_stmt_execute($stmt);
    if (!$ok) {
        error_log('CarePoint setUserStatus failed: ' . mysqli_stmt_error($stmt));
    }
    mysqli_stmt_close($stmt);
}

mysqli_close($conn);
setFlash($ok ? 'success' : 'error', $ok
    ? 'User status পরিবর্তন হয়েছে।'
    : 'User status পরিবর্তন করা যায়নি।');
redirectTo($returnUrl);
