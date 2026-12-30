<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TechNest Admin</title>
    <link rel="icon" href="../assets/images/logo.svg">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css', '../') ?>">
    <script>
    // If a picture cannot load, show a friendly placeholder.
    document.addEventListener('error', event => {
        const img = event.target;
        if (img.tagName === 'IMG' && !img.dataset.fallback) {
            img.dataset.fallback = '1';
            img.src = '../assets/images/fallback.svg';
        }
    }, true);
    </script>
</head>
<body class="admin">
<header class="sidebar">
    <a class="logo" href="index.php"><img src="../assets/images/logo.svg" alt="" width="40" height="40">TechNest Admin</a>
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu">&#9776; Menu</button>
    <nav id="menu">
        <a class="i-home<?= in_array(basename($_SERVER['PHP_SELF']), ['index.php']) ? ' current' : '' ?>" href="index.php">Dashboard</a>
        <a class="i-box<?= in_array(basename($_SERVER['PHP_SELF']), ['products.php', 'product-form.php']) ? ' current' : '' ?>" href="products.php">Products</a>
        <a class="i-tag<?= in_array(basename($_SERVER['PHP_SELF']), ['categories.php']) ? ' current' : '' ?>" href="categories.php">Categories</a>
        <a class="i-bag<?= in_array(basename($_SERVER['PHP_SELF']), ['orders.php', 'order.php']) ? ' current' : '' ?>" href="orders.php">Orders</a>
        <a class="i-user<?= in_array(basename($_SERVER['PHP_SELF']), ['customers.php']) ? ' current' : '' ?>" href="customers.php">Customers</a>
        <a class="i-eye" href="../index.php">View store</a>
        <form method="post" action="logout.php">
            <?= csrf_field() ?>
            <button class="button secondary i-logout" type="submit">Log out</button>
        </form>
    </nav>
</header>
<main class="container">
<?php if (!empty($_SESSION['flash'])): ?>
    <p class="<?= $_SESSION['flash'][0] === 'success' ? 'notice' : 'alert' ?>" role="status"><?= e($_SESSION['flash'][1]) ?></p>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
