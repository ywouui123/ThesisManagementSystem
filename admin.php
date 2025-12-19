<?php
require 'config.php';

// Logout
if (isset($_GET['logout'])) {
    unset($_SESSION['is_admin']);
    flash('success', 'Logged out.');
    header('Location: list.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = $_POST['password'] ?? '';
    if ($pw === ADMIN_PASSWORD) {
        $_SESSION['is_admin'] = true;
        flash('success', 'Admin login successful.');
        header('Location: list.php'); exit;
    } else {
        flash('error', 'Invalid password.');
        header('Location: admin.php'); exit;
    }
}

?>
<?php require 'templates/header.php'; ?>

<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card">
      <div class="card-body">
        <h2 class="card-title">Admin Login</h2>
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input class="form-control" type="password" name="password" required>
          </div>
          <div>
            <button class="btn btn-primary" type="submit">Login</button>
            <a class="btn btn-link" href="list.php">Back to list</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require 'templates/footer.php'; ?>