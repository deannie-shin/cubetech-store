<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TechNest</title>
    <link rel="icon" href="assets/images/logo.svg">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <script>
    // If a picture cannot load, show a friendly placeholder.
    document.addEventListener('error', event => {
        const img = event.target;
        if (img.tagName === 'IMG' && !img.dataset.fallback) {
            img.dataset.fallback = '1';
            img.src = 'assets/images/fallback.svg';
        }
    }, true);
    </script>
</head>
<body class="store">
<header class="site-header">
    <a class="logo" href="index.php"><img src="assets/images/logo.svg" alt="" width="44" height="44">TechNest</a>
    <form class="header-search" action="products.php" role="search">
        <input type="search" name="search" placeholder="Search products..." aria-label="Search products">
        <button class="button i-search" type="submit">Search</button>
    </form>
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu">&#9776; Menu</button>
    <nav id="menu">
        <a class="i-home<?= in_array(basename($_SERVER['PHP_SELF']), ['index.php']) ? ' current' : '' ?>" href="index.php">Home</a>
        <a class="i-grid<?= in_array(basename($_SERVER['PHP_SELF']), ['products.php', 'product.php']) ? ' current' : '' ?>" href="products.php">Products</a>
        <a class="i-cart<?= in_array(basename($_SERVER['PHP_SELF']), ['cart.php', 'checkout.php']) ? ' current' : '' ?>" href="cart.php">Cart <span class="count" id="cart-count">0</span></a>
        <a class="i-mail" href="#contact">Contact</a>
    </nav>
</header>
<main class="container">
