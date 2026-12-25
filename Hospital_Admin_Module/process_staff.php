<?php
// process_staff.php - staff.php-র form (Add / Edit) এখানে আসে।
// action = staff_create  -> নতুন Doctor/Receptionist তৈরি
// action = staff_update  -> আগের Staff-এর তথ্য আপডেট
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('staff.php');
}

$conn = requireReadyDatabase();
requireAdmin();

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    mysqli_close($conn);
    setFlash('error', 'ফর্মের নিরাপত্তা যাচাই ব্যর্থ হয়েছে। আবার চেষ্টা করো।');
    redirectTo('index.php');
}

$action = (string)($_POST['action'] ?? '');
if ($action !== 'staff_create' && $action !== 'staff_update') {
    mysqli_close($conn);
    setFlash('error', 'অজানা action পাঠানো হয়েছে।');
    redirectTo('index.php');
}

$editingId = 0;
if ($action === 'staff_update') {
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        mysqli_close($conn);
        setFlash('error', 'সঠিক Staff ID পাওয়া যায়নি।');
        redirectTo('staff.php');
    }
    $editingId = (int)$id;
}
$failUrl = $editingId > 0 ? 'staff.php?edit=' . $editingId : 'staff.php';

// ---------- Validation ----------
$errors = [];
$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$role = (string)($_POST['role'] ?? '');
$password = (string)($_POST['password'] ?? '');
$departmentId = null;
$fee = 0.0;

if ($name === '') {
    $errors[] = 'নাম দিতে হবে।';
} elseif (!preg_match('/^[\p{L}\p{M}][\p{L}\p{M}\s.\x27-]{0,99}$/u', $name)) {
    $errors[] = 'নামে অক্ষর, space, dot, apostrophe বা hyphen ব্যবহার করো।';
}

if ($email === '') {
    $errors[] = 'ইমেইল দিতে হবে।';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    $errors[] = 'সঠিক ইমেইল ঠিকানা দাও।';
} else {
    // অন্য কোনো account-এ এই email আছে কি না (edit করলে নিজের id বাদ)
    $emailTaken = true; // query ব্যর্থ হলে নিরাপদ দিকে থাকি
    $stmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'si', $email, $editingId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $emailTaken = (bool)($result && mysqli_fetch_assoc($result));
        mysqli_stmt_close($stmt);
    }
    if ($emailTaken) {
        $errors[] = 'এই ইমেইল দিয়ে ইতিমধ্যে একটি account আছে।';
    }
}

if (!in_array($role, ['Doctor', 'Receptionist'], true)) {
    $errors[] = 'Role অবশ্যই Doctor অথবা Receptionist হতে হবে।';
}

if ($role === 'Doctor') {
    $departmentInput = filter_var($_POST['department_id'] ?? '', FILTER_VALIDATE_INT);
    $departmentFound = false;
    if ($departmentInput && $departmentInput > 0) {
        $departmentInput = (int)$departmentInput;
        $stmt = mysqli_prepare($conn, 'SELECT id FROM departments WHERE id = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $departmentInput);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $departmentFound = (bool)($result && mysqli_fetch_assoc($result));
            mysqli_stmt_close($stmt);
        }
    }
    if (!$departmentFound) {
        $errors[] = 'Doctor-এর জন্য একটি বৈধ Department নির্বাচন করো।';
    } else {
        $departmentId = $departmentInput;
    }

    $feeInput = trim((string)($_POST['consultation_fee'] ?? ''));
    if ($feeInput === '' || !is_numeric($feeInput) || (float)$feeInput < 0 || (float)$feeInput > 10000000) {
        $errors[] = 'Consultation fee শূন্য বা তার বেশি একটি বৈধ সংখ্যা হতে হবে।';
    } else {
        $fee = (float)$feeInput;
    }
}

if ($editingId === 0 && $password === '') {
    $errors[] = 'নতুন Staff account-এর জন্য password দিতে হবে।';
} elseif ($password !== '' && strlen($password) < 6) {
    $errors[] = 'Password কমপক্ষে ৬ অক্ষরের হতে হবে।';
}

if ($editingId > 0) {
    $existingRole = null;
    $stmt = mysqli_prepare($conn, 'SELECT role FROM users WHERE id = ? LIMIT 1');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $editingId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $existing = $result ? mysqli_fetch_assoc($result) : null;
        $existingRole = $existing['role'] ?? null;
        mysqli_stmt_close($stmt);
    }
    if (!in_array($existingRole, ['Doctor', 'Receptionist'], true)) {
        $errors[] = 'সম্পাদনার জন্য Staff account পাওয়া যায়নি।';
    }
}

if ($errors) {
    mysqli_close($conn);
    setFlash('error', implode(' ', $errors));
    redirectTo($failUrl);
}

// ---------- Save ----------
$ok = false;

if ($action === 'staff_create') {
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $sql = 'INSERT INTO users (name, email, password_hash, role, department_id, consultation_fee, status) VALUES (?, ?, ?, ?, ?, ?, 1)';
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ssssid', $name, $email, $passwordHash, $role, $departmentId, $fee);
        $ok = mysqli_stmt_execute($stmt);
        if (!$ok) {
            error_log('CarePoint createStaffUser failed: ' . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
    } else {
        error_log('CarePoint prepare createStaffUser failed: ' . mysqli_error($conn));
    }
    setFlash($ok ? 'success' : 'error', $ok
        ? 'Staff account সফলভাবে তৈরি হয়েছে।'
        : 'Staff account তৈরি করা যায়নি। Database log পরীক্ষা করো।');
} else {
    if ($password !== '') {
        // নতুন password দিলে hash বদলাবে; ফাঁকা থাকলে আগের hash-ই থাকবে
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET name = ?, email = ?, role = ?, department_id = ?, consultation_fee = ?, password_hash = ? WHERE id = ? AND role IN ('Doctor', 'Receptionist')";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sssidsi', $name, $email, $role, $departmentId, $fee, $passwordHash, $editingId);
        }
    } else {
        $sql = "UPDATE users SET name = ?, email = ?, role = ?, department_id = ?, consultation_fee = ? WHERE id = ? AND role IN ('Doctor', 'Receptionist')";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sssidi', $name, $email, $role, $departmentId, $fee, $editingId);
        }
    }

    if ($stmt) {
        $ok = mysqli_stmt_execute($stmt);
        if (!$ok) {
            error_log('CarePoint updateStaffUser failed: ' . mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
    } else {
        error_log('CarePoint prepare updateStaffUser failed: ' . mysqli_error($conn));
    }
    setFlash($ok ? 'success' : 'error', $ok
        ? 'Staff information আপডেট হয়েছে।'
        : 'Staff information আপডেট করা যায়নি।');
}

mysqli_close($conn);
redirectTo('staff.php');
