<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['staff']);

$pageTitle = 'Staff Dashboard';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main style="margin-left: 250px; width: calc(100% - 250px); padding: 35px; box-sizing: border-box; position: relative;">

    <small>STAFF</small>

    <h1>Staff Dashboard</h1>

    <p class="muted">
        Welcome, <?= e($_SESSION['full_name']) ?>.
        Record stock-in and stock-out transactions.
    </p>

    <div class="stats">

        <div class="stat">
            <span>Products Available</span>
            <strong>250</strong>
        </div>

        <div class="stat">
            <span>Stock In Today</span>
            <strong>35</strong>
        </div>

        <div class="stat">
            <span>Stock Out Today</span>
            <strong>18</strong>
        </div>

        <div class="stat">
            <span>Low Stock Alerts</span>
            <strong>3</strong>
        </div>

    </div>

    <section class="panel">

        <h2>Quick Actions</h2>

        <p>
            Record stock-in and stock-out transactions.
        </p>

    </section>

</main>

</div>
</body>
</html>