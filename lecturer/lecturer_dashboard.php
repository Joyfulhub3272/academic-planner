<?php
session_start();
include "lecturer_auth.php";
include "../config/db.php";


function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }


$lecturer_db_id = (int)($_SESSION['lecturer_db_id'] ?? 0);
$name = $_SESSION['lecturer_name'] ?? 'Lecturer';


$filter = $_GET['filter'] ?? 'all';
$urg    = $_GET['urg'] ?? 'all';
$q      = trim($_GET['q'] ?? '');


$sql = "
  SELECT id, department, level, urgency, message, link, created_at, expires_at,
         CASE WHEN expires_at > NOW() THEN 'Active' ELSE 'Expired' END AS status
  FROM notifications
  WHERE lecturer_id = ?
";


$params = [$lecturer_db_id];
$types  = "i";


if ($filter === 'active') {
  $sql .= " AND expires_at > NOW() ";
} elseif ($filter === 'expired') {
  $sql .= " AND expires_at <= NOW() ";
}


if ($urg === 'Normal' || $urg === 'Urgent') {
  $sql .= " AND urgency = ? ";
  $params[] = $urg;
  $types .= "s";
}


if ($q !== '') {
  $sql .= " AND message LIKE ? ";
  $params[] = "%$q%";
  $types .= "s";
}


$sql .= " ORDER BY created_at DESC LIMIT 50 ";


$rows = [];
$stmt = mysqli_prepare($conn, $sql);


if($stmt){
  mysqli_stmt_bind_param($stmt, $types, ...$params);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);
  while($r = mysqli_fetch_assoc($res)) $rows[] = $r;
  mysqli_stmt_close($stmt);
}


$total = 0; $active = 0; $expired = 0;


$cstmt = mysqli_prepare($conn, "
  SELECT
    COUNT(*) AS total,
    SUM(CASE WHEN expires_at > NOW() THEN 1 ELSE 0 END) AS active,
    SUM(CASE WHEN expires_at <= NOW() THEN 1 ELSE 0 END) AS expired
  FROM notifications
  WHERE lecturer_id = ?
");


if($cstmt){
  mysqli_stmt_bind_param($cstmt, "i", $lecturer_db_id);
  mysqli_stmt_execute($cstmt);
  $cres = mysqli_stmt_get_result($cstmt);
  if($c = mysqli_fetch_assoc($cres)){
    $total = (int)$c['total'];
    $active = (int)$c['active'];
    $expired = (int)$c['expired'];
  }
  mysqli_stmt_close($cstmt);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lecturer Dashboard</title>


<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>


<body>


<!-- ✅ Navbar (same style as student) -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold" href="../index.php">Academic Planner</a>


    <div class="ms-auto d-flex gap-2">
      <a class="btn btn-sm btn-outline-light" href="notification_add.php">Post</a>
      <a class="btn btn-sm btn-warning" href="lecturer_logout.php">Logout</a>
    </div>
  </div>
</nav>


<div class="container ap-page">


  <!-- Header -->
  <div class="card shadow-sm ap-fade-in mb-3">
    <div class="card-body">
      <h4 class="mb-1">Hi 👋 <?php echo e($name); ?></h4>
      <div class="text-muted small">Notifications Dashboard</div>
    </div>
  </div>




  <!-- Summary -->
  <div class="row g-3 mb-3">


    <div class="col-md-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="text-muted small">Total</div>
          <div class="fs-4 fw-bold"><?php echo $total; ?></div>
        </div>
      </div>
    </div>


    <div class="col-md-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="text-muted small">Active</div>
          <div class="fs-4 fw-bold"><?php echo $active; ?></div>
        </div>
      </div>
    </div>


    <div class="col-md-4">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="text-muted small">Expired</div>
          <div class="fs-4 fw-bold"><?php echo $expired; ?></div>
        </div>
      </div>
    </div>


  </div>




  <!-- Filters -->
  <div class="card shadow-sm mb-3">
    <div class="card-body">


      <form class="row g-2" method="get">


        <div class="col-md-4">
          <input
            type="text"
            name="q"
            class="form-control"
            placeholder="Search..."
            value="<?php echo e($q); ?>">
        </div>


        <div class="col-md-3">
          <select name="filter" class="form-select">
            <option value="all"    <?php if($filter==='all') echo 'selected'; ?>>All</option>
            <option value="active" <?php if($filter==='active') echo 'selected'; ?>>Active</option>
            <option value="expired"<?php if($filter==='expired') echo 'selected'; ?>>Expired</option>
          </select>
        </div>


        <div class="col-md-3">
          <select name="urg" class="form-select">
            <option value="all" <?php if($urg==='all') echo 'selected'; ?>>Urgency</option>
            <option value="Normal" <?php if($urg==='Normal') echo 'selected'; ?>>Normal</option>
            <option value="Urgent" <?php if($urg==='Urgent') echo 'selected'; ?>>Urgent</option>
          </select>
        </div>


        <div class="col-md-2">
          <button class="btn btn-primary w-100">Apply</button>
        </div>


      </form>


    </div>
  </div>




  <!-- Table -->
  <div class="card shadow-sm">
    <div class="card-body">


      <h5 class="mb-3">My Notifications</h5>


      <?php if(count($rows) === 0): ?>


        <div class="alert alert-info mb-0">
          No notifications found.
        </div>


      <?php else: ?>


        <div class="table-responsive">


          <table class="table table-bordered table-striped align-middle">


            <thead>
            <tr>
              <th>Status</th>
              <th>Target</th>
              <th>Urgency</th>
              <th>Message</th>
              <th>Link</th>
              <th>Posted</th>
              <th>Expires</th>
            </tr>
            </thead>


            <tbody>


            <?php foreach($rows as $n): ?>


              <?php
              $status = $n['status'];
              $badge  = ($status === 'Active') ? 'success' : 'secondary';
              $msg = $n['message'];
              $short = strlen($msg) > 80 ? substr($msg,0,80).'...' : $msg;
              ?>


              <tr>


                <td>
                  <span class="badge bg-<?php echo $badge; ?>">
                    <?php echo e($status); ?>
                  </span>
                </td>


                <td>
                  <?php echo e($n['level']); ?> /
                  <?php echo e($n['department']); ?>
                </td>


                <td><?php echo e($n['urgency']); ?></td>


                <td title="<?php echo e($msg); ?>">
                  <?php echo e($short); ?>
                </td>


                <td>


                  <?php if(!empty($n['link'])): ?>


                    <a
                      class="btn btn-sm btn-outline-primary"
                      href="<?php echo e($n['link']); ?>"
                      target="_blank">
                      Open
                    </a>


                  <?php else: ?>


                    -


                  <?php endif; ?>


                </td>


                <td><?php echo e($n['created_at']); ?></td>
                <td><?php echo e($n['expires_at']); ?></td>


              </tr>


            <?php endforeach; ?>


            </tbody>


          </table>


        </div>


      <?php endif; ?>


    </div>
  </div>


</div>
</body>
</html>