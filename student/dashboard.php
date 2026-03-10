<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: ../auth/student_login.php");
    exit();
}

include "../config/db.php";

$student_id  = (int)$_SESSION['student_id'];
$first_name  = $_SESSION['first_name'] ?? 'Student';

// ---- Fetch department + level (SESSION fallback to DB) ----
$department  = $_SESSION['department'] ?? '';
$level       = $_SESSION['level'] ?? '';

if ($department === '' || $level === '') {
    $q = mysqli_prepare($conn, "SELECT department, level, first_name FROM students WHERE id=? LIMIT 1");
    if ($q) {
        mysqli_stmt_bind_param($q, "i", $student_id);
        mysqli_stmt_execute($q);
        $r = mysqli_stmt_get_result($q);
        if ($row = mysqli_fetch_assoc($r)) {
            $department = $row['department'] ?? '';
            $level = $row['level'] ?? '';
            if (!empty($row['first_name'])) $first_name = $row['first_name'];

            $_SESSION['department'] = $department;
            $_SESSION['level'] = $level;
            $_SESSION['first_name'] = $first_name;
        }
        mysqli_stmt_close($q);
    }
}

// Helper escape
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * ✅ SAFE URL NORMALIZER
 */
function safe_url($url) {
    $url = trim((string)$url);
    if ($url === '') return '';
    $url = preg_replace('/[\x00-\x1F\x7F\s]+/u', '', $url);

    if (strpos($url, '//') === 0) $url = 'https:' . $url;
    if (preg_match('/^www\./i', $url)) $url = 'https://' . $url;

    if (!preg_match('#^[a-zA-Z][a-zA-Z0-9+\-.]*://#', $url)) {
        $url = 'https://' . $url;
    }

    $parts = @parse_url($url);
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) return '';

    $scheme = strtolower($parts['scheme']);
    if ($scheme !== 'http' && $scheme !== 'https') return '';

    if (!filter_var($url, FILTER_VALIDATE_URL)) return '';
    return $url;
}

// Current tab
$tab = $_GET['tab'] ?? 'lecturer'; // lecturer | deadlines | print

// --------------------------------------------------
// Lecturer Updates (non-expired only)
// --------------------------------------------------
$searchLect = trim($_GET['q'] ?? '');
$lecturerUpdates = [];

$deptVariants = [];
$deptRaw = trim((string)$department);

if ($deptRaw !== '') {
    $deptVariants[] = $deptRaw;

    if (strtolower($deptRaw) === 'swd' || stripos($deptRaw, 'software') !== false) {
        $deptVariants[] = 'SWD';
        $deptVariants[] = 'Software & Web Development (SWD)';
        $deptVariants[] = 'Software and Web Development (SWD)';
    } elseif (strtolower($deptRaw) === 'ncc' || stripos($deptRaw, 'network') !== false) {
        $deptVariants[] = 'NCC';
        $deptVariants[] = 'Networking & Cloud Computing (NCC)';
        $deptVariants[] = 'Networking and Cloud Computing (NCC)';
    } elseif (stripos($deptRaw, 'computer') !== false) {
        $deptVariants[] = 'Computer Science';
    }
}
$deptVariants = array_values(array_unique($deptVariants));

$sql = "
SELECT 
    n.id,
    n.message,
    n.urgency,
    n.expires_at,
    n.link,
    n.created_at,
    l.full_name AS lecturer_name
FROM notifications n
JOIN lecturers l ON l.id = n.lecturer_id
WHERE n.expires_at > NOW()
  AND LOWER(n.level) = LOWER(?)
";

$params = [$level];
$types  = "s";

if (count($deptVariants) > 0) {
    $placeholders = implode(',', array_fill(0, count($deptVariants), '?'));
    $sql .= " AND LOWER(n.department) IN ($placeholders) ";
    foreach ($deptVariants as $dv) {
        $params[] = strtolower($dv);
        $types .= "s";
    }
} else {
    $sql .= " AND 1=0 ";
}

