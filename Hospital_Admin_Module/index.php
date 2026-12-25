<?php
// index.php - Admin Dashboard (login না করলে login.php-তে পাঠায়)
require_once 'config.php';

$conn = requireReadyDatabase();
requireAdmin();
$currentUser = $_SESSION['auth_user'];

// ---- Active Doctor / Patient / Receptionist count ----
$counts = ['doctors' => 0, 'patients' => 0, 'receptionists' => 0];
$sql = "SELECT
            SUM(CASE WHEN role = 'Doctor' AND status = 1 THEN 1 ELSE 0 END) AS doctors,
            SUM(CASE WHEN role = 'Patient' AND status = 1 THEN 1 ELSE 0 END) AS patients,
            SUM(CASE WHEN role = 'Receptionist' AND status = 1 THEN 1 ELSE 0 END) AS receptionists
        FROM users";
$result = mysqli_query($conn, $sql);
if ($result) {
    $row = mysqli_fetch_assoc($result);
    $counts['doctors'] = (int)($row['doctors'] ?? 0);
    $counts['patients'] = (int)($row['patients'] ?? 0);
    $counts['receptionists'] = (int)($row['receptionists'] ?? 0);
    mysqli_free_result($result);
}

// ---- Recent staff (সর্বশেষ ৬ জন Doctor/Receptionist) ----
$recentStaff = [];
$sql = "SELECT u.id, u.name, u.email, u.role, u.status,
               COALESCE(d.name, 'N/A') AS department
        FROM users u LEFT JOIN departments d ON d.id = u.department_id
        WHERE u.role IN ('Doctor', 'Receptionist')
        ORDER BY u.id DESC LIMIT 6";
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $recentStaff[] = $row;
    }
    mysqli_free_result($result);
}

// ---- Appointment count: shared appointments table পাওয়া গেলেই দেখায়, নইলে null ----
$appointmentCount = null;
if (preg_match('/^[A-Za-z0-9_]+$/', APPOINTMENTS_TABLE) && databaseTableExists($conn, APPOINTMENTS_TABLE)) {
    $result = mysqli_query($conn, 'SELECT COUNT(*) AS total FROM `' . APPOINTMENTS_TABLE . '`');
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $appointmentCount = (int)($row['total'] ?? 0);
        mysqli_free_result($result);
    } else {
        error_log('CarePoint could not read the configured appointments table: ' . mysqli_error($conn));
    }
}

mysqli_close($conn);
$flashMessage = consumeFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CarePoint Hospital Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <h1>CarePoint - Hospital Admin Panel</h1>
    <p>Signed in as <?php echo h($currentUser['name'] ?? 'Admin'); ?> (Admin)</p>
    <nav aria-label="Main navigation">
        <a href="index.php">Dashboard</a> |
        <a href="staff.php">Staff Management</a> |
        <a href="departments.php">Department Management</a> |
        <a href="users.php">Manage Users</a>
    </nav>
    <form method="POST" action="process_logout.php">
        <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
        <button type="submit">Log out</button>
    </form>
</header>
<hr>
<main>
<?php if (!empty($flashMessage)): ?>
    <p role="status"><strong><?php echo h(strtoupper($flashMessage['type'])); ?>:</strong> <?php echo h($flashMessage['message']); ?></p>
<?php endif; ?>

<section>
    <h2>Dashboard Overview</h2>
    <p>নিচের count-গুলো database-এর active account থেকে হিসাব করা হয়।</p>
    <ul>
        <li><strong>Total Doctors:</strong> <?php echo (int)$counts['doctors']; ?></li>
        <li><strong>Total Patients:</strong> <?php echo (int)$counts['patients']; ?></li>
        <li><strong>Total Appointments:</strong>
            <?php echo $appointmentCount === null ? 'Not connected to a shared appointments table' : (int)$appointmentCount; ?>
        </li>
        <li><strong>Total Receptionists:</strong> <?php echo (int)$counts['receptionists']; ?></li>
    </ul>
    <p><em>Appointment count কেবল configured shared table পাওয়া গেলে দেখাবে। কোনো sample সংখ্যা বা fake appointment যোগ করা হয়নি।</em></p>
</section>
<section>
    <h2>Recent Staff Members</h2>
    <?php if (!$recentStaff): ?>
        <p>এখনো কোনো Doctor বা Receptionist account নেই।</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($recentStaff as $staff): ?>
                <tr>
                    <td><?php echo h($staff['name']); ?></td>
                    <td><?php echo h($staff['email']); ?></td>
                    <td><?php echo h($staff['role']); ?></td>
                    <td><?php echo h($staff['department']); ?></td>
                    <td><?php echo (int)$staff['status'] === 1 ? 'Active' : 'Inactive'; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <p><a href="staff.php">Manage Staff</a></p>
</section>

</main>
<hr>
<footer>
    <p>CarePoint Hospital Admin Module - AIUB Web Technologies project prototype.</p>
</footer>
</body>
</html>
