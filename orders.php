<?php
require_once __DIR__ . '/auth.php';
require_role(['admin', 'kasir']);

function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }
function pay_badge($s) {
    return ['pending'=>'text-bg-warning','paid'=>'text-bg-success','rejected'=>'text-bg-danger'][$s] ?? 'text-bg-secondary';
}
function order_badge($s) {
    return [
        'pending'=>'text-bg-secondary','confirmed'=>'text-bg-info','preparing'=>'text-bg-primary',
        'ready'=>'text-bg-primary','completed'=>'text-bg-success','cancelled'=>'text-bg-danger',
    ][$s] ?? 'text-bg-secondary';
}

$filter = $_GET['status'] ?? '';
if (!in_array($filter, ['pending','paid','rejected'], true)) $filter = '';

if ($filter !== '') {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE payment_status = ? ORDER BY created_at DESC, id DESC');
    $stmt->execute([$filter]);
    $orders = $stmt->fetchAll();
} else {
    $orders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC, id DESC')->fetchAll();
}

$page_title = 'Orders';
require __DIR__ . '/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0">Orders</h3>
  <div class="btn-group btn-group-sm" role="group">
    <a href="orders.php" class="btn btn-outline-secondary <?= $filter===''?'active':'' ?>">All</a>
    <a href="orders.php?status=pending" class="btn btn-outline-secondary <?= $filter==='pending'?'active':'' ?>">Pending</a>
    <a href="orders.php?status=paid" class="btn btn-outline-secondary <?= $filter==='paid'?'active':'' ?>">Paid</a>
    <a href="orders.php?status=rejected" class="btn btn-outline-secondary <?= $filter==='rejected'?'active':'' ?>">Rejected</a>
  </div>
</div>

<div class="card shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
  <thead class="table-light">
    <tr>
      <th>Code</th><th>Date</th><th>Customer</th><th>Table</th>
      <th>Total</th><th>Payment</th><th>Pay status</th><th>Order status</th><th></th>
    </tr>
  </thead>
  <tbody>
  <?php if (!$orders): ?>
    <tr><td colspan="9" class="text-center text-muted py-4">No orders<?= $filter ? ' with this status' : ' yet' ?>.</td></tr>
  <?php endif; ?>
  <?php foreach ($orders as $o): ?>
    <tr>
      <td class="fw-semibold"><?= e($o['order_code']) ?></td>
      <td class="small text-muted"><?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?></td>
      <td><?= e($o['nama_customer']) ?></td>
      <td><?= e($o['nomor_meja']) ?></td>
      <td><?= rupiah($o['total']) ?></td>
      <td class="small"><?= e($o['payment_method']) ?></td>
      <td><span class="badge <?= pay_badge($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span></td>
      <td><span class="badge <?= order_badge($o['order_status']) ?>"><?= e($o['order_status']) ?></span></td>
      <td class="text-end">
        <a href="order_view.php?id=<?= (int)$o['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div></div>
<?php require __DIR__ . '/footer.php'; ?>
