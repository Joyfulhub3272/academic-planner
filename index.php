<?php
// index.php (Landing Page)
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Academic Planner</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    :root{
      --sky1:#6fd3ff;      /* sky blue */
      --sky2:#2aa8ff;      /* brighter blue */
      --night1:#081a3a;    /* night sky */
      --night2:#020818;    /* deep night */
      --card:#ffffffd9;    /* glass white */
      --text:#0b1220;
    }

    /* Full height + remove white gap */
    html, body { height:100%; }
    body{
      margin:0;
      color:var(--text);
      overflow-x:hidden;
      font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      background: var(--night2);
    }

    /* Background: sky -> night gradient */
    .bg-wrap{
      position:relative;
      min-height:100vh;
      width:100%;
      overflow:hidden;
      background:
        radial-gradient(1200px 700px at 20% 20%, #ffffff55 0%, #ffffff00 55%),
        linear-gradient(135deg, var(--sky1) 0%, var(--sky2) 30%, var(--night1) 70%, var(--night2) 100%);
      animation: bgShift 18s ease-in-out infinite alternate;
    }

    /* PRO: subtle gradient motion */
    @keyframes bgShift{
      0% { filter: hue-rotate(0deg) saturate(1); }
      100% { filter: hue-rotate(-6deg) saturate(1.05); }
    }

    /* Stars layer (small stars) */
    .bg-wrap::before{
      content:"";
      position:absolute; inset:0;
      background-image:
        radial-gradient(1px 1px at 8% 12%,  #ffffffcc 50%, transparent 52%),
        radial-gradient(1px 1px at 14% 38%, #ffffffaa 50%, transparent 52%),
        radial-gradient(1px 1px at 22% 70%, #ffffffbb 50%, transparent 52%),
        radial-gradient(1px 1px at 30% 18%, #ffffffcc 50%, transparent 52%),
        radial-gradient(1px 1px at 38% 42%, #ffffffaa 50%, transparent 52%),
        radial-gradient(1px 1px at 46% 10%, #ffffffcc 50%, transparent 52%),
        radial-gradient(1px 1px at 52% 78%, #ffffffaa 50%, transparent 52%),
        radial-gradient(1px 1px at 60% 22%, #ffffffbb 50%, transparent 52%),
        radial-gradient(1px 1px at 66% 55%, #ffffffaa 50%, transparent 52%),
        radial-gradient(1px 1px at 72% 14%, #ffffffcc 50%, transparent 52%),
        radial-gradient(1px 1px at 78% 80%, #ffffffaa 50%, transparent 52%),
        radial-gradient(1px 1px at 84% 32%, #ffffffbb 50%, transparent 52%),
        radial-gradient(1px 1px at 90% 12%, #ffffffcc 50%, transparent 52%),
        radial-gradient(1px 1px at 92% 68%, #ffffffaa 50%, transparent 52%),
        radial-gradient(1px 1px at 10% 88%, #ffffffaa 50%, transparent 52%),
        radial-gradient(1px 1px at 40% 90%, #ffffffaa 50%, transparent 52%),
        radial-gradient(1px 1px at 58% 92%, #ffffffaa 50%, transparent 52%),
        radial-gradient(1px 1px at 88% 90%, #ffffffaa 50%, transparent 52%);
      opacity:0.55;
      pointer-events:none;
      z-index:0;

      /* PRO: float + tiny twinkle */
      animation: floatStars 18s ease-in-out infinite, twinkle 5.5s ease-in-out infinite;
    }

    /* Stars dust layer (very tiny stars) */
    .stars-dust{
      position:absolute;
      inset:0;
      z-index:0;
      pointer-events:none;
      opacity:.32;
      background-image:
        radial-gradient(.7px .7px at 12% 20%, #ffffffcc 50%, transparent 52%),
        radial-gradient(.7px .7px at 18% 60%, #ffffffaa 50%, transparent 52%),
        radial-gradient(.7px .7px at 28% 32%, #ffffffcc 50%, transparent 52%),
        radial-gradient(.7px .7px at 36% 75%, #ffffffaa 50%, transparent 52%),
        radial-gradient(.7px .7px at 44% 18%, #ffffffcc 50%, transparent 52%),
        radial-gradient(.7px .7px at 58% 40%, #ffffffaa 50%, transparent 52%),
        radial-gradient(.7px .7px at 64% 70%, #ffffffcc 50%, transparent 52%),
        radial-gradient(.7px .7px at 76% 28%, #ffffffaa 50%, transparent 52%),
        radial-gradient(.7px .7px at 82% 55%, #ffffffcc 50%, transparent 52%),
        radial-gradient(.7px .7px at 94% 22%, #ffffffaa 50%, transparent 52%);
      animation: floatStars 26s ease-in-out infinite reverse, twinkle 7.5s ease-in-out infinite;
    }

    /* Soft clouds/glow */
    .bg-wrap::after{
      content:"";
      position:absolute; inset:-20%;
      background:
        radial-gradient(600px 280px at 25% 40%, #ffffff35 0%, transparent 60%),
        radial-gradient(600px 300px at 75% 55%, #ffffff25 0%, transparent 65%);
      filter: blur(7px);
      pointer-events:none;
      z-index:0;
    }

    /* Star float + twinkle */
    @keyframes floatStars {
      0%   { transform: translateY(0px); }
      50%  { transform: translateY(-6px); }
      100% { transform: translateY(0px); }
    }
    @keyframes twinkle {
      0%, 100% { opacity: .52; }
      50% { opacity: .72; }
    }

    /* Navbar */
    .navbar-glass{
      background: #ffffff2e !important;
      backdrop-filter: blur(10px);
      border-bottom: 1px solid #ffffff33;
      position:relative;
      z-index:3;
    }

    /* Hero */
    .hero{
      position:relative;
      z-index:2;
      padding-top: 5rem;
      padding-bottom: 4rem;
    }

    /* Faint student image BEHIND LEFT TEXT only (PATH UNCHANGED) */
    .hero-left{
      position:relative;
      border-radius: 22px;
      padding: 10px;
    }
    .hero-left::before{
      content:"";
      position:absolute;
      inset:-18px;
      background:
        linear-gradient(135deg, #00000030, #00000008 45%, #00000035),
        url("assets/img/student.jpg") center/cover no-repeat;
      opacity:0.12;
      filter: grayscale(25%) contrast(105%);
      border-radius: 22px;
      z-index:-1;
      pointer-events:none;
      mix-blend-mode: overlay;
    }

    .brand-badge{
      display:inline-flex;
      align-items:center;
      gap:.5rem;
      padding:.35rem .75rem;
      border-radius:999px;
      background:#ffffff2e;
      border:1px solid #ffffff40;
      backdrop-filter: blur(10px);
      color:#fff;
      font-weight:600;
      letter-spacing:.2px;
    }

    .hero h1{
      color:#fff;
      font-weight:800;
      line-height:1.1;
      text-shadow: 0 10px 30px #00000040;
    }

    .hero p{
      color:#eaf6ff;
      max-width: 56ch;
      text-shadow: 0 10px 30px #00000035;
    }

    /* Glass card + hover (PRO) */
    .glass-card{
      background: var(--card);
      border: 1px solid #ffffff70;
      border-radius: 18px;
      box-shadow: 0 20px 60px #00000025;
      backdrop-filter: blur(10px);
      transition: transform .2s ease, box-shadow .2s ease;
    }
    .glass-card:hover{
      transform: translateY(-3px);
      box-shadow: 0 25px 70px #00000035;
    }

    .pill{
      display:inline-block;
      padding:.25rem .6rem;
      border-radius:999px;
      font-size:.85rem;
      background:#0b122014;
    }

    /* Buttons (PRO glow) */
    .btn-sky{
      background: linear-gradient(135deg, #54c8ff, #2aa8ff);
      border: none;
      color:#061225;
      font-weight:800;
      box-shadow: 0 14px 30px rgba(42,168,255,.28);
      transition: transform .15s ease, box-shadow .2s ease, opacity .15s ease;
    }
    .btn-sky:hover{
      opacity:.96;
      transform: translateY(-1px);
      box-shadow: 0 18px 38px rgba(42,168,255,.36);
    }

    .btn-night{
      background: rgba(11,18,32,.92);
      border: 1px solid #ffffff30;
      color:#fff;
      font-weight:800;
      box-shadow: 0 14px 30px rgba(0,0,0,.25);
      transition: transform .15s ease, box-shadow .2s ease, opacity .15s ease;
    }
    .btn-night:hover{
      opacity:.96;
      transform: translateY(-1px);
      box-shadow: 0 18px 38px rgba(0,0,0,.35);
    }

    .muted-white{ color:#eaf6ffcc; }

    .footer-note{
      color:#eaf6ffb3;
      font-size:.9rem;
    }

    /* Mobile improvements */
    @media (max-width: 576px){
      .hero{ padding-top: 3.5rem; padding-bottom: 2.5rem; }
      .hero h1{ font-size: 2rem; }
      .hero p{ font-size: 1rem; }
      .hero-left{ text-align:center; padding: 10px; }
      .hero-left p{ margin-left:auto; margin-right:auto; }
      .hero-left .d-flex{ justify-content:center; }
      .navbar .container{ flex-direction:column; gap:.6rem; }
      .glass-card{ margin-top: 10px; }
    }
  </style>
</head>

<body>
  <div class="bg-wrap">
    <div class="stars-dust"></div>

    <!-- Top bar -->
    <nav class="navbar navbar-expand-lg navbar-glass">
      <div class="container py-2">
        <a class="navbar-brand text-white fw-bold" href="index.php">Academic Planner</a>

        <div class="ms-auto d-flex gap-2 flex-wrap">
          <a class="btn btn-sm btn-outline-light" href="auth/student_login.php">Student Login</a>
          <a class="btn btn-sm btn-outline-light" href="lecturer/lecturer_login.php">Lecturer Login</a>
        </div>
      </div>
    </nav>

    <!-- Hero -->
    <section class="hero">
      <div class="container">
        <div class="mb-3">
          <span class="brand-badge">✨ Plan Smart • Study Better</span>
        </div>

        <div class="row align-items-center g-4">
          <div class="col-lg-7 hero-left">
            <h1 class="display-5 mb-3">Organize your semester with timetables, deadlines & reminders.</h1>
            <p class="lead mb-4">
              Stop missing tests, assignments, practicals and exams. Set your school timetable, personal schedule,
              and see deadline reminders — all in one dashboard.
            </p>

            <div class="d-flex flex-wrap gap-2">
              <a class="btn btn-sky btn-lg px-4" href="auth/student_signup.php">Student Portal (Sign Up)</a>
              <a class="btn btn-night btn-lg px-4" href="lecturer/lecturer_login.php">Lecturer Portal (Login)</a>
            </div>

            <div class="mt-3 muted-white">
              <span class="pill me-2">✅ Mobile friendly</span>
              <span class="pill me-2">✅ Simple UI</span>
              <span class="pill">✅ Real-time reminders</span>
            </div>
          </div>

          <div class="col-lg-5">
            <div class="glass-card p-4">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <div class="fw-bold mb-1">Quick Start</div>
                  <div class="text-muted small">Choose what you want to do</div>
                </div>
                <span class="badge text-bg-light">v1</span>
              </div>

              <hr>

              <div class="d-grid gap-2">
                <a class="btn btn-sky" href="auth/student_signup.php">Create Student Account</a>
                <a class="btn btn-outline-dark" href="auth/student_login.php">Login as Student</a>

                <div class="mt-2"></div>

                <a class="btn btn-night" href="lecturer/lecturer_login.php">Login as Lecturer</a>
                <a class="btn btn-outline-dark" href="lecturer/lecturer_activate.php">Activate Lecturer Account</a>
              </div>

              <div class="mt-3 text-muted small">
                <b>Note:</b> Lecturers activate once, then set their password.
              </div>
            </div>
          </div>
        </div>

        <div class="mt-5 footer-note">
          © <?php echo date("Y"); ?> Academic Planner • KSP Case Study • Built with PHP + MySQL
        </div>
      </div>
    </section>

  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
