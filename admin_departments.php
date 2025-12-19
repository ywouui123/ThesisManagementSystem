<?php
require 'config.php';
if (empty($_SESSION['is_admin'])) { flash('error','Admin required'); header('Location: login.php'); exit; }
$pdo = pdo();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) { flash('error','Invalid CSRF token'); header('Location: admin_departments.php'); exit; }
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $code = trim($_POST['code'] ?? '');
        $name = trim($_POST['name'] ?? '');
        if ($code === '' || $name === '') { flash('error','Code and name are required'); header('Location: admin_departments.php'); exit; }
        $stmt = $pdo->prepare('INSERT INTO departments (code, name) VALUES (?, ?)');
        try {
            $stmt->execute([$code, $name]);
            flash('success','Department added');
        } catch (Exception $e) {
            flash('error','Could not add department: ' . $e->getMessage());
        }
        header('Location: admin_departments.php'); exit;
    }
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { flash('error','Bad request'); header('Location: admin_departments.php'); exit; }
        $stmt = $pdo->prepare('DELETE FROM departments WHERE id = ?');
        $stmt->execute([$id]);
        flash('success','Department deleted'); header('Location: admin_departments.php'); exit;
    }
}
// fetch departments
$deps = $pdo->query('SELECT * FROM departments ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
?>
<?php require 'templates/header.php'; ?>
<div class="row">
  <div class="col-md-8">
    <div class="card">
      <div class="card-body">
        <h3>Departments</h3>
        <table class="table table-sm">
          <thead><tr><th>ID</th><th>Code</th><th>Name</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($deps as $d): ?>
              <tr>
                <td><?=htmlspecialchars($d['id'])?></td>
                <td><?=htmlspecialchars($d['code'])?></td>
                <td><?=htmlspecialchars($d['name'])?></td>
                <td>
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete department? This will remove department users and unset students department.');">
                    <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?=htmlspecialchars($d['id'])?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card">
      <div class="card-body">
        <h4>Add Department</h4>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>">
          <input type="hidden" name="action" value="add">
          <div class="mb-3">
            <label class="form-label">Code</label>
            <input class="form-control" name="code" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input class="form-control" name="name" required>
          </div>
          <button class="btn btn-primary" type="submit">Add</button>
        </form>
      </div>
    </div>
    <div class="mt-3">
      <a class="btn btn-link" href="list.php">Back to list</a>
    </div>
  </div>
</div>
<?php require 'templates/footer.php'; ?>