<?php
session_start();
include "../config/db.php";

if (!isset($_SESSION['pending_lecturer_id'])) {
  header("Location: lecturer_activate.php");
  exit();
}

$lecturerId   = (int)$_SESSION['pending_lecturer_id'];
$lecturerName = $_SESSION['pending_lecturer_name'] ?? 'Lecturer';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $p1 = $_POST['new_password'] ?? '';
  $p2 = $_POST['confirm_password'] ?? '';
  if ($p1 === '' || $p2 === '') {

    $error = "All fields are required.";
  } elseif (strlen($p1) < 6) {

    $error = "Password must be at least 6 characters.";
  } elseif ($p1 !== $p2) {

    $error = "Passwords do not match.";
  } else {

    $hash = password_hash($p1, PASSWORD_DEFAULT);

    $up = mysqli_prepare(
      $conn,
      "UPDATE lecturers SET password=?, must_change_password=0 WHERE id=?"
    );
    mysqli_stmt_bind_param($up, "si", $hash, $lecturerId);
    $ok = mysqli_stmt_execute($up);
    mysqli_stmt_close($up);
    if ($ok) {
      $q = mysqli_prepare(
        $conn,
        "SELECT id, lecturer_id, full_name FROM lecturers WHERE id=? LIMIT 1"
      );
      mysqli_stmt_bind_param($q, "i", $lecturerId);
      mysqli_stmt_execute($q);
      $r = mysqli_stmt_get_result($q);
      $lect = mysqli_fetch_assoc($r);
      mysqli_stmt_close($q);
      unset(
        $_SESSION['pending_lecturer_id'],
        $_SESSION['pending_lecturer_name']
      );
      session_regenerate_id(true);
      $_SESSION['lecturer_db_id'] = (int)$lect['id'];
      $_SESSION['lecturer_code']  = $lect['lecturer_id'];
      $_SESSION['lecturer_name']  = $lect['full_name'];
      header("Location: lecturer_dashboard.php");
      exit();
    }
    $error = "Failed to set password. Try again.";
  }
}
function e($s)
{
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Set Password</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

  <!-- NAVBAR -->

  <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
      <a class="navbar-brand fw-bold" href="../index.php">
        Academic Planner
      </a>
      <button class="navbar-toggler"
        type="button"
        data-bs-toggle="collapse"
        data-bs-target="#navMenu">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navMenu">
        <div class="ms-auto d-flex gap-2 flex-wrap mt-3 mt-lg-0">
          <a class="btn btn-sm btn-outline-light"
            href="../index.php">
            Home
          </a>

          <a class="btn btn-sm btn-outline-light"
            href="lecturer_activate.php">
            Activate
          </a>
        </div>
      </div>
    </div>
  </nav>
  <div class="container ap-page">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <div class="card shadow-sm ap-fade-in">
          <div class="card-body p-4">
            <div class="text-center mb-3">
              <h4 class="ap-title mb-1">
                Set New Password
              </h4>
              <div class="ap-subtitle">
                For: <b><?php echo e($lecturerName); ?></b>
              </div>
            </div>
            <?php if ($error): ?>
              <div class="alert alert-danger ap-fade-in">
                <?php echo e($error); ?>
              </div>
            <?php endif; ?>
            <form method="post" autocomplete="off">
              <div class="mb-3">
                <label class="form-label">
                  New Password
                </label>
                <div class="input-group">
                  <input
                    type="password"
                    name="new_password"
                    id="np"
                    class="form-control"
                    required
                    minlength="6">
                  <button
                    class="btn btn-outline-secondary"
                    type="button"
                    onclick="toggle('np')">
                    Show
                  </button>
                </div>
                <div class="form-text">
                  Minimum 6 characters
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label">
                  Confirm Password
                </label>
                <div class="input-group">
                  <input
                    type="password"
                    name="confirm_password"
                    id="cp"
                    class="form-control"
                    required
                    minlength="6">
                  <button
                    class="btn btn-outline-secondary"
                    type="button"
                    onclick="toggle('cp')">
                    Show
                  </button>
                </div>
              </div>

              <button
                class="btn btn-primary w-100 py-2"
                type="submit">
                Save Password
              </button>
            </form>
          </div>
        </div>
        <div class="text-center text-muted small mt-4">
          © <?php echo date("Y"); ?> Academic Planner — Lecturer Portal
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    function toggle(id) {
      const el = document.getElementById(id);
      el.type =
        el.type === "password" ?
        "text" :
        "password";
    }
  </script>
</body>

</html>