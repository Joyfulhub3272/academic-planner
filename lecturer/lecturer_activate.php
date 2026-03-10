<?php
session_start();


function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }


/* ✅ messages + keep old login */
$success = trim($_GET['success'] ?? '');
$error   = trim($_GET['error'] ?? '');
$old_login = trim($_GET['lg'] ?? '');


/* Optional: if already logged in as lecturer, you can redirect (only if you use lecturer sessions)
   if (isset($_SESSION['lecturer_id'])) { header("Location: ../lecturer/dashboard.php"); exit(); }
*/
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Activate Lecturer Account</title>


  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- ✅ Project Theme -->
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
        <a class="btn btn-sm btn-outline-light" href="lecturer_login.php">Login</a>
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
            <h4 class="ap-title mb-1">Activate Lecturer Account</h4>
            <div class="ap-subtitle">
              First-time lecturers: enter your Lecturer ID/Email and your Surname.
            </div>
          </div>


          <?php if ($success !== ''): ?>
            <div class="alert alert-success ap-fade-in"><?php echo e($success); ?></div>
          <?php endif; ?>


          <?php if ($error !== ''): ?>
            <div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
          <?php endif; ?>


          <form method="post" action="lecturer_activate_process.php" autocomplete="off">


            <div class="mb-3">
              <label class="form-label">Lecturer ID or Email</label>
              <input
                type="text"
                name="login"
                class="form-control"
                required
                placeholder="LEC001 or adeleye@gmail.com"
                value="<?php echo e($old_login); ?>"
                autofocus
              >
            </div>


            <div class="mb-3">
              <label class="form-label">Surname</label>
              <div class="input-group">
                <input type="password" name="surname" id="surname" class="form-control" required>
                <button class="btn btn-outline-secondary" type="button" onclick="toggle('surname')">Show</button>
              </div>
              <div class="form-text">We use your surname to confirm the account before you set a password.</div>
            </div>


            <button class="btn btn-primary w-100 py-2" type="submit">Continue</button>
          </form>


          <div class="mt-3 text-center">
            <small class="text-muted">
              Already activated? <a href="lecturer_login.php">Login</a>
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
  const isPwd = el.type === 'password';
  el.type = isPwd ? 'text' : 'password';
}
</script>


</body>
</html>