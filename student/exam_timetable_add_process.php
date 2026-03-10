<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

include "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: exam_timetable_add.php");
    exit();
}

$student_id   = (int)$_SESSION['student_id'];

$course_code  = trim($_POST['course_code'] ?? '');
$course_title = trim($_POST['course_title'] ?? '');
$exam_date    = trim($_POST['exam_date'] ?? '');
$start_time   = trim($_POST['start_time'] ?? '');
$end_time     = trim($_POST['end_time'] ?? '');
$venue        = trim($_POST['venue'] ?? '');

/**
 * ✅ Save old values so form can repopulate after redirect
 * (This prevents wiping)
 */
$_SESSION['form_old'] = [
    'course_code'  => $course_code,
    'course_title' => $course_title,
    'exam_date'    => $exam_date,
    'start_time'   => $start_time,
    'end_time'     => $end_time,
    'venue'        => $venue
];

// ---------- Required validation ----------
if ($course_code === '' || $course_title === '' || $exam_date === '' || $start_time === '' || $end_time === '') {
    $_SESSION['form_error'] = "Please fill in all required fields.";
    header("Location: exam_timetable_add.php");
    exit();
}

// ---------- Validate date format ----------
$dt = DateTime::createFromFormat('Y-m-d', $exam_date);
if (!$dt || $dt->format('Y-m-d') !== $exam_date) {
    $_SESSION['form_error'] = "Invalid exam date format.";
    header("Location: exam_timetable_add.php");
    exit();
}

// ---------- Block past dates ----------
$today = new DateTime('today');
$examD = new DateTime($exam_date);

if ($examD < $today) {
    $_SESSION['form_error'] = "Exam date cannot be in the past.";
    header("Location: exam_timetable_add.php");
    exit();
}

// ---------- Validate times ----------
$st = DateTime::createFromFormat('H:i', $start_time);
$et = DateTime::createFromFormat('H:i', $end_time);

if (!$st || !$et) {
    $_SESSION['form_error'] = "Invalid time selected.";
    header("Location: exam_timetable_add.php");
    exit();
}

if ($et <= $st) {
    $_SESSION['form_error'] = "End time must be later than start time.";
    header("Location: exam_timetable_add.php");
    exit();
}

// Server-side weekday (truth)
$exam_day = date("l", strtotime($exam_date)); // Monday, Tuesday...

// ---------- Insert using prepared statement ----------
$sql = "INSERT INTO exam_timetable
        (student_id, course_code, course_title, exam_date, exam_day, start_time, end_time, venue)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    $_SESSION['form_error'] = "Database prepare failed.";
    header("Location: exam_timetable_add.php");
    exit();
}

mysqli_stmt_bind_param(
    $stmt,
    "isssssss",
    $student_id,
    $course_code,
    $course_title,
    $exam_date,
    $exam_day,
    $start_time,
    $end_time,
    $venue
);

$ok = mysqli_stmt_execute($stmt);
$err = mysqli_stmt_error($stmt);
mysqli_stmt_close($stmt);

if ($ok) {
    // clear old values (form becomes empty only after success)
    unset($_SESSION['form_old']);
    $_SESSION['form_success'] = "Exam added successfully.";
    header("Location: exam_timetable_add.php");
    exit();
} else {
    $_SESSION['form_error'] = "Database Error: " . $err;
    header("Location: exam_timetable_add.php");
    exit();
}