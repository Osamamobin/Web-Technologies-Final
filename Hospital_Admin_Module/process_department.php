<?php
// process_department.php - departments.php-র form এখানে আসে।
// action = department_create | department_update | department_delete
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('departments.php');
}

$conn = requireReadyDatabase();
requireAdmin();

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    mysqli_close($conn);
    setFlash('error', 'ফর্মের নিরাপত্তা যাচাই ব্যর্থ হয়েছে। আবার চেষ্টা করো।');
    redirectTo('index.php');
}

$action = (string)($_POST['action'] ?? '');
if (!in_array($action, ['department_create', 'department_update', 'department_delete'], true)) {
    mysqli_close($conn);
    setFlash('error', 'অজানা action পাঠানো হয়েছে।');
    redirectTo('index.php');
}

// create-এ id নেই (0); update ও delete-এ id লাগে
$id = 0;
if ($action !== 'department_create') {
    $idInput = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
    if (!$idInput || $idInput < 1) {
        mysqli_close($conn);
        setFlash('error', $action === 'department_delete' ? 'সঠিক Department নির্বাচন করা হয়নি।' : 'সঠিক Department ID পাওয়া যায়নি।');
        redirectTo('departments.php');
    }
    $id = (int)$idInput;
}

// Department আছে কি না (update ও delete-এর জন্য)
$departmentExists = false;
if ($id > 0) {
    $stmt = mysqli_prepare($conn, 'SELECT id FROM departments WHERE id = ? LIMIT 1');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $departmentExists = (bool)($result && mysqli_fetch_assoc($result));
        mysqli_stmt_close($stmt);
    }
}

// ======================= DELETE =======================
if ($action === 'department_delete') {
    if (!$departmentExists) {
        mysqli_close($conn);
        setFlash('error', 'সঠিক Department নির্বাচন করা হয়নি।');
        redirectTo('departments.php');
    }

    mysqli_begin_transaction($conn);
    try {
        // আগে এই Department-এর Doctor-দের department ও fee reset
        $stmt = mysqli_prepare($conn, "UPDATE users SET department_id = NULL, consultation_fee = 0 WHERE department_id = ? AND role = 'Doctor'");
        if (!$stmt) {
            throw new RuntimeException('Could not prepare doctor unassignment.');
        }
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (!mysqli_stmt_execute($stmt)) {
            throw new RuntimeException(mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conn, 'DELETE FROM departments WHERE id = ?');
        if (!$stmt) {
            throw new RuntimeException('Could not prepare department deletion.');
        }
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (!mysqli_stmt_execute($stmt)) {
            throw new RuntimeException(mysqli_stmt_error($stmt));
        }
        $deleted = mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);

        if (!$deleted) {
            throw new RuntimeException('Department was not found.');
        }
        mysqli_commit($conn);
        $ok = true;
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        error_log('CarePoint deleteDepartment failed: ' . $e->getMessage());
        $ok = false;
    }

    mysqli_close($conn);
    setFlash($ok ? 'success' : 'error', $ok
        ? 'Department মুছে ফেলা হয়েছে। সংশ্লিষ্ট Doctor-দের Department ও fee reset হয়েছে।'
        : 'Department মুছে ফেলা যায়নি।');
    redirectTo('departments.php');
}

// ======================= CREATE / UPDATE =======================
$failUrl = $id > 0 ? 'departments.php?edit=' . $id : 'departments.php';
$errors = [];
$name = trim((string)($_POST['name'] ?? ''));
$feeInput = trim((string)($_POST['consultation_fee'] ?? ''));
$doctorInput = trim((string)($_POST['assigned_doctor_id'] ?? ''));
$doctorId = 0;
$fee = 0.0;

if ($name === '' || strlen($name) > 100) {
    $errors[] = 'Department name দিতে হবে (সর্বোচ্চ ১০০ অক্ষর)।';
} else {
    // একই নামে অন্য Department আছে কি না (edit করলে নিজের id বাদ)
    $nameTaken = true; // query ব্যর্থ হলে নিরাপদ দিকে থাকি
    $stmt = mysqli_prepare($conn, 'SELECT id FROM departments WHERE name = ? AND id <> ? LIMIT 1');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'si', $name, $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $nameTaken = (bool)($result && mysqli_fetch_assoc($result));
        mysqli_stmt_close($stmt);
    }
    if ($nameTaken) {
        $errors[] = 'এই Department name আগে থেকেই আছে।';
    }
}

