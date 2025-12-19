<?php
require 'config.php';
if (empty($_SESSION['is_admin'])) { flash('error','Admin required'); header('Location: login.php'); exit; }
$pdo = pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) { flash('error','Invalid CSRF token'); header('Location: admin_users.php'); exit; }
    $action = $_POST['action'] ?? '';

    if ($action === 'add_dept_user') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $department_id = (int)($_POST['department_id'] ?? 0);
        if ($username === '' || $password === '' || $department_id <= 0) { flash('error','All fields are required'); header('Location: admin_users.php'); exit; }
        // check unique
        $chk = $pdo->prepare('SELECT id FROM department_users WHERE username = ?'); $chk->execute([$username]);
        if ($chk->fetch()) { flash('error','Username already exists'); header('Location: admin_users.php'); exit; }
        $h = password_hash($password, PASSWORD_DEFAULT);
        $ins = $pdo->prepare('INSERT INTO department_users (username, password_hash, department_id) VALUES (?, ?, ?)');
        $ins->execute([$username, $h, $department_id]);
        // Show the plaintext password to admin for record
        flash('success','Department user created. Username: ' . htmlspecialchars($username) . ' — Password: ' . htmlspecialchars($password)); header('Location: admin_users.php'); exit;
    }

    if ($action === 'delete_dept_user') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { flash('error','Bad request'); header('Location: admin_users.php'); exit; }
        $pdo->prepare('DELETE FROM department_users WHERE id = ?')->execute([$id]);
        flash('success','Department user deleted'); header('Location: admin_users.php'); exit;
    }

    if ($action === 'update_dept_pwd') {
        $id = (int)($_POST['id'] ?? 0);
        $password = $_POST['password'] ?? '';
        if ($id <= 0 || $password === '') { flash('error','Bad request'); header('Location: admin_users.php'); exit; }
        $h = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE department_users SET password_hash = ? WHERE id = ?')->execute([$h, $id]);
        // Show the new plaintext password to admin
        flash('success','Password updated. New password: ' . htmlspecialchars($password)); header('Location: admin_users.php'); exit;
    }

    if ($action === 'update_dept_user') {
        $id = (int)($_POST['id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $department_id = (int)($_POST['department_id'] ?? 0);
        $password = $_POST['password'] ?? null; // optional
        if ($id <= 0 || $username === '' || $department_id <= 0) { flash('error','All fields are required'); header('Location: admin_users.php'); exit; }
        // ensure username unique
        $chk = $pdo->prepare('SELECT id FROM department_users WHERE username = ? AND id != ?'); $chk->execute([$username, $id]);
        if ($chk->fetch()) { flash('error','Username already taken by another user'); header('Location: admin_users.php'); exit; }
        // update username and department
        $pdo->prepare('UPDATE department_users SET username = ?, department_id = ? WHERE id = ?')->execute([$username, $department_id, $id]);
        $msg = 'Department user updated. New username: ' . htmlspecialchars($username);
        if ($password !== null && $password !== '') {
            $h = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE department_users SET password_hash = ? WHERE id = ?')->execute([$h, $id]);
            $msg .= ' — New password: ' . htmlspecialchars($password);
        }
        flash('success', $msg); header('Location: admin_users.php'); exit;
    }


}

// fetch data for display
$departs = $pdo->query('SELECT id, code, name FROM departments ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$deptUsers = $pdo->query('SELECT du.id, du.username, du.department_id, d.code AS dept_code, d.name AS dept_name, du.created_at FROM department_users du LEFT JOIN departments d ON du.department_id = d.id ORDER BY du.created_at DESC')->fetchAll(PDO::FETCH_ASSOC);
?>
<?php require 'templates/header.php'; ?>
<div class="row">
  <div class="col-md-6">
    <div class="card mb-3">
      <div class="card-body">
        <h4 class="card-title">Department Users</h4>
        <form method="post" class="row g-2 mb-3">
          <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>">
          <input type="hidden" name="action" value="add_dept_user">
          <div class="col-12 col-md-5"><input class="form-control" name="username" placeholder="username" required></div>
          <div class="col-12 col-md-4"><input class="form-control" name="password" placeholder="password" required></div>
          <div class="col-12 col-md-3">
            <select class="form-select" name="department_id" required>
              <option value="">Department</option>
              <?php foreach ($departs as $d): ?>
                <option value="<?=htmlspecialchars($d['id'])?>"><?=htmlspecialchars($d['code'])?> - <?=htmlspecialchars($d['name'])?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 text-end mt-2"><button class="btn btn-primary" type="submit">Add Department User</button></div>
        </form>

        <table class="table table-sm">
          <thead><tr><th>Username</th><th>Department</th><th>Created</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($deptUsers as $du): ?>
              <tr>
                <td><?=htmlspecialchars($du['username'])?></td>
                <td><?=htmlspecialchars($du['dept_code'])?> <?=!empty($du['dept_name'])?'- '.htmlspecialchars($du['dept_name']):''?></td>
                <td><?=htmlspecialchars($du['created_at'])?></td>
                <td>
                  <form class="d-inline" method="post" onsubmit="return confirm('Delete this user?');">
                    <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>">
                    <input type="hidden" name="action" value="delete_dept_user">
                    <input type="hidden" name="id" value="<?=htmlspecialchars($du['id'])?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                  </form>
                  <button class="btn btn-sm btn-outline-secondary ms-1" data-bs-toggle="modal" data-bs-target="#changePwdModal" data-id="<?=htmlspecialchars($du['id'])?>" data-username="<?=htmlspecialchars($du['username'])?>">Change PW</button>
                  <button class="btn btn-sm btn-outline-primary ms-1" data-bs-toggle="modal" data-bs-target="#editDeptUserModal" data-id="<?=htmlspecialchars($du['id'])?>" data-username="<?=htmlspecialchars($du['username'])?>" data-deptid="<?=htmlspecialchars($du['department_id'] ?? '')?>">Edit</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div> 

<!-- Change password modal for dept users -->
<div class="modal fade" id="changePwdModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>">
        <input type="hidden" name="action" value="update_dept_pwd">
        <input type="hidden" name="id" id="pwd-user-id">
        <div class="modal-header"><h5 class="modal-title">Change Password</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
          <p>Change password for <strong id="pwd-username"></strong></p>
          <div class="mb-3"><input type="password" name="password" class="form-control" placeholder="New password" required></div>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Edit department user modal -->
<div class="modal fade" id="editDeptUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>">
        <input type="hidden" name="action" value="update_dept_user">
        <input type="hidden" name="id" id="edit-dept-id">
        <div class="modal-header"><h5 class="modal-title">Edit Department User</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Username</label><input type="text" name="username" id="edit-dept-username" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Department</label>
            <select name="department_id" id="edit-dept-select" class="form-select" required>
              <option value="">Department</option>
              <?php foreach ($departs as $d): ?>
                <option value="<?=htmlspecialchars($d['id'])?>"><?=htmlspecialchars($d['code'])?> - <?=htmlspecialchars($d['name'])?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3"><label class="form-label">New Password (leave blank to keep current)</label><input type="password" name="password" id="edit-dept-password" class="form-control" placeholder="New password"></div>
        </div>
        <div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save</button></div>
      </form>
    </div>
  </div>
</div>


<script>
var changePwdModal = document.getElementById('changePwdModal');
if (changePwdModal) {
  changePwdModal.addEventListener('show.bs.modal', function (e) {
    var button = e.relatedTarget;
    document.getElementById('pwd-user-id').value = button.getAttribute('data-id');
    document.getElementById('pwd-username').textContent = button.getAttribute('data-username');
  });
}

// Edit department user modal
var editDeptModal = document.getElementById('editDeptUserModal');
if (editDeptModal) {
  editDeptModal.addEventListener('show.bs.modal', function (e) {
    var button = e.relatedTarget;
    document.getElementById('edit-dept-id').value = button.getAttribute('data-id');
    document.getElementById('edit-dept-username').value = button.getAttribute('data-username');
    var deptId = button.getAttribute('data-deptid');
    if (deptId) {
      document.getElementById('edit-dept-select').value = deptId;
    } else {
      document.getElementById('edit-dept-select').value = '';
    }
    document.getElementById('edit-dept-password').value = '';
  });
}
</script>

<?php require 'templates/footer.php'; ?>