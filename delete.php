<?php
require 'config.php';
if (empty($_SESSION['is_admin'])) {
    flash('error', 'Admin required');
    header('Location: login.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) { flash('error','Invalid CSRF token'); header('Location: list.php'); exit; }
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if (!$id) { flash('error','Missing id'); header('Location: list.php'); exit; }
$pdo = pdo();
$stmt = $pdo->prepare('SELECT * FROM uploads WHERE id = ?');
$stmt->execute([$id]);
$r = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$r) { flash('error','Record not found'); header('Location: list.php'); exit; }
$path = UPLOAD_DIR . $r['stored_name'];
if (is_file($path)) unlink($path);
$del = $pdo->prepare('DELETE FROM uploads WHERE id = ?');
$del->execute([$id]);
flash('success','Upload deleted');
header('Location: list.php'); exit;
