<?php
require_once __DIR__ . '/auth.php';
require_role(['admin', 'kasir']);

$id   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$errors = [];

$item = [
    'nama_menu' => '', 'category_id' => '', 'deskripsi' => '',
    'harga' => '', 'gambar' => '', 'status' => 'tersedia',
];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) { die('Item not found.'); }
}

$categories = $pdo->query('SELECT id, nama_category FROM categories ORDER BY nama_category')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = trim($_POST['nama_menu'] ?? '');
    $catid  = $_POST['category_id'] !== '' ? (int) $_POST['category_id'] : null;
    $desk   = trim($_POST['deskripsi'] ?? '');
    $harga  = $_POST['harga'] ?? '';
    $status = $_POST['status'] ?? 'tersedia';
    $gambar = $item['gambar'];

    if ($nama === '')              $errors[] = 'Menu name is required.';
    if (!is_numeric($harga) || $harga < 0) $errors[] = 'Price must be a non-negative number.';
    if (!in_array($status, ['tersedia', 'habis'], true)) $errors[] = 'Invalid status.';

    if ($catid === null) {
        $errors[] = 'Please choose a category.';
    } else {
        $chk = $pdo->prepare('SELECT 1 FROM categories WHERE id = ?');
        $chk->execute([$catid]);
        if (!$chk->fetchColumn()) $errors[] = 'Selected category does not exist.';
    }

    if (!empty($_FILES['gambar']['name'])) {
        $f    = $_FILES['gambar'];
        $ext  = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if ($f['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Upload failed (code ' . $f['error'] . ').';
        } elseif (!in_array($ext, $allowed, true)) {
            $errors[] = 'Image must be JPG, PNG, or WEBP.';
        } elseif ($f['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Image must be under 2 MB.';
        } else {
            $newName = 'menu_' . uniqid() . '.' . $ext;
            $dest = __DIR__ . '/uploads/' . $newName;
            if (move_uploaded_file($f['tmp_name'], $dest)) {
                if ($gambar && file_exists(__DIR__ . '/uploads/' . $gambar)) {
                    unlink(__DIR__ . '/uploads/' . $gambar);
                }
                $gambar = $newName;
            } else {
                $errors[] = 'Could not move uploaded file.';
            }
        }
    }

    if (!$errors) {
        if ($id) {
            $stmt = $pdo->prepare(
                'UPDATE items SET category_id=?, nama_menu=?, deskripsi=?, harga=?, gambar=?, status=? WHERE id=?'
            );
            $stmt->execute([$catid, $nama, $desk, $harga, $gambar, $status, $id]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO items (category_id, nama_menu, deskripsi, harga, gambar, status) VALUES (?,?,?,?,?,?)'
            );
            $stmt->execute([$catid, $nama, $desk, $harga, $gambar, $status]);
        }
        header('Location: menu.php?saved=1');
        exit;
    }

    $item = compact('nama', 'desk', 'harga', 'status', 'gambar') + ['category_id' => $catid];
    $item['nama_menu'] = $nama; $item['deskripsi'] = $desk;
}

$page_title = $id ? 'Edit Item' : 'Add Item';
require __DIR__ . '/header.php';
?>
<div class="row justify-content-center"><div class="col-md-7">
  <div class="card shadow-sm"><div class="card-body">
    <h4 class="mb-3"><?= $id ? 'Edit' : 'Add' ?> Menu Item</h4>
    <?php foreach ($errors as $err): ?>
      <div class="alert alert-danger py-2"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data">
      <div class="mb-3">
        <label class="form-label">Menu Name</label>
        <input type="text" name="nama_menu" class="form-control" value="<?= e($item['nama_menu']) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Category</label>
        <?php if (!$categories): ?>
          <div class="alert alert-warning py-2 mb-0">
            No categories yet. <a href="categories.php">Create a category first</a>, then come back.
          </div>
        <?php else: ?>
          <select name="category_id" class="form-select" required>
            <option value="" disabled <?= $item['category_id']==='' ? 'selected' : '' ?>>— choose a category —</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= ($item['category_id']==$c['id'])?'selected':'' ?>>
                <?= e($c['nama_category']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
      </div>
      <div class="mb-3">
        <label class="form-label">Description</label>
        <textarea name="deskripsi" class="form-control" rows="2"><?= e($item['deskripsi']) ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label">Price (Rp)</label>
        <input type="number" step="0.01" name="harga" class="form-control" value="<?= e((string)$item['harga']) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="tersedia" <?= $item['status']==='tersedia'?'selected':'' ?>>tersedia</option>
          <option value="habis"    <?= $item['status']==='habis'?'selected':'' ?>>habis</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Photo</label>
        <?php if (!empty($item['gambar'])): ?>
          <div class="mb-2">
            <img src="uploads/<?= e($item['gambar']) ?>" width="80" class="rounded border">
            <small class="text-muted d-block">Current image — upload a new one to replace it.</small>
          </div>
        <?php endif; ?>
        <input type="file" name="gambar" class="form-control" accept="image/*">
      </div>
      <button class="btn btn-primary" <?= !$categories ? 'disabled' : '' ?>>Save</button>
      <a href="menu.php" class="btn btn-link">Cancel</a>
    </form>
  </div></div>
</div></div>
<?php require __DIR__ . '/footer.php'; ?>
