<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include "db.php";

/* =========================
   COUNTS
========================= */
$review_count = $conn->query("SELECT * FROM review_schedule")->num_rows;
$class_count  = $conn->query("SELECT * FROM class_schedule")->num_rows;

$done_result = $conn->query("SELECT COUNT(*) as total FROM review_schedule WHERE status='done'");
$done = $done_result->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="logo1.png">
</head>
<body class="dashboard-page">

<header class="main-header">
    <div class="header-left">
        <a href="index.php" class="logo-link">
            <h1 class="logo">🎀 EduPro</h1>
        </a>
    </div>

    <div class="header-right">
        <span class="welcome">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</header>

<div class="container dashboard-container">

    <section class="dashboard-hero fade-in">
        <div class="dashboard-hero-left">
            <p class="dashboard-badge">✿ STUDENT PORTAL ✿</p>
            <h2 class="dashboard-main-title">
                Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?> ♡
            </h2>

            <p class="dashboard-subtitle">
                Goodluck love ♡ Mag-aral ka ng mabuti.
            </p>

            <div class="dashboard-hero-actions">
                <a href="review.php" class="hero-btn primary-hero-btn">🌸 Open Review</a>
                <a href="class.php" class="hero-btn secondary-hero-btn">🎀 Open Classes</a>
                <a href="calendar.php" class="hero-btn secondary-hero-btn">📅 Open Calendar</a>
            </div>
        </div>

        <div class="dashboard-hero-right">
            <div class="clock-card">
                <div class="clock-label">CURRENT TIME</div>
                <h3 id="clock" class="clock">--:--:--</h3>
                <p id="clockDate" class="clock-date"></p>
                <p class="clock-note">
                    Stay soft, focused, and on schedule all day ♡
                </p>
            </div>
        </div>
    </section>

    <section class="dashboard-overview card fade-in">
        <div class="section-top">
            <div>
                <p class="section-kicker">OVERVIEW</p>
                <h2 class="dashboard-title">🎀 My Dashboard</h2>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card review-card">
                <div class="stat-glow"></div>
                <div class="stat-icon">📝</div>
                <div class="stat-info">
                    <h3>Review Schedules</h3>
                    <p><?php echo $review_count; ?></p>
                    <span class="stat-desc">Your saved review plans</span>
                </div>
            </div>

            <div class="stat-card class-card">
                <div class="stat-glow"></div>
                <div class="stat-icon">📚</div>
                <div class="stat-info">
                    <h3>Class Schedules</h3>
                    <p><?php echo $class_count; ?></p>
                    <span class="stat-desc">All class entries available</span>
                </div>
            </div>

            <div class="stat-card done-card">
                <div class="stat-glow"></div>
                <div class="stat-icon">✅</div>
                <div class="stat-info">
                    <h3>Done Reviews</h3>
                    <p><?php echo $done; ?></p>
                    <span class="stat-desc">Finished and completed reviews</span>
                </div>
            </div>
        </div>
    </section>

    <footer id="dashboardFooter" class="dashboard-footer">
        <div class="dashboard-footer-content">
            <div class="footer-left">
                <h3 class="footer-logo">🎀 EduPro</h3>
                <p class="footer-text">
                    Angelo B.
                </p>

                <a href="https://mail.google.com/mail/?view=cm&fs=1&to=edwinangelobautista7@gmail.com" 
                   target="_blank" 
                   rel="noopener noreferrer"
                   class="footer-email">
                    📧 edwinangelobautista7@gmail.com
                </a>
            </div>

            <div class="footer-right">
                <p class="footer-copy">
                    © <?php echo date("Y"); ?> EduPro. All rights reserved.
                </p>
                <p class="footer-credit">
                    Made with love, focus, and a little sparkle ✨
                </p>
            </div>
        </div>
    </footer>
</div>

<div class="bg-layer">
    <div class="mountain m1"></div>
    <div class="mountain m2"></div>
    <div class="mountain m3"></div>
