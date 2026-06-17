<?php
require_once __DIR__ . '/auth.php';
require_role(['admin', 'kasir']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id) {
    $stmt = $pdo->prepare('SELECT gambar FROM items WHERE id = ?');
    $stmt->execute([$id]);
    $gambar = $stmt->fetchColumn();

    $pdo->prepare('DELETE FROM items WHERE id = ?')->execute([$id]);

    if ($gambar && file_exists(__DIR__ . '/uploads/' . $gambar)) {
        @unlink(__DIR__ . '/uploads/' . $gambar);
    }
}
header('Location: menu.php?deleted=1');
exit;
