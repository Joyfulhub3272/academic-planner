<?php
session_start();


/* If student is already logged in, redirect (optional but nice) */
if (isset($_SESSION['student_id'])) {
  header("Location: ../student/homepage.php");
  exit();
}


function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }


$error   = trim($_GET['error'] ?? '');
$success = trim($_GET['success'] ?? '');


/* Optional: keep values if process sends them back via GET (future upgrade) */
$old_first = trim($_GET['fn'] ?? '');
$old_last  = trim($_GET['ln'] ?? '');
$old_email = trim($_GET['em'] ?? '');
$old_matric= trim($_GET['mn'] ?? '');
$old_level = trim($_GET['lv'] ?? '');
$old_dept  = trim($_GET['dp'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Student Signup</title>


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
      </div>
    </div>
  </div>
</nav>


<div class="container ap-page">


  <div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">


      <div class="card shadow-sm ap-fade-in">
        <div class="card-body p-4">


          <div class="text-center mb-4">
            <h4 class="ap-title mb-1">Student Registration</h4>
            <div class="ap-subtitle">Create an account to organize your semester</div>
          </div>


          <?php if ($error !== ''): ?>
            <div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
          <?php endif; ?>


          <?php if ($success !== ''): ?>
            <div class="alert alert-success ap-fade-in"><?php echo e($success); ?></div>
          <?php endif; ?>


          <form action="student_signup_process.php" method="POST" autocomplete="off">


            <div class="row g-3">


              <div class="col-md-6">
                <label class="form-label">First Name</label>
                <input type="text" name="first_name" class="form-control" required
                       value="<?php echo e($old_first); ?>">
              </div>


              <div class="col-md-6">
                <label class="form-label">Last Name</label>
                <input type="text" name="last_name" class="form-control" required
                       value="<?php echo e($old_last); ?>">
              </div>


              <div class="col-12">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="example@gmail.com" required
                       value="<?php echo e($old_email); ?>">
              </div>


              <div class="col-12">
                <label class="form-label">Matric Number</label>
                <input type="text" name="matric_number" class="form-control" placeholder="2024/HND/SWD/038" required
                       value="<?php echo e($old_matric); ?>">
              </div>


              <div class="col-md-6">
                <label class="form-label">Level</label>
                <select name="level" id="level" class="form-select" required>
                  <option value="">Select Level</option>
                  <?php
                    $levels = ["ND I","ND II","HND I","HND II"];
                    foreach ($levels as $lv) {
                      $sel = ($old_level === $lv) ? 'selected' : '';
                      echo '<option value="'.e($lv).'" '.$sel.'>'.e($lv).'</option>';
                    }
                  ?>
                </select>
              </div>


              <div class="col-md-6">
                <label class="form-label">Department</label>
                <select name="department" id="department" class="form-select" required>
                  <option value="">Select Department</option>
                </select>
              </div>


              <div class="col-12">
                <label class="form-label">Password</label>
                <div class="input-group">
                  <input type="password" name="password" id="password" class="form-control" required>
                  <button class="btn btn-outline-secondary" type="button" data-toggle-target="password">Show</button>
                </div>
                <div class="form-text">Password must be at least 6 characters.</div>
              </div>


              <div class="col-12">
                <label class="form-label">Confirm Password</label>
                <div class="input-group">
                  <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                  <button class="btn btn-outline-secondary" type="button" data-toggle-target="confirm_password">Show</button>
                </div>
              </div>


              <div class="col-12 pt-2">
                <button type="submit" class="btn btn-primary w-100 py-2">Register</button>
              </div>


              <div class="col-12 text-center">
                <small class="text-muted">
                  Already have an account? <a href="student_login.php">Login</a>
                </small>
              </div>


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
  const levelEl = document.getElementById("level");
  const deptEl  = document.getElementById("department");


  // Optional prefill from PHP (if process returns dp/lv)
  const oldLevel = <?php echo json_encode($old_level); ?>;
  const oldDept  = <?php echo json_encode($old_dept); ?>;


  function updateDepartment() {
    const level = levelEl.value;


    deptEl.innerHTML = `<option value="">Select Department</option>`;


    if (level === "ND I" || level === "ND II") {
      deptEl.innerHTML = `
        <option value="">Select Department</option>
        <option value="Computer Science">Computer Science</option>
      `;
    } else if (level === "HND I" || level === "HND II") {
      deptEl.innerHTML = `
        <option value="">Select Department</option>
        <option value="SWD">Software & Web Development (SWD)</option>
        <option value="NCC">Networking & Cloud Computing (NCC)</option>
      `;
    }


    // restore old dept if it exists in the new list
    if (oldDept) {
      [...deptEl.options].forEach(opt => {
        if (opt.value === oldDept) opt.selected = true;
      });
    }
  }


  // initial load
  if (oldLevel) {
    [...levelEl.options].forEach(opt => {
      if (opt.value === oldLevel) opt.selected = true;
    });
  }
  updateDepartment();

  levelEl.addEventListener("change", updateDepartment);

  // Toggle password show/hide (button text updates)
  document.querySelectorAll("[data-toggle-target]").forEach(btn => {
    btn.addEventListener("click", () => {
      const id = btn.getAttribute("data-toggle-target");
      const input = document.getElementById(id);
      if (!input) return;


      const isPassword = input.type === "password";
      input.type = isPassword ? "text" : "password";
      btn.textContent = isPassword ? "Hide" : "Show";
    });
  });
</script>
</body>
</html>