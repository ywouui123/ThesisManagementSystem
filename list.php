<?php
require 'config.php';
// Require authenticated user (department user or admin) to view uploads
if (empty($_SESSION['is_admin']) && empty($_SESSION['department_user'])) {
    flash('error','Please log in to view uploads.'); header('Location: login.php'); exit;
}
$pdo = pdo();
// Pagination params
$is_admin = !empty($_SESSION['is_admin']);
$is_department = !empty($_SESSION['department_user']);
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

// Count and fetch based on role
if ($is_department) {
    // Show uploads uploaded by this department user
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM uploads WHERE user_name = ?');
    $countStmt->execute([$_SESSION['department_user']]);
    $total = (int)$countStmt->fetchColumn();
} else {
    $total = (int)$pdo->query('SELECT COUNT(*) FROM uploads')->fetchColumn();
}
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

if ($is_department) {
    $stmt = $pdo->prepare('SELECT u.* FROM uploads u WHERE u.user_name = ? ORDER BY u.uploaded_at DESC LIMIT ? OFFSET ?');
    $stmt->bindValue(1, $_SESSION['department_user']);
    $stmt->bindValue(2, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(3, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $pdo->prepare('SELECT u.* FROM uploads u ORDER BY u.uploaded_at DESC LIMIT ? OFFSET ?');
    $stmt->bindValue(1, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<?php require 'templates/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="mb-0">Uploads</h1>
  <div>
    <a class="btn btn-success me-2" href="upload.php">Upload new file</a>
    <?php if ($is_admin): ?><a class="btn btn-outline-light" href="admin.php?logout=1">Logout</a><?php else: ?><a class="btn btn-outline-primary" href="login.php">Login</a><?php endif; ?>
  </div>
</div>

<div class="table-container">
  <div class="table-scroll">
    <table class="table table-hover table-striped mb-0">
      <thead class="table-light"><tr><th>ID</th><th>Uploaded At</th><th>Student</th><th>Department</th><th>Original Name</th><th>Type</th><th>Size</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <?php $status = $r['status'] ?? 'pending';
              $badge = 'secondary';
              if ($status === 'pending') $badge = 'warning';
              if ($status === 'approved') $badge = 'success';
              if ($status === 'rejected') $badge = 'danger';
              $rowDeptOk = ($is_admin || ($is_department && ($r['user_name'] ?? '') === ($_SESSION['department_user'] ?? '')));
        ?>
        <tr>
          <td><?=htmlspecialchars($r['id'])?></td>
          <td><?=htmlspecialchars($r['uploaded_at'])?></td>
          <td><?=htmlspecialchars($r['user_name'] ?? '')?></td>
          <td><?=htmlspecialchars($r['department'] ?? '')?></td>
          <td><?=htmlspecialchars($r['original_name'])?><?php if (!empty($r['admin_note'])): ?> <small class="d-block text-muted">Note: <?=htmlspecialchars($r['admin_note'])?></small><?php endif; ?></td>
          <td><?=htmlspecialchars($r['doc_type'])?></td>
          <td><?=number_format($r['size']/1024,2)?> KB</td>
          <td>
            <span class="badge bg-<?=$badge?>"><?=htmlspecialchars(ucfirst($status))?></span>
            <?php if (!empty($r['approved_at'])): ?> <small class="d-block text-muted"><?=htmlspecialchars($r['approved_at'])?></small><?php endif; ?>
          </td>
          <td>
            <?php if ($status === 'approved' || $is_admin || ($is_department && $rowDeptOk)): ?>
              <a class="btn btn-sm btn-primary" href="download.php?id=<?=$r['id']?>">Download</a>
            <?php else: ?>
              <button class="btn btn-sm btn-secondary" disabled>Download</button>
            <?php endif; ?>

            <?php if ($is_admin || ($is_department && $rowDeptOk)): ?>
              <form class="d-inline ms-1" method="post" action="approve.php">
                <input type="hidden" name="id" value="<?=htmlspecialchars($r['id'])?>">
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>">
                <button class="btn btn-sm btn-success" type="submit">Approve</button>
              </form>

              <form class="d-inline ms-1 reject-form" method="post" action="approve.php" onsubmit="return submitReject(this);">
                <input type="hidden" name="id" value="<?=htmlspecialchars($r['id'])?>">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="note" value="">
                <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>">
                <button class="btn btn-sm btn-danger" type="submit">Reject</button>
              </form>

              <?php if ($is_admin): ?>
              <form class="d-inline ms-1" method="post" action="delete.php" onsubmit="return confirm('Delete file?');">
                <input type="hidden" name="id" value="<?=htmlspecialchars($r['id'])?>">              <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($_SESSION['csrf_token'])?>">              <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
              </form>
              <?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="table-footer">
    <div>
      <?php if ($total > 0):
        $start = $offset + 1;
        $end = min($offset + count($rows), $total);
      ?>
        <div class="mt-2 text-muted">Showing <?=$start?>&ndash;<?=$end?> of <?=$total?></div>
      <?php endif; ?>
    </div>

    <div>
      <?php if (!empty($totalPages) && $totalPages > 1): ?>
        <nav aria-label="Page navigation">
          <ul class="pagination mb-0">
            <?php if ($page > 1): ?>
              <li class="page-item"><a class="page-link" href="?page=<?=$page-1?>">&laquo; Previous</a></li>
            <?php else: ?>
              <li class="page-item disabled"><span class="page-link">&laquo; Previous</span></li>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
              <li class="page-item <?=($i === $page) ? 'active' : ''?>"><a class="page-link" href="?page=<?=$i?>"><?=$i?></a></li>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
              <li class="page-item"><a class="page-link" href="?page=<?=$page+1?>">Next &raquo;</a></li>
            <?php else: ?>
              <li class="page-item disabled"><span class="page-link">Next &raquo;</span></li>
            <?php endif; ?>
          </ul>
        </nav>
      <?php endif; ?>
    </div>
  </div>

  <script>
  function submitReject(form) {
    var note = prompt('Enter rejection note (optional)');
    if (note === null) return false; // cancel
    form.querySelector('input[name="note"]').value = note;
    return true;
  }
  </script>

<?php require 'templates/footer.php'; ?>