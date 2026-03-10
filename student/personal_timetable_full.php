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
    $clean = substr((string)$time24, 0, 5);
    $ts = strtotime("1970-01-01 $clean");
    return $ts ? date("g:i A", $ts) : e($clean);
}

$student_id = (int)($_SESSION['student_id'] ?? 0);
$first_name = $_SESSION['first_name'] ?? 'Student';

$success = $_GET['success'] ?? '';
$error   = $_GET['error'] ?? '';

$records = [];

/* ✅ Prepared statement (more secure than direct SQL) */
$stmt = mysqli_prepare($conn, "
    SELECT id, day, start_time, end_time, activity_title, notes
    FROM personal_timetable
    WHERE student_id = ?
    ORDER BY FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),
             start_time ASC
");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $student_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) $records[] = $row;
    mysqli_stmt_close($stmt);
} else {
    $error = $error ?: "Database error. Please try again.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Full Personal Timetable</title>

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
        <a class="btn btn-sm btn-outline-light" href="personal_timetable_view.php">View by Day</a>
        <a class="btn btn-sm btn-outline-light" href="personal_timetable_add.php">Add</a>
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
      <div class="ap-subtitle">Full Personal Timetable (Edit/Delete is allowed only here).</div>
    </div>
  </div>

  <?php if ($error !== ''): ?>
    <div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
  <?php endif; ?>

  <?php if ($success === 'updated'): ?>
    <div class="alert alert-success ap-fade-in">Personal timetable updated successfully.</div>
  <?php elseif ($success === 'deleted'): ?>
    <div class="alert alert-success ap-fade-in">Personal timetable entry deleted successfully.</div>
  <?php endif; ?>

  <div class="card shadow-sm ap-fade-in">
    <div class="card-body">

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
          <h5 class="ap-title mb-0">All Personal Activities</h5>
          <div class="ap-subtitle">Use this page to edit or delete your personal schedule entries.</div>
        </div>

        <a href="personal_timetable_add.php" class="btn btn-primary">➕ Add Activity</a>
      </div>

      <?php if (count($records) === 0): ?>
        <div class="alert alert-info mb-0">
          No personal timetable records yet. <a href="personal_timetable_add.php">Add now</a>.
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-bordered table-striped align-middle">
            <thead>
              <tr>
                <th>Day</th>
                <th>Time</th>
                <th>Activity</th>
                <th>Notes</th>
                <th class="text-center" style="width:160px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($records as $r): ?>
                <tr>
                  <td><?php echo e($r['day']); ?></td>
                  <td><?php echo e(format_time_ampm($r['start_time'])); ?> - <?php echo e(format_time_ampm($r['end_time'])); ?></td>
                  <td><?php echo e($r['activity_title']); ?></td>
                  <td><?php echo e($r['notes'] ?? ''); ?></td>
                  <td class="text-center">
                    <a class="btn btn-sm btn-primary"
                       href="personal_timetable_edit.php?id=<?php echo (int)$r['id']; ?>">Edit</a>

                    <a class="btn btn-sm btn-danger"
                       href="personal_timetable_delete.php?id=<?php echo (int)$r['id']; ?>"
                       onclick="return confirm('Delete this personal timetable entry?');">
                      Delete
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="text-muted small mt-3">
          Tip: Always edit/delete from this page so your schedule stays clean.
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
