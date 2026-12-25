<?php
// staff.php - Staff Management (Doctor / Receptionist add, edit, activate/deactivate)
// Form submit হয় process_staff.php-তে; Activate/Deactivate যায় process_user.php-তে।
require_once 'config.php';

$conn = requireReadyDatabase();
requireAdmin();
$currentUser = $_SESSION['auth_user'];
$flashMessage = null;

// ---- Staff list ----
$staffList = [];
$sql = "SELECT u.id, u.name, u.email, u.role, u.consultation_fee, u.status, COALESCE(d.name, 'N/A') AS department
        FROM users u LEFT JOIN departments d ON d.id = u.department_id
        WHERE u.role IN ('Doctor', 'Receptionist') ORDER BY u.id DESC";
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $staffList[] = $row;
    }
    mysqli_free_result($result);
}

// ---- Department dropdown ----
$departments = [];
$result = mysqli_query($conn, 'SELECT id, name FROM departments ORDER BY name');
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $departments[] = $row;
    }
    mysqli_free_result($result);
}

// ---- Edit mode: staff.php?edit=ID ----
$staffToEdit = null;
$editId = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT);
if ($editId && $editId > 0) {
    $stmt = mysqli_prepare($conn, 'SELECT id, name, email, role, department_id, consultation_fee, status FROM users WHERE id = ? LIMIT 1');
    if ($stmt) {
        $editId = (int)$editId;
        mysqli_stmt_bind_param($stmt, 'i', $editId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $candidate = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);
        if ($candidate && in_array($candidate['role'], ['Doctor', 'Receptionist'], true)) {
            $staffToEdit = $candidate;
        }
    }
    if (!$staffToEdit) {
        $flashMessage = ['type' => 'error', 'message' => 'Staff account পাওয়া যায়নি।'];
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
    <title>Staff Management - CarePoint Hospital Admin</title>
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
    <h2><?php echo $staffToEdit ? 'Edit Staff Information' : 'Add New Staff'; ?></h2>
    <p>Doctor-এর Department ও Consultation Fee প্রয়োজন। Receptionist-এর জন্য এই দুটি field প্রযোজ্য নয়। Server-side PHP validation সবসময় চালু থাকে।</p>
    <form method="POST" action="process_staff.php">
        <input type="hidden" name="action" value="<?php echo $staffToEdit ? 'staff_update' : 'staff_create'; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
        <?php if ($staffToEdit): ?>
            <input type="hidden" name="id" value="<?php echo (int)$staffToEdit['id']; ?>">
        <?php endif; ?>
        <p>
            <label for="staff-name">Full Name</label><br>
            <input type="text" id="staff-name" name="name" maxlength="100" value="<?php echo h($staffToEdit['name'] ?? ''); ?>" required>
        </p>
        <p>
            <label for="staff-email">Email Address</label><br>
            <input type="email" id="staff-email" name="email" maxlength="150" value="<?php echo h($staffToEdit['email'] ?? ''); ?>" required>
        </p>
        <p>
            <label for="staff-role">User Role</label><br>
            <select id="staff-role" name="role" required>
                <option value="">Select role</option>
                <option value="Doctor" <?php echo (($staffToEdit['role'] ?? '') === 'Doctor') ? 'selected' : ''; ?>>Doctor</option>
                <option value="Receptionist" <?php echo (($staffToEdit['role'] ?? '') === 'Receptionist') ? 'selected' : ''; ?>>Receptionist</option>
            </select>
        </p>
        <p>
            <label for="staff-department">Department (Doctor only)</label><br>
            <select id="staff-department" name="department_id">
                <option value="">Select department</option>
                <?php foreach ($departments as $department): ?>
                    <option value="<?php echo (int)$department['id']; ?>" <?php echo ((int)($staffToEdit['department_id'] ?? 0) === (int)$department['id']) ? 'selected' : ''; ?>>
                        <?php echo h($department['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="staff-fee">Consultation Fee (BDT, Doctor only)</label><br>
            <input type="number" id="staff-fee" name="consultation_fee" min="0" step="0.01" value="<?php echo h($staffToEdit['consultation_fee'] ?? ''); ?>">
        </p>
        <p>
            <label for="staff-password"><?php echo $staffToEdit ? 'New Password (leave blank to keep current password)' : 'Temporary Password (minimum 6 characters)'; ?></label><br>
            <input type="password" id="staff-password" name="password" <?php echo $staffToEdit ? '' : 'required'; ?> minlength="6" autocomplete="new-password">
        </p>
        <button type="submit"><?php echo $staffToEdit ? 'Save Changes' : 'Add Staff'; ?></button>
        <?php if ($staffToEdit): ?>
            <a href="staff.php">Cancel edit</a>
        <?php endif; ?>
    </form>
</section>
<section>
    <h2>Staff List</h2>
    <?php if (!$staffList): ?>
        <p>No staff accounts found.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Fee (BDT)</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($staffList as $staff): ?>
                <tr>
                    <td><?php echo h($staff['name']); ?></td>
                    <td><?php echo h($staff['email']); ?></td>
                    <td><?php echo h($staff['role']); ?></td>
                    <td><?php echo h($staff['department']); ?></td>
                    <td><?php echo number_format((float)$staff['consultation_fee'], 2); ?></td>
                    <td><?php echo (int)$staff['status'] === 1 ? 'Active' : 'Inactive'; ?></td>
                    <td>
                        <a href="staff.php?edit=<?php echo (int)$staff['id']; ?>">Edit</a>
                        <form method="POST" action="process_user.php">
                            <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
                            <input type="hidden" name="id" value="<?php echo (int)$staff['id']; ?>">
                            <input type="hidden" name="status" value="<?php echo (int)$staff['status'] === 1 ? 0 : 1; ?>">
                            <input type="hidden" name="return_page" value="staff">
                            <button type="submit"><?php echo (int)$staff['status'] === 1 ? 'Deactivate' : 'Activate'; ?></button>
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
