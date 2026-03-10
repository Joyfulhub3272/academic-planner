<?php
session_start();


function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }


$success = $_SESSION['fp_success'] ?? '';
$error   = $_SESSION['fp_error'] ?? '';
$old_login = $_SESSION['fp_login'] ?? '';


unset($_SESSION['fp_success'], $_SESSION['fp_error'], $_SESSION['fp_login']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Lecturer Forgot Password</title>


  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>




<!-- ✅ Navbar (same style as others) -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold" href="../index.php">Academic Planner</a>


    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>


    <div class="collapse navbar-collapse" id="navMenu">
      <div class="ms-auto d-flex gap-2 flex-wrap mt-3 mt-lg-0">


        <a class="btn btn-sm btn-outline-light" href="../index.php">Home</a>


        <a class="btn btn-sm btn-outline-light" href="lecturer_login.php">
          Login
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
            <h4 class="ap-title mb-1">Lecturer Forgot Password</h4>
            <div class="ap-subtitle">
              Reset using Lecturer ID or Email
            </div>
          </div>




          <?php if($success): ?>
            <div class="alert alert-success ap-fade-in">
              <?php echo e($success); ?>
            </div>
          <?php endif; ?>




          <?php if($error): ?>
            <div class="alert alert-danger ap-fade-in">
              <?php echo e($error); ?>
            </div>
          <?php endif; ?>




          <form method="post" action="lecturer_forgot_password_process.php" autocomplete="off">


            <!-- login -->
            <div class="mb-3">
              <label class="form-label">Lecturer ID or Email</label>


              <input
                type="text"
                name="login"
                class="form-control"
                required
                placeholder="LEC001 or email@example.com"
                value="<?php echo e($old_login); ?>"
              >
            </div>




            <!-- password -->
            <div class="mb-3">
              <label class="form-label">New Password</label>


              <div class="input-group">
                <input
                  type="password"
                  name="new_password"
                  id="np"
                  class="form-control"
                  required
                  minlength="6"
                >


                <button
                  class="btn btn-outline-secondary"
                  type="button"
                  onclick="toggle('np')"
                >
                  Show
                </button>
              </div>


              <div class="form-text">
                Minimum 6 characters
              </div>
            </div>




            <!-- confirm -->
            <div class="mb-3">
              <label class="form-label">Confirm Password</label>


              <div class="input-group">
                <input
                  type="password"
                  name="confirm_password"
                  id="cp"
                  class="form-control"
                  required
                  minlength="6"
                >


                <button
                  class="btn btn-outline-secondary"
                  type="button"
                  onclick="toggle('cp')"
                >
                  Show
                </button>
              </div>
            </div>




            <button class="btn btn-primary w-100 py-2">
              Reset Password
            </button>


          </form>




          <div class="text-center mt-3">
            <small class="text-muted">
              <a href="lecturer_login.php">Back to Login</a>
            </small>
          </div>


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
function toggle(id){
  const el = document.getElementById(id);
  el.type = (el.type === 'password') ? 'text' : 'password';
}
</script>


</body>
</html>