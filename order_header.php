<?php
$RESTO_NAME = 'Restoran JaBo';
$cart_n = function_exists('cart_count') ? cart_count() : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= isset($page_title) ? e($page_title) : 'Order' ?> · <?= e($RESTO_NAME) ?></title>
  <link rel="stylesheet" href="assets/order.css">
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="order.php">
      <span class="brand-mark">R</span>
      <span>
        <span class="brand-name"><?= e($RESTO_NAME) ?></span>
        <span class="table-pill">Dine In</span>
      </span>
    </a>
    <div style="display:flex;align-items:center;gap:16px">
      <?php if ($acct = (function_exists('current_user') ? current_user() : null)): ?>
        <?php if (in_array($acct['role'], ['admin', 'kasir'], true)): ?>
          <a href="dashboard.php" style="font-weight:600;font-size:14px;color:var(--muted)">Dashboard</a>
        <?php endif; ?>
        <span style="font-size:14px;color:var(--muted)">Hi, <?= e($acct['nama']) ?></span>
        <a href="logout.php" style="font-weight:600;font-size:14px;color:var(--brand-dark)">Logout</a>
      <?php else: ?>
        <a href="login.php" style="font-weight:600;font-size:14px;color:var(--muted)">Login</a>
        <a href="register.php" style="font-weight:600;font-size:14px;color:var(--brand-dark)">Register</a>
      <?php endif; ?>
      <a class="cart-btn" href="cart.php">
        Cart
        <?php if ($cart_n): ?><span class="count"><?= (int)$cart_n ?></span><?php endif; ?>
      </a>
    </div>
  </div>
</header>
