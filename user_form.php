<?php
require_once __DIR__ . '/auth.php';
require_role('admin');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$errors = [];
$user = ['nama' => '', 'email' => '', 'role' => 'customer'];

if ($id) {
    $stmt = $pdo->prepare('SELECT id, nama, email, role FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) die('User not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role  = $_POST['role'] ?? 'customer';
    $pass  = $_POST['password'] ?? '';

    if ($nama === '')                               $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (!in_array($role, ['admin', 'kasir', 'customer'], true)) $errors[] = 'Invalid role.';
    if (!$id && strlen($pass) < 6)                  $errors[] = 'Password (min 6 chars) is required for new users.';

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $id]);
        if ($stmt->fetch()) $errors[] = 'Email already in use.';
    }

    if (!$errors) {
        if ($id) {
            if ($pass !== '') {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET nama=?, email=?, role=?, password=? WHERE id=?');
                $stmt->execute([$nama, $email, $role, $hash, $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET nama=?, email=?, role=? WHERE id=?');
                $stmt->execute([$nama, $email, $role, $id]);
            }
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (nama, email, password, role) VALUES (?,?,?,?)');
            $stmt->execute([$nama, $email, $hash, $role]);
        }
        header('Location: users.php?saved=1');
        exit;
    }
    $user = ['nama' => $nama, 'email' => $email, 'role' => $role];
}

$page_title = $id ? 'Edit User' : 'Add User';
require __DIR__ . '/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6">
  <div class="card shadow-sm"><div class="card-body">
    <h4 class="mb-3"><?= $id ? 'Edit' : 'Add' ?> User</h4>
    <?php foreach ($errors as $err): ?>
      <div class="alert alert-danger py-2"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post">
      <div class="mb-3">
        <label class="form-label">Name</label>
        <input type="text" name="nama" class="form-control" value="<?= e($user['nama']) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= e($user['email']) ?>" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Role</label>
        <select name="role" class="form-select">
          <?php foreach (['admin','kasir','customer'] as $r): ?>
            <option value="<?= $r ?>" <?= $user['role']===$r?'selected':'' ?>><?= $r ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Password <?= $id ? '<small class="text-muted">(leave blank to keep)</small>' : '' ?></label>
        <input type="password" name="password" class="form-control" <?= $id ? '' : 'required' ?>>
      </div>
      <button class="btn btn-primary">Save</button>
      <a href="users.php" class="btn btn-link">Cancel</a>
    </form>
  </div></div>
</div></div>
<?php require __DIR__ . '/footer.php'; ?>
