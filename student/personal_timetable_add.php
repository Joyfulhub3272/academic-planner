<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

$first_name = $_SESSION['first_name'] ?? 'Student';
$days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];

// Time dropdown: 12:00 AM to 11:45 PM every 15 mins
$times = [];
$start = strtotime("00:00");
$end   = strtotime("23:45");
for ($t = $start; $t <= $end; $t += 15 * 60) {
    $times[] = [
        "value" => date("H:i:s", $t),   // stored in DB (24h)
        "label" => date("g:i A", $t)  // shown to user (AM/PM)
    ];
}

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Messages
$success = isset($_GET['success']) ? 'Personal timetable added successfully.' : '';
$error   = trim($_GET['error'] ?? '');

// Keep values if error happens (so form doesn't wipe)
$old_title = trim($_GET['t'] ?? '');
$old_day   = trim($_GET['d'] ?? '');
$old_start = trim($_GET['s'] ?? '');
$old_end   = trim($_GET['e'] ?? '');
$old_notes = trim($_GET['n'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Add Personal Timetable</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- ✅ Global Theme -->
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<!-- ✅ Mobile friendly navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold" href="homepage.php">Academic Planner</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMenu">
      <div class="ms-auto d-flex gap-2 flex-wrap mt-3 mt-lg-0">
        <a class="btn btn-sm btn-outline-light" href="homepage.php">Home</a>
        <a class="btn btn-sm btn-outline-light" href="personal_timetable_view.php">View</a>
        <a class="btn btn-sm btn-warning" href="logout.php">Logout</a>
      </div>
    </div>
  </div>
</nav>

<div class="container ap-page">

  <!-- Header -->
  <div class="card shadow-sm mb-4 ap-fade-in">
    <div class="card-body">
      <h4 class="ap-title mb-1">Hi 👋 <?php echo e($first_name); ?></h4>
      <div class="ap-subtitle">Add your personal timetable (study, reading, tasks).</div>
    </div>
  </div>

  <?php if ($success): ?>
    <div class="alert alert-success ap-fade-in"><?php echo e($success); ?></div>
  <?php endif; ?>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
  <?php endif; ?>

  <div class="card shadow-sm ap-fade-in">
    <div class="card-body p-4">

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
          <h5 class="ap-title mb-0">Add Personal Activity</h5>
          <div class="ap-subtitle">Choose day and time. End time must be later than start time.</div>
        </div>
        <a href="personal_timetable_view.php" class="btn btn-outline-dark">View Schedule</a>
      </div>

      <form action="personal_timetable_add_process.php" method="POST" autocomplete="off">

        <div class="row g-3">

          <div class="col-md-6">
            <label class="form-label">Activity Title</label>
            <input type="text" name="activity_title" class="form-control"
                   placeholder="e.g. Study COS 201"
                   value="<?php echo e($old_title); ?>" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Day</label>
            <select name="day" class="form-select" required>
              <option value="">Select Day</option>
              <?php foreach ($days as $d): ?>
                <option value="<?php echo e($d); ?>" <?php echo ($old_day === $d) ? 'selected' : ''; ?>>
                  <?php echo e($d); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Start Time</label>
            <select name="start_time" class="form-select" required>
              <option value="">Select Start</option>
              <?php foreach ($times as $tm): ?>
                <option value="<?php echo e($tm['value']); ?>" <?php echo ($old_start === $tm['value']) ? 'selected' : ''; ?>>
                  <?php echo e($tm['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">15-minute intervals (e.g. 8:15 AM).</div>
          </div>

          <div class="col-md-6">
            <label class="form-label">End Time</label>
            <select name="end_time" class="form-select" required>
              <option value="">Select End</option>
              <?php foreach ($times as $tm): ?>
                <option value="<?php echo e($tm['value']); ?>" <?php echo ($old_end === $tm['value']) ? 'selected' : ''; ?>>
                  <?php echo e($tm['label']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-12">
            <label class="form-label">Notes (Optional)</label>
            <input type="text" name="notes" class="form-control"
                   placeholder="e.g. Revise chapter 2"
                   value="<?php echo e($old_notes); ?>">
          </div>

        </div>

        <button class="btn btn-primary w-100 mt-4 py-2">Save</button>
      </form>

      <div class="text-muted small mt-3">
        Tip: You can edit/delete inside <b>Full View</b>.
      </div>

    </div>
  </div>

  <!-- Footer -->
  <div class="text-center text-muted small mt-5">
    © <?php echo date("Y"); ?> Academic Planner — Student Portal
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
