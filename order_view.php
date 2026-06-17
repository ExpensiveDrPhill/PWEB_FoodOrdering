<?php
require_once __DIR__ . '/auth.php';
require_role(['admin', 'kasir']);

function rupiah($n) { return 'Rp' . number_format((float)$n, 0, ',', '.'); }

$PAY_STATUSES   = ['pending', 'paid', 'rejected'];
$ORDER_STATUSES = ['pending', 'confirmed', 'preparing', 'ready', 'completed', 'cancelled'];

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid = (int) ($_POST['id'] ?? 0);
    $ps  = $_POST['payment_status'] ?? '';
    $os  = $_POST['order_status'] ?? '';
    if ($pid && in_array($ps, $PAY_STATUSES, true) && in_array($os, $ORDER_STATUSES, true)) {
        $pdo->prepare('UPDATE orders SET payment_status = ?, order_status = ? WHERE id = ?')
            ->execute([$ps, $os, $pid]);
        header('Location: order_view.php?id=' . $pid . '&updated=1');
        exit;
    }
    $id = $pid ?: $id;
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) { die('Order not found.'); }

$li = $pdo->prepare("
    SELECT oi.*, i.nama_menu
    FROM order_items oi
    JOIN items i ON i.id = oi.item_id
    WHERE oi.order_id = ?
");
$li->execute([$id]);
$lines = $li->fetchAll();

$page_title = 'Order ' . $order['order_code'];
require __DIR__ . '/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0">Order <?= e($order['order_code']) ?></h3>
  <a href="orders.php" class="btn btn-outline-secondary btn-sm">← Back to orders</a>
</div>

<?php if (isset($_GET['updated'])): ?>
  <div class="alert alert-success py-2">Status updated.</div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-md-7">
    <div class="card shadow-sm mb-4"><div class="card-body">
      <h5 class="card-title">Items</h5>
      <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Qty</th><th>Menu</th><th class="text-end">Unit</th><th class="text-end">Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($lines as $ln): ?>
          <tr>
            <td><?= (int)$ln['qty'] ?></td>
            <td>
              <?= e($ln['nama_menu']) ?>
              <?php if ($ln['catatan_item']): ?>
                <div class="small text-muted">— <?= e($ln['catatan_item']) ?></div>
              <?php endif; ?>
            </td>
            <td class="text-end"><?= rupiah($ln['harga_satuan']) ?></td>
            <td class="text-end"><?= rupiah($ln['subtotal']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td colspan="3" class="text-end text-muted">Subtotal</td><td class="text-end"><?= rupiah($order['subtotal']) ?></td></tr>
          <tr><td colspan="3" class="text-end text-muted">PJK RESTO 10%</td><td class="text-end"><?= rupiah($order['tax']) ?></td></tr>
          <tr><td colspan="3" class="text-end fw-bold">Total</td><td class="text-end fw-bold"><?= rupiah($order['total']) ?></td></tr>
        </tfoot>
      </table>
    </div></div>

    <div class="card shadow-sm"><div class="card-body">
      <h5 class="card-title">Receipt</h5>
      <a class="btn btn-outline-dark btn-sm" href="receipt_pdf.php?code=<?= urlencode($order['order_code']) ?>">Print / Save as PDF</a>
      <a class="btn btn-outline-dark btn-sm" href="receipt_csv.php?code=<?= urlencode($order['order_code']) ?>">Export CSV</a>
    </div></div>
  </div>

  <div class="col-md-5">
    <div class="card shadow-sm mb-4"><div class="card-body">
      <h5 class="card-title">Customer</h5>
      <dl class="row mb-0 small">
        <dt class="col-5">Name</dt><dd class="col-7"><?= e($order['nama_customer']) ?></dd>
        <dt class="col-5">Table</dt><dd class="col-7"><?= e($order['nomor_meja']) ?></dd>
        <dt class="col-5">Type</dt><dd class="col-7"><?= e($order['order_type']) ?></dd>
        <dt class="col-5">Placed</dt><dd class="col-7"><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></dd>
        <dt class="col-5">Payment</dt><dd class="col-7"><?= e($order['payment_method']) ?></dd>
        <?php if ($order['catatan']): ?>
          <dt class="col-5">Note</dt><dd class="col-7"><?= e($order['catatan']) ?></dd>
        <?php endif; ?>
      </dl>
    </div></div>

    <?php if ($order['payment_proof']): ?>
    <div class="card shadow-sm mb-4"><div class="card-body">
      <h5 class="card-title">Payment proof</h5>
      <a href="uploads/<?= e($order['payment_proof']) ?>" target="_blank">
        <img src="uploads/<?= e($order['payment_proof']) ?>" class="img-fluid rounded border" alt="Payment proof">
      </a>
      <div class="small text-muted mt-1">Click to open full size.</div>
    </div></div>
    <?php endif; ?>

    <div class="card shadow-sm"><div class="card-body">
      <h5 class="card-title">Update status</h5>
      <form method="post">
        <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
        <div class="mb-3">
          <label class="form-label">Payment status</label>
          <select name="payment_status" class="form-select">
            <?php foreach ($PAY_STATUSES as $s): ?>
              <option value="<?= $s ?>" <?= $order['payment_status']===$s?'selected':'' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Order status</label>
          <select name="order_status" class="form-select">
            <?php foreach ($ORDER_STATUSES as $s): ?>
              <option value="<?= $s ?>" <?= $order['order_status']===$s?'selected':'' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button class="btn btn-primary w-100">Save status</button>
      </form>
    </div></div>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
