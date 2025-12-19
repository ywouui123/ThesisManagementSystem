<?php
require 'config.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) { http_response_code(400); exit('Bad request'); }
$pdo = pdo();
// Ensure user is authenticated — only admin or department users
if (empty($_SESSION['is_admin']) && empty($_SESSION['department_user'])) {
    flash('error','Please log in to download files.'); header('Location: login.php'); exit;
}
$stmt = $pdo->prepare('SELECT u.* FROM uploads u WHERE u.id = ?');
$stmt->execute([$id]);
$r = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$r) { http_response_code(404); exit('Not found'); }
$path = UPLOAD_DIR . $r['stored_name'];
if (!is_file($path)) { http_response_code(404); exit('File missing'); }
// Only allow public downloads for approved items; allow admin; allow uploader (department user) to download their own file
$allowed = false;
if ($r['status'] === 'approved') $allowed = true;
if (!empty($_SESSION['is_admin'])) $allowed = true;
if (!empty($_SESSION['department_user']) && ($r['user_name'] ?? '') === ($_SESSION['department_user'] ?? '')) $allowed = true;
if (!$allowed) {
    flash('error', 'This file is not approved for public download.');
    header('Location: list.php'); exit;
}

// Serve the file
header('Content-Description: File Transfer');
header('Content-Type: ' . ($r['file_type'] ?: 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . basename($r['original_name']) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($path));
readfile($path);
exit;
