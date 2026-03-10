<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

include "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: school_timetable_add.php?error=" . urlencode("Invalid request"));
    exit();
}

$student_id   = (int)($_SESSION['student_id'] ?? 0);

$course_code  = trim($_POST['course_code'] ?? '');
$course_title = trim($_POST['course_title'] ?? '');
$day          = trim($_POST['day'] ?? '');
$start_time   = trim($_POST['start_time'] ?? '');
$end_time     = trim($_POST['end_time'] ?? '');
$venue        = trim($_POST['venue'] ?? '');

/* ✅ Helper: redirect back with old values (prevents wipe) */
function back_with_error($msg, $old = []) {
    $q = ['error' => $msg];
    foreach ($old as $k => $v) $q[$k] = $v;
    header("Location: school_timetable_add.php?" . http_build_query($q));
    exit();
}

/* ✅ Keep old inputs (so form repopulates) */
$old = [
    'old_course_code'  => $course_code,
    'old_course_title' => $course_title,
    'old_day'          => $day,
    'old_start_time'   => $start_time,
    'old_end_time'     => $end_time,
    'old_venue'        => $venue,
];

/* ✅ Required validation */
if ($student_id <= 0 || $course_code === '' || $course_title === '' || $day === '' || $start_time === '' || $end_time === '') {
    back_with_error("Please fill in all required fields", $old);
}

/* ✅ Whitelist day */
$validDays = ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"];
if (!in_array($day, $validDays, true)) {
    back_with_error("Invalid day selected", $old);
}

/* ✅ Validate time format strictly (HH:MM) */
if (!preg_match('/^\d{2}:\d{2}$/', $start_time) || !preg_match('/^\d{2}:\d{2}$/', $end_time)) {
    back_with_error("Invalid time format", $old);
}

/* ✅ Compare times safely */
$startTs = strtotime("1970-01-01 $start_time");
$endTs   = strtotime("1970-01-01 $end_time");

if ($startTs === false || $endTs === false) {
    back_with_error("Invalid time selected", $old);
}

if ($endTs <= $startTs) {
    back_with_error("End time must be later than start time", $old);
}

/* ✅ Insert using prepared statement (safe) */
$sql = "INSERT INTO school_timetable
        (student_id, course_code, course_title, day, start_time, end_time, venue)
        VALUES (?, ?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    back_with_error("Database prepare failed", $old);
}

mysqli_stmt_bind_param(
    $stmt,
    "issssss",
    $student_id,
    $course_code,
    $course_title,
    $day,
    $start_time,
    $end_time,
    $venue
);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header("Location: school_timetable_add.php?success=1");
    exit();
}

$err = mysqli_stmt_error($stmt);
mysqli_stmt_close($stmt);
back_with_error("Database error: " . $err, $old);
