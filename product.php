<?php
require 'includes/db.php';
require 'includes/functions.php';

$id = (int) query_text('id');

// is_active = 1 also blocks direct links to inactive products.
$statement = $pdo->prepare(
    'SELECT p.*, c.name AS category
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? AND p.is_active = 1'
);
$statement->execute([$id]);
$product = $statement->fetch();

if (!$product) {
    http_response_code(404);
    require 'includes/header.php';
    echo '<h1>Product not available</h1><p><a href="products.php">Back to products</a></p>';
    require 'includes/footer.php';
    exit;
}

$statement = $pdo->prepare(
    'SELECT p.*, c.name AS category
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = ? AND p.id <> ? AND p.is_active = 1
     ORDER BY p.name LIMIT 3'
);
$statement->execute([$product['category_id'], $product['id']]);
$related = $statement->fetchAll();

require 'includes/header.php';
?>
<p><a class="button secondary i-back" href="products.php">Continue Shopping</a></p>

<div class="details">
    <div class="photo"><img src="<?= e(product_image($product['image'])) ?>" alt="<?= e($product['name']) ?>"></div>
    <div>
        <span class="muted"><?= e($product['category']) ?></span>
        <h1><?= e($product['name']) ?></h1>
        <p class="price"><?= money((int) $product['price_centavos']) ?></p>
        <p><?= e($product['description']) ?></p>

        <?php if ($product['stock'] > 0): ?>
            <p class="in-stock">Available stock: <?= (int) $product['stock'] ?></p>
            <label for="quantity">Quantity</label>
            <div class="stepper">
                <button type="button" class="button secondary step" data-step="-1" aria-label="Decrease quantity">&minus;</button>
                <input type="number" id="quantity" class="qty" value="1" min="1" max="<?= (int) $product['stock'] ?>" step="1">
                <button type="button" class="button secondary step" data-step="1" aria-label="Increase quantity">+</button>
            </div>
        <?php else: ?>
            <p class="out-stock">Out of Stock</p>
        <?php endif; ?>

        <button class="button large add-to-cart i-cart" data-id="<?= (int) $product['id'] ?>" data-price="<?= (int) $product['price_centavos'] ?>" data-stock="<?= (int) $product['stock'] ?>"
            <?= $product['stock'] > 0 ? '' : 'disabled' ?>>Add to Cart</button>
    </div>
</div>

<?php if ($related): ?>
    <h2>Related products</h2>
    <div class="grid">
        <?php foreach ($related as $item) { product_card($item); } ?>
    </div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
