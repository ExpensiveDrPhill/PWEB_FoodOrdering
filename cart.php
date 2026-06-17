<?php
require_once __DIR__ . '/cart_lib.php';
$data = cart_resolve($pdo);

$page_title = 'Your Cart';
require __DIR__ . '/order_header.php';
?>
<div class="wrap" style="max-width:760px">
  <h1 class="page-title">Your order</h1>
  <p class="page-sub">Dine In · review your items before payment.</p>

  <?php if (!$data['lines']): ?>
    <div class="panel"><div class="empty">
      Your cart is empty.<br><a class="btn-ghost" href="order.php">← Back to menu</a>
    </div></div>
  <?php else: ?>

  <div class="panel">
    <h3>Ordered items (<?= cart_count() ?>)</h3>
    <?php foreach ($data['lines'] as $ln): $it = $ln['item']; ?>
      <div class="line">
        <?php if ($it['gambar']): ?>
          <img class="thumb" src="uploads/<?= e($it['gambar']) ?>" alt="<?= e($it['nama_menu']) ?>">
        <?php else: ?>
          <div class="thumb" style="display:grid;place-items:center;color:var(--brand);font-size:11px;text-align:center"><?= e($it['nama_menu']) ?></div>
        <?php endif; ?>
        <div class="info">
          <div class="name"><?= e($it['nama_menu']) ?></div>
          <div class="price" style="font-size:14px;color:var(--muted);font-weight:600"><?= rp($it['harga']) ?> each</div>
          <form method="post" action="cart_action.php">
            <input type="hidden" name="action" value="note">
            <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
            <input type="hidden" name="back" value="cart.php">
            <textarea class="note-in" name="note" rows="1" placeholder="Add a note (e.g. no chili, extra rice)…"
              onblur="this.form.submit()"><?= e($ln['note']) ?></textarea>
          </form>
        </div>
        <div class="right">
          <div class="price"><?= rp($ln['line_sub']) ?></div>
          <div class="qty">
            <form method="post" action="cart_action.php" style="display:inline">
              <input type="hidden" name="action" value="dec"><input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>"><input type="hidden" name="back" value="cart.php">
              <button type="submit">−</button>
            </form>
            <span><?= (int)$ln['qty'] ?></span>
            <form method="post" action="cart_action.php" style="display:inline">
              <input type="hidden" name="action" value="inc"><input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>"><input type="hidden" name="back" value="cart.php">
              <button type="submit">+</button>
            </form>
          </div>
          <form method="post" action="cart_action.php">
            <input type="hidden" name="action" value="remove"><input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>"><input type="hidden" name="back" value="cart.php">
            <button class="remove" type="submit">Remove</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
    <a class="btn-ghost" href="order.php">+ Add more items</a>
  </div>

  <div class="panel">
    <h3>Payment details</h3>
    <div class="totals muted"><span>Subtotal</span><span><?= rp($data['subtotal']) ?></span></div>
    <div class="totals muted"><span>PJK RESTO 10%</span><span><?= rp($data['tax']) ?></span></div>
    <div class="totals grand"><span>Total</span><span><?= rp($data['total']) ?></span></div>
  </div>

  <a class="btn-primary" href="checkout.php" style="display:block;text-align:center;text-decoration:none">Continue to payment</a>

  <?php endif; ?>
</div>
<?php require __DIR__ . '/order_footer.php'; ?>
