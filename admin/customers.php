<?php
require 'includes/auth.php';
require_login();

// One row per email. "latest" is that customer's newest order (for name and contact).
$customers = $pdo->query(
    "SELECT latest.customer_name, grouped.email, latest.contact_number,
            grouped.order_count, grouped.completed_total
     FROM (
        SELECT LOWER(TRIM(email)) AS email, COUNT(*) AS order_count, MAX(id) AS latest_id,
               SUM(CASE WHEN status = 'Completed' THEN total_centavos ELSE 0 END) AS completed_total
        FROM orders GROUP BY LOWER(TRIM(email))
     ) AS grouped
     JOIN orders AS latest ON latest.id = grouped.latest_id
     ORDER BY latest.id DESC"
)->fetchAll();

require 'includes/header.php';
?>
<h1>Customers</h1>
<?php if (!$customers): ?>
    <p class="empty">No customers yet. They appear after the first order.</p>
<?php else: ?>
<div class="table-wrap">
    <table>
        <tr><th>Name</th><th>Email</th><th>Contact</th><th>Orders</th><th>Completed total</th></tr>
        <?php foreach ($customers as $c): ?>
            <tr>
                <td><?= e($c['customer_name']) ?></td>
                <td><?= e($c['email']) ?></td>
                <td><?= e($c['contact_number']) ?></td>
                <td><?= (int) $c['order_count'] ?></td>
                <td><?= money((int) $c['completed_total']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
