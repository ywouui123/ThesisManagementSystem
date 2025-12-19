<?php
require_once 'config.php';
$pdo = pdo();
$users = [
    ['username' => 'ite_admin', 'dept_code' => 'ITE', 'password' => 'dept12345'],
    ['username' => 'cte_admin', 'dept_code' => 'CTE', 'password' => 'dept12345'],
];

echo "Fixing department credentials...\n";
foreach ($users as $u) {
    // ensure department exists
    $did = $pdo->prepare('SELECT id FROM departments WHERE code = ? LIMIT 1');
    $did->execute([$u['dept_code']]);
    $did = $did->fetchColumn();
    if (!$did) {
        echo "Department {$u['dept_code']} not found, creating...\n";
        $pdo->prepare('INSERT INTO departments (code, name) VALUES (?, ?)')->execute([$u['dept_code'], $u['dept_code']]);
        $did = $pdo->lastInsertId();
    }

    // check if user exists
    $stmt = $pdo->prepare('SELECT id FROM department_users WHERE username = ? LIMIT 1');
    $stmt->execute([$u['username']]);
    $row = $stmt->fetchColumn();
    $hash = password_hash($u['password'], PASSWORD_DEFAULT);
    if ($row) {
        $pdo->prepare('UPDATE department_users SET password_hash = ?, department_id = ? WHERE id = ?')->execute([$hash, $did, $row]);
        echo "Updated password for {$u['username']}.\n";
    } else {
        $stmt = $pdo->prepare('INSERT INTO department_users (username, password_hash, department_id) VALUES (?, ?, ?)');
        $stmt->execute([$u['username'], $hash, $did]);
        echo "Created user {$u['username']} with password {$u['password']}.\n";
    }
}

echo "Done. You can now log in with the sample department accounts (password 'dept12345').\n";
