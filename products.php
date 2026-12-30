<?php
require 'includes/db.php';
require 'includes/functions.php';

$search     = query_text('search');
$categoryId = (int) query_text('category');   // 0 means all categories
$sort       = query_text('sort');

$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();

// Start with the rule that always applies, then add the chosen filters.
$sql = 'SELECT p.*, c.name AS category
        FROM products p JOIN categories c ON c.id = p.category_id
        WHERE p.is_active = 1';
$values = [];

if ($search !== '') {
    // LIKE ignores upper/lower case. addcslashes treats % and _ as normal characters.
    $sql .= ' AND p.name LIKE ?';
    $values[] = '%' . addcslashes($search, '%_\\') . '%';
}
if ($categoryId > 0) {
    $sql .= ' AND p.category_id = ?';
    $values[] = $categoryId;
}

// Only these fixed texts can go into ORDER BY.
if ($sort === 'price_asc') {
    $sql .= ' ORDER BY p.price_centavos ASC, p.name';
} elseif ($sort === 'price_desc') {
    $sql .= ' ORDER BY p.price_centavos DESC, p.name';
} else {
    $sql .= ' ORDER BY p.name';
}

// The ? marks are filled in safely here (this prevents SQL injection).
$statement = $pdo->prepare($sql);
$statement->execute($values);
$products = $statement->fetchAll();

require 'includes/header.php';
?>
<h1>Products</h1>

<form class="filters" method="get" action="products.php">
    <label>Search
        <input type="search" name="search" value="<?= e($search) ?>" placeholder="Product name">
    </label>
    <label>Category
        <select name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>>
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Sort by
        <select name="sort">
            <option value="">Name</option>
            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
        </select>
    </label>
    <button class="button i-filter" type="submit">Apply filters</button>
    <a class="button secondary i-x" href="products.php">Clear</a>
</form>

<?php if (!$products): ?>
    <p class="empty">No products match your search. Try another name or clear the filters.</p>
<?php else: ?>
    <p class="muted"><?= count($products) ?> product(s)</p>
    <div class="grid">
        <?php foreach ($products as $product) { product_card($product); } ?>
    </div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
