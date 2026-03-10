<?php
session_start();
include "../config/db.php";


$MAX_ATTEMPTS = 5;
$LOCK_SECONDS = 300; // 5 minutes




/* ===============================
   INIT SESSION COUNTERS
================================ */


if (!isset($_SESSION['lect_login_attempts'])) {
    $_SESSION['lect_login_attempts'] = 0;
}


if (!isset($_SESSION['lect_login_lock_until'])) {
    $_SESSION['lect_login_lock_until'] = 0;
}




/* ===============================
   HELPER → redirect back with login kept
================================ */


function back($msg, $login = '') {
    $_SESSION['lect_login_error'] = $msg;


    $qs = '';
    if ($login !== '') {
        $qs = '?lg=' . urlencode($login);
    }


    header("Location: lecturer_login.php" . $qs);
    exit();
}




/* ===============================
   LOCK CHECK
================================ */


if (time() < (int)$_SESSION['lect_login_lock_until']) {


    $remain = (int)$_SESSION['lect_login_lock_until'] - time();
    $mins = ceil($remain / 60);


    back("Too many attempts. Try again in {$mins} minute(s).");
}




/* ===============================
   INPUT
================================ */


$login = trim($_POST['login'] ?? '');
$pw    = $_POST['password'] ?? '';


if ($login === '' || $pw === '') {
    back("All fields are required.", $login);
}




/* ===============================
   FIND LECTURER
================================ */


$sql = "SELECT id, lecturer_id, full_name, password, must_change_password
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




/* ===============================
   FAIL ATTEMPT HELPER
================================ */


function fail_attempt($MAX_ATTEMPTS, $LOCK_SECONDS, $login) {


    $_SESSION['lect_login_attempts'] =
        (int)$_SESSION['lect_login_attempts'] + 1;


    if ((int)$_SESSION['lect_login_attempts'] >= $MAX_ATTEMPTS) {


        $_SESSION['lect_login_lock_until'] =
            time() + $LOCK_SECONDS;


        $_SESSION['lect_login_error'] =
            "Too many attempts. Try again in 5 minutes.";


    } else {


        $_SESSION['lect_login_error'] =
            "Invalid login details.";
    }


    header("Location: lecturer_login.php?lg=" . urlencode($login));
    exit();
}




if (!$lect) {
    fail_attempt($MAX_ATTEMPTS, $LOCK_SECONDS, $login);
}




/* ===============================
   NOT ACTIVATED
================================ */


if ((int)$lect['must_change_password'] === 1) {


    $_SESSION['lect_login_error'] =
        "Account not activated yet. Please activate first.";


    header("Location: lecturer_activate.php?lg=" . urlencode($login));
    exit();
}




/* ===============================
   PASSWORD CHECK
================================ */


if (!password_verify($pw, (string)$lect['password'])) {


    fail_attempt($MAX_ATTEMPTS, $LOCK_SECONDS, $login);
}




/* ===============================
   SUCCESS
================================ */


$_SESSION['lect_login_attempts'] = 0;
$_SESSION['lect_login_lock_until'] = 0;


session_regenerate_id(true);


$_SESSION['lecturer_db_id'] = (int)$lect['id'];
$_SESSION['lecturer_code']  = $lect['lecturer_id'];
$_SESSION['lecturer_name']  = $lect['full_name'];




header("Location: lecturer_dashboard.php");
exit();