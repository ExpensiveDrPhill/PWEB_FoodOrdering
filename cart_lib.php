<?php

require_once __DIR__ . '/auth.php';

function cart_init() {
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
}

function cart_add($item_id, $qty = 1) {
    cart_init();
    if (isset($_SESSION['cart'][$item_id])) {
        $_SESSION['cart'][$item_id]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$item_id] = ['qty' => $qty, 'note' => ''];
    }
    if ($_SESSION['cart'][$item_id]['qty'] < 1) {
        unset($_SESSION['cart'][$item_id]);
    }
}

function cart_set_qty($item_id, $qty) {
    cart_init();
    if ($qty < 1) {
        unset($_SESSION['cart'][$item_id]);
    } elseif (isset($_SESSION['cart'][$item_id])) {
        $_SESSION['cart'][$item_id]['qty'] = $qty;
    }
}

function cart_set_note($item_id, $note) {
    cart_init();
    if (isset($_SESSION['cart'][$item_id])) {
        $_SESSION['cart'][$item_id]['note'] = mb_substr(trim($note), 0, 255);
    }
}

function cart_remove($item_id) {
    cart_init();
    unset($_SESSION['cart'][$item_id]);
}

function cart_clear() {
    $_SESSION['cart'] = [];
}

function cart_count() {
    cart_init();
    $n = 0;
    foreach ($_SESSION['cart'] as $row) {
        $n += $row['qty'];
    }
    return $n;
}

function cart_resolve($pdo) {
    cart_init();
    $c = $_SESSION['cart'];
    if (!$c) return ['lines' => [], 'subtotal' => 0, 'tax' => 0, 'total' => 0];

    $ids = array_keys($c);
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id IN ($in)");
    $stmt->execute($ids);
    $rows = [];
    foreach ($stmt->fetchAll() as $r) $rows[$r['id']] = $r;

    $lines = []; $subtotal = 0;
    foreach ($c as $id => $row) {
        if (!isset($rows[$id]) || $rows[$id]['status'] === 'habis') continue;
        $item = $rows[$id];
        $line_sub = (float)$item['harga'] * $row['qty'];
        $subtotal += $line_sub;
        $lines[] = [
            'item'     => $item,
            'qty'      => $row['qty'],
            'note'     => $row['note'],
            'line_sub' => $line_sub,
        ];
    }
    $tax   = round($subtotal * 0.10, 2);
    $total = $subtotal + $tax;
    return ['lines' => $lines, 'subtotal' => $subtotal, 'tax' => $tax, 'total' => $total];
}

function rp($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }

function can_view_order($order) {
    $u = current_user();
    if ($u && in_array($u['role'], ['admin', 'kasir'], true)) return true;
    if ($u && (int)($order['user_id'] ?? 0) === (int)$u['id'] && $u['id']) return true;
    return in_array($order['order_code'], $_SESSION['my_orders'] ?? [], true);
}
