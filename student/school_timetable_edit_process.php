<?php
session_start();
if (!isset($_SESSION['student_id'])) {
  header("Location: ../auth/student_login.php");
  exit();
}

include "../config/db.php";

function back_with_error($id, $msg, $cc, $ct, $day, $start, $end, $venue){
  $qs = http_build_query([
    "id" => $id,
    "error" => $msg,
    "cc" => $cc,
    "ct" => $ct,
    "d"  => $day,
    "s"  => $start,
    "e"  => $end,
    "v"  => $venue,
  ]);
  header("Location: school_timetable_edit.php?$qs");
  exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  header("Location: school_timetable_full.php?error=" . urlencode("Invalid request"));
  exit();
}

$student_id = (int)($_SESSION['student_id'] ?? 0);
$id = (int)($_POST['id'] ?? 0);

$course_code  = trim($_POST['course_code'] ?? '');
$course_title = trim($_POST['course_title'] ?? '');
$day          = trim($_POST['day'] ?? '');
$start        = trim($_POST['start_time'] ?? '');
$end          = trim($_POST['end_time'] ?? '');
$venue        = trim($_POST['venue'] ?? '');

if ($student_id <= 0 || $id <= 0) {
  header("Location: school_timetable_full.php?error=" . urlencode("Invalid request."));
  exit();
}

/* ✅ Required validation */
if ($course_code === '' || $course_title === '' || $day === '' || $start === '' || $end === '') {
  back_with_error($id, "Please fill in all required fields", $course_code, $course_title, $day, $start, $end, $venue);
}

/* ✅ Day whitelist */
$validDays = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];
if (!in_array($day, $validDays, true)) {
  back_with_error($id, "Invalid day selected", $course_code, $course_title, $day, $start, $end, $venue);
}

/* ✅ Accept HH:MM or HH:MM:SS (because your POST sometimes sends seconds) */
if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $start) || !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $end)) {
  back_with_error($id, "Invalid time format", $course_code, $course_title, $day, $start, $end, $venue);
}

/* ✅ Compare time safely */
$startTs = strtotime("1970-01-01 " . substr($start, 0, 5));
$endTs   = strtotime("1970-01-01 " . substr($end, 0, 5));

if ($startTs === false || $endTs === false) {
  back_with_error($id, "Invalid time selected", $course_code, $course_title, $day, $start, $end, $venue);
}

if ($endTs <= $startTs) {
  back_with_error($id, "End time must be later than start time", $course_code, $course_title, $day, $start, $end, $venue);
}

/* ✅ Normalize to HH:MM for DB consistency */
$startNorm = substr($start, 0, 5);
$endNorm   = substr($end, 0, 5);

/* ✅ Update using prepared statement */
$sql = "UPDATE school_timetable
        SET course_code=?, course_title=?, day=?, start_time=?, end_time=?, venue=?
        WHERE id=? AND student_id=?";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
  back_with_error($id, "Database error: failed to prepare statement", $course_code, $course_title, $day, $startNorm, $endNorm, $venue);
}

mysqli_stmt_bind_param(
  $stmt,
  "ssssssii",
  $course_code,
  $course_title,
  $day,
  $startNorm,
  $endNorm,
  $venue,
  $id,
  $student_id
);

if (mysqli_stmt_execute($stmt)) {
  mysqli_stmt_close($stmt);
  header("Location: school_timetable_full.php?success=updated");
  exit();
}

$err = mysqli_stmt_error($stmt);
mysqli_stmt_close($stmt);

back_with_error($id, "DB Error: " . $err, $course_code, $course_title, $day, $startNorm, $endNorm, $venue);
