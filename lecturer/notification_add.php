<?php
session_start();
include "lecturer_auth.php";
include "../config/db.php";


$success = $_SESSION['notif_success'] ?? '';
$error   = $_SESSION['notif_error'] ?? '';
unset($_SESSION['notif_success'], $_SESSION['notif_error']);


function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }


$lecturerName = $_SESSION['lecturer_name'] ?? 'Lecturer';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Post Notification</title>


<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>


<body>


<!-- ✅ Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">


    <a class="navbar-brand fw-bold" href="../index.php">
      Academic Planner
    </a>


    <div class="ms-auto d-flex gap-2">
      <a class="btn btn-sm btn-outline-light" href="lecturer_dashboard.php">Dashboard</a>
      <a class="btn btn-sm btn-warning" href="lecturer_logout.php">Logout</a>
    </div>


  </div>
</nav>




<div class="container ap-page">




  <!-- Header -->
  <div class="card shadow-sm ap-fade-in mb-3">
    <div class="card-body">
      <h4 class="mb-1">Post Notification</h4>
      <div class="text-muted small">
        <?php echo e($lecturerName); ?>
      </div>
    </div>
  </div>




  <?php if ($success): ?>
    <div class="alert alert-success">
      <?php echo e($success); ?>
    </div>
  <?php endif; ?>


  <?php if ($error): ?>
    <div class="alert alert-danger">
      <?php echo e($error); ?>
    </div>
  <?php endif; ?>




  <!-- Form -->
  <div class="card shadow-sm">
    <div class="card-body">


      <form method="post" action="notification_add_process.php">




        <!-- Level -->
        <div class="mb-3">
          <label class="form-label">Level</label>


          <select name="level" id="level" class="form-select" required>
            <option value="">Select</option>
            <option value="ND I">ND I</option>
            <option value="ND II">ND II</option>
            <option value="HND I">HND I</option>
            <option value="HND II">HND II</option>
          </select>
        </div>




        <!-- Department -->
        <div class="mb-3">
          <label class="form-label">Department</label>


          <select name="department" id="department" class="form-select" required>
            <option value="">Select</option>
          </select>
        </div>




        <!-- Urgency -->
        <div class="mb-3">
          <label class="form-label">Urgency</label>


          <select name="urgency" class="form-select" required>
            <option value="Normal" selected>Normal</option>
            <option value="Urgent">Urgent</option>
          </select>
        </div>




        <!-- Expiry -->
        <div class="mb-3">
          <label class="form-label">Expiry Days</label>


          <select name="expiry_days" class="form-select" required>
            <option value="1">1</option>
            <option value="2">2</option>
            <option value="3" selected>3</option>
            <option value="4">4</option>
            <option value="5">5</option>
            <option value="6">6</option>
            <option value="7">7</option>
          </select>
        </div>




        <!-- Message -->
        <div class="mb-3">
          <label class="form-label">Message</label>


          <textarea
            name="message"
            class="form-control"
            rows="4"
            required></textarea>
        </div>




        <!-- Link -->
        <div class="mb-3">
          <label class="form-label">Link (optional)</label>


          <input
            type="text"
            name="link"
            class="form-control"
            placeholder="https://..."
          >
        </div>




        <button class="btn btn-primary w-100">
          Post Notification
        </button>


      </form>


    </div>
  </div>




</div>




<script>


const levelEl = document.getElementById('level');
const deptEl  = document.getElementById('department');


function setDeptOptions(level){


  deptEl.innerHTML = '<option value="">Select</option>';


  if(level === 'ND I' || level === 'ND II'){


    const opt = document.createElement('option');
    opt.value = 'Computer Science';
    opt.textContent = 'Computer Science';
    deptEl.appendChild(opt);


  }


  else if(level === 'HND I' || level === 'HND II'){


    const opt1 = document.createElement('option');
    opt1.value = 'SWD';
    opt1.textContent = 'SWD';
    deptEl.appendChild(opt1);


    const opt2 = document.createElement('option');
    opt2.value = 'NCC';
    opt2.textContent = 'NCC';
    deptEl.appendChild(opt2);


  }


}


levelEl.addEventListener('change', function(){
  setDeptOptions(this.value);
});


</script>


</body>
</html>