</div>

<!-- LOGOUT MODAL -->
<div id="logoutModal" class="logout-modal-overlay">
    <div class="logout-modal">
        <button type="button" class="logout-modal-close" id="closeLogoutModal">&times;</button>

        <div class="logout-modal-icon">🔒</div>
        <h3>Confirm Logout</h3>
        <p>Are you sure you want to logout from your account?</p>

        <div class="logout-modal-actions">
            <button type="button" class="logout-cancel-btn" id="cancelLogoutBtn">Cancel</button>
            <button type="button" class="logout-confirm-btn" id="confirmLogoutBtn">Yes, Logout</button>
        </div>
    </div>
</div>

<!-- INACTIVE AUTO LOGOUT MODAL -->
<div id="inactiveLogoutModal" class="logout-modal-overlay">
    <div class="logout-modal inactive-logout-modal">
        <button type="button" class="logout-modal-close" id="inactiveLogoutCloseBtn">&times;</button>

        <div class="logout-modal-icon">⏳</div>
        <h3>Session Expired</h3>
        <p>Antagal tagal mo kase. For security, Logout ka tuloy.</p>

        <div class="logout-modal-actions">
            <button type="button" class="logout-confirm-btn" id="inactiveLogoutOkBtn">OK</button>
        </div>
    </div>
</div>

<!-- FLOATING TIMER -->
<div id="floatingTimer" class="floating-timer hidden">
    <div id="floatingTimerHeader" class="floating-timer-header">
        <div class="floating-timer-title-wrap">
            <span class="floating-timer-dot"></span>
            <span id="floatingTimerTitle" class="floating-timer-title">Active Review Timer</span>
        </div>

        <div class="floating-timer-header-actions">
            <button type="button" id="floatingMinimizeBtn" class="floating-timer-icon-btn">—</button>
            <button type="button" id="floatingCloseBtn" class="floating-timer-icon-btn">×</button>
        </div>
    </div>

    <div id="floatingTimerBody" class="floating-timer-body">
        <div class="floating-timer-subject-label">Subject</div>
        <div id="floatingTimerSubject" class="floating-timer-subject">No active timer</div>

        <div id="floatingTimerDisplay" class="floating-timer-display">0m 0s</div>

        <div class="floating-timer-actions floating-timer-actions-3">
            <button type="button" id="floatingStopBtn" class="floating-stop-btn">Stop</button>
            <button type="button" id="floatingResumeBtn" class="floating-resume-btn">Resume</button>
            <button type="button" id="floatingResetBtn" class="floating-reset-btn">Reset</button>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const footer = document.getElementById("dashboardFooter");

    function toggleFooterOnScroll() {
        if (!footer) return;

        if (window.scrollY > 120) {
            footer.classList.add("show-footer");
        } else {
            footer.classList.remove("show-footer");
        }
    }

    window.addEventListener("scroll", toggleFooterOnScroll);
    toggleFooterOnScroll();
});
</script>

<!-- AFK LOADING SCREEN -->
<div id="afkLoadingScreen" class="afk-loading-overlay">
    <div class="afk-loading-card">
        <div class="sleepy-cat">
            <div class="cat-body"></div>
            <div class="cat-head">
                <span class="cat-ear left"></span>
                <span class="cat-ear right"></span>
                <span class="cat-eye left"></span>
                <span class="cat-eye right"></span>
                <span class="cat-mouth"></span>
            </div>
            <div class="cat-tail"></div>
            <span class="zzz z1">z</span>
            <span class="zzz z2">z</span>
            <span class="zzz z3">z</span>
        </div>

        <div class="afk-progress">
            <div id="afkProgressBar" class="afk-progress-bar"></div>
        </div>

        <div class="afk-loading-text">loading...</div>
    </div>
</div>

<script src="script.js"></script>
</body>
</html>