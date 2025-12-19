<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    flash('error', 'Invalid CSRF token.');
    header('Location: upload.php'); exit;
}

// Require department user login to upload
if (empty($_SESSION['department_user'])) {
    flash('error', 'You must be logged in as a department user to upload.');
    header('Location: login.php'); exit;
}

$doc_type = ($_POST['doc_type'] ?? 'capstone') === 'system' ? 'system' : 'capstone';
$user_name = $_SESSION['department_user'];
$department_id = $_SESSION['department_id'] ?? 0;

if (!isset($_FILES['file'])) {
    flash('error', 'No file uploaded.');
    header('Location: upload.php'); exit;
}

$file = $_FILES['file'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    flash('error', 'Upload error code: ' . $file['error']);
    header('Location: upload.php'); exit;
}

// Enforce per-type size limits
// Capstone PDF: 25 MB; System ZIP: 200 MB; global MAX_FILE_SIZE is a hard cap
$capstone_max = 25 * 1024 * 1024;
$system_max = 200 * 1024 * 1024;
$limit = $file['size'];
if ($doc_type === 'capstone') $limit = min($capstone_max, MAX_FILE_SIZE);
else $limit = min($system_max, MAX_FILE_SIZE);
if ($file['size'] > $limit) {
    flash('error', 'File too large. Max for this document type is ' . ($limit/(1024*1024)) . 'MB');
    header('Location: upload.php'); exit;
}

// Detect MIME type safely
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

$allowed_ext = ALLOWED_EXT;
if (!in_array($ext, $allowed_ext, true)) {
    flash('error', 'File extension not allowed. Only PDF and ZIP are permitted.');
    header('Location: upload.php'); exit;
}

// Additional MIME checks
$ok = false;
if ($ext === 'pdf' && ($mime === 'application/pdf' || $mime === 'application/octet-stream')) $ok = true;
if ($ext === 'zip' && (strpos($mime, 'zip') !== false || $mime === 'application/octet-stream')) $ok = true;
if (!$ok) {
    flash('error', 'Unexpected file type: ' . htmlspecialchars($mime));
    header('Location: upload.php'); exit;
}

// Additional "magic bytes" checks to guard against spoofed MIME types
$head = '';
$fh = fopen($file['tmp_name'], 'rb');
if ($fh) {
    $head = fread($fh, 4);
    fclose($fh);
}
if ($ext === 'pdf') {
    if (substr($head, 0, 4) !== '%PDF') {
        flash('error', 'File does not appear to be a valid PDF.');
        header('Location: upload.php'); exit;
    }
}
if ($ext === 'zip') {
    if (substr($head, 0, 2) !== 'PK') {
        flash('error', 'File does not appear to be a valid ZIP.');
        header('Location: upload.php'); exit;
    }
}
// Safe unique name
$stored_name = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
$dst = UPLOAD_DIR . $stored_name;

if (!move_uploaded_file($file['tmp_name'], $dst)) {
    flash('error', 'Unable to move uploaded file.');
    header('Location: upload.php'); exit;
}

// Insert metadata to DB (status defaults to 'pending')
$pdo = pdo();
$stmt = $pdo->prepare('INSERT INTO uploads (user_name, original_name, stored_name, file_type, size, doc_type, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([$user_name, $file['name'], $stored_name, $mime, $file['size'], $doc_type, 'pending']);

flash('success', 'File uploaded successfully and is pending admin approval.');
header('Location: list.php'); exit;
