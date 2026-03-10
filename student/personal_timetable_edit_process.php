<?php
session_start();
if (!isset($_SESSION['student_id'])) {
  header("Location: ../auth/student_login.php");
  exit();
}

include "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  header("Location: personal_timetable_full.php");
  exit();
}

function back_to_edit($id, $msg, $old = []) {
  // flash old values so form won't "wipe"
  $_SESSION['pt_edit_old'] = $old;
  $_SESSION['pt_edit_error'] = $msg;

  header("Location: personal_timetable_edit.php?id=" . (int)$id);
  exit();
}

$student_id = (int)($_SESSION['student_id'] ?? 0);
$id = (int)($_POST['id'] ?? 0);

$title = trim($_POST['activity_title'] ?? '');
$day   = trim($_POST['day'] ?? '');
$start = trim($_POST['start_time'] ?? '');
$end   = trim($_POST['end_time'] ?? '');
$notes = trim($_POST['notes'] ?? '');

if ($student_id <= 0 || $id <= 0) {
  header("Location: personal_timetable_full.php");
  exit();
}

$old = [
  'activity_title' => $title,
  'day' => $day,
  'start_time' => $start,
  'end_time' => $end,
  'notes' => $notes
];

if ($title === '' || $day === '' || $start === '' || $end === '') {
  back_to_edit($id, "Please fill in all required fields.", $old);
}

/* ✅ Whitelist day */
$validDays = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];
if (!in_array($day, $validDays, true)) {
  back_to_edit($id, "Invalid day selected.", $old);
}

/* ✅ Validate time format strictly (HH:MM) */
if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) {
  back_to_edit($id, "Invalid time format.", $old);
}

/* ✅ Compare times safely */
$startTs = strtotime("1970-01-01 $start");
$endTs   = strtotime("1970-01-01 $end");
if ($startTs === false || $endTs === false) {
  back_to_edit($id, "Invalid time selected.", $old);
}
if ($endTs <= $startTs) {
  back_to_edit($id, "End time must be later than start time.", $old);
}

/* ✅ Update using prepared statement */
$sql = "UPDATE personal_timetable
        SET activity_title=?, day=?, start_time=?, end_time=?, notes=?
        WHERE id=? AND student_id=?";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
  back_to_edit($id, "Database prepare failed.", $old);
}

mysqli_stmt_bind_param($stmt, "sssssii", $title, $day, $start, $end, $notes, $id, $student_id);

if (mysqli_stmt_execute($stmt)) {
  mysqli_stmt_close($stmt);
  unset($_SESSION['pt_edit_old'], $_SESSION['pt_edit_error']);
  header("Location: personal_timetable_full.php?success=updated");
  exit();
}

$err = mysqli_stmt_error($stmt);
mysqli_stmt_close($stmt);

back_to_edit($id, "DB Error: " . $err, $old);