if ($searchLect !== '') {
    $sql .= " AND (l.full_name LIKE ? OR n.message LIKE ?)";
    $params[] = "%$searchLect%";
    $params[] = "%$searchLect%";
    $types   .= "ss";
}

$sql .= " ORDER BY n.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) $lecturerUpdates[] = $row;
    mysqli_stmt_close($stmt);
}

// --------------------------------------------------
// Deadlines
// --------------------------------------------------
$deadlineFilter = $_GET['dtype'] ?? 'All'; // All | Exam | Test | Assignment | Practical
$deadlineSearch = trim($_GET['dsearch'] ?? '');
$deadlines = [];

function fetchRows($conn, $sql, $types, $params) {
    $data = [];
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) $data[] = $row;
        mysqli_stmt_close($stmt);
    }
    return $data;
}

$examSql = "
SELECT 
  'Exam' AS type,
  course_code,
  course_title,
  exam_date AS due_date,
  exam_day  AS due_day,
  start_time,
  end_time,
  venue,
  NULL AS notes
FROM exam_timetable
WHERE student_id = ?
";
$examParams = [$student_id];
$examTypes = "i";

if ($deadlineSearch !== '') {
    $examSql .= " AND (course_code LIKE ? OR course_title LIKE ?)";
    $examParams[] = "%$deadlineSearch%";
    $examParams[] = "%$deadlineSearch%";
    $examTypes .= "ss";
}
$deadlines = array_merge($deadlines, fetchRows($conn, $examSql, $examTypes, $examParams));

$taskSql = "
SELECT
  type,
  course_code,
  course_title,
  deadline_date AS due_date,
  deadline_day  AS due_day,
  start_time,
  end_time,
  NULL AS venue,
  notes
FROM tests_assignments
WHERE student_id = ?
";
$taskParams = [$student_id];
$taskTypes = "i";

if ($deadlineFilter !== 'All' && in_array($deadlineFilter, ['Test','Assignment','Practical'], true)) {
    $taskSql .= " AND LOWER(type) = LOWER(?)";
    $taskParams[] = $deadlineFilter;
    $taskTypes .= "s";
}

if ($deadlineSearch !== '') {
    $taskSql .= " AND (course_code LIKE ? OR course_title LIKE ?)";
    $taskParams[] = "%$deadlineSearch%";
    $taskParams[] = "%$deadlineSearch%";
    $taskTypes .= "ss";
}

$taskRowsFetched = fetchRows($conn, $taskSql, $taskTypes, $taskParams);
foreach ($taskRowsFetched as $row) {
    $row['type'] = ucfirst(strtolower($row['type']));
    $deadlines[] = $row;
}

if ($deadlineFilter === 'Exam') {
    $deadlines = array_values(array_filter($deadlines, fn($d) => ($d['type'] ?? '') === 'Exam'));
} elseif ($deadlineFilter !== 'All') {
    $deadlines = array_values(array_filter($deadlines, fn($d) => ($d['type'] ?? '') === $deadlineFilter));
}

$today = date('Y-m-d');

$filtered = [];
foreach ($deadlines as $d) {
    $due = $d['due_date'] ?? '';
    if ($due === '') continue;

    $diffDays = (strtotime($today) - strtotime($due)) / 86400;
    if ($diffDays > 7) continue;

    if ($due < $today) $d['status'] = 'Overdue';
    elseif ($due === $today) $d['status'] = 'Today';
    else {
        $futureDiff = (strtotime($due) - strtotime($today)) / 86400;
        $d['status'] = ($futureDiff <= 3) ? 'Upcoming' : 'Later';
    }

    $filtered[] = $d;
}
$deadlines = $filtered;

usort($deadlines, function($a, $b) {
    return strcmp($a['due_date'], $b['due_date']);
});

$lectCount = count($lecturerUpdates);
$dueSoon = 0; $overdue = 0;
foreach ($deadlines as $d) {
    if (($d['status'] ?? '') === 'Upcoming' || ($d['status'] ?? '') === 'Today') $dueSoon++;
    if (($d['status'] ?? '') === 'Overdue') $overdue++;
}

