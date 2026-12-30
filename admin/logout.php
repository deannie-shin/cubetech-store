<?php
require 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    unset($_SESSION['is_admin']);
    session_regenerate_id(true);
}
header('Location: login.php');
