<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

date_default_timezone_set("Asia/Manila");
include "db.php";

/* =========================
   CREATE TABLE IF NOT EXISTS
========================= */
$conn->query("
    CREATE TABLE IF NOT EXISTS calendar_events (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_title VARCHAR(255) NOT NULL,
        event_date DATE NOT NULL,
        event_time TIME NULL,
        event_notes TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

/* =========================
   ADD EVENT
========================= */
if (isset($_POST['add_event'])) {
    $event_title = trim($_POST['event_title']);
    $event_date  = trim($_POST['event_date']);
    $event_time  = trim($_POST['event_time']);
    $event_notes = trim($_POST['event_notes']);

    if ($event_title !== "" && $event_date !== "") {
        $event_time  = ($event_time !== "") ? $event_time : null;
        $event_notes = ($event_notes !== "") ? $event_notes : null;

        $stmt = $conn->prepare("
            INSERT INTO calendar_events (event_title, event_date, event_time, event_notes)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("ssss", $event_title, $event_date, $event_time, $event_notes);
        $stmt->execute();
        $stmt->close();

        $redirectMonth = date("n", strtotime($event_date));
        $redirectYear  = date("Y", strtotime($event_date));

        header("Location: calendar.php?month=$redirectMonth&year=$redirectYear");
        exit();
    }
}

/* =========================
   DELETE EVENT
========================= */
if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM calendar_events WHERE id = ?");
    $stmt->bind_param("i", $deleteId);
    $stmt->execute();
    $stmt->close();

    $redirectMonth = isset($_GET['month']) ? (int)$_GET['month'] : (int)date("n");
    $redirectYear  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date("Y");

    header("Location: calendar.php?month=$redirectMonth&year=$redirectYear");
    exit();
}

/* =========================
   MONTH / YEAR
========================= */
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date("n");
$year  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date("Y");

if ($month < 1 || $month > 12) $month = (int)date("n");
if ($year < 1970 || $year > 2100) $year = (int)date("Y");

$firstDayOfMonth = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth     = (int)date("t", $firstDayOfMonth);
$monthName       = date("F", $firstDayOfMonth);
$startDayOfWeek  = (int)date("N", $firstDayOfMonth); // Monday = 1, Sunday = 7

$todayDate    = date("Y-m-d");
$currentMonth = (int)date("n");
$currentYear  = (int)date("Y");

$prevMonth = $month - 1;
$prevYear  = $year;
if ($prevMonth < 1) {
    $prevMonth = 12;
    $prevYear--;
}

$nextMonth = $month + 1;
$nextYear  = $year;
if ($nextMonth > 12) {
    $nextMonth = 1;
    $nextYear++;
}

/* =========================
   FETCH EVENTS FOR MONTH
========================= */
$monthStart = sprintf("%04d-%02d-01", $year, $month);
$monthEnd   = sprintf("%04d-%02d-%02d", $year, $month, $daysInMonth);

$stmt = $conn->prepare("
    SELECT id, event_title, event_date, event_time, event_notes
    FROM calendar_events
    WHERE event_date BETWEEN ? AND ?
    ORDER BY event_date ASC, event_time ASC, id DESC
");
$stmt->bind_param("ss", $monthStart, $monthEnd);
$stmt->execute();
$result = $stmt->get_result();

$eventsByDate = [];
while ($row = $result->fetch_assoc()) {
    $eventsByDate[$row['event_date']][] = $row;
}
$stmt->close();

$dayNames = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar | EduPro</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="logo1.png">

    <style>
        /* ================================================= */
        /* ================= CALENDAR PAGE ================= */
        /* ================================================= */

        body.calendar-page {
            background:
                radial-gradient(circle at top left, rgba(255, 195, 225, 0.34), transparent 28%),
                radial-gradient(circle at top right, rgba(243, 210, 255, 0.26), transparent 30%),
                linear-gradient(180deg, #fff7fb 0%, #ffeef7 45%, #fde8f3 100%);
            color: #6d4f63;
        }

        body.calendar-page::before,
        body.calendar-page::after {
            content: "";
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            filter: blur(70px);
            opacity: 0.55;
        }

        body.calendar-page::before {
            width: 280px;
            height: 280px;
            left: -70px;
            top: 100px;
            background: rgba(255, 170, 209, 0.42);
        }

        body.calendar-page::after {
            width: 320px;
            height: 320px;
            right: -110px;
            bottom: 60px;
            background: rgba(214, 183, 255, 0.34);
        }

        body.calendar-page .main-header {
            background: linear-gradient(90deg, rgba(255, 191, 222, 0.96), rgba(243, 207, 255, 0.96));
            border-bottom: 1px solid rgba(255,255,255,0.45);
            box-shadow: 0 10px 26px rgba(212, 145, 184, 0.18);
        }

        body.calendar-page .logo,
        body.calendar-page .welcome {
            color: #744b65 !important;
        }

        body.calendar-page .logo-link:hover .logo {
            color: #d95c9f !important;
        }

        body.calendar-page .nav-pill {
            background: rgba(255,255,255,0.38);
            border: 1px solid rgba(255,255,255,0.50);
            color: #7c566d;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.18);
        }

        body.calendar-page .nav-pill:hover,
        body.calendar-page .nav-pill.active {
            color: #b64d86;
            background: linear-gradient(135deg, rgba(255,255,255,0.56), rgba(255, 218, 238, 0.48));
            border-color: rgba(255,255,255,0.62);
            box-shadow:
                0 10px 20px rgba(220, 160, 193, 0.16),
                inset 0 0 0 1px rgba(255,255,255,0.20);
        }

        body.calendar-page .logout-btn {
            background: linear-gradient(90deg, #ff7db5, #ff5e9d);
            color: #fff;
            box-shadow: 0 8px 18px rgba(255, 94, 157, 0.24);
        }

        body.calendar-page .logout-btn:hover {
            background: linear-gradient(90deg, #ff69ac, #ff488f);
        }

        body.calendar-page .header-dropdown-menu {
            background: linear-gradient(145deg, rgba(255, 231, 243, 0.98), rgba(247, 230, 255, 0.98));
            border: 1px solid rgba(255,255,255,0.60);
        }

        body.calendar-page .dropdown-item {
            color: #754d68;
        }

        body.calendar-page .dropdown-item.active {
            color: #b64d86;
            background: linear-gradient(135deg, rgba(255,255,255,0.62), rgba(255, 221, 240, 0.42));
            border: 1px solid rgba(255,255,255,0.62);
        }

        body.calendar-page .dropdown-item.logout-item {
            color: #d55d98;
        }

        .calendar-container {
            position: relative;
            z-index: 1;
            max-width: 1280px;
            margin: 0 auto;
            padding: 24px 18px 0;
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        .calendar-layout {
            display: grid;
            grid-template-columns: 340px 1fr;
            gap: 24px;
            align-items: start;
        }

        .calendar-card,
        .calendar-board {
            background:
                radial-gradient(circle at top right, rgba(255,255,255,0.36), transparent 24%),
                linear-gradient(135deg, rgba(255, 213, 231, 0.95), rgba(248, 225, 243, 0.96), rgba(239, 226, 255, 0.97));
            border: 1px solid rgba(255,255,255,0.62);
            box-shadow:
                0 18px 38px rgba(221, 157, 193, 0.16),
                inset 0 0 0 1px rgba(255,255,255,0.28);
            border-radius: 24px;
        }

        .calendar-card {
            padding: 20px;
            position: sticky;
            top: 110px;
        }

        .calendar-board {
            padding: 20px;
        }

        .calendar-kicker {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1.4px;
            color: #b86b93;
            font-weight: 800;
            margin-bottom: 6px;
        }

        .calendar-title {
            color: #714863;
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .calendar-subtitle {
            color: #8d617a;
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 16px;
        }

        .calendar-today-box {
            background: linear-gradient(180deg, rgba(255,255,255,0.42), rgba(255,255,255,0.20));
            border: 1px solid rgba(255,255,255,0.55);
            color: #734c67;
            box-shadow:
                0 8px 18px rgba(226, 164, 198, 0.12),
                inset 0 1px 0 rgba(255,255,255,0.28);
            border-radius: 18px;
            padding: 14px 16px;
            margin-bottom: 18px;
        }

        .calendar-today-label {
            color: #b86b93;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            margin-bottom: 6px;
        }

        .calendar-today-date {
            color: #714863;
            font-size: 18px;
            font-weight: 800;
            line-height: 1.5;
        }

        .calendar-form .input-group {
            display: flex;
            flex-direction: column;
            margin-bottom: 14px;
        }

        .calendar-form label {
            color: #8d617a;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .calendar-form input,
        .calendar-form textarea {
            width: 100%;
            background: rgba(255,255,255,0.42);
            border: 1px solid rgba(255,255,255,0.60);
            color: #734f67;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.14);
            border-radius: 14px;
            padding: 12px 14px;
            outline: none;
            font-size: 14px;
            font-family: inherit;
        }

        .calendar-form textarea {
            min-height: 105px;
            resize: vertical;
        }

        .calendar-form input::placeholder,
        .calendar-form textarea::placeholder {
            color: #9b7288;
        }

        .calendar-form input:focus,
        .calendar-form textarea:focus {
            box-shadow:
                0 0 0 3px rgba(255, 171, 211, 0.18),
                inset 0 0 0 1px rgba(255,255,255,0.20);
            border-color: rgba(255, 144, 196, 0.75);
        }

        .calendar-add-btn {
            width: 100%;
            border: none;
            border-radius: 14px;
            padding: 13px 16px;
            background: linear-gradient(90deg, #ff7fb7, #ff9fcb);
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            box-shadow: 0 12px 24px rgba(255, 127, 183, 0.28);
            cursor: pointer;
            transition: all 0.25s ease;
        }

        .calendar-add-btn:hover {
            box-shadow: 0 16px 28px rgba(255, 127, 183, 0.34);
            transform: translateY(-2px) scale(1.02);
        }

        .calendar-board-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .calendar-month-title {
            color: #714863;
            font-size: 28px;
            font-weight: 800;
            margin: 0;
        }

        .calendar-month-note {
            color: #b86b93;
            font-size: 13px;
            font-weight: 700;
            margin-top: 4px;
        }

        .calendar-nav {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .calendar-nav a {
            text-decoration: none;
            padding: 10px 14px;
            border-radius: 14px;
            background: rgba(255,255,255,0.38);
            border: 1px solid rgba(255,255,255,0.50);
            color: #7c566d;
            font-size: 14px;
            font-weight: 700;
            transition: 0.25s ease;
        }

        .calendar-nav a:hover {
            transform: translateY(-2px);
            color: #b64d86;
            background: linear-gradient(135deg, rgba(255,255,255,0.56), rgba(255, 218, 238, 0.48));
        }

        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
        }

        .calendar-day-name {
            background: linear-gradient(90deg, rgba(255, 191, 221, 0.75), rgba(235, 211, 255, 0.72));
            color: #764b66;
            border-radius: 14px;
            text-align: center;
            padding: 12px 8px;
            font-size: 13px;
            font-weight: 800;
        }

        .calendar-cell {
            min-height: 158px;
            background: rgba(255,255,255,0.18);
            border: 1px solid rgba(255,255,255,0.50);
            border-radius: 18px;
            padding: 12px;
            transition: 0.25s ease;
        }

        .calendar-cell:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 22px rgba(226, 164, 198, 0.14);
        }

        .calendar-cell.empty {
            background: rgba(255,255,255,0.10);
            border-style: dashed;
        }

        .calendar-cell.today {
            background: linear-gradient(180deg, rgba(255, 212, 233, 0.72), rgba(255,255,255,0.22));
            border: 2px solid rgba(255, 132, 189, 0.72);
            box-shadow:
                0 14px 26px rgba(226, 164, 198, 0.16),
                0 0 0 4px rgba(255, 169, 211, 0.14);
        }

        .calendar-day-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 36px;
            height: 36px;
            padding: 0 12px;
            border-radius: 999px;
            background: linear-gradient(180deg, rgba(255,255,255,0.55), rgba(255,255,255,0.24));
            color: #744b65;
            font-size: 14px;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .calendar-cell.today .calendar-day-number {
            background: linear-gradient(90deg, #ff7db5, #ff5e9d);
            color: #fff;
        }

        .calendar-events {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .calendar-event {
            background: linear-gradient(180deg, rgba(255,255,255,0.42), rgba(255,255,255,0.20));
            border: 1px solid rgba(255,255,255,0.55);
            border-radius: 14px;
            padding: 10px;
            box-shadow:
                0 8px 18px rgba(226, 164, 198, 0.10),
                inset 0 1px 0 rgba(255,255,255,0.24);
        }

        .calendar-event-time {
            color: #c3538c;
            font-size: 12px;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .calendar-event-title {
            color: #734c67;
            font-size: 13px;
            font-weight: 800;
            line-height: 1.35;
            word-break: break-word;
        }

        .calendar-event-notes {
            color: #8d617a;
            font-size: 12px;
            line-height: 1.4;
            margin-top: 5px;
            word-break: break-word;
        }

        .calendar-event-delete {
            display: inline-block;
            margin-top: 8px;
            color: #d55d98;
            font-size: 11px;
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
        }

        .calendar-event-delete:hover {
            text-decoration: underline;
        }

        .calendar-empty-text {
            color: #ab8096;
            font-size: 12px;
            font-weight: 700;
            margin-top: 4px;
        }

        .calendar-mobile-day {
            display: none;
            font-size: 11px;
            font-weight: 800;
            color: #b86b93;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .mobile-only-calendar-nav {
            display: none;
        }

        body.calendar-page .dashboard-footer {
            margin-top: 10px;
        }

        body.calendar-page .footer-logo,
        body.calendar-page .footer-text,
        body.calendar-page .footer-copy,
        body.calendar-page .footer-credit,
        body.calendar-page .footer-email {
            color: #744b65 !important;
        }

        body.calendar-page .footer-email:hover {
            color: #d95c9f !important;
        }

        @media (max-width: 1100px) {
            .calendar-layout {
                grid-template-columns: 1fr;
            }

            .calendar-card {
                position: static;
            }
        }

        @media (max-width: 900px) {
            .calendar-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .calendar-day-name {
                display: none;
            }

            .calendar-mobile-day {
                display: block;
            }

            .calendar-cell.empty {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .calendar-container {
                padding: 14px 10px 0;
            }

            .calendar-card,
            .calendar-board {
                border-radius: 18px;
                padding: 16px;
            }

            .calendar-title,
            .calendar-month-title {
                font-size: 22px;
            }

            .calendar-nav {
                width: 100%;
            }

            .calendar-nav a {
                flex: 1;
                text-align: center;
                font-size: 13px;
                padding: 10px 8px;
            }

            .calendar-cell {
                min-height: 150px;
            }

            .mobile-only-calendar-nav {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 8px;
                margin-top: 14px;
            }

            .mobile-only-calendar-nav a {
                width: 100%;
                text-align: center;
                padding: 10px 8px;
                font-size: 12px;
                border-radius: 12px;
            }
        }

        @media (max-width: 560px) {
            .calendar-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .calendar-cell {
                min-height: auto;
            }

            .calendar-board-top {
                align-items: flex-start;
            }

            .calendar-nav {
                flex-direction: column;
            }

            .calendar-nav a {
                width: 100%;
            }

            .mobile-only-calendar-nav {
                grid-template-columns: 1fr;
            }

            .mobile-only-calendar-nav a {
                width: 100%;
            }

            .calendar-cell.empty {
                display: none;
            }
        }

        /* ================================================= */
        /* ===== FIX LOGOUT MODAL + FOOTER (CALENDAR) ====== */
        /* ================================================= */

        body.calendar-page .logout-modal {
            background: linear-gradient(135deg, #ffe4f1, #f7e6ff);
            border: 1px solid rgba(255,255,255,0.6);
            box-shadow: 0 20px 40px rgba(255, 150, 200, 0.25);
        }

        body.calendar-page .logout-modal h3 {
            color: #b64d86;
        }

        body.calendar-page .logout-modal p {
            color: #7c566d;
        }

        body.calendar-page .logout-confirm-btn {
            background: linear-gradient(90deg, #ff7db5, #ff5e9d);
            box-shadow: 0 8px 18px rgba(255, 94, 157, 0.25);
        }

        body.calendar-page .logout-confirm-btn:hover {
            background: linear-gradient(90deg, #ff69ac, #ff488f);
        }

        body.calendar-page .logout-cancel-btn {
            background: rgba(255,255,255,0.6);
            color: #7c566d;
            border: 1px solid rgba(255,255,255,0.7);
        }

        body.calendar-page .inactive-logout-modal {
            background: linear-gradient(135deg, #ffe4f1, #f7e6ff);
        }

        body.calendar-page .inactive-logout-modal h3 {
            color: #b64d86;
        }

        body.calendar-page .inactive-logout-modal p {
            color: #7c566d;
        }

        body.calendar-page .dashboard-footer {
            background: linear-gradient(90deg, #ffd6ec, #f3d7ff);
            border-top: 1px solid rgba(255,255,255,0.6);
            box-shadow: 0 -10px 25px rgba(220, 160, 193, 0.15);
        }

        body.calendar-page .footer-logo {
            color: #b64d86 !important;
        }

        body.calendar-page .footer-text {
            color: #7c566d !important;
        }

        body.calendar-page .footer-copy {
            color: #7c566d !important;
        }

        body.calendar-page .footer-credit {
            color: #a3748f !important;
        }

        body.calendar-page .footer-email {
            color: #d95c9f !important;
        }

        body.calendar-page .footer-email:hover {
            color: #ff4f8b !important;
        }

        /* ================================================= */
        /* ============ CALENDAR DELETE MODAL ============== */
        /* ================================================= */

        body.calendar-page .calendar-delete-modal {
            background: linear-gradient(135deg, #ffe4f1, #f7e6ff);
            border: 1px solid rgba(255,255,255,0.6);
            box-shadow: 0 20px 40px rgba(255, 150, 200, 0.25);
        }

        body.calendar-page .calendar-delete-modal h3 {
            color: #b64d86;
        }

        body.calendar-page .calendar-delete-modal p {
            color: #7c566d;
        }

        body.calendar-page .calendar-delete-confirm-btn {
            background: linear-gradient(90deg, #ff7db5, #ff5e9d);
            color: #fff;
            border: none;
            box-shadow: 0 8px 18px rgba(255, 94, 157, 0.25);
        }

        body.calendar-page .calendar-delete-confirm-btn:hover {
            background: linear-gradient(90deg, #ff69ac, #ff488f);
        }

        body.calendar-page .calendar-delete-cancel-btn {
            background: rgba(255,255,255,0.6);
            color: #7c566d;
            border: 1px solid rgba(255,255,255,0.7);
        }

        /* ================================================= */
/* ========== CALENDAR DAY HEADER ANIMATION ======== */
/* ================================================= */

.calendar-day-name {
    background: linear-gradient(90deg, rgba(255, 191, 221, 0.75), rgba(235, 211, 255, 0.72));
    color: #764b66;
    border-radius: 14px;
    text-align: center;
    padding: 12px 8px;
    font-size: 13px;
    font-weight: 800;

    transition: all 0.25s ease;
    cursor: pointer;
}

/* HOVER LIKE OTHER CARDS */
.calendar-day-name:hover {
    transform: translateY(-3px) scale(1.04);
    box-shadow: 0 12px 22px rgba(226, 164, 198, 0.18);
    background: linear-gradient(135deg, rgba(255,255,255,0.6), rgba(255, 218, 238, 0.5));
    color: #b64d86;
}
    </style>
</head>

<body class="class-page girly-class-page calendar-page">

<header class="main-header">
    <div class="header-left">
        <a href="index.php" class="logo-link">
            <h1 class="logo">🎀 EduPro</h1>
        </a>
    </div>

    <div class="header-center desktop-nav">
        <a href="review.php" class="nav-link nav-pill nav-review">Review</a>
        <a href="class.php" class="nav-link nav-pill nav-classes">Classes</a>
        <a href="calendar.php" class="nav-link nav-pill active">Calendar</a>
    </div>

    <div class="header-right">
        <span class="welcome">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></span>

        <a href="#" class="logout-btn desktop-logout" id="desktopLogoutBtn">Logout</a>

        <div class="header-menu-wrap">
            <button type="button" class="menu-toggle-btn" id="menuToggleBtn" aria-label="Open menu">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <div class="header-dropdown-menu" id="headerDropdownMenu">
                <a href="review.php" class="dropdown-item">Review</a>
                <a href="class.php" class="dropdown-item">Classes</a>
                <a href="calendar.php" class="dropdown-item active">Calendar</a>
                <a href="#" class="dropdown-item logout-item" id="mobileLogoutBtn">Logout</a>
            </div>
        </div>
    </div>
</header>

<div class="container calendar-container">

    <div class="calendar-layout">

        <div class="calendar-card fade-in">
            <p class="calendar-kicker">AGENDA</p>
            <h2 class="calendar-title">📅 My Calendar</h2>
            <p class="calendar-subtitle">
                Add your agenda on a specific date and keep track of your plans.
            </p>

            <div class="calendar-today-box">
                <div class="calendar-today-label">Today</div>
                <div class="calendar-today-date"><?php echo date("l, F j, Y"); ?></div>
            </div>

            <form method="POST" class="calendar-form">
                <div class="input-group">
                    <label for="event_title">Agenda Title ✿</label>
                    <input type="text" id="event_title" name="event_title" placeholder="Enter your agenda" required>
                </div>

                <div class="input-group">
                    <label for="event_date">Date ♡</label>
                    <input type="date" id="event_date" name="event_date" value="<?php echo $todayDate; ?>" required>
                </div>

                <div class="input-group">
                    <label for="event_time">Time 🎀 (optional)</label>
                    <input type="time" id="event_time" name="event_time">
                </div>

                <div class="input-group">
                    <label for="event_notes">Notes ✨ (optional)</label>
                    <textarea id="event_notes" name="event_notes" placeholder="Add details here..."></textarea>
                </div>

                <button type="submit" name="add_event" class="calendar-add-btn">Save Agenda</button>
            </form>
        </div>

        <div class="calendar-board fade-in">
            <div class="calendar-board-top">
                <div>
                    <h2 class="calendar-month-title"><?php echo $monthName . " " . $year; ?></h2>
                    <div class="calendar-month-note">
                        <?php if ($month === $currentMonth && $year === $currentYear): ?>
                            Current month • Today is highlighted
                        <?php else: ?>
                            Browse your saved agenda by month
                        <?php endif; ?>
                    </div>
                </div>

                <div class="calendar-nav">
                    <a href="calendar.php?month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?>">← Previous</a>
                    <a href="calendar.php">Today</a>
                    <a href="calendar.php?month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>">Next →</a>
                </div>
            </div>

            <div class="calendar-grid">
                <div class="calendar-day-name">Monday</div>
                <div class="calendar-day-name">Tuesday</div>
                <div class="calendar-day-name">Wednesday</div>
                <div class="calendar-day-name">Thursday</div>
                <div class="calendar-day-name">Friday</div>
                <div class="calendar-day-name">Saturday</div>
                <div class="calendar-day-name">Sunday</div>

                <?php
                for ($blank = 1; $blank < $startDayOfWeek; $blank++) {
                    echo '<div class="calendar-cell empty"></div>';
                }

                for ($day = 1; $day <= $daysInMonth; $day++):
                    $fullDate = sprintf("%04d-%02d-%02d", $year, $month, $day);
                    $isToday  = ($fullDate === $todayDate);
                    $dayEvents = $eventsByDate[$fullDate] ?? [];
                    $dayNameIndex = date("N", strtotime($fullDate)) - 1;
                ?>
                    <div class="calendar-cell <?php echo $isToday ? 'today' : ''; ?>">
                        <div class="calendar-mobile-day"><?php echo $dayNames[$dayNameIndex]; ?></div>
                        <div class="calendar-day-number"><?php echo $day; ?></div>

                        <div class="calendar-events">
                            <?php if (!empty($dayEvents)): ?>
                                <?php foreach ($dayEvents as $event): ?>
                                    <div class="calendar-event">
                                        <?php if (!empty($event['event_time'])): ?>
                                            <div class="calendar-event-time">
                                                🕒 <?php echo date("g:i A", strtotime($event['event_time'])); ?>
                                            </div>
                                        <?php endif; ?>

                                        <div class="calendar-event-title">
                                            <?php echo htmlspecialchars($event['event_title']); ?>
                                        </div>

                                        <?php if (!empty($event['event_notes'])): ?>
                                            <div class="calendar-event-notes">
                                                <?php echo nl2br(htmlspecialchars($event['event_notes'])); ?>
                                            </div>
                                        <?php endif; ?>

                                        <a class="calendar-event-delete open-delete-calendar-modal"
                                           href="#"
                                           data-delete-url="calendar.php?delete=<?php echo $event['id']; ?>&month=<?php echo $month; ?>&year=<?php echo $year; ?>">
                                            Delete
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="calendar-empty-text">No agenda</div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>

            <div class="calendar-nav mobile-only-calendar-nav">
                <a href="calendar.php?month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?>">← Previous</a>
                <a href="calendar.php">Today</a>
                <a href="calendar.php?month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>">Next →</a>
            </div>
        </div>

    </div>
</div>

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

<!-- CALENDAR DELETE MODAL -->
<div id="calendarDeleteModal" class="logout-modal-overlay">
    <div class="logout-modal calendar-delete-modal">
        <button type="button" class="logout-modal-close" id="closeCalendarDeleteModal">&times;</button>

        <div class="logout-modal-icon">🗑️</div>
        <h3>Delete Agenda</h3>
        <p>Are you sure you want to delete this agenda?</p>

        <div class="logout-modal-actions">
            <button type="button" class="logout-cancel-btn calendar-delete-cancel-btn" id="cancelCalendarDeleteBtn">Cancel</button>
            <button type="button" class="logout-confirm-btn calendar-delete-confirm-btn" id="confirmCalendarDeleteBtn">Yes, Delete</button>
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
            <span class="floating-timer-title" id="floatingTimerTitle">Active Review Timer</span>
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

<footer id="dashboardFooter" class="dashboard-footer">
    <div class="dashboard-footer-content">
        <div>
            <div class="footer-logo">🎀 EduPro</div>
            <div class="footer-text">Angelo B.</div>

            <a href="https://mail.google.com/mail/?view=cm&fs=1&to=edwinangelobautista7@gmail.com"
               target="_blank"
               class="footer-email">
                📧 edwinangelobautista7@gmail.com
            </a>
        </div>

        <div style="text-align:right">
            <div class="footer-copy">© <?php echo date("Y"); ?> EduPro</div>
            <div class="footer-credit">Made for you to focus with love.</div>
        </div>
    </div>
</footer>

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

<script>
document.addEventListener("DOMContentLoaded", function () {
    const menuBtn = document.getElementById("menuToggleBtn");
    const dropdownMenu = document.getElementById("headerDropdownMenu");

    if (menuBtn && dropdownMenu) {
        menuBtn.addEventListener("click", function (e) {
            e.stopPropagation();
            menuBtn.classList.toggle("active");
            dropdownMenu.classList.toggle("show");
        });

        document.addEventListener("click", function (e) {
            if (!dropdownMenu.contains(e.target) && !menuBtn.contains(e.target)) {
                menuBtn.classList.remove("active");
                dropdownMenu.classList.remove("show");
            }
        });

        dropdownMenu.addEventListener("click", function (e) {
            e.stopPropagation();
        });
    }
});
</script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const footer = document.getElementById("dashboardFooter");

    function checkFooter() {
        if (!footer) return;

        if (window.innerWidth <= 768) {
            const scrollBottom = window.innerHeight + window.scrollY;
            const pageHeight = document.documentElement.scrollHeight;

            if (scrollBottom >= pageHeight - 120) {
                footer.classList.add("show-footer");
            } else {
                footer.classList.remove("show-footer");
            }
            return;
        }

        if (window.scrollY > 120) {
            footer.classList.add("show-footer");
        } else {
            footer.classList.remove("show-footer");
        }
    }

    window.addEventListener("scroll", checkFooter);
    window.addEventListener("resize", checkFooter);
    checkFooter();
});
</script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const desktopLogoutBtn = document.getElementById("desktopLogoutBtn");
    const mobileLogoutBtn = document.getElementById("mobileLogoutBtn");
    const logoutModal = document.getElementById("logoutModal");
    const closeLogoutModal = document.getElementById("closeLogoutModal");
    const cancelLogoutBtn = document.getElementById("cancelLogoutBtn");
    const confirmLogoutBtn = document.getElementById("confirmLogoutBtn");

    const menuBtn = document.getElementById("menuToggleBtn");
    const dropdownMenu = document.getElementById("headerDropdownMenu");

    function openLogoutModal(e) {
        e.preventDefault();

        if (dropdownMenu) {
            dropdownMenu.classList.remove("show");
        }

        if (menuBtn) {
            menuBtn.classList.remove("active");
        }

        if (logoutModal) {
            logoutModal.classList.add("show");
            document.body.classList.add("modal-open");
        }
    }

    function closeLogout() {
        if (logoutModal) {
            logoutModal.classList.remove("show");
            document.body.classList.remove("modal-open");
        }
    }

    if (desktopLogoutBtn) {
        desktopLogoutBtn.addEventListener("click", openLogoutModal);
    }

    if (mobileLogoutBtn) {
        mobileLogoutBtn.addEventListener("click", openLogoutModal);
    }

    if (closeLogoutModal) {
        closeLogoutModal.addEventListener("click", closeLogout);
    }

    if (cancelLogoutBtn) {
        cancelLogoutBtn.addEventListener("click", closeLogout);
    }

    if (confirmLogoutBtn) {
        confirmLogoutBtn.addEventListener("click", function () {
            window.location.href = "logout.php";
        });
    }

    if (logoutModal) {
        logoutModal.addEventListener("click", function (e) {
            if (e.target === logoutModal) {
                closeLogout();
            }
        });
    }
});
</script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const deleteModal = document.getElementById("calendarDeleteModal");
    const closeDeleteModal = document.getElementById("closeCalendarDeleteModal");
    const cancelDeleteBtn = document.getElementById("cancelCalendarDeleteBtn");
    const confirmDeleteBtn = document.getElementById("confirmCalendarDeleteBtn");
    const deleteLinks = document.querySelectorAll(".open-delete-calendar-modal");

    let deleteUrl = "";

    function openDeleteModal(e) {
        e.preventDefault();
        deleteUrl = this.getAttribute("data-delete-url");

        if (deleteModal) {
            deleteModal.classList.add("show");
            document.body.classList.add("modal-open");
        }
    }

    function closeDelete() {
        if (deleteModal) {
            deleteModal.classList.remove("show");
            document.body.classList.remove("modal-open");
        }
        deleteUrl = "";
    }

    deleteLinks.forEach(link => {
        link.addEventListener("click", openDeleteModal);
    });

    if (closeDeleteModal) {
        closeDeleteModal.addEventListener("click", closeDelete);
    }

    if (cancelDeleteBtn) {
        cancelDeleteBtn.addEventListener("click", closeDelete);
    }

    if (confirmDeleteBtn) {
        confirmDeleteBtn.addEventListener("click", function () {
            if (deleteUrl) {
                window.location.href = deleteUrl;
            }
        });
    }

    if (deleteModal) {
        deleteModal.addEventListener("click", function (e) {
            if (e.target === deleteModal) {
                closeDelete();
            }
        });
    }

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            closeDelete();
        }
    });
});
</script>

</body>
</html>