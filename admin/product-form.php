<?php
require 'includes/auth.php';
require '../includes/upload.php';
require_login();

// The same page adds a product (no id) and edits one (with id).
$id = (int) query_text('id');
$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$product = ['name' => '', 'category_id' => '', 'description' => '', 'image' => '',
            'price' => '', 'stock' => '0', 'is_active' => 1];

// One price rule, used by the browser and by PHP: 1 to 6 digits, up to 2 decimals, not zero.
const PRICE_PATTERN = '(?!0+(\\.0+)?$)\\d{1,6}(\\.\\d{1,2})?';

if ($id) {
    $statement = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $statement->execute([$id]);
    $row = $statement->fetch();
    if (!$row) {
        redirect_with('products.php', 'Product not found.', 'error');
    }
    $product = $row;
    $product['price'] = number_format($row['price_centavos'] / 100, 2, '.', '');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // PHP empties the whole form when an upload is bigger than the server allows.
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        redirect_with('product-form.php' . ($id ? "?id=$id" : ''), 'That file is too large. The photo limit is 5 MB.', 'error');
    }
    check_csrf();
    foreach (['name', 'category_id', 'description', 'price', 'stock'] as $field) {
        $product[$field] = post_text($field);
    }
    $product['is_active'] = post_text('is_active') === '1' ? 1 : 0;

    if ($product['name'] === '' || mb_strlen($product['name']) > 150) {
        $errors[] = 'Enter a product name (up to 150 characters).';
    }
    if (!in_array((int) $product['category_id'], array_column($categories, 'id'))) {
        $errors[] = 'Choose a category.';
    }
    if ($product['description'] === '' || mb_strlen($product['description']) > 2000) {
        $errors[] = 'Enter a description (up to 2000 characters).';
    }
    $file = $_FILES['photo'] ?? null;
    $extension = null;
    if ($file && is_string($file['name']) && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        [$extension, $photoError] = check_photo($file);
        if ($photoError) {
            $errors[] = $photoError;
        }
    } elseif (!$id) {
        $errors[] = 'Choose a product photo.';
    }

    // Convert "85.50" to 8550 using whole numbers, to avoid rounding errors.
    $centavos = 0;
    if (preg_match('/^' . PRICE_PATTERN . '$/D', $product['price'])) {
        [$pesos, $cents] = array_pad(explode('.', $product['price']), 2, '');
        $centavos = (int) $pesos * 100 + (int) str_pad($cents, 2, '0');
    } else {
        $errors[] = 'Enter the price as a number above zero, such as 3560 or 99.50 (no PHP or commas).';
    }
    if (!preg_match('/^\d{1,6}$/', $product['stock'])) {
        $errors[] = 'Stock must be a whole number, 0 or more.';
    }

    // Save the file only after every other field is valid.
    $oldImage = $product['image'];
    $image = $oldImage;
    if (!$errors && $extension) {
        $image = save_photo($file, $extension);
        if ($image === null) {
            $errors[] = 'The photo could not be saved. Check the uploads folder.';
        }
    }

    if (!$errors) {
        $values = [(int) $product['category_id'], $product['name'], $product['description'],
                   $image, $centavos, (int) $product['stock'], $product['is_active']];
        if ($id) {
            $sql = 'UPDATE products SET category_id=?, name=?, description=?, image=?,
                    price_centavos=?, stock=?, is_active=? WHERE id=?';
            $values[] = $id;
        } else {
            $sql = 'INSERT INTO products (category_id, name, description, image, price_centavos, stock, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?)';
        }
        try {
            $pdo->prepare($sql)->execute($values);
            if ($image !== $oldImage) {
                delete_photo($oldImage);
            }
            redirect_with('products.php', 'Product saved.');
        } catch (PDOException $error) {
            error_log($error->getMessage());
            if ($image !== $oldImage) {
                delete_photo($image);     // do not keep a file nothing uses
            }
            $errors[] = 'The product could not be saved. Please try again.';
        }
    }
}

require 'includes/header.php';
?>
<h1><?= $id ? 'Edit product' : 'Add product' ?></h1>
<?php if ($errors): ?>
    <div class="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div>
<?php endif; ?>

<form class="checkout-form product-form" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="upload">
        <img id="preview" class="preview" alt="Photo preview" src="<?= e(admin_image($product['image'])) ?>">
        <span class="button secondary file-button i-upload">
            <?= has_photo($product['image']) ? 'Change Image' : 'Upload Image' ?>
            <input type="file" name="photo" id="photo" accept=".jpg,.jpeg,.png,.webp" aria-label="Product photo" <?= $id ? '' : 'required' ?>>
        </span>
        <span class="muted file-name" id="file-name">No new file chosen</span>
        <span class="muted">Click the button or drop a photo on it. JPG, PNG or WEBP, up to 5 MB.</span>
    </div>
    <div class="fields">
    <label>Name <input name="name" required maxlength="150" value="<?= e($product['name']) ?>"></label>
    <label>Category
        <select name="category_id" required>
            <option value="">Choose one</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>" <?= (int) $product['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Description <textarea name="description" required maxlength="2000" rows="3"><?= e($product['description']) ?></textarea></label>
    <label>Price
        <span class="money-field">
            <span aria-hidden="true">PHP</span>
            <input name="price" required inputmode="decimal" aria-label="Price in PHP"
                   pattern="<?= e(PRICE_PATTERN) ?>"
                   title="A number above zero, such as 3560 or 99.50. No PHP or commas."
                   value="<?= e($product['price']) ?>">
        </span>
        <span class="muted">Numbers only</span>
    </label>
    <label>Stock <input type="number" name="stock" required min="0" step="1" value="<?= e((string) $product['stock']) ?>"></label>
    <label>Status
        <select name="is_active">
            <option value="1" <?= $product['is_active'] ? 'selected' : '' ?>>Active (visible to customers)</option>
            <option value="0" <?= $product['is_active'] ? '' : 'selected' ?>>Inactive (hidden)</option>
        </select>
    </label>
    <div class="actions">
        <button class="button large i-check" type="submit">Save Product</button>
        <a class="button secondary large i-x" href="products.php">Cancel</a>
    </div>
    </div>
</form>
<?php require 'includes/footer.php'; ?>
