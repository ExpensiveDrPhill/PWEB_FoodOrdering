<?php
require_once __DIR__ . '/auth.php';
require_role('admin');

$me = current_user();
$users = $pdo->query('SELECT id, nama, email, role FROM users ORDER BY id DESC')->fetchAll();

$page_title = 'Users';
require __DIR__ . '/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="mb-0">User Management</h3>
  <a href="user_form.php" class="btn btn-primary">+ Add User</a>
</div>

<?php if (isset($_GET['saved'])): ?>
  <div class="alert alert-success py-2">User saved.</div>
<?php elseif (isset($_GET['deleted'])): ?>
  <div class="alert alert-warning py-2">User deleted.</div>
<?php endif; ?>

<div class="card shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
  <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Role</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($users as $row): ?>
    <tr>
      <td><?= e($row['nama']) ?></td>
      <td><?= e($row['email']) ?></td>
      <td><span class="badge text-bg-info"><?= e($row['role']) ?></span></td>
      <td class="text-end">
        <a href="user_form.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
        <?php if ($row['id'] != $me['id']): ?>
          <a href="user_delete.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-outline-danger"
             onclick="return confirm('Delete this user?')">Delete</a>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div></div>
<?php require __DIR__ . '/footer.php'; ?>
