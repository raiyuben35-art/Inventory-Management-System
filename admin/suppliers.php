<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$db = db();
$pageTitle = 'Supplier Management';

$message = '';
$error = '';
$editSupplier = null;

/* ADD SUPPLIER */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf()) {
        $error = 'Invalid request. Please try again.';
    } else {

        $action = $_POST['action'] ?? '';

        $supplierName = trim($_POST['supplier_name'] ?? '');
        $contactPerson = trim($_POST['contact_person'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if ($action === 'add') {

            if ($supplierName === '') {
                $error = 'Supplier name is required.';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                $stmt = $db->prepare(
                    "INSERT INTO suppliers
                    (supplier_name, contact_person, phone, email, address)
                    VALUES (?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $supplierName,
                    $contactPerson,
                    $phone,
                    $email,
                    $address
                ]);

                $message = 'Supplier added successfully.';
            }
        }

        /* EDIT SUPPLIER */
        elseif ($action === 'edit') {

            $id = (int)($_POST['id'] ?? 0);

            if ($supplierName === '') {
                $error = 'Supplier name is required.';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                $stmt = $db->prepare(
                    "UPDATE suppliers
                    SET supplier_name = ?, contact_person = ?,
                        phone = ?, email = ?, address = ?
                    WHERE id = ?"
                );

                $stmt->execute([
                    $supplierName,
                    $contactPerson,
                    $phone,
                    $email,
                    $address,
                    $id
                ]);

                $message = 'Supplier updated successfully.';
            }
        }

        /* DELETE SUPPLIER */
        elseif ($action === 'delete') {

            $id = (int)($_POST['id'] ?? 0);

            $stmt = $db->prepare(
                "SELECT COUNT(*) FROM products WHERE supplier_id = ?"
            );
            $stmt->execute([$id]);

            if ($stmt->fetchColumn() > 0) {
                $error = 'Cannot delete supplier linked to products.';
            } else {
                $stmt = $db->prepare(
                    "DELETE FROM suppliers WHERE id = ?"
                );
                $stmt->execute([$id]);

                $message = 'Supplier deleted successfully.';
            }
        }
    }
}

/* LOAD EDIT DATA */
if (isset($_GET['edit'])) {
    $stmt = $db->prepare(
        "SELECT * FROM suppliers WHERE id = ?"
    );
    $stmt->execute([(int)$_GET['edit']]);
    $editSupplier = $stmt->fetch();
}

/* SEARCH SUPPLIERS */
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = $db->prepare(
        "SELECT s.*, COUNT(p.id) AS product_count
         FROM suppliers s
         LEFT JOIN products p ON p.supplier_id = s.id
         WHERE s.supplier_name LIKE ?
            OR s.contact_person LIKE ?
            OR s.phone LIKE ?
            OR s.email LIKE ?
         GROUP BY s.id
         ORDER BY s.id DESC"
    );

    $term = '%' . $search . '%';

    $stmt->execute([$term, $term, $term, $term]);
} else {
    $stmt = $db->query(
        "SELECT s.*, COUNT(p.id) AS product_count
         FROM suppliers s
         LEFT JOIN products p ON p.supplier_id = s.id
         GROUP BY s.id
         ORDER BY s.id DESC"
    );
}

