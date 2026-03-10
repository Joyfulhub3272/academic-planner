<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

include "../config/db.php";

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function format_time_ampm($time24) {
    if (!$time24) return '';
    $clean = substr((string)$time24, 0, 5); // handles 09:00:00 too
    $ts = strtotime("1970-01-01 $clean");
    return $ts ? date("g:i A", $ts) : '';
}

$student_id = (int)($_SESSION['student_id'] ?? 0);
$first_name = $_SESSION['first_name'] ?? 'Student';

$days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];
$selected_day = trim($_GET['day'] ?? '');

$records = [];
$success = $_GET['success'] ?? '';
$error   = $_GET['error'] ?? '';

if ($selected_day !== '' && in_array($selected_day, $days, true)) {
    // ✅ Secure fetch (prepared statement)
    $stmt = mysqli_prepare($conn, "
        SELECT id, activity_title, day, start_time, end_time, notes
        FROM personal_timetable
        WHERE student_id = ? AND day = ?
        ORDER BY start_time ASC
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
} elseif ($selected_day !== '' && !in_array($selected_day, $days, true)) {
    $error = "Invalid day selected.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>View Personal Timetable</title>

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
        <a class="btn btn-sm btn-outline-light" href="personal_timetable_add.php">Add</a>
        <a class="btn btn-sm btn-outline-light" href="personal_timetable_full.php">Full View</a>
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
      <div class="ap-subtitle">View Personal Timetable by day (Read-only).</div>
    </div>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
  <?php endif; ?>

  <?php if ($success !== ''): ?>
    <div class="alert alert-success ap-fade-in"><?php echo e($success); ?></div>
  <?php endif; ?>

  <!-- Day chooser -->
  <div class="card shadow-sm mb-4 ap-fade-in">
    <div class="card-body">
      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
          <h5 class="ap-title mb-1">Choose a day</h5>
          <div class="ap-subtitle">Tap a day to view your activities.</div>
        </div>

        <a class="btn btn-success" href="personal_timetable_full.php">Open Full View (Edit)</a>
      </div>

      <div class="d-flex flex-wrap gap-2 mt-3">
        <?php foreach ($days as $d): ?>
          <a class="btn <?php echo ($selected_day === $d) ? 'btn-primary' : 'btn-outline-dark'; ?>"
             href="personal_timetable_view.php?day=<?php echo urlencode($d); ?>">
            <?php echo e($d); ?>
          </a>
        <?php endforeach; ?>
      </div>

      <small class="text-muted d-block mt-3">
        Editing is only allowed in <b>Full View</b>.
      </small>
    </div>
  </div>

  <!-- Results -->
  <div class="card shadow-sm ap-fade-in">
    <div class="card-body">

      <?php if ($selected_day === ''): ?>
        <div class="alert alert-info mb-0">
          Select a day above to view your activities.
        </div>

      <?php elseif (count($records) === 0): ?>
        <div class="alert alert-info mb-0">
          No activities for <b><?php echo e($selected_day); ?></b>.
        </div>

      <?php else: ?>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
          <div>
            <h5 class="ap-title mb-0"><?php echo e($selected_day); ?> Activities</h5>
            <div class="ap-subtitle">Your planned items for the selected day.</div>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-bordered table-striped align-middle">
            <thead>
              <tr>
                <th style="width:180px;">Time</th>
                <th>Activity</th>
                <th>Notes</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($records as $r): ?>
                <tr>
                  <td>
                    <?php echo e(format_time_ampm($r['start_time'])); ?> - <?php echo e(format_time_ampm($r['end_time'])); ?>
                  </td>
                  <td><?php echo e($r['activity_title']); ?></td>
                  <td><?php echo e($r['notes'] ?? ''); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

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
