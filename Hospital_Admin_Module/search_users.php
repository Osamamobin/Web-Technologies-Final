<?php
// search_users.php - AJAX endpoint। users.php-র search box (script.js) এখানে GET request পাঠায়,
// উত্তর আসে JSON array হিসেবে। Admin login না থাকলে 401।
ini_set('display_errors', '0');
require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

if (!isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required']);
    exit();
}

$conn = connectDB();
if (!$conn || !databaseSchemaReady($conn)) {
    http_response_code(503);
    echo json_encode(['error' => 'Database unavailable']);
    if ($conn) {
        mysqli_close($conn);
    }
    exit();
}

$search = trim((string)($_GET['q'] ?? ''));
if (function_exists('mb_substr')) {
    $search = mb_substr($search, 0, 80, 'UTF-8');
} else {
    $search = substr($search, 0, 80);
}

$sql = "SELECT u.id, u.name, u.email, u.role, u.status, COALESCE(d.name, 'N/A') AS department
        FROM users u LEFT JOIN departments d ON d.id = u.department_id
        WHERE u.role IN ('Patient', 'Doctor', 'Receptionist')";

$users = [];
if ($search !== '') {
    $stmt = mysqli_prepare($conn, $sql . ' AND (u.name LIKE ? OR u.email LIKE ?) ORDER BY u.id DESC');
    if ($stmt) {
        $like = '%' . $search . '%';
        mysqli_stmt_bind_param($stmt, 'ss', $like, $like);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $users[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $result = mysqli_query($conn, $sql . ' ORDER BY u.id DESC');
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $users[] = $row;
        }
        mysqli_free_result($result);
    }
}

echo json_encode($users, JSON_INVALID_UTF8_SUBSTITUTE);
mysqli_close($conn);
