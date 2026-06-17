<?php
require_once __DIR__ . '/auth.php';
require_role('admin');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$me = current_user();

if ($id && $id != $me['id']) {
    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
}
header('Location: users.php?deleted=1');
exit;
