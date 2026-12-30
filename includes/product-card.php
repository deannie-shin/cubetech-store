<?php $link = 'product.php?id=' . (int) $product['id']; ?>
<article class="card">
    <a class="photo" href="<?= $link ?>"><img loading="lazy" src="<?= e(product_image($product['image'])) ?>" alt="<?= e($product['name']) ?>"></a>
    <div class="card-body">
        <span class="muted"><?= e($product['category']) ?></span>
        <h3><?= e($product['name']) ?></h3>
        <p class="description"><?= e($product['description']) ?></p>
        <p class="price"><?= money((int) $product['price_centavos']) ?></p>
        <?php if ($product['stock'] > 0): ?>
            <p class="in-stock">In stock: <?= (int) $product['stock'] ?></p>
        <?php else: ?>
            <p class="out-stock">Out of Stock</p>
        <?php endif; ?>
        <div class="card-actions">
            <a class="button secondary i-eye" href="<?= $link ?>">View Details</a>
            <button class="button add-to-cart i-cart" data-id="<?= (int) $product['id'] ?>" data-price="<?= (int) $product['price_centavos'] ?>" data-stock="<?= (int) $product['stock'] ?>"
                <?= $product['stock'] > 0 ? '' : 'disabled' ?>>Add to Cart</button>
        </div>
    </div>
</article>