// --------------------------------------------------
// Print Tab Data
// --------------------------------------------------
$printType = $_GET['print'] ?? 'all'; // all | school | personal | exam | tasks

$schoolRows = [];
$personalRows = [];
$examRows = [];
$taskRows = [];

if ($tab === 'print') {

    if ($printType === 'all' || $printType === 'school') {
        $schoolRows = fetchRows(
            $conn,
            "SELECT day, start_time, end_time, course_code, course_title, venue
             FROM school_timetable
             WHERE student_id=?
             ORDER BY FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), start_time ASC",
            "i",
            [$student_id]
        );
    }

    if ($printType === 'all' || $printType === 'personal') {
        $personalRows = fetchRows(
            $conn,
            "SELECT day, start_time, end_time, activity_title, notes
             FROM personal_timetable
             WHERE student_id=?
             ORDER BY FIELD(day,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), start_time ASC",
            "i",
            [$student_id]
        );
    }

    if ($printType === 'all' || $printType === 'exam') {
        $examRows = fetchRows(
            $conn,
            "SELECT exam_date, exam_day, start_time, end_time, course_code, course_title, venue
             FROM exam_timetable
             WHERE student_id=?
             ORDER BY exam_date ASC, start_time ASC",
            "i",
            [$student_id]
        );
    }

    if ($printType === 'all' || $printType === 'tasks') {
        $taskRows = fetchRows(
            $conn,
            "SELECT type, deadline_date, deadline_day, start_time, end_time, course_code, course_title, notes
             FROM tests_assignments
             WHERE student_id=?
             ORDER BY deadline_date ASC, start_time ASC",
            "i",
            [$student_id]
        );
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Student Dashboard</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- ✅ Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <!-- ✅ Your global theme -->
  <link rel="stylesheet" href="../assets/css/style.css">

  <style>
    @media print {
      .no-print { display:none !important; }
      body { background:#fff !important; }
      .card { box-shadow:none !important; border:1px solid #ddd !important; }
      .table { font-size: 12px; }
    }

    /* small pro touches */
    .ap-iconbox{
      width:44px; height:44px;
      border-radius:14px;
      display:flex; align-items:center; justify-content:center;
      background: rgba(42,168,255,.12);
      font-size: 1.2rem;
    }
    .ap-stat{
      display:flex; gap:12px; align-items:center;
    }
    .ap-tabs .nav-link{
      font-weight:800;
      border-radius: 14px 14px 0 0;
    }
    .ap-muted{ color: var(--ap-muted); }
  </style>
</head>

<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark no-print">
  <div class="container">
    <a class="navbar-brand fw-bold" href="homepage.php">Academic Planner</a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#dashMenu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="dashMenu">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item"><a class="nav-link" href="homepage.php">Home</a></li>
        <li class="nav-item"><a class="nav-link active" href="dashboard.php">Dashboard</a></li>
        <li class="nav-item ms-lg-3"><a class="btn btn-sm btn-warning" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container ap-page">

  <!-- Header -->
  <div class="card shadow-sm mb-3 ap-fade-in">
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
      <div>
        <h4 class="ap-title mb-1">Welcome, <?php echo e($first_name); ?> 👋</h4>
        <div class="ap-subtitle">
          <?php echo e($department ?: ''); ?> <?php echo ($department && $level) ? '•' : ''; ?> <?php echo e($level ?: ''); ?>
        </div>
      </div>

      <div class="d-flex gap-2 no-print">
        <a class="btn btn-outline-dark" href="?tab=print">
          <i class="bi bi-printer me-1"></i> Print
        </a>
      </div>
    </div>
  </div>

  <!-- Summary cards -->
  <div class="row g-3 no-print ap-fade-in">
    <div class="col-md-4">
      <div class="card shadow-sm h-100">
        <div class="card-body ap-stat">
          <div class="ap-iconbox"><i class="bi bi-megaphone"></i></div>
          <div>
            <div class="ap-muted small">Lecturer Updates</div>
            <div class="fs-4 fw-bold"><?php echo (int)$lectCount; ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card shadow-sm h-100">
        <div class="card-body ap-stat">
          <div class="ap-iconbox"><i class="bi bi-calendar-check"></i></div>
          <div>
            <div class="ap-muted small">Due Soon</div>
            <div class="fs-4 fw-bold"><?php echo (int)$dueSoon; ?></div>
            <div class="ap-muted small">Today + next 3 days</div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-md-4">
      <div class="card shadow-sm h-100">
        <div class="card-body ap-stat">
          <div class="ap-iconbox"><i class="bi bi-exclamation-triangle"></i></div>
          <div>
            <div class="ap-muted small">Overdue</div>
            <div class="fs-4 fw-bold"><?php echo (int)$overdue; ?></div>
            <div class="ap-muted small">Hidden after 7 days</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Tabs -->
  <ul class="nav nav-tabs mt-4 no-print ap-tabs">
    <li class="nav-item">
      <a class="nav-link <?php echo ($tab==='lecturer')?'active':''; ?>" href="?tab=lecturer">
        <i class="bi bi-megaphone me-1"></i> Lecturer Updates
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?php echo ($tab==='deadlines')?'active':''; ?>" href="?tab=deadlines">
        <i class="bi bi-alarm me-1"></i> Deadline Reminders
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?php echo ($tab==='print')?'active':''; ?>" href="?tab=print">
        <i class="bi bi-printer me-1"></i> Print
      </a>
    </li>
  </ul>

  <!-- Lecturer Updates -->
  <?php if ($tab === 'lecturer'): ?>
    <div class="card shadow-sm mt-3 ap-fade-in">
      <div class="card-body">

        <form class="row g-2 mb-3 no-print" method="get">
          <input type="hidden" name="tab" value="lecturer">
          <div class="col-md-8">
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-search"></i></span>
              <input type="text" name="q" class="form-control" placeholder="Search lecturer updates..." value="<?php echo e($searchLect); ?>">
            </div>
          </div>
          <div class="col-md-4">
            <button class="btn btn-primary w-100" type="submit">
              <i class="bi bi-funnel me-1"></i> Search
            </button>
          </div>
        </form>

        <?php if (count($lecturerUpdates) === 0): ?>
          <div class="alert alert-info mb-0">
            No lecturer updates for your department/level right now.
          </div>
        <?php else: ?>
          <div class="row g-3">
            <?php foreach ($lecturerUpdates as $n): ?>
              <?php
                $isUrgent = (strtolower($n['urgency'] ?? '') === 'urgent');
                $safeLink = safe_url($n['link'] ?? '');
              ?>
              <div class="col-md-6">
                <div class="card shadow-sm h-100 <?php echo $isUrgent ? 'border-danger' : ''; ?>">
                  <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                      <div class="fw-bold">
                        <i class="bi bi-person-badge me-1"></i>
                        <?php echo e($n['lecturer_name']); ?>
                      </div>
                      <?php if ($isUrgent): ?>
                        <span class="badge bg-danger"><i class="bi bi-exclamation-circle me-1"></i> URGENT</span>
                      <?php else: ?>
                        <span class="badge text-bg-light">Update</span>
                      <?php endif; ?>
                    </div>

                    <div class="mb-3"><?php echo nl2br(e($n['message'])); ?></div>

                    <div class="small text-muted">
                      <i class="bi bi-clock me-1"></i> <?php echo e($n['created_at']); ?>
                      <span class="mx-2">•</span>
                      <i class="bi bi-hourglass-split me-1"></i> Expires: <?php echo e($n['expires_at']); ?>
                    </div>

                    <?php if ($safeLink !== ''): ?>
                      <div class="mt-3">
                        <a class="btn btn-sm btn-outline-primary" href="<?php echo e($safeLink); ?>" target="_blank" rel="noopener noreferrer">
                          <i class="bi bi-link-45deg me-1"></i> Attachment / More Info
                        </a>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="text-muted small mt-3">
            Updates disappear after expiry date (not deleted).
          </div>
        <?php endif; ?>

      </div>
    </div>
  <?php endif; ?>

  <!-- Deadlines -->
  <?php if ($tab === 'deadlines'): ?>
    <div class="card shadow-sm mt-3 ap-fade-in">
      <div class="card-body">

        <form class="row g-2 mb-3 no-print" method="get">
          <input type="hidden" name="tab" value="deadlines">
          <div class="col-md-3">
            <select name="dtype" class="form-select">
              <?php
                $opts = ['All','Exam','Test','Assignment','Practical'];
                foreach ($opts as $o) {
                  $sel = ($deadlineFilter === $o) ? 'selected' : '';
                  echo "<option value='".e($o)."' $sel>".e($o)."</option>";
                }
              ?>
            </select>
          </div>
          <div class="col-md-6">
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-search"></i></span>
              <input type="text" name="dsearch" class="form-control" placeholder="Search course code/title..." value="<?php echo e($deadlineSearch); ?>">
            </div>
          </div>
          <div class="col-md-3">
            <button class="btn btn-primary w-100" type="submit">
              <i class="bi bi-funnel me-1"></i> Filter
            </button>
          </div>
        </form>

        <?php if (count($deadlines) === 0): ?>
          <div class="alert alert-info mb-0">No deadlines found (older overdue items are hidden).</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
              <thead>
                <tr>
                  <th>Status</th>
                  <th>Type</th>
                  <th>Course</th>
                  <th>Date</th>
                  <th>Day</th>
                  <th>Time</th>
                  <th>Venue/Notes</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($deadlines as $d): ?>
                  <?php
                    $badge = 'secondary';
                    if (($d['status'] ?? '') === 'Overdue') $badge='danger';
                    if (($d['status'] ?? '') === 'Today') $badge='warning';
                    if (($d['status'] ?? '') === 'Upcoming') $badge='primary';
                    if (($d['status'] ?? '') === 'Later') $badge='secondary';

                    $course = trim(($d['course_code'] ?? '') . ' • ' . ($d['course_title'] ?? ''));
                  ?>
                  <tr>
                    <td><span class="badge bg-<?php echo e($badge); ?>"><?php echo e($d['status']); ?></span></td>
                    <td><?php echo e($d['type']); ?></td>
                    <td><?php echo e($course); ?></td>
                    <td><?php echo e($d['due_date']); ?></td>
                    <td><?php echo e($d['due_day'] ?? ''); ?></td>
                    <td><?php echo e(substr((string)$d['start_time'],0,5)); ?> - <?php echo e(substr((string)$d['end_time'],0,5)); ?></td>
                    <td><?php
                      $vn = $d['venue'] ?? '';
                      $nt = $d['notes'] ?? '';
                      echo e($vn !== '' ? $vn : $nt);
                    ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

      </div>
    </div>
  <?php endif; ?>

  <!-- Print -->
  <?php if ($tab === 'print'): ?>
    <div class="card shadow-sm mt-3 ap-fade-in">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center no-print flex-wrap gap-2">
          <div>
            <h5 class="mb-0"><i class="bi bi-printer me-1"></i> Print / Save as PDF</h5>
            <small class="text-muted">Choose what to print, then click the button.</small>
          </div>
          <button class="btn btn-success" onclick="window.print()">
            <i class="bi bi-file-earmark-pdf me-1"></i> Print / Save PDF
          </button>
        </div>

        <hr class="no-print">

        <div class="no-print d-flex flex-wrap gap-2 mb-3">
          <a class="btn btn-outline-dark btn-sm" href="?tab=print&print=all">All</a>
          <a class="btn btn-outline-dark btn-sm" href="?tab=print&print=school">School</a>
          <a class="btn btn-outline-dark btn-sm" href="?tab=print&print=personal">Personal</a>
          <a class="btn btn-outline-dark btn-sm" href="?tab=print&print=exam">Exam</a>
          <a class="btn btn-outline-dark btn-sm" href="?tab=print&print=tasks">Tasks</a>
        </div>

        <?php if ($printType === 'all' || $printType === 'school'): ?>
          <h5 class="mt-3">School Timetable</h5>
          <?php if (count($schoolRows) === 0): ?>
            <div class="text-muted">No school timetable records.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-bordered">
                <thead><tr><th>Day</th><th>Time</th><th>Course Code</th><th>Course Title</th><th>Venue</th></tr></thead>
                <tbody>
                <?php foreach($schoolRows as $r): ?>
                  <tr>
                    <td><?php echo e($r['day']); ?></td>
                    <td><?php echo e(substr($r['start_time'],0,5)); ?> - <?php echo e(substr($r['end_time'],0,5)); ?></td>
                    <td><?php echo e($r['course_code']); ?></td>
                    <td><?php echo e($r['course_title']); ?></td>
                    <td><?php echo e($r['venue'] ?? ''); ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        <?php endif; ?>

        <?php if ($printType === 'all' || $printType === 'personal'): ?>
          <h5 class="mt-4">Personal Timetable</h5>
          <?php if (count($personalRows) === 0): ?>
            <div class="text-muted">No personal timetable records.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-bordered">
                <thead><tr><th>Day</th><th>Time</th><th>Activity</th><th>Notes</th></tr></thead>
                <tbody>
                <?php foreach($personalRows as $r): ?>
                  <tr>
                    <td><?php echo e($r['day']); ?></td>
                    <td><?php echo e(substr($r['start_time'],0,5)); ?> - <?php echo e(substr($r['end_time'],0,5)); ?></td>
                    <td><?php echo e($r['activity_title']); ?></td>
                    <td><?php echo e($r['notes'] ?? ''); ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        <?php endif; ?>

        <?php if ($printType === 'all' || $printType === 'exam'): ?>
          <h5 class="mt-4">Exam Timetable</h5>
          <?php if (count($examRows) === 0): ?>
            <div class="text-muted">No exam timetable records.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-bordered">
                <thead><tr><th>Date</th><th>Day</th><th>Time</th><th>Course Code</th><th>Course Title</th><th>Venue</th></tr></thead>
                <tbody>
                <?php foreach($examRows as $r): ?>
                  <tr>
                    <td><?php echo e($r['exam_date']); ?></td>
                    <td><?php echo e($r['exam_day']); ?></td>
                    <td><?php echo e(substr($r['start_time'],0,5)); ?> - <?php echo e(substr($r['end_time'],0,5)); ?></td>
                    <td><?php echo e($r['course_code']); ?></td>
                    <td><?php echo e($r['course_title']); ?></td>
                    <td><?php echo e($r['venue'] ?? ''); ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        <?php endif; ?>

        <?php if ($printType === 'all' || $printType === 'tasks'): ?>
          <h5 class="mt-4">Tests / Assignments / Practicals</h5>
          <?php if (count($taskRows) === 0): ?>
            <div class="text-muted">No tasks records.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-bordered">
                <thead><tr><th>Type</th><th>Date</th><th>Day</th><th>Time</th><th>Course Code</th><th>Course Title</th><th>Notes</th></tr></thead>
                <tbody>
                <?php foreach($taskRows as $r): ?>
                  <tr>
                    <td><?php echo e($r['type']); ?></td>
                    <td><?php echo e($r['deadline_date']); ?></td>
                    <td><?php echo e($r['deadline_day']); ?></td>
                    <td><?php echo e(substr($r['start_time'],0,5)); ?> - <?php echo e(substr($r['end_time'],0,5)); ?></td>
                    <td><?php echo e($r['course_code']); ?></td>
                    <td><?php echo e($r['course_title']); ?></td>
                    <td><?php echo e($r['notes'] ?? ''); ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        <?php endif; ?>

      </div>
    </div>
  <?php endif; ?>

  <!-- Footer -->
  <div class="text-center text-muted small mt-5">
    © <?php echo date("Y"); ?> Academic Planner — Student Dashboard
  </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
