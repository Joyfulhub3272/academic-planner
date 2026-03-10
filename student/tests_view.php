<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

include "../config/db.php";

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function format_time_ampm($t) {
    if (!$t) return '';
    return date("g:i A", strtotime(substr((string)$t, 0, 5)));
}

$student_id = (int)($_SESSION['student_id'] ?? 0);
$first_name = $_SESSION['first_name'] ?? 'Student';

$days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];
$selected_day = trim($_GET['day'] ?? '');

$records = [];
$error = '';

if ($selected_day !== '') {

    if (!in_array($selected_day, $days, true)) {
        $error = "Invalid day selected.";
    } else {

        // ✅ Prepared statement (safe)
        $stmt = mysqli_prepare($conn, "
            SELECT id, type, course_code, course_title, deadline_date, deadline_day, start_time, end_time, notes
            FROM tests_assignments
            WHERE student_id = ? AND deadline_day = ?
            ORDER BY deadline_date ASC, start_time ASC
        ");

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "is", $student_id, $selected_day);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($res)) $records[] = $row;
            mysqli_stmt_close($stmt);
        } else {
            $error = "Database error. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Test / Assignment / Practical</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- ✅ Global Theme -->
<link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<!-- ✅ Mobile-friendly navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold" href="homepage.php">Academic Planner</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMenu">
      <div class="ms-auto d-flex gap-2 flex-wrap mt-3 mt-lg-0">
        <a class="btn btn-sm btn-outline-light" href="homepage.php">Home</a>
        <a class="btn btn-sm btn-outline-light" href="tests_add.php">Add</a>
        <a class="btn btn-sm btn-outline-light" href="tests_full.php">Full View</a>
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
      <div class="ap-subtitle">View Test / Assignment / Practical by day (read-only).</div>
    </div>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
  <?php endif; ?>

  <!-- Day picker -->
  <div class="card shadow-sm mb-4 ap-fade-in">
    <div class="card-body">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-2">
        <div>
          <h5 class="ap-title mb-0">Choose a day</h5>
          <div class="ap-subtitle">Tap a day to see schedules due on that day.</div>
        </div>
        <a class="btn btn-success" href="tests_full.php">View Full (Edit)</a>
      </div>

      <div class="d-flex flex-wrap gap-2 mt-3">
        <?php foreach ($days as $d): ?>
          <a class="btn <?php echo ($selected_day === $d) ? 'btn-primary' : 'btn-outline-dark'; ?>"
             href="tests_view.php?day=<?php echo urlencode($d); ?>">
            <?php echo e($d); ?>
          </a>
        <?php endforeach; ?>
      </div>

      <div class="text-muted small mt-3">
        Editing is only allowed in <b>Full View</b>.
      </div>
    </div>
  </div>

  <!-- Table -->
  <div class="card shadow-sm ap-fade-in">
    <div class="card-body">

      <?php if ($selected_day === ''): ?>
        <div class="text-muted">Select a day above to view your schedules.</div>

      <?php elseif (count($records) === 0): ?>
        <div class="alert alert-info mb-0">
          No Test/Assignment/Practical schedules for <b><?php echo e($selected_day); ?></b>.
        </div>

      <?php else: ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="ap-title mb-0"><?php echo e($selected_day); ?> Schedule</h5>
          <span class="badge bg-secondary"><?php echo count($records); ?> item(s)</span>
        </div>

        <div class="table-responsive">
          <table class="table table-bordered table-striped align-middle">
            <thead>
              <tr>
                <th style="width:140px;">Deadline Date</th>
                <th style="width:170px;">Time</th>
                <th style="width:130px;">Type</th>
                <th style="width:140px;">Course Code</th>
                <th>Course Title</th>
                <th style="width:220px;">Notes</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($records as $r): ?>
                <tr>
                  <td><?php echo e($r['deadline_date']); ?></td>
                  <td>
                    <?php echo e(format_time_ampm($r['start_time'])); ?> -
                    <?php echo e(format_time_ampm($r['end_time'])); ?>
                  </td>
                  <td><?php echo e($r['type']); ?></td>
                  <td><?php echo e($r['course_code']); ?></td>
                  <td><?php echo e($r['course_title']); ?></td>
                  <td><?php echo e($r['notes'] ?? ''); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

    </div>
  </div>

  <div class="text-center text-muted small mt-5">
    © <?php echo date("Y"); ?> Academic Planner — Student Portal
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