if ($feeInput === '' || !is_numeric($feeInput) || (float)$feeInput < 0 || (float)$feeInput > 10000000) {
    $errors[] = 'Consultation fee শূন্য বা তার বেশি একটি বৈধ সংখ্যা হতে হবে।';
} else {
    $fee = (float)$feeInput;
}

if ($doctorInput !== '') {
    $doctorValue = filter_var($doctorInput, FILTER_VALIDATE_INT);
    $doctorActive = false;
    if ($doctorValue && $doctorValue > 0) {
        $doctorValue = (int)$doctorValue;
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE id = ? AND role = 'Doctor' AND status = 1 LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $doctorValue);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $doctorActive = (bool)($result && mysqli_fetch_assoc($result));
            mysqli_stmt_close($stmt);
        }
    }
    if (!$doctorActive) {
        $errors[] = 'শুধু Active Doctor নির্বাচন করা যাবে।';
    } else {
        $doctorId = $doctorValue;
    }
}

if ($id > 0 && !$departmentExists) {
    $errors[] = 'Department পাওয়া যায়নি।';
}

if ($errors) {
    mysqli_close($conn);
    setFlash('error', implode(' ', $errors));
    redirectTo($failUrl);
}

mysqli_begin_transaction($conn);
try {
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, 'UPDATE departments SET name = ?, consultation_fee = ? WHERE id = ?');
        if (!$stmt) {
            throw new RuntimeException('Could not prepare department update.');
        }
        mysqli_stmt_bind_param($stmt, 'sdi', $name, $fee, $id);
        if (!mysqli_stmt_execute($stmt)) {
            throw new RuntimeException(mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
        $departmentId = $id;
    } else {
        $stmt = mysqli_prepare($conn, 'INSERT INTO departments (name, consultation_fee) VALUES (?, ?)');
        if (!$stmt) {
            throw new RuntimeException('Could not prepare department insert.');
        }
        mysqli_stmt_bind_param($stmt, 'sd', $name, $fee);
        if (!mysqli_stmt_execute($stmt)) {
            throw new RuntimeException(mysqli_stmt_error($stmt));
        }
        $departmentId = (int)mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
    }

    // Department fee বদলালে ঐ Department-এর সব Doctor-এর fee-ও বদলে যায়
    $stmt = mysqli_prepare($conn, "UPDATE users SET consultation_fee = ? WHERE department_id = ? AND role = 'Doctor'");
    if (!$stmt) {
        throw new RuntimeException('Could not prepare assigned doctor fee update.');
    }
    mysqli_stmt_bind_param($stmt, 'di', $fee, $departmentId);
    if (!mysqli_stmt_execute($stmt)) {
        throw new RuntimeException(mysqli_stmt_error($stmt));
    }
    mysqli_stmt_close($stmt);

    // Optional: বেছে নেওয়া Active Doctor-কে এই Department-এ assign
    if ($doctorId > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE users SET department_id = ?, consultation_fee = ? WHERE id = ? AND role = 'Doctor' AND status = 1");
        if (!$stmt) {
            throw new RuntimeException('Could not prepare doctor assignment.');
        }
        mysqli_stmt_bind_param($stmt, 'idi', $departmentId, $fee, $doctorId);
        if (!mysqli_stmt_execute($stmt)) {
            throw new RuntimeException(mysqli_stmt_error($stmt));
        }
        mysqli_stmt_close($stmt);
    }

    mysqli_commit($conn);
    $ok = true;
} catch (Throwable $e) {
    mysqli_rollback($conn);
    error_log('CarePoint saveDepartment failed: ' . $e->getMessage());
    $ok = false;
}

mysqli_close($conn);
setFlash($ok ? 'success' : 'error', $ok
    ? 'Department তথ্য সফলভাবে সংরক্ষিত হয়েছে। Assigned Doctor-এর fee-ও sync করা হয়েছে।'
    : 'Department তথ্য সংরক্ষণ করা যায়নি।');
redirectTo('departments.php');
