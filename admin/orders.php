<?php
require 'includes/auth.php';
require '../includes/order-rules.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $error = delete_order($pdo, (int) post_text('id'));
    redirect_with('orders.php', $error ?: 'Order deleted.', $error ? 'error' : 'success');
}

// Newest first.
$orders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC, id DESC')->fetchAll();

require 'includes/header.php';
?>
<h1>Orders</h1>
<?php if (!$orders): ?>
    <p class="empty">No orders yet.</p>
<?php else: ?>
<div class="table-wrap">
    <table>
        <tr><th>Order number</th><th>Customer</th><th>Date</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><?= e($order['order_number']) ?></td>
                <td><?= e($order['customer_name']) ?></td>
                <td><?= e(date('M j, Y g:i A', strtotime($order['created_at']))) ?></td>
                <td><?= money((int) $order['total_centavos']) ?></td>
                <td><?= e($order['payment_method']) ?></td>
                <td><?= status_badge($order['status']) ?></td>
                <td><div class="actions">
                    <a class="button secondary i-eye" href="order.php?id=<?= (int) $order['id'] ?>">View Details</a>
                    <?php if ($order['status'] === 'Cancelled'): ?>
                        <form method="post" data-confirm="Delete order <?= e($order['order_number']) ?> permanently?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                            <button class="button danger i-trash" type="submit">Delete</button>
                        </form>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
