<?php
require 'config.php';
// Allow forcing the login page even for active sessions (via ?force=1)
$force = (isset($_GET['force']) && $_GET['force'] === '1');
$showLoggedInNote = false;
if (!$force) {
    if (!empty($_SESSION['is_admin'])) { flash('success','Already logged in as admin.'); header('Location: list.php'); exit; }
    if (!empty($_SESSION['department_user'])) { flash('success','Already logged in as department user.'); header('Location: list.php'); exit; }
} else {
    // if force is set and user already has a session, show a small note in the page
    if (!empty($_SESSION['is_admin']) || !empty($_SESSION['department_user'])) {
        $showLoggedInNote = true;
    }
} 
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        flash('error', 'Invalid CSRF token.');
        header('Location: login.php'); exit;
    }
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($identifier === '' || $password === '') { flash('error','Username and password are required.'); header('Location: login.php'); exit; }

    $pdo = pdo();

    // Try department user
    $stmt = $pdo->prepare('SELECT du.*, d.code AS dept_code, d.name AS dept_name FROM department_users du JOIN departments d ON du.department_id = d.id WHERE du.username = ?');
    $stmt->execute([$identifier]);
    $du = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($du && password_verify($password, $du['password_hash'])) {
        $_SESSION['department_user'] = $du['username'];
        $_SESSION['department_id'] = $du['department_id'];
        $_SESSION['department_code'] = $du['dept_code'];
        $_SESSION['department_name'] = $du['dept_name'];
        flash('success', 'Department login successful.');
        header('Location: list.php'); exit;
    }

    // Try admin (identifier 'admin' is used for admin login)
    if (strtolower($identifier) === 'admin' && $password === ADMIN_PASSWORD) {
        $_SESSION['is_admin'] = true;
        flash('success', 'Admin login successful.');
        header('Location: list.php'); exit;
    }

    flash('error','Invalid credentials'); header('Location: login.php'); exit;
}
?>
<?php require 'templates/header.php'; ?>
<?php if (!empty($showLoggedInNote)): ?>
  <div class="alert alert-info">You're currently logged in as
    <?php if (!empty($_SESSION['department_user'])): ?>
      <strong><?=htmlspecialchars($_SESSION['department_name'] ?? $_SESSION['department_user'])?></strong> (department)
    <?php else: ?>
      <strong>admin</strong>
    <?php endif; ?>
    . <a href="list.php">Continue</a>
    or <a href="logout.php">Logout</a>.
  </div>
<?php endif; ?>
<div class="auth-layout row gx-0">
  <div class="auth-left col-12 col-md-6 d-flex align-items-center">
    <div class="w-100 px-4 py-5">
      <div class="brand mb-4 d-flex align-items-center gap-3">
        <svg width="36" height="36" viewBox="0 0 36 36" xmlns="http://www.w3.org/2000/svg" class="rounded bg-white p-1" aria-hidden="true"><rect width="36" height="36" fill="#ffffff"/><text x="18" y="22" font-size="10" fill="#0d6efd" text-anchor="middle" font-family="Arial">DEPT</text></svg>
        <h3 class="mb-0">Thesis Management</h3>
      </div>

      <div class="card auth-card shadow-sm">
        <div class="card-body p-4">
          <h2 class="card-title">Welcome back</h2>
          <p class="text-muted">Please enter your details</p>

          <form method="post">
            <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>">

            <div class="mb-3">
              <label class="form-label">Username / Admin / Department</label>
              <input class="form-control form-control-lg" type="text" name="identifier" placeholder="e.g. ite_admin or admin" required>
            </div>

            <div class="mb-3">
              <label class="form-label">Password</label>
              <input class="form-control form-control-lg" type="password" name="password" required>
            </div>

            <div class="mb-3 form-check">
              <input class="form-check-input" type="checkbox" name="remember" id="remember">
              <label class="form-check-label" for="remember">Remember for 30 days</label>
            </div>

            <div class="d-grid gap-2 d-md-flex align-items-center justify-content-between">
              <div>
                <button class="btn btn-primary btn-lg w-100 w-md-auto" type="submit">Sign in</button>
              </div>
            </div>
          </form>
          </div>

        </div>
      </div>

    </div>
  </div>

  <div class="auth-right col-12 col-md-6 d-none d-md-block">
    <div class="auth-illustration h-100 d-flex align-items-center justify-content-center text-center text-white p-5">
      <div class="illustration-content">
        <!-- Placeholder illustration -->
        <svg width="320" height="320" viewBox="0 0 320 320" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
          <rect width="320" height="320" fill="#8b5cf6" rx="8"/>
          <g fill="#fff" opacity="0.95">
            <circle cx="80" cy="80" r="8"/>
            <circle cx="120" cy="70" r="6"/>
            <path d="M40 220c30-40 80-50 120-40l20 10 40-40 60 30" stroke="#fff" stroke-width="3" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
          </g>
        </svg>
        <h3 class="mt-3">Secure, simple submissions</h3>
        <p class="small">Upload your capstone documents and track approval status.</p>
      </div>
    </div>
  </div>
</div>
<?php require 'templates/footer.php'; ?>