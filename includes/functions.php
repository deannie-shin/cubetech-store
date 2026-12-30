<?php
// Makes text safe to show in HTML.
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// Turns centavos into a price, e.g. 8550 becomes "PHP 85.50".
function money(int $centavos): string
{
    return 'PHP ' . number_format($centavos / 100, 2);
}

// Reads a text value from the address bar (?name=value). Returns '' if missing.
function query_text(string $name): string
{
    $value = $_GET[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

// Prints one product card. Used by the home, listing and details pages.
function product_card(array $product): void
{
    require __DIR__ . '/product-card.php';
}

// Returns the photo to show. Products without a photograph get a "coming soon" picture.
function product_image(string $image): string
{
    // Uploaded by the admin.
    if (preg_match('#^uploads/products/[a-f0-9]+\.(jpg|png|webp)$#', $image) && is_file(__DIR__ . '/../' . $image)) {
        return $image;
    }
    // Sample products: a photo saved by hand in assets/images/photos also works.
    if (preg_match('#^assets/images/([A-Za-z0-9_\-]+)\.svg$#', $image, $m)) {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $type) {
            $photo = "assets/images/photos/{$m[1]}.$type";
            if (is_file(__DIR__ . '/../' . $photo)) {
                return $photo;
            }
        }
    }
    return 'assets/images/fallback.svg';
}

function has_photo(string $image): bool
{
    return product_image($image) !== 'assets/images/fallback.svg';
}

// The same picture, seen from a page inside the admin folder.
function admin_image(string $image): string
{
    return '../' . product_image($image);
}

// Adds the file's change time, so the browser never shows an old copy.
function asset(string $path, string $prefix = ''): string
{
    return $prefix . $path . '?v=' . filemtime(__DIR__ . '/../' . $path);
}

function status_badge(string $status): string
{
    $class = strtolower(str_replace(' ', '-', $status));
    return '<span class="badge ' . e($class) . '">' . e($status) . '</span>';
}

// Sends product data to JavaScript so the cart can show current names, prices and stock.
function catalog_script(PDO $pdo): void
{
    $catalog = [];
    foreach ($pdo->query('SELECT id, name, image, price_centavos, stock, is_active FROM products') as $row) {
        $catalog[$row['id']] = [
            'name'  => $row['name'],
            'image' => product_image($row['image']),
            'price' => (int) $row['price_centavos'],
            'stock' => $row['is_active'] ? (int) $row['stock'] : 0,
        ];
    }
    echo '<script>const CATALOG = ' . json_encode((object) $catalog, JSON_HEX_TAG) . ';</script>';
}
