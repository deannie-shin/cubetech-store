<?php
require 'includes/auth.php';
require_login();

// Returns a single number from the database.
function number_of(PDO $pdo, string $sql): int
{
    return (int) $pdo->query($sql)->fetchColumn();
}

$cards = [
    'Total Products'   => number_of($pdo, 'SELECT COUNT(*) FROM products'),
    'Total Orders'     => number_of($pdo, 'SELECT COUNT(*) FROM orders'),
    'Pending Orders'   => number_of($pdo, "SELECT COUNT(*) FROM orders WHERE status = 'Pending'"),
    'Completed Orders' => number_of($pdo, "SELECT COUNT(*) FROM orders WHERE status = 'Completed'"),
    'Total Customers'  => number_of($pdo, 'SELECT COUNT(DISTINCT LOWER(TRIM(email))) FROM orders'),
    // Only Completed orders count as sales.
    'Total Sales'      => money(number_of($pdo, "SELECT COALESCE(SUM(total_centavos), 0) FROM orders WHERE status = 'Completed'")),
];

$recent = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC, id DESC LIMIT 5')->fetchAll();
$lowStock = $pdo->query('SELECT * FROM products WHERE is_active = 1 AND stock <= 5 ORDER BY stock, name LIMIT 5')->fetchAll();

require 'includes/header.php';
?>
<h1>Dashboard</h1>
<div class="stats">
    <?php foreach ($cards as $label => $value): ?>
        <div class="stat">
            <span class="muted"><?= e($label) ?></span>
            <strong><?= e((string) $value) ?></strong>
        </div>
    <?php endforeach; ?>
</div>

<h2>Recent orders</h2>
<?php if (!$recent): ?>
    <p class="empty">No orders yet.</p>
<?php else: ?>
<div class="table-wrap">
    <table>
        <tr><th>Order number</th><th>Customer</th><th>Total</th><th>Status</th><th></th></tr>
        <?php foreach ($recent as $order): ?>
            <tr>
                <td><?= e($order['order_number']) ?></td>
                <td><?= e($order['customer_name']) ?></td>
                <td><?= money((int) $order['total_centavos']) ?></td>
                <td><?= status_badge($order['status']) ?></td>
                <td><a class="button secondary i-eye" href="order.php?id=<?= (int) $order['id'] ?>">View Details</a></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>

<h2>Low stock</h2>
<?php if (!$lowStock): ?>
    <p class="empty">All active products have more than 5 in stock.</p>
<?php else: ?>
<div class="table-wrap">
    <table>
        <tr><th>Product</th><th>Stock</th><th></th></tr>
        <?php foreach ($lowStock as $p): ?>
            <tr>
                <td class="item"><img class="thumb" src="<?= e(admin_image($p['image'])) ?>" alt=""><span><?= e($p['name']) ?></span></td>
                <td><?= (int) $p['stock'] ?></td>
                <td><a class="button secondary i-edit" href="product-form.php?id=<?= (int) $p['id'] ?>">Edit</a></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
