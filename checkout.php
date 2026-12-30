<?php
session_start();
date_default_timezone_set('Asia/Manila');
require 'includes/db.php';
require 'includes/functions.php';
require 'includes/checkout-rules.php';

// A one-time token stops the same order from being sent twice.
$_SESSION['token'] ??= bin2hex(random_bytes(16));

$customer = ['name' => '', 'email' => '', 'contact' => '', 'address' => '', 'payment' => '', 'notes' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($customer as $field => $unused) {
        $value = $_POST[$field] ?? '';
        $customer[$field] = is_string($value) ? trim($value) : '';
    }
    $customer['email'] = strtolower($customer['email']);

    $errors = validate_customer($customer);
    $lines = read_cart(is_string($_POST['cart'] ?? null) ? $_POST['cart'] : '');

    if ($lines === null) {
        $errors[] = 'Your cart is empty or has an invalid quantity.';
    }
    if (($_POST['token'] ?? '') !== $_SESSION['token']) {
        $errors[] = 'This form expired or was already sent. Please check your cart and try again.';
    }
    if (!$errors) {
        [$orderId, $errors] = place_order($pdo, $customer, $lines);
        if ($orderId) {
            unset($_SESSION['token']);
            $_SESSION['order_id'] = $orderId;
            $_SESSION['clear_cart'] = true;
            header('Location: confirmation.php');
            exit;
        }
    }
}

require 'includes/header.php';
?>
<h1>Checkout</h1>

<?php if ($errors): ?>
    <div class="alert" role="alert">
        <?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="checkout-layout">
<div id="cart-view" data-page="checkout"></div>

<form class="checkout-form" id="checkout-form" method="post" action="checkout.php">
    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
    <input type="hidden" name="cart" id="cart-field">

    <h2>Delivery details</h2>
    <label>Full name
        <input name="name" required maxlength="120" value="<?= e($customer['name']) ?>">
    </label>
    <label>Email address
        <input type="email" name="email" required maxlength="190" value="<?= e($customer['email']) ?>">
    </label>
    <label>Contact number
        <input type="tel" name="contact" required maxlength="25" value="<?= e($customer['contact']) ?>">
    </label>
    <label>Delivery address
        <textarea name="address" required maxlength="500" rows="3"><?= e($customer['address']) ?></textarea>
    </label>
    <fieldset>
        <legend>Payment method</legend>
        <div class="choices">
            <?php foreach (PAYMENT_METHODS as $method): ?>
                <label><input type="radio" name="payment" value="<?= e($method) ?>" required <?= $customer['payment'] === $method ? 'checked' : '' ?>> <?= e($method) ?></label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <label>Order notes (optional)
        <textarea name="notes" maxlength="500" rows="2"><?= e($customer['notes']) ?></textarea>
    </label>
    <p class="muted">Demo only: no real payment is collected.</p>
    <button class="button large i-check" type="submit" id="place-order">Place Order</button>
    <a class="button secondary i-back" href="cart.php">Back to cart</a>
</form>
</div>
<?php
catalog_script($pdo);
require 'includes/footer.php';
