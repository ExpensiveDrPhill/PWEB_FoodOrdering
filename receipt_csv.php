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

$fname = 'struk_' . preg_replace('/[^A-Za-z0-9_\-]/', '', $order['order_code']) . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $fname . '"');

$out = fopen('php://output', 'w');

fputcsv($out, ['STRUK PEMBAYARAN']);
fputcsv($out, ['Order Code',    $order['order_code']]);
fputcsv($out, ['Tanggal',       $order['created_at']]);
fputcsv($out, ['Nama',          $order['nama_customer']]);
fputcsv($out, ['Meja',          $order['nomor_meja']]);
fputcsv($out, ['Metode Bayar',  $order['payment_method']]);
fputcsv($out, ['Status Bayar',  $order['payment_status']]);
fputcsv($out, ['Status Order',  $order['order_status']]);
if (!empty($order['catatan'])) fputcsv($out, ['Catatan', $order['catatan']]);

fputcsv($out, []);
fputcsv($out, ['Qty', 'Menu', 'Harga Satuan', 'Subtotal', 'Catatan']);
foreach ($lines as $ln) {
    fputcsv($out, [
        $ln['qty'],
        $ln['nama_menu'],
        $ln['harga_satuan'],
        $ln['subtotal'],
        $ln['catatan_item'] ?? '',
    ]);
}

fputcsv($out, []);
fputcsv($out, ['', '', '', 'Subtotal',      $order['subtotal']]);
fputcsv($out, ['', '', '', 'PJK RESTO 10%', $order['tax']]);
fputcsv($out, ['', '', '', 'TOTAL',         $order['total']]);
fclose($out);
exit;
