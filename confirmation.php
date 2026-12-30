<?php
session_start();
require 'includes/db.php';
require 'includes/functions.php';

// Only the order placed in this browser session can be shown.
$statement = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$statement->execute([$_SESSION['order_id'] ?? 0]);
$order = $statement->fetch();

if (!$order) {
    header('Location: products.php');
    exit;
}

$statement = $pdo->prepare(
    'SELECT i.*, p.image FROM order_items i JOIN products p ON p.id = i.product_id WHERE i.order_id = ?'
);
$statement->execute([$order['id']]);
$items = $statement->fetchAll();

$clearCart = !empty($_SESSION['clear_cart']);
unset($_SESSION['clear_cart']);

require 'includes/header.php';
?>
<div class="success">
    <img src="assets/images/success.svg" alt="">
    <h1>Thank you for your order!</h1>
    <p>Order number: <strong><?= e($order['order_number']) ?></strong></p>
    <p>Status: <?= status_badge($order['status']) ?></p>
</div>

<div class="info-grid">
    <section class="panel">
        <h2>Customer details</h2>
        <p>
            <?= e($order['customer_name']) ?><br>
            <?= e($order['email']) ?><br>
            <?= e($order['contact_number']) ?><br>
            <?= nl2br(e($order['address'])) ?>
        </p>
    </section>
    <section class="panel">
        <h2>Payment</h2>
        <p>Payment method: <?= e($order['payment_method']) ?></p>
        <?php if ($order['notes'] !== null && $order['notes'] !== ''): ?>
            <p>Notes: <?= nl2br(e($order['notes'])) ?></p>
        <?php endif; ?>
    </section>
</div>

<h2>Items</h2>
<div class="table-wrap">
    <table>
        <tr><th>Product</th><th>Unit price</th><th>Qty</th><th>Line total</th></tr>
        <?php foreach ($items as $item): ?>
            <tr>
                <td class="item"><img class="thumb" src="<?= e(product_image($item['image'])) ?>" alt=""><span><?= e($item['product_name']) ?></span></td>
                <td><?= money((int) $item['unit_price_centavos']) ?></td>
                <td><?= (int) $item['quantity'] ?></td>
                <td><?= money($item['unit_price_centavos'] * $item['quantity']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<div class="summary"><p class="price">Total: <?= money((int) $order['total_centavos']) ?></p>
<a class="button large i-bag" href="products.php">Continue Shopping</a></div>

<?php if ($clearCart): ?>
    <script>try { localStorage.removeItem('technest_cart'); } catch (e) {}</script>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
