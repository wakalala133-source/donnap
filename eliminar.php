<?php
session_start();

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    if (isset($_SESSION['carrito'][$id])) {
        if (isset($_SESSION['carrito'][$id]['cantidad']) && $_SESSION['carrito'][$id]['cantidad'] > 1) {
            $_SESSION['carrito'][$id]['cantidad']--;
        } else {
            unset($_SESSION['carrito'][$id]);
        }
    }
}

header("Location: carrito.php");
exit;