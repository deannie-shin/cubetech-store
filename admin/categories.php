<?php
require 'includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post_text('action');
    $id = (int) post_text('id');   // 0 when adding
    $name = post_text('name');

    if ($action === 'delete') {
        $count = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
        $count->execute([$id]);
        $total = (int) $count->fetchColumn();
        if ($total > 0) {
            redirect_with('categories.php', "Cannot delete: $total product(s) use this category. "
                . 'Move or delete those products first.', 'error');
        }
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        redirect_with('categories.php', 'Category deleted.');
    }

    if ($name === '' || mb_strlen($name) > 100) {
        redirect_with('categories.php', 'Enter a category name (up to 100 characters).', 'error');
    }
    // LOWER() on both sides means "audio" and "AUDIO" are duplicates.
    $same = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE LOWER(name) = LOWER(?) AND id <> ?');
    $same->execute([$name, $id]);
    if ($same->fetchColumn() > 0) {
        redirect_with('categories.php', 'A category with that name already exists.', 'error');
    }
    try {
        if ($id) {
            $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([$name, $id]);
        } else {
            $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
        }
    } catch (PDOException $error) {
        error_log($error->getMessage());
        redirect_with('categories.php', 'The category could not be saved. Please try again.', 'error');
    }
    redirect_with('categories.php', 'Category saved.');
}

$categories = $pdo->query(
    'SELECT c.id, c.name, COUNT(p.id) AS products
     FROM categories c LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id, c.name ORDER BY c.name'
)->fetchAll();

require 'includes/header.php';
?>
<h1>Categories</h1>
<form class="filters" method="post">
    <?= csrf_field() ?>
    <label>New category <input name="name" required maxlength="100"></label>
    <button class="button i-plus" name="action" value="save">Add</button>
</form>

<?php if (!$categories): ?>
    <p class="empty">No categories yet.</p>
<?php else: ?>
<div class="table-wrap">
    <table>
        <tr><th>Name</th><th>Products</th><th>Delete</th></tr>
        <?php foreach ($categories as $category): ?>
            <tr>
                <td>
                    <form class="actions" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                        <input name="name" required maxlength="100" value="<?= e($category['name']) ?>" aria-label="Category name">
                        <button class="button secondary i-edit" name="action" value="save">Rename</button>
                    </form>
                </td>
                <td><?= (int) $category['products'] ?></td>
                <td>
                    <form method="post" data-confirm="Delete this category?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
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
