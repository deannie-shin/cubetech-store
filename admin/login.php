<?php
require 'includes/auth.php';

if (!empty($_SESSION['is_admin'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post_text('username') === ADMIN_USERNAME && post_text('password') === ADMIN_PASSWORD) {
        session_regenerate_id(true);
        $_SESSION['is_admin'] = true;
        header('Location: index.php');
        exit;
    }
    $error = 'Wrong username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin login - TechNest</title>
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
<body class="store">
<main class="container">
    <form class="checkout-form login" method="post">
        <img src="../assets/images/logo.svg" alt="">
        <h1>Admin login</h1>
        <?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?>
        <?= csrf_field() ?>
        <label>Username <input name="username" required autocomplete="username"></label>
        <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
        <button class="button large i-login" type="submit">Log in</button>
        <p class="muted">Demo login only. Not suitable for a real website.</p>
        <a class="button secondary i-back" href="../index.php">Back to store</a>
    </form>
</main>
</body>
</html>
