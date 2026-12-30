<?php
require 'includes/db.php';
require 'includes/functions.php';

$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

// Featured = the 4 newest active products that are in stock.
$featured = $pdo->query(
    'SELECT p.*, c.name AS category
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.stock > 0
     ORDER BY p.id DESC LIMIT 4'
)->fetchAll();

// The hero shows real product photos when there are some.
$heroPhotos = $pdo->query('SELECT id, name, image FROM products WHERE is_active = 1 ORDER BY id DESC')->fetchAll();
$heroPhotos = array_slice(array_filter($heroPhotos, fn($p) => has_photo($p['image'])), 0, 3);

require 'includes/header.php';
?>
<section class="banner">
    <div>
        <p class="eyebrow">Welcome to TechNest</p>
        <h1>Little tech,<br>clear skies</h1>
        <p>Useful, cheerful finds for your desk, your bag and your home.</p>
        <a class="button large i-bag" href="products.php">Shop Now</a>
    </div>
    <?php if ($heroPhotos): ?>
        <div class="hero-photos">
            <?php foreach ($heroPhotos as $photo): ?>
                <a href="product.php?id=<?= (int) $photo['id'] ?>"><img src="<?= e(product_image($photo['image'])) ?>" alt="<?= e($photo['name']) ?>"></a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <img src="assets/images/hero.svg" alt="">
    <?php endif; ?>
</section>

<div class="section-head">
    <h2>Featured products</h2>
    <a class="button secondary i-arrow" href="products.php">View all</a>
</div>
<div class="grid">
    <?php foreach ($featured as $product) { product_card($product); } ?>
</div>

<h2>Shop by category</h2>
<div class="category-links">
    <?php foreach ($categories as $category): ?>
        <a href="products.php?category=<?= (int) $category['id'] ?>"><?= e($category['name']) ?></a>
    <?php endforeach; ?>
</div>

<section class="promo">
    <div>
        <h2>Pay your way</h2>
        <p>Cash on Delivery, E-Wallet or Bank Transfer. Demo store: no real payment is collected.</p>
    </div>
    <a class="button i-bag" href="products.php">Start shopping</a>
</section>
<?php require 'includes/footer.php'; ?>
