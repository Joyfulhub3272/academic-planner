<?php
session_start();
if (!isset($_SESSION['student_id'])) {
  header("Location: ../auth/student_login.php");
  exit();
}

include "../config/db.php";

function back_with_error($msg, $title, $day, $start, $end, $notes){
  $qs = http_build_query([
    "error" => $msg,
    "t" => $title,
    "d" => $day,
    "s" => $start,
    "e" => $end,
    "n" => $notes,
  ]);
  header("Location: personal_timetable_add.php?$qs");
  exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  header("Location: personal_timetable_add.php?error=" . urlencode("Invalid request"));
  exit();
}

$student_id = (int)($_SESSION['student_id'] ?? 0);

$title = trim($_POST['activity_title'] ?? '');
$day   = trim($_POST['day'] ?? '');
$start = trim($_POST['start_time'] ?? '');
$end   = trim($_POST['end_time'] ?? '');
$notes = trim($_POST['notes'] ?? '');


/* ✅ Required fields */
if ($student_id <= 0 || $title === '' || $day === '' || $start === '' || $end === '') {
  back_with_error("Please fill in all required fields", $title, $day, $start, $end, $notes);
}

/* ✅ Day whitelist */
$validDays = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];
if (!in_array($day, $validDays, true)) {
  back_with_error("Invalid day selected", $title, $day, $start, $end, $notes);
}

/* Noramlize time*/
$start = substr($start, 0, 5);
$end = substr($end, 0, 5);

/* ✅ Strict time format */
if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end)) {
  back_with_error("Invalid time format", $title, $day, $start, $end, $notes);
}

/* ✅ Compare times (same day) */
$startTs = strtotime("1970-01-01 $start");
$endTs   = strtotime("1970-01-01 $end");

if ($startTs === false || $endTs === false) {
  back_with_error("Invalid time selected", $title, $day, $start, $end, $notes);
}

if ($endTs <= $startTs) {
  back_with_error("End time must be later than start time", $title, $day, $start, $end, $notes);
}

/* ✅ Insert safely */
$sql = "INSERT INTO personal_timetable
        (student_id, activity_title, day, start_time, end_time, notes)
        VALUES (?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
  back_with_error("Database error: failed to prepare statement", $title, $day, $start, $end, $notes);
}

mysqli_stmt_bind_param($stmt, "isssss", $student_id, $title, $day, $start, $end, $notes);

if (mysqli_stmt_execute($stmt)) {
  mysqli_stmt_close($stmt);
  header("Location: personal_timetable_add.php?success=1");
  exit();
}

$err = mysqli_stmt_error($stmt);
mysqli_stmt_close($stmt);

back_with_error("DB Error: " . $err, $title, $day, $start, $end, $notes);
