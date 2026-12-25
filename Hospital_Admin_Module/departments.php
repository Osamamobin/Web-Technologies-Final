<?php
// departments.php - Department Management (add, edit, delete, Doctor assign)
// Form submit হয় process_department.php-তে।
require_once 'config.php';

$conn = requireReadyDatabase();
requireAdmin();
$currentUser = $_SESSION['auth_user'];
$flashMessage = null;

// ---- Department list (প্রতিটার Doctor সংখ্যা ও নামসহ) ----
$departmentList = [];
$sql = "SELECT d.id, d.name, d.consultation_fee,
               COUNT(u.id) AS doctor_count,
               COALESCE(GROUP_CONCAT(u.name ORDER BY u.name SEPARATOR ', '), 'None') AS doctor_names
        FROM departments d
        LEFT JOIN users u ON u.department_id = d.id AND u.role = 'Doctor'
        GROUP BY d.id, d.name, d.consultation_fee
        ORDER BY d.name";
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $departmentList[] = $row;
    }
    mysqli_free_result($result);
}

// ---- Assign dropdown-এর জন্য Active Doctor ----
$activeDoctors = [];
$result = mysqli_query($conn, "SELECT id, name FROM users WHERE role = 'Doctor' AND status = 1 ORDER BY name");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $activeDoctors[] = $row;
    }
    mysqli_free_result($result);
}

// ---- Edit mode: departments.php?edit=ID ----
$departmentToEdit = null;
$assignedDoctorId = 0;
$editId = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT);
if ($editId && $editId > 0) {
    $editId = (int)$editId;

    $stmt = mysqli_prepare($conn, 'SELECT id, name, consultation_fee FROM departments WHERE id = ? LIMIT 1');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $editId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $departmentToEdit = $result ? (mysqli_fetch_assoc($result) ?: null) : null;
        mysqli_stmt_close($stmt);
    }

    if ($departmentToEdit) {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE department_id = ? AND role = 'Doctor' AND status = 1 ORDER BY id LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $editId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = $result ? mysqli_fetch_assoc($result) : null;
            $assignedDoctorId = $row ? (int)$row['id'] : 0;
            mysqli_stmt_close($stmt);
        }
    } else {
        $flashMessage = ['type' => 'error', 'message' => 'Department পাওয়া যায়নি।'];
    }
}

mysqli_close($conn);
$flashMessage = $flashMessage ?: consumeFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Department Management - CarePoint Hospital Admin</title>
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
    <h2><?php echo $departmentToEdit ? 'Edit Department' : 'Add Department'; ?></h2>
    <p>Department fee update করলে ঐ Department-এ থাকা Doctor-দের consultation fee-ও sync হবে। Optional Doctor selection ঐ Doctor-কে Department-এ assign করবে।</p>
    <form method="POST" action="process_department.php">
        <input type="hidden" name="action" value="<?php echo $departmentToEdit ? 'department_update' : 'department_create'; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
        <?php if ($departmentToEdit): ?>
            <input type="hidden" name="id" value="<?php echo (int)$departmentToEdit['id']; ?>">
        <?php endif; ?>
        <p>
            <label for="department-name">Department Name</label><br>
            <input type="text" id="department-name" name="name" maxlength="100" value="<?php echo h($departmentToEdit['name'] ?? ''); ?>" required>
        </p>
        <p>
            <label for="department-fee">Consultation Fee (BDT)</label><br>
            <input type="number" id="department-fee" name="consultation_fee" min="0" step="0.01" value="<?php echo h($departmentToEdit['consultation_fee'] ?? ''); ?>" required>
        </p>
        <p>
            <label for="assigned-doctor">Assign Doctor (optional)</label><br>
            <select id="assigned-doctor" name="assigned_doctor_id">
                <option value="">Do not change doctor assignment</option>
                <?php foreach ($activeDoctors as $doctor): ?>
                    <option value="<?php echo (int)$doctor['id']; ?>" <?php echo ((int)$assignedDoctorId === (int)$doctor['id']) ? 'selected' : ''; ?>>
                        <?php echo h($doctor['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <button type="submit"><?php echo $departmentToEdit ? 'Save Changes' : 'Add Department'; ?></button>
        <?php if ($departmentToEdit): ?>
            <a href="departments.php">Cancel edit</a>
        <?php endif; ?>
    </form>
</section>
<section>
    <h2>Department List</h2>
    <?php if (!$departmentList): ?>
        <p>No departments found.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <thead><tr><th>Department</th><th>Consultation Fee (BDT)</th><th>Assigned Doctors</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($departmentList as $department): ?>
                <tr>
                    <td><?php echo h($department['name']); ?></td>
                    <td><?php echo number_format((float)$department['consultation_fee'], 2); ?></td>
                    <td><?php echo h($department['doctor_names']); ?> (<?php echo (int)$department['doctor_count']; ?>)</td>
                    <td>
                        <a href="departments.php?edit=<?php echo (int)$department['id']; ?>">Edit</a>
                        <form method="POST" action="process_department.php">
                            <input type="hidden" name="action" value="department_delete">
                            <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
                            <input type="hidden" name="id" value="<?php echo (int)$department['id']; ?>">
                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

</main>
<hr>
<footer>
    <p>CarePoint Hospital Admin Module - AIUB Web Technologies project prototype.</p>
</footer>
</body>
</html>
