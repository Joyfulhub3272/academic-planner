<?php
session_start();
if (!isset($_SESSION['student_id'])) {
  header("Location: ../auth/student_login.php");
  exit();
}

include "../config/db.php";

$student_id = (int)($_SESSION['student_id'] ?? 0);
$id         = (int)($_GET['id'] ?? 0);

if ($student_id <= 0 || $id <= 0) {
  header("Location: personal_timetable_full.php?error=" . urlencode("Invalid request."));
  exit();
}

/* ✅ Delete securely (prepared statement) */
$stmt = mysqli_prepare($conn, "DELETE FROM personal_timetable WHERE id=? AND student_id=? LIMIT 1");
if (!$stmt) {
  header("Location: personal_timetable_full.php?error=" . urlencode("Database error. Please try again."));
  exit();
}

mysqli_stmt_bind_param($stmt, "ii", $id, $student_id);
mysqli_stmt_execute($stmt);

$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($affected > 0) {
  header("Location: personal_timetable_full.php?success=deleted");
  exit();
}

/* If nothing deleted, it means wrong id or not your record */
header("Location: personal_timetable_full.php?error=" . urlencode("Record not found or already deleted."));
exit();
