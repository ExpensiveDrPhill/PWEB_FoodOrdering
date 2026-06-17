<?php
require_once __DIR__ . '/auth.php';
require_role(['admin', 'kasir']);

$errors = [];
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name = trim($_POST['nama_category'] ?? '');
    if ($name === '') {
        $errors[] = 'Category name is required.';
    } else {
        $dup = $pdo->prepare('SELECT 1 FROM categories WHERE nama_category = ?');
        $dup->execute([$name]);
        if ($dup->fetchColumn()) {
            $errors[] = 'That category already exists.';
        } else {
            $pdo->prepare('INSERT INTO categories (nama_category) VALUES (?)')->execute([$name]);
            header('Location: categories.php?added=1');
            exit;
        }
    }
}

if (isset($_GET['delete'])) {
    $cid = (int) $_GET['delete'];
    $used = $pdo->prepare('SELECT COUNT(*) FROM items WHERE category_id = ?');
    $used->execute([$cid]);
    if ($used->fetchColumn() > 0) {
        $errors[] = 'Cannot delete: this category still has menu items. Move or delete those items first.';
    } else {
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$cid]);
        header('Location: categories.php?deleted=1');
        exit;
    }
}

$cats = $pdo->query("
    SELECT c.id, c.nama_category, COUNT(i.id) AS n
    FROM categories c
    LEFT JOIN items i ON i.category_id = c.id
    GROUP BY c.id, c.nama_category
    ORDER BY c.nama_category
")->fetchAll();

$page_title = 'Categories';
require __DIR__ . '/header.php';
?>
<h3 class="mb-3">Categories</h3>

<?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
<?php if (isset($_GET['added'])): ?><div class="alert alert-success py-2">Category added.</div>
<?php elseif (isset($_GET['deleted'])): ?><div class="alert alert-warning py-2">Category deleted.</div><?php endif; ?>

<div class="row g-4">
  <div class="col-md-5">
    <div class="card shadow-sm"><div class="card-body">
      <h5 class="card-title">Add category</h5>
      <form method="post" class="d-flex gap-2">
        <input type="hidden" name="action" value="add">
        <input type="text" name="nama_category" class="form-control" placeholder="e.g. Minuman" required>
        <button class="btn btn-primary">Add</button>
      </form>
    </div></div>
  </div>

  <div class="col-md-7">
    <div class="card shadow-sm"><div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>Name</th><th>Items</th><th></th></tr></thead>
      <tbody>
      <?php if (!$cats): ?>
        <tr><td colspan="3" class="text-center text-muted py-4">No categories yet. Add one on the left.</td></tr>
      <?php endif; ?>
      <?php foreach ($cats as $c): ?>
        <tr>
          <td><?= e($c['nama_category']) ?></td>
          <td><span class="badge text-bg-secondary"><?= (int)$c['n'] ?></span></td>
          <td class="text-end">
            <?php if ($c['n'] == 0): ?>
              <a href="categories.php?delete=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-danger"
                 onclick="return confirm('Delete this category?')">Delete</a>
            <?php else: ?>
              <span class="text-muted small">in use</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div></div>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
