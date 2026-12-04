
<?php

// 1. Authentication and Access Control
require_once __DIR__ . '/../includes/auth.php';
require_role(['staff']);

// 2. Allowed Staff Pages
$allowed = [
    'Stock In',
    'Stock Out',
    'Transactions',
    'Low Stock'
];

// 3. Get Selected Page
$page = $_GET['page'] ?? 'Stock In';

// 4. Validate Selected Page
if (!in_array($page, $allowed, true)) {
    http_response_code(404);
    exit('Page not found');
}

// 5. Set Page Title
$pageTitle = $page;

// 6. Include Header and Sidebar
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

?>

<!-- 7. Main Staff Content -->
<main>

    <small>STAFF</small>

    <h1><?= e($page) ?></h1>

    <!-- 8. Staff Module Section -->
    <section class="panel">

        <h2><?= e($page) ?></h2>

        <p>
            This module will be connected to the inventory
            database in the next development stage.
        </p>

    </section>

</main>

</div>
</body>
</html>
