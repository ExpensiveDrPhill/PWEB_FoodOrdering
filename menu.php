<?php
require_once __DIR__ . '/auth.php';
require_role(['admin', 'kasir']);

$items = $pdo->query("
    SELECT i.*, c.nama_category
    FROM items i
    LEFT JOIN categories c ON c.id = i.category_id
    ORDER BY i.id DESC
")->fetchAll();

$page_title = 'Menu';
require __DIR__ . '/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0">Menu Items</h3>
  <a href="menu_form.php" class="btn btn-primary">+ Add Item</a>
</div>

<?php if (isset($_GET['saved'])): ?>
  <div class="alert alert-success py-2">Item saved.</div>
<?php elseif (isset($_GET['deleted'])): ?>
  <div class="alert alert-warning py-2">Item deleted.</div>
<?php endif; ?>

<div class="card shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
  <thead class="table-light">
    <tr>
      <th>Photo</th><th>Name</th><th>Category</th><th>Price</th><th>Status</th><th></th>
    </tr>
  </thead>
  <tbody>
  <?php if (!$items): ?>
    <tr><td colspan="6" class="text-center text-muted py-4">No items yet.</td></tr>
  <?php endif; ?>
  <?php foreach ($items as $it): ?>
    <tr>
      <td>
        <?php if ($it['gambar']): ?>
          <img src="uploads/<?= e($it['gambar']) ?>" width="48" height="48" style="object-fit:cover" class="rounded">
        <?php else: ?>
          <span class="text-muted">—</span>
        <?php endif; ?>
      </td>
      <td><?= e($it['nama_menu']) ?></td>
      <td><?= e($it['nama_category'] ?? '-') ?></td>
      <td>Rp <?= number_format($it['harga'], 0, ',', '.') ?></td>
      <td>
        <span class="badge <?= $it['status']==='tersedia' ? 'text-bg-success' : 'text-bg-danger' ?>">
          <?= e($it['status']) ?>
        </span>
      </td>
      <td class="text-end">
        <a href="menu_form.php?id=<?= (int)$it['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
        <a href="menu_delete.php?id=<?= (int)$it['id'] ?>" class="btn btn-sm btn-outline-danger"
           onclick="return confirm('Delete this item?')">Delete</a>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div></div>
<?php require __DIR__ . '/footer.php'; ?>
