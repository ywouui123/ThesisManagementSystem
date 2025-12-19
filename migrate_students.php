<?php
require 'config.php';
$pdo = pdo();
$changes = [];
// Create students table if missing
$res = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students'")->fetchColumn();
if (!$res) {
    $pdo->exec("CREATE TABLE students (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        student_id VARCHAR(64) NOT NULL UNIQUE,
        name VARCHAR(255) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    $changes[] = 'Created students table';
}
// Optionally add a sample student if none exist
$count = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
if ($count == 0) {
    $pw = password_hash('s12345', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO students (student_id, name, password_hash) VALUES (?, ?, ?)');
    $stmt->execute(['s12345', 'Sample Student', $pw]);
    $changes[] = 'Inserted sample student (student_id=s12345, password=s12345)';
}
if ($changes) {
    echo "Student migration applied:\n- " . implode("\n- ", $changes);
} else {
    echo "No changes required. Students table ready.";
}