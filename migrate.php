<?php
require 'config.php';
$pdo = pdo();
$changes = [];
// Check for `student_id` column
$res = $pdo->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'uploads' AND COLUMN_NAME = 'student_id'")->fetchColumn();
if (!$res) {
    $pdo->exec("ALTER TABLE uploads ADD COLUMN `student_id` VARCHAR(64) NULL DEFAULT NULL");
    $changes[] = 'Added student_id column to uploads';
}
// Check for `status` column
$res = $pdo->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'uploads' AND COLUMN_NAME = 'status'")->fetchColumn();
if (!$res) {
    $pdo->exec("ALTER TABLE uploads ADD COLUMN `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending'");
    $changes[] = 'Added status column';
}
// admin_note
$res = $pdo->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'uploads' AND COLUMN_NAME = 'admin_note'")->fetchColumn();
if (!$res) {
    $pdo->exec("ALTER TABLE uploads ADD COLUMN `admin_note` TEXT NULL DEFAULT NULL");
    $changes[] = 'Added admin_note column';
}
// approved_at
$res = $pdo->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'uploads' AND COLUMN_NAME = 'approved_at'")->fetchColumn();
if (!$res) {
    $pdo->exec("ALTER TABLE uploads ADD COLUMN `approved_at` TIMESTAMP NULL DEFAULT NULL");
    $changes[] = 'Added approved_at column';
}
if ($changes) {
    echo "Migration applied:\n- " . implode("\n- ", $changes);
} else {
    echo "No changes required. DB already up-to-date.";
}