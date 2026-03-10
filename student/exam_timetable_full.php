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

$records = [];

$stmt = mysqli_prepare($conn, "
    SELECT id, course_code, course_title, exam_date, exam_day, start_time, end_time, venue
    FROM exam_timetable
    WHERE student_id = ?
    ORDER BY exam_date ASC, start_time ASC
");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $student_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) $records[] = $row;
    mysqli_stmt_close($stmt);
}

$success = $_GET['success'] ?? '';
$error   = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Full Exam Timetable</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
<div class="container">
<a class="navbar-brand fw-bold" href="homepage.php">Academic Planner</a>

<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
<span class="navbar-toggler-icon"></span>
</button>

<div class="collapse navbar-collapse" id="navMenu">
<div class="ms-auto d-flex gap-2 flex-wrap mt-3 mt-lg-0">
<a class="btn btn-sm btn-outline-light" href="homepage.php">Home</a>
<a class="btn btn-sm btn-outline-light" href="exam_timetable_view.php">View by Day</a>
<a class="btn btn-sm btn-outline-light" href="exam_timetable_add.php">Add</a>
<a class="btn btn-sm btn-warning" href="logout.php">Logout</a>
</div>
</div>
</div>
</nav>

<div class="container ap-page">

<div class="card shadow-sm mb-4 ap-fade-in">
<div class="card-body">
<h4 class="ap-title mb-1">Hi 👋 <?php echo e($first_name); ?></h4>
<div class="ap-subtitle">Full Exam Timetable (Edit/Delete is allowed only here).</div>
</div>
</div>

<?php if ($error !== ''): ?>
<div class="alert alert-danger ap-fade-in"><?php echo e($error); ?></div>
<?php endif; ?>

<?php if ($success === 'updated'): ?>
<div class="alert alert-success ap-fade-in">Exam record updated successfully.</div>
<?php elseif ($success === 'deleted'): ?>
<div class="alert alert-success ap-fade-in">Exam record deleted successfully.</div>
<?php endif; ?>

<div class="card shadow-sm ap-fade-in">
<div class="card-body">

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
<div>
<h5 class="ap-title mb-0">All Exams</h5>
<div class="ap-subtitle">Manage and update your complete exam schedule.</div>
</div>

<a href="exam_timetable_add.php" class="btn btn-primary">➕ Add Exam</a>
</div>

<?php if (count($records) === 0): ?>
<div class="alert alert-info mb-0">
No exam timetable records yet. <a href="exam_timetable_add.php">Add now</a>.
</div>
<?php else: ?>
<div class="table-responsive">
<table class="table table-bordered table-striped align-middle">
<thead>
<tr>
<th>Date</th>
<th>Day</th>
<th>Time</th>
<th>Course Code</th>
<th>Course Title</th>
<th>Venue</th>
<th class="text-center" style="width:160px;">Actions</th>
</tr>
</thead>
<tbody>
<?php foreach ($records as $r): ?>
<tr>
<td><?php echo e($r['exam_date']); ?></td>
<td><?php echo e($r['exam_day']); ?></td>
<td>
<?php echo e(format_time_ampm($r['start_time'])); ?> -
<?php echo e(format_time_ampm($r['end_time'])); ?>
</td>
<td><?php echo e($r['course_code']); ?></td>
<td><?php echo e($r['course_title']); ?></td>
<td><?php echo e($r['venue'] ?? ''); ?></td>
<td class="text-center">

<a href="exam_timetable_edit.php?id=<?php echo (int)$r['id']; ?>"
class="btn btn-sm btn-primary">Edit</a>

<a href="exam_timetable_delete.php?id=<?php echo (int)$r['id']; ?>"
class="btn btn-sm btn-danger"
onclick="return confirm('Are you sure you want to delete this exam entry?');">
Delete
</a>

</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<div class="text-muted small mt-3">
Tip: Use this page for editing/deleting so your records remain consistent.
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