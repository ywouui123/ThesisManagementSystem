<?php
require 'config.php';
// allow admin or department users
if (empty($_SESSION['is_admin']) && empty($_SESSION['department_user'])) {
    flash('error', 'Admin or Department user required');
    header('Location: login.php'); exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method not allowed'); }
if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    flash('error', 'Invalid CSRF token.'); header('Location: list.php'); exit;
}
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$action = $_POST['action'] ?? '';
$note = trim($_POST['note'] ?? '');
if (!$id || !in_array($action, ['approve','reject'], true)) {
    flash('error', 'Bad request'); header('Location: list.php'); exit;
}
$pdo = pdo();
// fetch upload
$stmt = $pdo->prepare('SELECT u.* FROM uploads u WHERE u.id = ?');
$stmt->execute([$id]);
$r = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$r) { flash('error','Record not found'); header('Location: list.php'); exit; }
// if department user, ensure the upload was uploaded by them
if (!empty($_SESSION['department_user'])) {
    if (($r['user_name'] ?? '') !== ($_SESSION['department_user'] ?? '')) {
        flash('error','You are not authorized to manage this upload'); header('Location: list.php'); exit;
    }
} 
if ($action === 'approve') {
    $upd = $pdo->prepare('UPDATE uploads SET status = ?, admin_note = ?, approved_at = NOW() WHERE id = ?');
    $upd->execute(['approved', $note ?: null, $id]);
    flash('success', 'Upload approved.');
} else {
    $upd = $pdo->prepare('UPDATE uploads SET status = ?, admin_note = ?, approved_at = NULL WHERE id = ?');
    $upd->execute(['rejected', $note ?: null, $id]);
    flash('success', 'Upload rejected.');
}
header('Location: list.php'); exit;