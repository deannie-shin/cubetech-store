<?php
const PAYMENT_METHODS = ['Cash on Delivery', 'E-Wallet', 'Bank Transfer'];

// Returns a list of problems with the customer form. An empty list means it is valid.
function validate_customer(array $c): array
{
    $errors = [];
    if ($c['name'] === '' || mb_strlen($c['name']) > 120) {
        $errors[] = 'Enter your name (up to 120 characters).';
    }
    if (!filter_var($c['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($c['email']) > 190) {
        $errors[] = 'Enter a valid email address.';
    }
    $digits = preg_replace('/\D/', '', $c['contact']);
    if (!preg_match('/^\+?[0-9 ()\-]{7,25}$/', $c['contact']) || strlen($digits) < 7 || strlen($digits) > 15) {
        $errors[] = 'Enter a valid contact number, such as 0917 123 4567.';
    }
    if ($c['address'] === '' || mb_strlen($c['address']) > 500) {
        $errors[] = 'Enter your delivery address (up to 500 characters).';
    }
    if (!in_array($c['payment'], PAYMENT_METHODS, true)) {
        $errors[] = 'Choose a payment method.';
    }
    if (mb_strlen($c['notes']) > 500) {
        $errors[] = 'Order notes can be up to 500 characters.';
    }
    return $errors;
}

// Reads the cart sent by the browser. Returns null if it is empty or has bad values.
function read_cart(string $json): ?array
{
    $data = json_decode($json, true);
    if (!is_array($data) || !$data) {
        return null;
    }
    $lines = [];
    foreach ($data as $line) {
        if (!is_array($line) || !is_int($line['id'] ?? null) || !is_int($line['qty'] ?? null)
            || !is_int($line['price'] ?? null) || $line['qty'] < 1 || isset($lines[$line['id']])) {
            return null;
        }
        $lines[$line['id']] = $line;
    }
    ksort($lines);
    return $lines;
}

// Saves the order. Everything succeeds together, or nothing is saved.
// Returns [order id, []] on success, or [null, list of problems].
function place_order(PDO $pdo, array $customer, array $lines): array
{
    $pdo->beginTransaction();
    try {
        $problems = [];
        $items = [];
        $total = 0;

        // FOR UPDATE locks each product so two buyers cannot take the same stock.
        $find = $pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');

        foreach ($lines as $line) {
            $find->execute([$line['id']]);
            $product = $find->fetch();

            if (!$product || !$product['is_active']) {
                $problems[] = 'A product in your cart is no longer available. Please remove it.';
                continue;
            }
            if ($line['qty'] > $product['stock']) {
                $problems[] = $product['name'] . ': only ' . $product['stock'] . ' left in stock.';
            }
            // The price always comes from the database, never from the browser.
            $price = (int) $product['price_centavos'];
            if ($line['price'] !== $price) {
                $problems[] = $product['name'] . ': the price changed from ' . money($line['price'])
                    . ' to ' . money($price) . '. Please review and submit again.';
            }
            $total += $price * $line['qty'];
            $items[] = [$product['id'], $product['name'], $price, $line['qty']];
        }

        if ($problems) {
            $pdo->rollBack();
            return [null, $problems];
        }

        $number = 'TN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $pdo->prepare(
            'INSERT INTO orders (order_number, customer_name, email, contact_number, address,
                                 payment_method, notes, total_centavos, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $number, $customer['name'], $customer['email'], $customer['contact'], $customer['address'],
            $customer['payment'], $customer['notes'], $total, date('Y-m-d H:i:s'),
        ]);
        $orderId = (int) $pdo->lastInsertId();

        $addItem = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, unit_price_centavos, quantity)
             VALUES (?, ?, ?, ?, ?)'
        );
        $reduceStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

        foreach ($items as [$productId, $name, $price, $qty]) {
            $addItem->execute([$orderId, $productId, $name, $price, $qty]); // snapshot
            $reduceStock->execute([$qty, $productId]);
        }

        $pdo->commit();
        return [$orderId, []];
    } catch (Throwable $error) {
        $pdo->rollBack();
        error_log($error->getMessage());
        return [null, ['Your order could not be saved. Your cart is still here, so please try again.']];
    }
}
