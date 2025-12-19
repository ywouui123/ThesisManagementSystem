<?php
// Expect `config.php` to be required before this file so session, flash() are available.
// Redirect unauthenticated users to the login page so the login is the first page seen.
$cur = basename($_SERVER['PHP_SELF']);
$publicPages = ['login.php','admin.php','index.php'];
if (!in_array($cur, $publicPages, true) && empty($_SESSION['is_admin']) && empty($_SESSION['department_user'])) {
    // Avoid sending HTML before redirect
    header('Location: login.php'); exit;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Thesis Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <link href="assets/css/custom.css" rel="stylesheet">
  <link href="assets/css/design.css" rel="stylesheet">
</head>
<?php $cur = basename($_SERVER['PHP_SELF']); ?>
<body<?= in_array($cur, ['login.php']) ? ' class="no-sidebar"' : '' ?>>
<div class="container-fluid">
  <div class="row">
    <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
      <div class="position-sticky pt-3">
        <div class="px-3 mb-3 d-flex align-items-center justify-content-between">
          <div class="d-flex align-items-center gap-2">
            <!-- Sample logos: department and school -->
            <div class="logo-samples d-flex gap-2 align-items-center">
              <svg width="36" height="36" viewBox="0 0 36 36" xmlns="http://www.w3.org/2000/svg" class="rounded bg-white p-1" aria-hidden="true"><rect width="36" height="36" fill="#ffffff"/><text x="18" y="22" font-size="10" fill="#0d6efd" text-anchor="middle" font-family="Arial">DEPT</text></svg>
              <svg width="36" height="36" viewBox="0 0 36 36" xmlns="http://www.w3.org/2000/svg" class="rounded bg-white p-1" aria-hidden="true"><rect width="36" height="36" fill="#ffffff"/><text x="18" y="22" font-size="9" fill="#198754" text-anchor="middle" font-family="Arial">SCHOOL</text></svg>
            </div>
            <a class="navbar-brand ms-2" href="list.php">ThesisMgr</a>
          </div>
          <button id="collapseToggle" class="btn btn-sm btn-outline-secondary d-none d-md-inline" title="Toggle sidebar"><i class="bi bi-chevron-left"></i></button>
        </div>

        <ul class="nav flex-column">
          <li class="nav-item"><a class="nav-link<?= $cur === 'upload.php' ? ' active' : '' ?>" href="upload.php"><i class="bi bi-upload"></i><span class="nav-text">Upload</span></a></li>
          <li class="nav-item"><a class="nav-link<?= $cur === 'list.php' ? ' active' : '' ?>" href="list.php"><i class="bi bi-folder2-open"></i><span class="nav-text">Uploads</span></a></li>
          <?php if (!empty($_SESSION['department_user'])): ?>
            <li class="nav-item"><a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-left"></i><span class="nav-text">Logout (<?=htmlspecialchars($_SESSION['department_user'])?>)</span></a></li>
          <?php elseif (!empty($_SESSION['is_admin'])): ?>
            <li class="nav-item"><a class="nav-link" href="admin.php?logout=1"><i class="bi bi-box-arrow-left"></i><span class="nav-text">Logout admin</span></a></li>
          <?php else: ?>
            <li class="nav-item"><a class="nav-link<?= $cur === 'login.php' ? ' active' : '' ?>" href="login.php"><i class="bi bi-box-arrow-in-right"></i><span class="nav-text">Login</span></a></li>
          <?php endif; ?>
          <?php if (!empty($_SESSION['is_admin'])): ?>
            <li class="nav-item"><a class="nav-link<?= $cur === 'admin_departments.php' ? ' active' : '' ?>" href="admin_departments.php"><i class="bi bi-building"></i><span class="nav-text">Departments</span></a></li>
            <li class="nav-item"><a class="nav-link<?= $cur === 'admin_users.php' ? ' active' : '' ?>" href="admin_users.php"><i class="bi bi-people"></i><span class="nav-text">Users</span></a></li>
          <?php elseif (empty($_SESSION['department_user'])): ?>
            <li class="nav-item"><a class="nav-link<?= $cur === 'login.php' ? ' active' : '' ?>" href="login.php"><i class="bi bi-shield-lock"></i><span class="nav-text">Admin</span></a></li>
          <?php endif; ?>
        </ul>
      </div>
    </nav>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
      <div class="d-md-none d-flex align-items-center justify-content-between px-2 py-2">
        <button id="sidebarToggle" class="btn btn-outline-secondary btn-sm"><i class="bi bi-list"></i></button>
        <div><strong>ThesisMgr</strong></div>
      </div>

      <?php 
        $flashSuccess = flash('success');
        $flashError = flash('error');
      ?>

      <!-- Flash modal (replaces inline alerts) -->
      <?php if ($flashSuccess || $flashError): ?>
        <div class="modal fade" id="flashModal" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
              <div class="modal-header <?php echo $flashError ? 'bg-danger text-white' : 'bg-success text-white'; ?>">
                <h5 class="modal-title"><?= $flashError ? 'Error' : 'Success' ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                <p class="mb-0"><?=htmlspecialchars($flashError ?? $flashSuccess)?></p>
              </div>
            </div>
          </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function(){
          var m = document.getElementById('flashModal');
          if (m) {
            var modal = new bootstrap.Modal(m);
            modal.show();
            // Auto-hide after 6 seconds for convenience
            setTimeout(function(){ try { modal.hide(); } catch(e){} }, 6000);
          }
        });
        </script>
      <?php endif; ?>

      <?php if (!empty($_SESSION['department_user'])): ?>
        <div class="mb-3 text-end"><small class="text-muted">Logged in as <?=htmlspecialchars($_SESSION['department_user'])?></small></div>
      <?php endif; ?>