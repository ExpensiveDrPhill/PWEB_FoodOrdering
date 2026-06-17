<?php
require_once __DIR__ . '/cart_lib.php';

$data = cart_resolve($pdo);
if (!$data['lines']) { header('Location: cart.php'); exit; }

$errors = [];
$old = ['nama' => '', 'meja' => '', 'catatan' => '', 'method' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = trim($_POST['nama_customer'] ?? '');
    $meja    = trim($_POST['nomor_meja'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');
    $method  = $_POST['payment_method'] ?? '';
    $old = ['nama' => $nama, 'meja' => $meja, 'catatan' => $catatan, 'method' => $method];

    if ($nama === '') $errors[] = 'Please enter your name.';
    if ($meja === '') $errors[] = 'Please enter your table number.';
    if (!in_array($method, ['QRIS', 'Pay at Cashier'], true)) $errors[] = 'Please choose a payment method.';

    $proof = null;
    if ($method === 'QRIS') {
        if (empty($_FILES['payment_proof']['name'])) {
            $errors[] = 'Please upload your QRIS payment proof.';
        } else {
            $f = $_FILES['payment_proof'];
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if ($f['error'] !== UPLOAD_ERR_OK)            $errors[] = 'Upload failed.';
            elseif (!in_array($ext, ['jpg','jpeg','png','webp'], true)) $errors[] = 'Proof must be JPG, PNG, or WEBP.';
            elseif ($f['size'] > 3*1024*1024)            $errors[] = 'Proof must be under 3 MB.';
            else {
                $proof = 'proof_' . uniqid() . '.' . $ext;
                if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $proof)) {
                    $errors[] = 'Could not save proof image.'; $proof = null;
                }
            }
        }
    }

    if (!$errors) {
        $order_code = 'ORD' . date('ymd') . '-' . str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $user = current_user();
        $user_id = $user['id'] ?? null;

        $stmt = $pdo->prepare("
            INSERT INTO orders
              (order_code, user_id, nama_customer, nomor_meja, order_type, catatan,
               subtotal, tax, total, payment_method, payment_proof,
               payment_status, order_status, created_at)
            VALUES (?,?,?,?, 'dine_in', ?, ?,?,?, ?,?, 'pending','pending', NOW())
        ");
        $stmt->execute([
            $order_code, $user_id, $nama, $meja, ($catatan ?: null),
            $data['subtotal'], $data['tax'], $data['total'], $method, $proof,
        ]);
        $order_id = (int)$pdo->lastInsertId();

        $li = $pdo->prepare("
            INSERT INTO order_items
              (order_id, item_id, qty, harga_satuan, subtotal, catatan_item)
            VALUES (?,?,?,?,?,?)
        ");
        foreach ($data['lines'] as $ln) {
            $li->execute([
                $order_id, $ln['item']['id'], $ln['qty'],
                $ln['item']['harga'], $ln['line_sub'], ($ln['note'] ?: null),
            ]);
        }

        $_SESSION['my_orders'][] = $order_code;
        cart_clear();
        header('Location: order_success.php?code=' . urlencode($order_code));
        exit;
    }
}

$page_title = 'Payment';
require __DIR__ . '/order_header.php';
?>
<div class="wrap">
  <h1 class="page-title">Payment</h1>
  <p class="page-sub">Dine In · almost done.</p>

  <?php foreach ($errors as $err): ?><div class="alert"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" action="checkout.php" enctype="multipart/form-data">
  <div class="checkout-grid">
    <div>
      <div class="panel">
        <h3>Your details</h3>
        <div class="field">
          <label>Name <span class="req">*</span></label>
          <input type="text" name="nama_customer" value="<?= e($old['nama']) ?>" required>
        </div>
        <div class="field">
          <label>Table number <span class="req">*</span></label>
          <input type="text" name="nomor_meja" value="<?= e($old['meja']) ?>" required>
        </div>
        <div class="field">
          <label>Order note <span style="color:var(--muted);font-weight:400">(optional)</span></label>
          <textarea name="catatan" rows="2" placeholder="Anything for the whole order?"><?= e($old['catatan']) ?></textarea>
        </div>
      </div>

      <div class="panel">
        <h3>Payment method</h3>
        <label class="pay-opt <?= $old['method']==='QRIS'?'sel':'' ?>">
          <input type="radio" name="payment_method" value="QRIS" <?= $old['method']==='QRIS'?'checked':'' ?>>
          <span><span class="t">QRIS</span><br><span class="d">Scan & pay, then upload your payment proof.</span></span>
        </label>
        <label class="pay-opt <?= $old['method']==='Pay at Cashier'?'sel':'' ?>">
          <input type="radio" name="payment_method" value="Pay at Cashier" <?= $old['method']==='Pay at Cashier'?'checked':'' ?>>
          <span><span class="t">Pay at Cashier</span><br><span class="d">Pay at the counter — the cashier confirms your order.</span></span>
        </label>

        <div class="field" id="proof-field" style="display:none;margin-top:14px">
          <label>QRIS payment proof <span class="req">*</span></label>
          <input type="file" name="payment_proof" accept="image/*">
        </div>
      </div>
    </div>

    <div class="summary-sticky">
      <div class="panel">
        <h3>Summary</h3>
        <?php foreach ($data['lines'] as $ln): ?>
          <div class="totals muted"><span><?= (int)$ln['qty'] ?>× <?= e($ln['item']['nama_menu']) ?></span><span><?= rp($ln['line_sub']) ?></span></div>
        <?php endforeach; ?>
        <div class="totals muted" style="border-top:1px solid var(--line);margin-top:8px;padding-top:10px"><span>Subtotal</span><span><?= rp($data['subtotal']) ?></span></div>
        <div class="totals muted"><span>PJK RESTO 10%</span><span><?= rp($data['tax']) ?></span></div>
        <div class="totals grand"><span>Total</span><span><?= rp($data['total']) ?></span></div>
        <button class="btn-primary" type="submit" style="margin-top:14px">Pay <?= rp($data['total']) ?></button>
      </div>
    </div>
  </div>
  </form>
</div>

<script>
const proof = document.getElementById('proof-field');
document.querySelectorAll('input[name="payment_method"]').forEach(r => {
  r.addEventListener('change', () => {
    document.querySelectorAll('.pay-opt').forEach(o => o.classList.remove('sel'));
    r.closest('.pay-opt').classList.add('sel');
    proof.style.display = r.value === 'QRIS' ? '' : 'none';
  });
});
const checked = document.querySelector('input[name="payment_method"]:checked');
if (checked && checked.value === 'QRIS') proof.style.display = '';
</script>
<?php require __DIR__ . '/order_footer.php'; ?>
