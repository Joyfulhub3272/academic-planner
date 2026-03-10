<?php
session_start();
include "../config/db.php";


/* ✅ helper to go back without clearing input */
function back($msg, $login = ''){
    $qs = http_build_query([
        "error" => $msg,
        "lg"    => $login, // keep lecturer id / email
    ]);
    header("Location: lecturer_activate.php?$qs");
    exit();
}


/* ✅ only POST allowed */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    back("Invalid request");
}


$login   = trim($_POST['login'] ?? '');
$surname = trim($_POST['surname'] ?? '');


if ($login === '' || $surname === '') {
    back("All fields are required.", $login);
}




/* ===============================
   FIND LECTURER
================================ */


$sql = "SELECT id, lecturer_id, full_name, email, surname, must_change_password
        FROM lecturers
        WHERE lecturer_id=? OR email=?
        LIMIT 1";


$stmt = mysqli_prepare($conn, $sql);


if (!$stmt) {
    back("Database error. Try again.", $login);
}


mysqli_stmt_bind_param($stmt, "ss", $login, $login);
mysqli_stmt_execute($stmt);


$res  = mysqli_stmt_get_result($stmt);
$lect = mysqli_fetch_assoc($res);


mysqli_stmt_close($stmt);


if (!$lect) {
    back("Lecturer not found.", $login);
}




/* ===============================
   CHECK ACTIVATED
================================ */


if ((int)$lect['must_change_password'] !== 1) {
    back("This account is already activated. Please login.", $login);
}




/* ===============================
   CHECK SURNAME
================================ */


$dbSurname = trim((string)($lect['surname'] ?? ''));


if ($dbSurname === '' || strcasecmp($surname, $dbSurname) !== 0) {
    back("Surname is incorrect.", $login);
}


/* ===============================
   ALLOW PASSWORD SET
================================ */

$_SESSION['pending_lecturer_id']   = (int)$lect['id'];
$_SESSION['pending_lecturer_name'] = $lect['full_name'];

/* ===============================
   GO TO SET PASSWORD
================================ */

header("Location: lecturer_set_password.php");
exit();