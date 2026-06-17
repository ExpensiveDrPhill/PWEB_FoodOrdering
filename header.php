<?php
$u = current_user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($page_title) ? e($page_title) : 'Restoran JaBo' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold" href="dashboard.php">Restoran JaBo</a>
    <div class="navbar-nav">
      <?php if ($u): ?>
        <a class="nav-link" href="dashboard.php">Dashboard</a>
        <?php if (in_array($u['role'], ['admin', 'kasir'], true)): ?>
          <a class="nav-link" href="menu.php">Menu</a>
          <a class="nav-link" href="categories.php">Categories</a>
          <a class="nav-link" href="orders.php">Orders</a>
        <?php else: ?>
          <a class="nav-link" href="order.php">Menu</a>
        <?php endif; ?>
        <?php if ($u['role'] === 'admin'): ?>
          <a class="nav-link" href="users.php">Users</a>
        <?php endif; ?>
        <span class="navbar-text text-white-50 mx-2">
          <?= e($u['nama']) ?> (<?= e($u['role']) ?>)
        </span>
        <a class="nav-link text-warning" href="logout.php">Logout</a>
      <?php else: ?>
        <a class="nav-link" href="login.php">Login</a>
        <a class="nav-link" href="register.php">Register</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<main class="container py-4">
