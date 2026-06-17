<?php
require_once __DIR__ . '/cart_lib.php';

$action = $_POST['action'] ?? '';
$id     = (int)($_POST['item_id'] ?? 0);
$back   = $_POST['back'] ?? 'order.php';

switch ($action) {
    case 'add':    cart_add($id, 1); break;
    case 'inc':    cart_add($id, 1); break;
    case 'dec':    cart_add($id, -1); break;
    case 'qty':    cart_set_qty($id, (int)($_POST['qty'] ?? 1)); break;
    case 'note':   cart_set_note($id, $_POST['note'] ?? ''); break;
    case 'remove': cart_remove($id); break;
    case 'clear':  cart_clear(); break;
}

header('Location: ' . $back);
exit;
