<?php
require 'includes/db.php';
require 'includes/functions.php';
require 'includes/header.php';
?>
<h1>Your cart</h1>
<div id="cart-view" data-page="cart"></div>
<noscript>Please enable JavaScript to use the cart.</noscript>
<?php
catalog_script($pdo);
require 'includes/footer.php';
