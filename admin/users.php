
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(['admin']);

$pageTitle = 'User Management';
$pdo = db();

$message = '';
$error = '';

$allowedRoles = ['admin', 'staff', 'customer'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf()) {
        $error = 'Invalid request. Please try again.';
    } else {

        $action = $_POST['action'] ?? '';

        try {

            // ADD USER
            if ($action === 'add') {

                $username = trim($_POST['username'] ?? '');
                $fullName = trim($_POST['full_name'] ?? '');
                $password = $_POST['password'] ?? '';
                $role = $_POST['role'] ?? '';

                if ($username === '' || $fullName === '' || $password === '') {
                    throw new Exception('Please fill in all required fields.');
                }

                if (!in_array($role, $allowedRoles, true)) {
                    throw new Exception('Invalid user role.');
                }

                if (strlen($password) < 8 ||
                    !preg_match('/[A-Za-z]/', $password) ||
                    !preg_match('/[0-9]/', $password) ||
                    !preg_match('/[^A-Za-z0-9]/', $password)) {
                    throw new Exception(
                        'Password must contain at least 8 characters, including a letter, number and special character.'
                    );
                }

                $check = $pdo->prepare(
                    "SELECT id FROM users WHERE username = ?"
                );
                $check->execute([$username]);

                if ($check->fetch()) {
                    throw new Exception('Username already exists.');
                }

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare(
                    "INSERT INTO users
                    (username, password_hash, full_name, role, is_active)
                    VALUES (?, ?, ?, ?, 1)"
                );

                $stmt->execute([
                    $username,
                    $hash,
                    $fullName,
                    $role
                ]);

                $message = 'User added successfully.';
            }

            // UPDATE USER
            elseif ($action === 'update') {

                $id = (int)($_POST['id'] ?? 0);
                $username = trim($_POST['username'] ?? '');
                $fullName = trim($_POST['full_name'] ?? '');
                $role = $_POST['role'] ?? '';
                $password = $_POST['password'] ?? '';

                if ($id <= 0 || $username === '' || $fullName === '') {
                    throw new Exception('Please fill in all required fields.');
                }

                if (!in_array($role, $allowedRoles, true)) {
                    throw new Exception('Invalid user role.');
                }

                $check = $pdo->prepare(
                    "SELECT id FROM users WHERE username = ? AND id != ?"
                );
                $check->execute([$username, $id]);

                if ($check->fetch()) {
                    throw new Exception('Username already exists.');
                }

                $current = $pdo->prepare(
                    "SELECT * FROM users WHERE id = ?"
                );
                $current->execute([$id]);
                $existing = $current->fetch();

                if (!$existing) {
                    throw new Exception('User not found.');
                }

                // Prevent changing your own role
                if ($id === (int)$_SESSION['user_id'] &&
                    $role !== $existing['role']) {
                    throw new Exception('You cannot change your own role.');
                }

                // Prevent removing the last active administrator
                if ($existing['role'] === 'admin' &&
                    (int)$existing['is_active'] === 1 &&
                    $role !== 'admin') {

                    $count = $pdo->query(
                        "SELECT COUNT(*) FROM users
                         WHERE role = 'admin' AND is_active = 1"
                    )->fetchColumn();

                    if ($count <= 1) {
                        throw new Exception(
                            'You cannot remove the last active administrator.'
                        );
                    }
                }

                if ($password !== '') {

                    if (strlen($password) < 8 ||
                        !preg_match('/[A-Za-z]/', $password) ||
                        !preg_match('/[0-9]/', $password) ||
                        !preg_match('/[^A-Za-z0-9]/', $password)) {
                        throw new Exception(
                            'New password must contain at least 8 characters, including a letter, number and special character.'
                        );
                    }

                    $hash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $pdo->prepare(
                        "UPDATE users
                         SET username = ?, full_name = ?, role = ?,
                             password_hash = ?
                         WHERE id = ?"
                    );

                    $stmt->execute([
                        $username, $fullName, $role, $hash, $id
                    ]);

                } else {

                    $stmt = $pdo->prepare(
                        "UPDATE users
                         SET username = ?, full_name = ?, role = ?
                         WHERE id = ?"
                    );

                    $stmt->execute([
                        $username, $fullName, $role, $id
                    ]);
                }

                $message = 'User updated successfully.';
            }

            // ACTIVATE / DEACTIVATE USER
            elseif ($action === 'toggle') {

                $id = (int)($_POST['id'] ?? 0);

                if ($id === (int)$_SESSION['user_id']) {
                    throw new Exception(
                        'You cannot deactivate your own account.'
                    );
                }

                $stmt = $pdo->prepare(
                    "SELECT role, is_active FROM users WHERE id = ?"
                );
                $stmt->execute([$id]);
                $target = $stmt->fetch();

                if (!$target) {
                    throw new Exception('User not found.');
                }

                if ($target['role'] === 'admin' &&
                    (int)$target['is_active'] === 1) {

                    $count = $pdo->query(
                        "SELECT COUNT(*) FROM users
                         WHERE role = 'admin' AND is_active = 1"
                    )->fetchColumn();

                    if ($count <= 1) {
                        throw new Exception(
                            'You cannot deactivate the last active administrator.'
                        );
                    }
                }

                $newStatus = (int)$target['is_active'] === 1 ? 0 : 1;

                $stmt = $pdo->prepare(
                    "UPDATE users SET is_active = ? WHERE id = ?"
                );
                $stmt->execute([$newStatus, $id]);

                $message = 'Account status updated successfully.';
            }

            // DELETE USER
            elseif ($action === 'delete') {

                $id = (int)($_POST['id'] ?? 0);

                if ($id === (int)$_SESSION['user_id']) {
                    throw new Exception(
                        'You cannot delete your own account.'
                    );
                }

                $stmt = $pdo->prepare(
                    "SELECT role, is_active FROM users WHERE id = ?"
                );
                $stmt->execute([$id]);
                $target = $stmt->fetch();

                if (!$target) {
                    throw new Exception('User not found.');
                }

                if ($target['role'] === 'admin' &&
                    (int)$target['is_active'] === 1) {

                    $count = $pdo->query(
                        "SELECT COUNT(*) FROM users
                         WHERE role = 'admin' AND is_active = 1"
                    )->fetchColumn();

                    if ($count <= 1) {
                        throw new Exception(
                            'You cannot delete the last active administrator.'
                        );
                    }
                }

                $stmt = $pdo->prepare(
                    "DELETE FROM users WHERE id = ?"
                );
                $stmt->execute([$id]);

                $message = 'User deleted successfully.';
            }

        } catch (PDOException $e) {
            $error = 'Database error. The operation could not be completed.';
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// Fetch user selected for editing
$editUser = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editUser = $stmt->fetch();
}

// Search users
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare(
        "SELECT * FROM users
         WHERE username LIKE ? OR full_name LIKE ? OR role LIKE ?
         ORDER BY id DESC"
    );

    $term = "%$search%";
    $stmt->execute([$term, $term, $term]);
} else {
    $stmt = $pdo->query(
        "SELECT * FROM users ORDER BY id DESC"
    );
}

