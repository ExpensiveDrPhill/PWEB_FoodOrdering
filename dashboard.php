<?php
require_once __DIR__ . '/auth.php';
require_login();
$u = current_user();

if ($u['role'] === 'customer') { header('Location: order.php'); exit; }

$total_menu  = $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
$total_order = $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$total_user  = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

$page_title = 'Dashboard';
require __DIR__ . '/header.php';
?>
<h3 class="mb-4">Welcome, <?= e($u['nama']) ?></h3>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card text-bg-primary"><div class="card-body">
      <div class="fs-2 fw-bold"><?= (int)$total_menu ?></div><div>Menu Items</div>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card text-bg-success"><div class="card-body">
      <div class="fs-2 fw-bold"><?= (int)$total_order ?></div><div>Orders</div>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card text-bg-secondary"><div class="card-body">
      <div class="fs-2 fw-bold"><?= (int)$total_user ?></div><div>Users</div>
    </div></div>
  </div>
</div>
<div class="mt-4">
  <a href="menu.php" class="btn btn-outline-dark">Manage Menu</a>
  <?php if (in_array($u['role'], ['admin', 'kasir'], true)): ?>
    <a href="orders.php" class="btn btn-outline-dark">Manage Orders</a>
  <?php endif; ?>
  <?php if ($u['role'] === 'admin'): ?>
    <a href="users.php" class="btn btn-outline-dark">Manage Users</a>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/footer.php'; ?>
