<?php
require_once __DIR__ . '/cart_lib.php';

$code = $_GET['code'] ?? '';
$stmt = $pdo->prepare('SELECT * FROM orders WHERE order_code = ?');
$stmt->execute([$code]);
$order = $stmt->fetch();
if (!$order) { http_response_code(404); die('Order not found.'); }
if (!can_view_order($order)) { http_response_code(403); die('Not allowed.'); }

$li = $pdo->prepare("
    SELECT oi.*, i.nama_menu
    FROM order_items oi
    JOIN items i ON i.id = oi.item_id
    WHERE oi.order_id = ?
");
$li->execute([$order['id']]);
$lines = $li->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Struk <?= e($order['order_code']) ?></title>
  <style>
    body { font-family: 'Courier New', monospace; background: #f3f3f3; margin: 0; padding: 24px; }
    .receipt { width: 320px; margin: 0 auto; background: #fff; padding: 20px; }
    .center { text-align: center; }
    .bold { font-weight: bold; }
    hr { border: none; border-top: 1px dashed #999; margin: 8px 0; }
    .row { display: flex; justify-content: space-between; font-size: 13px; }
    .note { font-size: 12px; color: #555; padding-left: 12px; }
    .print-btn { display: block; margin: 16px auto 0; padding: 10px 18px; font-size: 14px;
                 background: #333; color: #fff; border: none; cursor: pointer; }
    @media print {
      body { background: #fff; padding: 0; }
      .print-btn { display: none; }
    }
  </style>
</head>
<body>
  <div class="receipt">
    <div class="center bold">Restoran JaBo</div>
    <div class="center">STRUK PEMBAYARAN</div>
    <hr>
    <div class="row"><span>Order</span><span><?= e($order['order_code']) ?></span></div>
    <div class="row"><span>Tanggal</span><span><?= e(date('d/m/Y H:i', strtotime($order['created_at']))) ?></span></div>
    <div class="row"><span>Nama</span><span><?= e($order['nama_customer']) ?></span></div>
    <div class="row"><span>Meja</span><span><?= e($order['nomor_meja']) ?></span></div>
    <div class="row"><span>Pembayaran</span><span><?= e($order['payment_method']) ?></span></div>
    <div class="row"><span>Status bayar</span><span><?= e($order['payment_status']) ?></span></div>
    <hr>
    <?php foreach ($lines as $ln): ?>
      <div class="row">
        <span><?= (int)$ln['qty'] ?>x <?= e($ln['nama_menu']) ?></span>
        <span><?= rp($ln['subtotal']) ?></span>
      </div>
      <?php if (!empty($ln['catatan_item'])): ?>
        <div class="note">- <?= e($ln['catatan_item']) ?></div>
      <?php endif; ?>
    <?php endforeach; ?>
    <hr>
    <div class="row"><span>Subtotal</span><span><?= rp($order['subtotal']) ?></span></div>
    <div class="row"><span>PJK RESTO 10%</span><span><?= rp($order['tax']) ?></span></div>
    <div class="row bold"><span>TOTAL</span><span><?= rp($order['total']) ?></span></div>
    <hr>
    <?php if (!empty($order['catatan'])): ?>
      <div>Catatan: <?= e($order['catatan']) ?></div>
    <?php endif; ?>
    <div class="center" style="margin-top:10px">Terima kasih atas kunjungan Anda!</div>
  </div>
  <button class="print-btn" onclick="window.print()">Print / Save as PDF</button>
</body>
</html>
