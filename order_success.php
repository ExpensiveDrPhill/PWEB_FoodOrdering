<?php
require_once __DIR__ . '/cart_lib.php';

$code = $_GET['code'] ?? '';
$stmt = $pdo->prepare('SELECT * FROM orders WHERE order_code = ?');
$stmt->execute([$code]);
$order = $stmt->fetch();
if (!$order) { header('Location: order.php'); exit; }
if (!can_view_order($order)) { http_response_code(403); die('Not allowed.'); }

$li = $pdo->prepare("
    SELECT oi.*, i.nama_menu
    FROM order_items oi
    JOIN items i ON i.id = oi.item_id
    WHERE oi.order_id = ?
");
$li->execute([$order['id']]);
$lines = $li->fetchAll();

$page_title = 'Order Confirmed';
require __DIR__ . '/order_header.php';
?>
<div class="wrap">
  <div class="confirm">
    <div class="check">&check;</div>
    <h1 class="page-title" style="text-align:center">Order placed</h1>
    <p class="page-sub" style="text-align:center">Show this code to staff if asked.</p>

    <div class="code"><?= e($order['order_code']) ?></div>
    <span class="status-pill">
      <?= $order['payment_method'] === 'QRIS'
            ? 'Awaiting payment verification'
            : 'Pay at the cashier — awaiting confirmation' ?>
    </span>

    <div class="panel" style="text-align:left;margin-top:24px">
      <h3>Order summary</h3>
      <div class="totals muted"><span>Name</span><span><?= e($order['nama_customer']) ?></span></div>
      <div class="totals muted"><span>Table</span><span><?= e($order['nomor_meja']) ?></span></div>
      <div class="totals muted"><span>Payment</span><span><?= e($order['payment_method']) ?></span></div>
      <div style="border-top:1px solid var(--line);margin:12px 0"></div>
      <?php foreach ($lines as $ln): ?>
        <div class="totals muted">
          <span><?= (int)$ln['qty'] ?>× <?= e($ln['nama_menu']) ?>
            <?= $ln['catatan_item'] ? '<em style="font-size:12px">— '.e($ln['catatan_item']).'</em>' : '' ?>
          </span>
          <span><?= rp($ln['subtotal']) ?></span>
        </div>
      <?php endforeach; ?>
      <?php if ($order['catatan']): ?>
        <div class="totals muted"><span>Note</span><span><?= e($order['catatan']) ?></span></div>
      <?php endif; ?>
      <div class="totals muted" style="border-top:1px solid var(--line);margin-top:8px;padding-top:10px"><span>Subtotal</span><span><?= rp($order['subtotal']) ?></span></div>
      <div class="totals muted"><span>PJK RESTO 10%</span><span><?= rp($order['tax']) ?></span></div>
      <div class="totals grand"><span>Total</span><span><?= rp($order['total']) ?></span></div>
    </div>

    <div style="margin-top:18px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
      <a class="btn-primary" style="text-decoration:none"
         href="receipt_pdf.php?code=<?= urlencode($order['order_code']) ?>">Print / Save as PDF</a>
      <a class="btn-ghost"
         href="receipt_csv.php?code=<?= urlencode($order['order_code']) ?>">Export CSV</a>
    </div>

    <a class="btn-ghost" href="order.php" style="margin-top:10px">Order more →</a>
  </div>
</div>
<?php require __DIR__ . '/order_footer.php'; ?>
