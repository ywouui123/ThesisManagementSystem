<?php
require_once 'config.php';

$pdo = pdo();
try {
    // Create departments table
    $pdo->exec("CREATE TABLE IF NOT EXISTS departments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(10) NOT NULL UNIQUE,
        name VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Create department_users table
    $pdo->exec("CREATE TABLE IF NOT EXISTS department_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        department_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Add department_id to students table if missing
    $res = $pdo->query("SHOW COLUMNS FROM students LIKE 'department_id'")->fetch();
    if (!$res) {
        $pdo->exec("ALTER TABLE students ADD COLUMN department_id INT NULL AFTER student_id");
        // Note: we don't add a foreign key immediately in case existing data exists; add if desired
        // Add a simple FK if possible
        try {
            $pdo->exec("ALTER TABLE students ADD CONSTRAINT fk_students_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL");
        } catch (Exception $e) {
            // ignore if FK cannot be added
        }
    }

    // Seed two departments if not present
    $stmt = $pdo->prepare('SELECT id FROM departments WHERE code = ?');
    $departments = [
        ['ITE', 'Information Technology and Engineering'],
        ['CTE', 'Computer Technology Education']
    ];
    foreach ($departments as $d) {
        $stmt->execute([$d[0]]);
        if (!$stmt->fetch()) {
            $ins = $pdo->prepare('INSERT INTO departments (code, name) VALUES (?, ?)');
            $ins->execute([$d[0], $d[1]]);
        }
    }

    // Seed sample department users (only if missing)
    $stmt2 = $pdo->prepare('SELECT id FROM department_users WHERE username = ?');
    $sampleUsers = [
        ['ite_admin', 'dept12345', 'ITE'],
        ['cte_admin', 'dept12345', 'CTE']
    ];
    foreach ($sampleUsers as $su) {
        $stmt2->execute([$su[0]]);
        if (!$stmt2->fetch()) {
            // find department id
            $dstmt = $pdo->prepare('SELECT id FROM departments WHERE code = ? LIMIT 1');
            $dstmt->execute([$su[2]]);
            $did = $dstmt->fetchColumn();
            if ($did) {
                $hash = password_hash($su[1], PASSWORD_DEFAULT);
                $ins = $pdo->prepare('INSERT INTO department_users (username, password_hash, department_id) VALUES (?, ?, ?)');
                $ins->execute([$su[0], $hash, $did]);
            }
        }
    }

    echo "Migrations for departments completed successfully.\n";
} catch (Exception $e) {
    echo "Error running migration: " . $e->getMessage() . "\n";
}
