<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

include "../config/db.php";

function back_with_error($msg, $type, $code, $title, $date, $start, $end, $notes){
    $qs = http_build_query([
        "error" => $msg,
        "tp" => $type,
        "cc" => $code,
        "ct" => $title,
        "dd" => $date,
        "st" => $start,
        "et" => $end,
        "nt" => $notes,
    ]);
    header("Location: tests_add.php?$qs");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: tests_add.php?error=" . urlencode("Invalid request"));
    exit();
}

$student_id = (int)($_SESSION['student_id'] ?? 0);

$type          = trim($_POST['type'] ?? '');
$course_code   = trim($_POST['course_code'] ?? '');
$course_title  = trim($_POST['course_title'] ?? '');
$deadline_date = trim($_POST['deadline_date'] ?? '');
$start_time    = trim($_POST['start_time'] ?? '');
$end_time      = trim($_POST['end_time'] ?? '');
$notes         = trim($_POST['notes'] ?? '');

/* ✅ Required fields */
if ($student_id <= 0 || $type === '' || $course_code === '' || $course_title === '' || $deadline_date === '' || $start_time === '' || $end_time === '') {
    back_with_error("Please fill in all required fields", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

/* ✅ Type whitelist */
$allowed_types = ["Test", "Assignment", "Practical"];
if (!in_array($type, $allowed_types, true)) {
    back_with_error("Invalid type selected", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

/* ✅ Validate date format strictly */
$dt = DateTime::createFromFormat("Y-m-d", $deadline_date);
if (!$dt || $dt->format("Y-m-d") !== $deadline_date) {
    back_with_error("Invalid deadline date", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

/* ✅ Past date block (server-side) */
$today = date("Y-m-d");
if ($deadline_date < $today) {
    back_with_error("Deadline date cannot be in the past", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

/* ✅ Normalize time: allow HH:MM or HH:MM:SS -> store HH:MM */
$start_time = substr($start_time, 0, 5);
$end_time   = substr($end_time, 0, 5);

/* ✅ Strict time format (HH:MM) */
if (!preg_match('/^\d{2}:\d{2}$/', $start_time) || !preg_match('/^\d{2}:\d{2}$/', $end_time)) {
    back_with_error("Invalid time format", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

/* ✅ Compare times safely */
$startTs = strtotime("1970-01-01 $start_time");
$endTs   = strtotime("1970-01-01 $end_time");
if ($startTs === false || $endTs === false) {
    back_with_error("Invalid time selected", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}
if ($endTs <= $startTs) {
    back_with_error("End time must be later than start time", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

/* ✅ Auto compute day (server-side truth) */
$deadline_day = date("l", strtotime($deadline_date));

/* ✅ Insert safely (prepared statement) */
$sql = "INSERT INTO tests_assignments
        (student_id, type, course_code, course_title, deadline_date, deadline_day, start_time, end_time, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    back_with_error("Database error: failed to prepare", $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
}

mysqli_stmt_bind_param(
    $stmt,
    "issssssss",
    $student_id,
    $type,
    $course_code,
    $course_title,
    $deadline_date,
    $deadline_day,
    $start_time,
    $end_time,
    $notes
);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header("Location: tests_add.php?success=1");
    exit();
}

$err = mysqli_stmt_error($stmt);
mysqli_stmt_close($stmt);

back_with_error("Database Error: " . $err, $type, $course_code, $course_title, $deadline_date, $start_time, $end_time, $notes);
