<?php
require 'includes/auth.php';
require '../includes/order-rules.php';
require_login();

$id = (int) query_text('id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $newStatus = post_text('status');
    $error = change_status($pdo, $id, $newStatus);
    redirect_with('order.php?id=' . $id,
        $error ?: "Order status changed to $newStatus.", $error ? 'error' : 'success');
}

$statement = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$statement->execute([$id]);
$order = $statement->fetch();
if (!$order) {
    redirect_with('orders.php', 'Order not found.', 'error');
}
// Names and prices come from the saved snapshot, not from the products table.
$statement = $pdo->prepare(
    'SELECT i.*, p.image FROM order_items i JOIN products p ON p.id = i.product_id WHERE i.order_id = ?'
);
$statement->execute([$id]);
$items = $statement->fetchAll();

require 'includes/header.php';
?>
<p><a class="button secondary i-back" href="orders.php">Back to orders</a></p>
<h1>Order <?= e($order['order_number']) ?></h1>
<p><?= e(date('M j, Y g:i A', strtotime($order['created_at']))) ?></p>
<p>Status: <?= status_badge($order['status']) ?></p>
<?php if ($order['status'] !== 'Cancelled'): ?>
    <?php $flow = ['Pending', 'Confirmed', 'Preparing', 'Shipped', 'Completed'];
          $position = array_search($order['status'], $flow, true); ?>
    <ol class="steps" aria-label="Order progress">
        <?php foreach ($flow as $i => $step): ?>
            <li class="<?= $i < $position ? 'done' : ($i === $position ? 'now' : '') ?>"><?= $step ?></li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<?php if (STATUS_CHANGES[$order['status']]): ?>
    <div class="actions">
        <?php foreach (STATUS_CHANGES[$order['status']] as $next): ?>
            <form method="post" <?= $next === 'Cancelled' ? 'data-confirm="Cancel this order and restore its stock?"' : '' ?>>
                <?= csrf_field() ?>
                <input type="hidden" name="status" value="<?= $next ?>">
                <button class="button <?= $next === 'Cancelled' ? 'danger i-x' : 'i-check' ?>">
                    <?= $next === 'Cancelled' ? 'Cancel order' : 'Mark as ' . $next ?>
                </button>
            </form>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <p class="muted">This status is final.</p>
<?php endif; ?>

<h2>Customer</h2>
<p>
    <?= e($order['customer_name']) ?><br>
    <?= e($order['email']) ?><br>
    <?= e($order['contact_number']) ?><br>
    <?= nl2br(e($order['address'])) ?>
</p>
<p>Payment method: <?= e($order['payment_method']) ?></p>
<p>Notes: <?= $order['notes'] ? nl2br(e($order['notes'])) : 'None' ?></p>

<h2>Items</h2>
<div class="table-wrap">
    <table>
        <tr><th>Product</th><th>Unit price</th><th>Qty</th><th>Line total</th></tr>
        <?php foreach ($items as $item): ?>
            <tr>
                <td class="item"><img class="thumb" src="<?= e(admin_image($item['image'])) ?>" alt=""><span><?= e($item['product_name']) ?></span></td>
                <td><?= money((int) $item['unit_price_centavos']) ?></td>
                <td><?= (int) $item['quantity'] ?></td>
                <td><?= money($item['unit_price_centavos'] * $item['quantity']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<p>Subtotal: <?= money((int) $order['total_centavos']) ?></p>
<p class="price">Total: <?= money((int) $order['total_centavos']) ?></p>
<?php require 'includes/footer.php'; ?>
