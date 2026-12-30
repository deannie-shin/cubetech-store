<?php
// The only status changes allowed. Completed and Cancelled are final.
const STATUS_CHANGES = [
    'Pending'   => ['Confirmed', 'Cancelled'],
    'Confirmed' => ['Preparing', 'Cancelled'],
    'Preparing' => ['Shipped'],
    'Shipped'   => ['Completed'],
    'Completed' => [],
    'Cancelled' => [],
];

// Changes an order's status. Returns '' on success, or an error message.
function change_status(PDO $pdo, int $orderId, string $newStatus): string
{
    $pdo->beginTransaction();
    try {
        // FOR UPDATE locks the order, so two clicks cannot both cancel it.
        $statement = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
        $statement->execute([$orderId]);
        $current = $statement->fetchColumn();

        if ($current === false) {
            $pdo->rollBack();
            return 'Order not found.';
        }
        if (!in_array($newStatus, STATUS_CHANGES[$current], true)) {
            $pdo->rollBack();
            return "An order that is $current cannot be changed to " . ($newStatus ?: 'that status') . '.';
        }

        // This runs only once, because a Cancelled order can never change again.
        if ($newStatus === 'Cancelled') {
            $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? ORDER BY product_id');
            $items->execute([$orderId]);
            $restore = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            foreach ($items->fetchAll() as $item) {
                $restore->execute([$item['quantity'], $item['product_id']]);
            }
        }

        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$newStatus, $orderId]);
        $pdo->commit();
        return '';
    } catch (Throwable $error) {
        $pdo->rollBack();
        error_log($error->getMessage());
        return 'The status could not be saved. Please try again.';
    }
}

// Deletes a Cancelled order. Its stock was already returned when it was cancelled.
// Returns '' on success, or an error message.
function delete_order(PDO $pdo, int $orderId): string
{
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
        $statement->execute([$orderId]);
        $status = $statement->fetchColumn();

        if ($status !== 'Cancelled') {
            $pdo->rollBack();
            return $status === false ? 'Order not found.' : 'Only cancelled orders can be deleted.';
        }

        // Items first, because each item points to its order.
        $pdo->prepare('DELETE FROM order_items WHERE order_id = ?')->execute([$orderId]);
        $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$orderId]);
        $pdo->commit();
        return '';
    } catch (Throwable $error) {
        $pdo->rollBack();
        error_log($error->getMessage());
        return 'The order could not be deleted. Please try again.';
    }
}
