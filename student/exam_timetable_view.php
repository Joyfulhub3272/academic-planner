<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

include "../config/db.php";

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function format_time_ampm($t){
    return $t ? date("g:i A", strtotime(substr($t,0,5))) : '';
}

$student_id = (int)($_SESSION['student_id'] ?? 0);
$first_name = $_SESSION['first_name'] ?? 'Student';

$days = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];
$selected_day = $_GET['day'] ?? '';
$records = [];

/* ✅ Secure query */
if ($selected_day !== '' && in_array($selected_day,$days,true)) {

    $stmt = mysqli_prepare($conn,"
        SELECT exam_date,start_time,end_time,course_code,course_title,venue
        FROM exam_timetable
        WHERE student_id=? AND exam_day=?
        ORDER BY exam_date ASC,start_time ASC
    ");

    if($stmt){
        mysqli_stmt_bind_param($stmt,"is",$student_id,$selected_day);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while($row=mysqli_fetch_assoc($res)) $records[]=$row;
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Exam Timetable</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">

    <a class="navbar-brand fw-bold" href="homepage.php">Academic Planner</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMenu">
      <div class="ms-auto d-flex gap-2 flex-wrap mt-3 mt-lg-0">
        <a class="btn btn-sm btn-outline-light" href="homepage.php">Home</a>
        <a class="btn btn-sm btn-outline-light" href="exam_timetable_add.php">Add</a>
        <a class="btn btn-sm btn-outline-light" href="exam_timetable_full.php">Full View</a>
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
      <div class="ap-subtitle">View your exam schedule by day.</div>
    </div>
  </div>

  <!-- Day selector -->
  <div class="card shadow-sm mb-4 ap-fade-in">
    <div class="card-body">

      <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-2">
        <div>
          <h5 class="ap-title mb-0">Select Day</h5>
          <div class="ap-subtitle">Choose a weekday to display exams.</div>
        </div>

        <a class="btn btn-success" href="exam_timetable_full.php">Open Full View</a>
      </div>

      <div class="d-flex flex-wrap gap-2 mt-3">
        <?php foreach($days as $d): ?>
          <a class="btn <?php echo ($selected_day===$d)?'btn-primary':'btn-outline-dark'; ?>"
             href="?day=<?php echo urlencode($d); ?>">
             <?php echo e($d); ?>
          </a>
        <?php endforeach; ?>
      </div>

      <div class="text-muted small mt-3">
        Editing is only available in <b>Full View</b>.
      </div>

    </div>
  </div>

  <!-- Table -->
  <div class="card shadow-sm ap-fade-in">
    <div class="card-body">

      <?php if($selected_day===''): ?>
        <div class="alert alert-info mb-0">
          Select a day above to view your exams.
        </div>

      <?php elseif(count($records)===0): ?>
        <div class="alert alert-warning mb-0">
          No exams scheduled for <b><?php echo e($selected_day); ?></b>.
        </div>

      <?php else: ?>

        <h5 class="ap-title mb-3"><?php echo e($selected_day); ?> Exams</h5>

        <div class="table-responsive">
          <table class="table table-bordered table-striped align-middle">
            <thead>
              <tr>
                <th>Date</th>
                <th>Time</th>
                <th>Course Code</th>
                <th>Course Title</th>
                <th>Venue</th>
              </tr>
            </thead>

            <tbody>
            <?php foreach($records as $r): ?>
              <tr>
                <td><?php echo e($r['exam_date']); ?></td>
                <td>
                  <?php echo e(format_time_ampm($r['start_time'])); ?>
                  -
                  <?php echo e(format_time_ampm($r['end_time'])); ?>
                </td>
                <td><?php echo e($r['course_code']); ?></td>
                <td><?php echo e($r['course_title']); ?></td>
                <td><?php echo e($r['venue'] ?? ''); ?></td>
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
