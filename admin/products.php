<?php
require 'includes/auth.php';
require '../includes/upload.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int) post_text('id');
    $action = post_text('action');

    if ($action === 'toggle') {
        $pdo->prepare('UPDATE products SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
        redirect_with('products.php', 'Product status updated.');
    }
    if ($action === 'delete') {
        $used = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
        $used->execute([$id]);
        if ($used->fetchColumn() > 0) {
            redirect_with('products.php', 'This product is part of an order, so it cannot be deleted. '
                . 'Use "Deactivate" to hide it from customers instead.', 'error');
        }
        $photo = $pdo->prepare('SELECT image FROM products WHERE id = ?');
        $photo->execute([$id]);
        $path = (string) $photo->fetchColumn();
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        delete_photo($path);
        redirect_with('products.php', 'Product deleted.');
    }
}

$search     = query_text('search');
$categoryId = (int) query_text('category');
$status     = query_text('status');

$sql = 'SELECT p.*, c.name AS category,
               (SELECT COUNT(*) FROM order_items i WHERE i.product_id = p.id) AS times_ordered
        FROM products p JOIN categories c ON c.id = p.category_id
        WHERE 1 = 1';
$values = [];
if ($search !== '') {
    $sql .= ' AND p.name LIKE ?';
    $values[] = '%' . addcslashes($search, '%_\\') . '%';
}
if ($categoryId > 0) {
    $sql .= ' AND p.category_id = ?';
    $values[] = $categoryId;
}
$statusRules = [
    'active'       => ' AND p.is_active = 1 AND p.stock > 0',
    'out_of_stock' => ' AND p.is_active = 1 AND p.stock = 0',
    'inactive'     => ' AND p.is_active = 0',
];
$sql .= $statusRules[$status] ?? '';
$statement = $pdo->prepare($sql . ' ORDER BY p.name');
$statement->execute($values);
$products = $statement->fetchAll();

$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
require 'includes/header.php';
?>
<h1>Products</h1>
<p><a class="button i-plus" href="product-form.php">Add product</a></p>

<form class="filters" method="get">
    <label>Search <input type="search" name="search" value="<?= e($search) ?>"></label>
    <label>Category
        <select name="category">
            <option value="">All</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Status
        <select name="status">
            <option value="">All</option>
            <?php foreach (['active' => 'Active', 'out_of_stock' => 'Out of Stock', 'inactive' => 'Inactive'] as $key => $label): ?>
                <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="button i-filter" type="submit">Apply filters</button>
    <a class="button secondary i-x" href="products.php">Clear</a>
</form>

<?php if (!$products): ?>
    <p class="empty">No products found.</p>
<?php else: ?>
<div class="table-wrap">
    <table>
        <tr><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
        <?php foreach ($products as $p): ?>
            <tr>
                <td class="item"><img class="thumb" loading="lazy" src="<?= e(admin_image($p['image'])) ?>" alt=""><span><?= e($p['name']) ?><?= has_photo($p['image']) ? '' : ' <small class="badge out-of-stock">No photo</small>' ?></span></td>
                <td><?= e($p['category']) ?></td>
                <td><?= money((int) $p['price_centavos']) ?></td>
                <td><?= (int) $p['stock'] ?></td>
                <td><?= status_badge(!$p['is_active'] ? 'Inactive' : ($p['stock'] > 0 ? 'Active' : 'Out of Stock')) ?></td>
                <td class="actions">
                    <a class="button secondary i-edit" href="product-form.php?id=<?= (int) $p['id'] ?>">Edit</a>
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button class="button secondary i-power" name="action" value="toggle"><?= $p['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                    <form method="post" <?= $p['times_ordered'] ? '' : 'data-confirm="Delete this product permanently?"' ?>>
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <button class="button danger i-trash">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