$suppliers = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main style="margin-left: 250px; width: calc(100% - 250px); padding: 35px; box-sizing: border-box; position: relative;">

    <small>ADMIN</small>

    <h1>Supplier Management</h1>

    <p class="muted">
        Manage suppliers and their contact information.
    </p>

    <?php if ($message): ?>
        <p style="color: green;">
            <?= e($message) ?>
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p style="color: red;">
            <?= e($error) ?>
        </p>
    <?php endif; ?>

    <!-- SUPPLIER FORM -->

    <section class="panel">

        <h2>
            <?= $editSupplier ? 'Edit Supplier' : 'Add Supplier' ?>
        </h2>

        <form method="post">

            <input type="hidden" name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <input type="hidden" name="action"
                   value="<?= $editSupplier ? 'edit' : 'add' ?>">

            <?php if ($editSupplier): ?>
                <input type="hidden" name="id"
                       value="<?= (int)$editSupplier['id'] ?>">
            <?php endif; ?>

            <div style="margin-bottom: 15px;">
                <label>Supplier Name *</label>

                <input type="text" name="supplier_name"
                       required maxlength="150"
                       value="<?= e($editSupplier['supplier_name'] ?? '') ?>"
                       style="width:100%; padding:10px;">
            </div>

            <div style="margin-bottom: 15px;">
                <label>Contact Person</label>

                <input type="text" name="contact_person"
                       maxlength="100"
                       value="<?= e($editSupplier['contact_person'] ?? '') ?>"
                       style="width:100%; padding:10px;">
            </div>

            <div style="margin-bottom: 15px;">
                <label>Phone</label>

                <input type="text" name="phone"
                       maxlength="20"
                       value="<?= e($editSupplier['phone'] ?? '') ?>"
                       style="width:100%; padding:10px;">
            </div>

            <div style="margin-bottom: 15px;">
                <label>Email</label>

                <input type="email" name="email"
                       maxlength="150"
                       value="<?= e($editSupplier['email'] ?? '') ?>"
                       style="width:100%; padding:10px;">
            </div>

            <div style="margin-bottom: 15px;">
                <label>Address</label>

                <textarea name="address" maxlength="255"
                          style="width:100%; padding:10px;"><?= e($editSupplier['address'] ?? '') ?></textarea>
            </div>

            <button type="submit">
                <?= $editSupplier ? 'Update Supplier' : 'Add Supplier' ?>
            </button>

            <?php if ($editSupplier): ?>
                <a href="suppliers.php"
                   style="margin-left:10px;">
                    Cancel
                </a>
            <?php endif; ?>

        </form>

    </section>

    <!-- SEARCH -->

    <section class="panel" style="margin-top:25px;">

        <h2>Suppliers List</h2>

        <form method="get"
              style="display:flex; gap:10px; margin-bottom:20px;">

            <input type="text" name="search"
                   placeholder="Search suppliers..."
                   value="<?= e($search) ?>"
                   style="flex:1; padding:10px;">

            <button type="submit">Search</button>

            <a href="suppliers.php"
               style="padding:10px;">
                Reset
            </a>

        </form>

        <!-- TABLE -->

        <div style="overflow-x:auto;">

            <table style="width:100%; border-collapse:collapse;">

                <thead>
                    <tr>
                        <th style="padding:12px;">ID</th>
                        <th style="padding:12px;">Supplier</th>
                        <th style="padding:12px;">Contact Person</th>
                        <th style="padding:12px;">Phone</th>
                        <th style="padding:12px;">Email</th>
                        <th style="padding:12px;">Address</th>
                        <th style="padding:12px;">Products</th>
                        <th style="padding:12px;">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($suppliers as $supplier): ?>

                        <tr>

                            <td style="padding:12px;">
                                <?= (int)$supplier['id'] ?>
                            </td>

                            <td style="padding:12px;">
                                <?= e($supplier['supplier_name']) ?>
                            </td>

                            <td style="padding:12px;">
                                <?= e($supplier['contact_person'] ?? '') ?>
                            </td>

                            <td style="padding:12px;">
                                <?= e($supplier['phone'] ?? '') ?>
                            </td>

                            <td style="padding:12px;">
                                <?= e($supplier['email'] ?? '') ?>
                            </td>

                            <td style="padding:12px;">
                                <?= e($supplier['address'] ?? '') ?>
                            </td>

                            <td style="padding:12px;">
                                <?= (int)$supplier['product_count'] ?>
                            </td>

                            <td style="padding:12px;">

                                <a href="suppliers.php?edit=<?= (int)$supplier['id'] ?>">
                                    Edit
                                </a>

                                <form method="post"
                                      style="display:inline;"
                                      onsubmit="return confirm('Are you sure you want to delete this supplier?');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= e(csrf_token()) ?>">

                                    <input type="hidden" name="action"
                                           value="delete">

                                    <input type="hidden" name="id"
                                           value="<?= (int)$supplier['id'] ?>">

                                    <button type="submit"
                                            style="margin-left:8px;">
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    <?php if (!$suppliers): ?>
                        <tr>
                            <td colspan="8"
                                style="padding:20px; text-align:center;">
                                No suppliers found.
                            </td>
                        </tr>
                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</div>
</body>
</html>