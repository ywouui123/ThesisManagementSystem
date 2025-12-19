<?php
require 'config.php';
// Require department user login before allowing access
if (empty($_SESSION['department_user'])) { flash('error','Department user login required to upload.'); header('Location: login.php'); exit; }
$csrf = $_SESSION['csrf_token'];
?>
<?php require 'templates/header.php'; ?>
  <h1 class="mb-3">Upload Capstone Document (PDF) or System ZIP</h1>

  <form action="upload_handler.php" method="post" enctype="multipart/form-data" class="row g-3">
    <input type="hidden" name="csrf_token" value="<?=$csrf?>">

    <div class="col-12">
      <label class="form-label">Department
        <input class="form-control-plaintext" readonly value="<?=htmlspecialchars($_SESSION['department_user'])?>">
      </label>
    </div>

    <div class="col-md-6">
      <label class="form-label">Document Type
        <select class="form-select" name="doc_type">
          <option value="capstone">Capstone Document (PDF)</option>
          <option value="system">System Files (ZIP)</option>
        </select>
      </label>
    </div>

    <div class="col-md-6">
      <label class="form-label">File
        <input class="form-control" type="file" name="file" accept=".pdf,.zip" required>
      </label>
    </div>

    <div class="col-12">
      <button class="btn btn-primary" type="submit">Upload</button>
      <a class="btn btn-link" href="list.php">View uploads</a>
    </div>
  </form>

  <hr>
  <p>Admin? <a href="login.php">Login here</a></p>
<?php require 'templates/footer.php'; ?>