<?php
session_start();


/* Optional: if already logged in, redirect to dashboard */
if (isset($_SESSION['student_id'])) {
  header("Location: ../student/homepage.php");
  exit();
}


function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }


$error   = trim($_GET['error'] ?? '');
$success = trim($_GET['success'] ?? '');


/* ✅ keep old email so input doesn't wipe after error */
$old_email = trim($_GET['em'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot Password</title>


  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- ✅ Global Theme -->
  <link rel="stylesheet" href="../assets/css/style.css">
</head>


<body>


<!-- ✅ Consistent navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold" href="../index.php">Academic Planner</a>


    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>


    <div class="collapse navbar-collapse" id="navMenu">
      <div class="ms-auto d-flex gap-2 flex-wrap mt-3 mt-lg-0">
        <a class="btn btn-sm btn-outline-light" href="../index.php">Home</a>
        <a class="btn btn-sm btn-outline-light" href="student_login.php">Login</a>
        <a class="btn btn-sm btn-outline-light" href="student_signup.php">Signup</a>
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
            <h4 class="ap-title mb-1">Reset Password</h4>
            <div class="ap-subtitle">Enter your registered email and set a new password.</div>
          </div>


          <?php if ($error !== ''): ?>
            <div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
          <?php endif; ?>


          <?php if ($success !== ''): ?>
            <div class="alert alert-success ap-fade-in"><?php echo e($success); ?></div>
          <?php endif; ?>


          <form action="forgot_password_process.php" method="POST" autocomplete="off">


            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" required
                     placeholder="example@gmail.com"
                     value="<?php echo e($old_email); ?>"
                     autofocus>
            </div>


            <div class="mb-3">
              <label class="form-label">New Password</label>
              <div class="input-group">
                <input type="password" name="password" id="password" class="form-control" required>
                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password', this)">
                  Show
                </button>
              </div>
              <div class="form-text">Password must be at least 6 characters.</div>
            </div>


            <div class="mb-3">
              <label class="form-label">Confirm Password</label>
              <div class="input-group">
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password', this)">
                  Show
                </button>
              </div>
            </div>


            <button class="btn btn-primary w-100 py-2">Reset Password</button>


            <div class="text-center mt-3">
              <small class="text-muted">
                Remembered it? <a href="student_login.php">Back to Login</a>
              </small>
            </div>


          </form>


        </div>
      </div>


      <div class="text-center text-muted small mt-4">
        © <?php echo date("Y"); ?> Academic Planner — Student Portal
      </div>


    </div>
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePassword(id, btn) {
  const input = document.getElementById(id);
  const isPassword = input.type === "password";
  input.type = isPassword ? "text" : "password";
  if (btn) btn.textContent = isPassword ? "Hide" : "Show";
}
</script>


</body>
</html>