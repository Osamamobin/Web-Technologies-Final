<?php
// users.php - Manage Users (Patient, Doctor, Receptionist list + Activate/Deactivate)
// Search-এর কাজ script.js করে (AJAX -> search_users.php); status বদল যায় process_user.php-তে।
require_once 'config.php';

$conn = requireReadyDatabase();
requireAdmin();
$currentUser = $_SESSION['auth_user'];

$userList = [];
$sql = "SELECT u.id, u.name, u.email, u.role, u.status, COALESCE(d.name, 'N/A') AS department
        FROM users u LEFT JOIN departments d ON d.id = u.department_id
        WHERE u.role IN ('Patient', 'Doctor', 'Receptionist')
        ORDER BY u.id DESC";
$result = mysqli_query($conn, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $userList[] = $row;
    }
    mysqli_free_result($result);
}

mysqli_close($conn);
$flashMessage = consumeFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - CarePoint Hospital Admin</title>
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
    <h2>Manage Users</h2>
    <p>এখানে Patient, Doctor ও Receptionist account দেখা যাবে। Search AJAX/JSON দিয়ে কাজ করে; status update সাধারণ PHP POST form দিয়ে হয়।</p>
    <p>
        <label for="user-search">Search by name or email</label><br>
        <input type="search" id="user-search" name="q" maxlength="80" placeholder="Type a name or email">
    </p>
    <p id="user-search-message" role="status" aria-live="polite"></p>
    <table border="1" cellpadding="6">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Status</th><th>Action</th></tr></thead>
        <tbody id="users-table" data-csrf-token="<?php echo h(csrfToken()); ?>">
        <?php if (!$userList): ?>
            <tr><td colspan="6">No registered users found.</td></tr>
        <?php else: ?>
            <?php foreach ($userList as $user): ?>
                <tr>
                    <td><?php echo h($user['name']); ?></td>
                    <td><?php echo h($user['email']); ?></td>
                    <td><?php echo h($user['role']); ?></td>
                    <td><?php echo h($user['department']); ?></td>
                    <td><?php echo (int)$user['status'] === 1 ? 'Active' : 'Inactive'; ?></td>
                    <td>
                        <form method="POST" action="process_user.php">
                            <input type="hidden" name="csrf_token" value="<?php echo h(csrfToken()); ?>">
                            <input type="hidden" name="id" value="<?php echo (int)$user['id']; ?>">
                            <input type="hidden" name="status" value="<?php echo (int)$user['status'] === 1 ? 0 : 1; ?>">
                            <input type="hidden" name="return_page" value="users">
                            <button type="submit"><?php echo (int)$user['status'] === 1 ? 'Deactivate' : 'Activate'; ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</section>

</main>
<hr>
<footer>
    <p>CarePoint Hospital Admin Module - AIUB Web Technologies project prototype.</p>
</footer>
<script src="script.js"></script>
</body>
</html>