$users = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
.user-container {
    max-width: 1200px;
    margin: auto;
}
.user-container h1 {
    margin-bottom: 8px;
}
.user-panel {
    background: white;
    padding: 22px;
    margin: 22px 0;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}
.user-form {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}
.user-form input,
.user-form select,
.search-box input {
    width: 100%;
    padding: 11px;
    border: 1px solid #ccc;
    border-radius: 5px;
    box-sizing: border-box;
}
.user-btn {
    padding: 9px 13px;
    border: 0;
    border-radius: 5px;
    cursor: pointer;
    margin: 3px;
}
.primary { background: #263b55; color: white; }
.edit { background: #e5e7eb; color: #222; }
.delete { background: #dc3545; color: white; }
.status { background: #198754; color: white; }
.inactive { background: #6c757d; color: white; }
.user-table {
    width: 100%;
    border-collapse: collapse;
}
.user-table th,
.user-table td {
    padding: 12px;
    border-bottom: 1px solid #eee;
    text-align: left;
}
.user-table th {
    background: #f1f3f5;
}
.alert {
    padding: 12px;
    margin: 15px 0;
    border-radius: 5px;
}
.success { background: #d1e7dd; color: #0f5132; }
.failure { background: #f8d7da; color: #842029; }
.search-box {
    display: flex;
    gap: 10px;
    max-width: 500px;
}
@media(max-width:700px) {
    .user-form { grid-template-columns: 1fr; }
    .user-panel { overflow-x: auto; }
}
</style>

<main style="margin-left:250px; width:calc(100% - 250px); padding:35px; box-sizing:border-box; position:relative;">

<div class="user-container">

    <h1>User Management</h1>
    <p class="muted">Manage system users and their accounts.</p>

    <?php if ($message): ?>
        <div class="alert success"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert failure"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- ADD / EDIT USER -->
    <section class="user-panel">

        <h2><?= $editUser ? 'Edit User' : 'Add New User' ?></h2>

        <form method="POST" class="user-form">

            <input type="hidden" name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <input type="hidden" name="action"
                   value="<?= $editUser ? 'update' : 'add' ?>">

            <?php if ($editUser): ?>
                <input type="hidden" name="id"
                       value="<?= (int)$editUser['id'] ?>">
            <?php endif; ?>

            <div>
                <label>Username *</label>
                <input type="text" name="username" required
                       value="<?= e($editUser['username'] ?? '') ?>">
            </div>

            <div>
                <label>Full Name *</label>
                <input type="text" name="full_name" required
                       value="<?= e($editUser['full_name'] ?? '') ?>">
            </div>

            <div>
                <label>
                    Password <?= $editUser ? '(Leave blank to keep current)' : '*' ?>
                </label>
                <input type="password" name="password"
                       <?= $editUser ? '' : 'required' ?>
                       placeholder="<?= $editUser ? 'Optional new password' : 'Enter password' ?>">
            </div>

            <div>
                <label>User Role *</label>
                <select name="role" required>
                    <?php foreach ($allowedRoles as $role): ?>
                        <option value="<?= e($role) ?>"
                            <?= ($editUser['role'] ?? 'customer') === $role ? 'selected' : '' ?>>
                            <?= ucfirst($role) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <button type="submit" class="user-btn primary">
                    <?= $editUser ? 'Update User' : 'Add User' ?>
                </button>

                <?php if ($editUser): ?>
                    <a href="users.php" class="user-btn edit"
                       style="text-decoration:none; display:inline-block;">
                        Cancel
                    </a>
                <?php endif; ?>
            </div>

        </form>
    </section>

    <!-- SEARCH -->
    <section class="user-panel">

        <h2>Registered Users</h2>

        <form method="GET" class="search-box">
            <input type="text" name="search"
                   placeholder="Search username, name or role..."
                   value="<?= e($search) ?>">

            <button class="user-btn primary" type="submit">
                Search
            </button>

            <a href="users.php" class="user-btn edit"
               style="text-decoration:none; display:inline-block;">
                Reset
            </a>
        </form>

        <br>

        <table class="user-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($users) > 0): ?>

                    <?php foreach ($users as $user): ?>

                        <tr>
                            <td><?= (int)$user['id'] ?></td>

                            <td><?= e($user['username']) ?></td>

                            <td><?= e($user['full_name']) ?></td>

                            <td><?= ucfirst(e($user['role'])) ?></td>

                            <td>
                                <?php if ((int)$user['is_active'] === 1): ?>
                                    <span style="color:green;">Active</span>
                                <?php else: ?>
                                    <span style="color:red;">Inactive</span>
                                <?php endif; ?>
                            </td>

                            <td><?= e($user['created_at'] ?? '') ?></td>

                            <td>

                                <a href="users.php?edit=<?= (int)$user['id'] ?>"
                                   class="user-btn edit"
                                   style="text-decoration:none; display:inline-block;">
                                    Edit
                                </a>

                                <?php if ((int)$user['id'] !== (int)$_SESSION['user_id']): ?>

                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="csrf_token"
                                               value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id"
                                               value="<?= (int)$user['id'] ?>">

                                        <button type="submit"
                                            class="user-btn <?= (int)$user['is_active'] === 1 ? 'inactive' : 'status' ?>">
                                            <?= (int)$user['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>

                                    <form method="POST" style="display:inline;"
                                          onsubmit="return confirm('Are you sure you want to delete this user?');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id"
                                               value="<?= (int)$user['id'] ?>">

                                        <button type="submit" class="user-btn delete">
                                            Delete
                                        </button>
                                    </form>

                                <?php else: ?>
                                    <small>(Your account)</small>
                                <?php endif; ?>

                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No users found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </section>

</div>

</main>

</div>
</body>
</html>
