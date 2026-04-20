<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include "db.php";

/* =========================
   ADD CLASS LOGIC
========================= */
if (isset($_POST['add'])) {
    $subject = trim($_POST['subject']);
    $day     = $_POST['day'];
    $start   = $_POST['start_time'];
    $end     = $_POST['end_time'];

    if (strtolower($subject) === "vacant" || ($start === "00:00" && $end === "00:00")) {
        $vacantSubject = "Vacant";
        $vacantStart   = "00:00:00";
        $vacantEnd     = "00:00:00";

        $stmt = $conn->prepare("INSERT INTO class_schedule (subject, class_day, start_time, end_time) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $vacantSubject, $day, $vacantStart, $vacantEnd);
        $stmt->execute();
        $stmt->close();

        header("Location: class.php");
        exit();
    }

    if ($end <= $start) {
        echo "<script>alert('End time must be later than start time');</script>";
    } else {
        $stmt = $conn->prepare("INSERT INTO class_schedule (subject, class_day, start_time, end_time) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $subject, $day, $start, $end);
        $stmt->execute();
        $stmt->close();

        header("Location: class.php");
        exit();
    }
}

/* =========================
   FETCH SCHEDULE DATA
========================= */
$days = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"];

$result = $conn->query("
    SELECT * FROM class_schedule
    ORDER BY 
        FIELD(class_day, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),
        start_time ASC
");

$schedule = [];

while ($row = $result->fetch_assoc()) {
    $day = $row['class_day'];
    $isVacant = (
        strtolower($row['subject']) === "vacant" ||
        ($row['start_time'] === "00:00:00" && $row['end_time'] === "00:00:00")
    );

    if ($isVacant) {
        $schedule[$day][] = [
            "mobile" => "
                <div class='mobile-class-item vacant-item'>
                    <div class='mobile-class-subject'>🥤 Vacant</div>
                    <a href='delete_class.php?id=".$row['id']."' class='mobile-class-delete'>Delete</a>
                </div>
            ",
            "desktop" => "
                <div class='desktop-class-item vacant-item'>
                    <div class='desktop-class-subject'>Vacant</div>
                    <a href='delete_class.php?id=".$row['id']."' class='desktop-class-delete'>Delete</a>
                </div>
            "
        ];
    } else {
        $timeText = date("g:i A", strtotime($row['start_time'])) . " - " . date("g:i A", strtotime($row['end_time']));
        $safeSubject = htmlspecialchars($row['subject']);

        $schedule[$day][] = [
            "mobile" => "
                <div class='mobile-class-item'>
                    <div class='mobile-class-subject'>🥤 {$safeSubject}</div>
                    <div class='mobile-class-time'>🕒 {$timeText}</div>
                    <a href='delete_class.php?id=".$row['id']."' class='mobile-class-delete'>Delete</a>
                </div>
            ",
            "desktop" => "
                <div class='desktop-class-item'>
                    <div class='desktop-class-subject'>🥤 {$safeSubject}</div>
                    <div class='desktop-class-time'>🕒 {$timeText}</div>
                    <a href='delete_class.php?id=".$row['id']."' class='desktop-class-delete'>Delete</a>
                </div>
            "
        ];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Class Schedule</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="logo1.png">

    <style>
        .modern-form select {
            background-color: #fff;
            border: 1px solid #ddd;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 14px;
            color: #333;
            outline: none;
            width: 100%;
            height: 45px;
            appearance: none;
            cursor: pointer;
            background-image: url('data:image/svg+xml;charset=US-ASCII,<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="%23333" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>');
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 14px;
            transition: all 0.3s ease;
        }

        .modern-form select:focus {
            border-color: #3498db;
            box-shadow: 0 0 10px rgba(52, 152, 219, 0.3);
            background-color: #fcfdff;
        }

        .modern-form input[type="text"] {
            height: 45px;
            border-radius: 10px;
            border: 1px solid #ddd;
            padding: 12px 15px;
            width: 100%;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }

        .modern-form input[type="text"]:focus {
            border-color: #3498db;
            outline: none;
        }

        .input-label {
            display: block;
            color: #ffffff;
            font-size: 0.85em;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .input-group {
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .modern-form {
            display: flex;
            align-items: flex-end;
            gap: 15px;
            width: 100%;
        }

        .add-btn {
            height: 45px;
            margin: 0;
            white-space: nowrap;
            transition: transform 0.2s ease;
        }

        .add-btn:active {
            transform: scale(0.95);
        }

        .mobile-schedule-card {
            display: none;
        }

        /* ================================================= */
        /* ===== DESKTOP SAME LOOK AS MOBILE, SAME FORMAT == */
        /* ================================================= */

        body.class-page .table-card {
            display: block !important;
            background: #fbf7f2 !important;
            color: #6d4c41 !important;
            border-radius: 24px !important;
            padding: 12px !important;
            box-shadow: 0 12px 24px rgba(0,0,0,0.10);
            max-width: 1240px;
            margin: 0 auto 20px;
            overflow: hidden;
        }

        body.class-page .table-card .section-title {
            color: #876552 !important;
            text-shadow: none !important;
            font-size: 22px;
            margin-bottom: 12px;
            font-weight: 700;
        }

        body.class-page .table-wrapper {
            width: 100%;
            overflow-x: hidden;
            background:
                linear-gradient(to right, rgba(120,120,120,0.08) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(120,120,120,0.08) 1px, transparent 1px),
                #fffdfb;
            background-size: 24px 24px, 24px 24px, auto;
            border-radius: 20px;
            padding: 12px 12px 12px 12px;
            box-sizing: border-box;
        }

        body.class-page .modern-table {
            width: 100% !important;
            border-collapse: separate !important;
            border-spacing: 8px !important;
            margin-top: 0 !important;
            table-layout: fixed !important;
            min-width: 0 !important;
            background: transparent !important;
        }

        body.class-page .modern-table thead th {
            background: transparent !important;
            color: transparent !important;
            padding: 0 !important;
            border: none !important;
            box-shadow: none !important;
            text-align: center !important;
            vertical-align: middle !important;
            width: 14.285% !important;
        }

        body.class-page .modern-table thead th::before {
            content: attr(data-day);
            display: flex;
            align-items: center;
            justify-content: center;
            width: 78px;
            height: 42px;
            margin: 0 auto;
            border-radius: 999px;
            background: linear-gradient(90deg, #efd8c2, #f4e2d1);
            color: #b58258;
            font-size: 14px;
            font-weight: 700;
            box-shadow: 0 3px 8px rgba(0,0,0,0.05);
            font-family: "Segoe Script", "Comic Sans MS", cursive;
            text-transform: none;
            letter-spacing: 0;
            box-sizing: border-box;
        }

        body.class-page .modern-table tbody td {
            width: 14.285% !important;
            min-width: 0 !important;
            background: rgba(255,255,255,0.72) !important;
            border: 1px solid rgba(213, 184, 158, 0.45) !important;
            border-radius: 18px !important;
            padding: 8px !important;
            vertical-align: top;
            box-shadow: 0 4px 10px rgba(0,0,0,0.04);
            box-sizing: border-box;
        }

        body.class-page .modern-table tr:hover td {
            background: rgba(255,255,255,0.72) !important;
        }

        body.class-page .desktop-class-item {
            margin: 6px 0;
            padding: 10px;
            background: rgba(255,255,255,0.98);
            border-left: 3px solid #d9a678;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            text-align: center;
        }

        body.class-page .desktop-class-item.vacant-item {
            border-left-color: #c9beb5;
        }

        body.class-page .desktop-class-subject {
            font-size: 14px;
            font-weight: 700;
            color: #7a5a4d;
            margin-bottom: 4px;
            text-transform: uppercase;
            line-height: 1.25;
            word-break: break-word;
        }

        body.class-page .desktop-class-time {
            font-size: 12px;
            font-weight: 600;
            color: #9a7b6a;
            margin-bottom: 8px;
            line-height: 1.35;
        }

        body.class-page .desktop-class-delete {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 7px;
            background: #fff1f0;
            color: #d9534f;
            text-decoration: none;
            font-size: 11px;
            font-weight: 700;
            border: 1px solid rgba(217,83,79,0.18);
        }

        body.class-page .desktop-free {
            text-align: center;
            color: #b59b8b;
            padding: 25px 10px;
            font-style: italic;
            font-size: 12px;
        }

        /* ================================================= */
        /* ================= MOBILE ========================= */
        /* ================================================= */

        @media (max-width: 768px) {
            body.class-page .container.review-container {
                padding: 10px !important;
            }

            body.class-page .add-review-card {
                max-width: 420px;
                margin: 0 auto;
                padding: 14px !important;
                border-radius: 16px !important;
            }

            body.class-page .add-review-card .section-title {
                font-size: 16px;
                margin-bottom: 10px;
            }

            body.class-page .input-label {
                font-size: 11px;
                margin-bottom: 4px;
            }

            body.class-page .modern-form {
                gap: 10px;
            }

            body.class-page .modern-form input,
            body.class-page .modern-form select {
                height: 36px !important;
                font-size: 12px;
                padding: 0 10px;
                border-radius: 10px;
            }

            body.class-page .add-btn {
                height: 36px;
                font-size: 12px;
                border-radius: 10px;
            }

            body.class-page .table-card {
                display: none !important;
            }

            body.class-page .mobile-schedule-card {
                display: block !important;
                background: #fbf7f2 !important;
                color: #6d4c41 !important;
                border-radius: 22px !important;
                padding: 14px !important;
                box-shadow: 0 10px 22px rgba(0,0,0,0.10);
                max-width: 420px;
                margin: 0 auto 20px;
                overflow: hidden;
            }

            body.class-page .mobile-schedule-card .section-title {
                color: #876552 !important;
                text-shadow: none !important;
                font-size: 17px;
                margin-bottom: 10px;
            }

            body.class-page .mobile-schedule-board {
                position: relative;
                background:
                    linear-gradient(to right, rgba(120,120,120,0.08) 1px, transparent 1px),
                    linear-gradient(to bottom, rgba(120,120,120,0.08) 1px, transparent 1px),
                    #fffdfb;
                background-size: 22px 22px, 22px 22px, auto;
                border-radius: 16px;
                padding: 12px;
            }

            body.class-page .mobile-schedule-header {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                margin-bottom: 12px;
            }

            body.class-page .mobile-schedule-title {
                font-size: 24px;
                font-weight: 700;
                color: #c59c75;
                text-align: center;
                line-height: 1.05;
                font-family: "Segoe Script", "Comic Sans MS", cursive;
            }

            body.class-page .mobile-schedule-emoji {
                font-size: 24px;
                flex-shrink: 0;
                transform: translateY(1px);
            }

            body.class-page .mobile-week-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            body.class-page .mobile-day-block {
                background: rgba(255,255,255,0.75);
                border: 1px solid rgba(213, 184, 158, 0.45);
                border-radius: 16px;
                padding: 9px;
                min-height: 140px;
                box-shadow: 0 4px 10px rgba(0,0,0,0.04);
            }

            body.class-page .mobile-day-label {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 58px;
                padding: 6px 12px;
                border-radius: 999px;
                background: linear-gradient(90deg, #efd8c2, #f4e2d1);
                color: #b58258;
                font-size: 14px;
                font-weight: 700;
                margin-bottom: 8px;
                box-shadow: 0 3px 8px rgba(0,0,0,0.05);
                font-family: "Segoe Script", "Comic Sans MS", cursive;
            }

            body.class-page .mobile-day-classes {
                display: flex;
                flex-direction: column;
                gap: 7px;
                max-height: 95px;
                overflow-y: auto;
                padding-right: 2px;
            }

            body.class-page .mobile-day-classes::-webkit-scrollbar {
                width: 4px;
            }

            body.class-page .mobile-day-classes::-webkit-scrollbar-thumb {
                background: rgba(181, 155, 139, 0.55);
                border-radius: 999px;
            }

            body.class-page .mobile-class-item {
                background: rgba(255,255,255,0.98);
                border-left: 3px solid #d9a678;
                border-radius: 10px;
                padding: 8px;
                box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            }

            body.class-page .mobile-class-item.vacant-item {
                border-left-color: #c9beb5;
            }

            body.class-page .mobile-class-subject {
                font-size: 11px;
                font-weight: 700;
                color: #7a5a4d;
                margin-bottom: 4px;
                text-transform: uppercase;
                line-height: 1.25;
                word-break: break-word;
            }

            body.class-page .mobile-class-time {
                font-size: 10px;
                font-weight: 600;
                color: #9a7b6a;
                margin-bottom: 6px;
                line-height: 1.35;
            }

            body.class-page .mobile-class-delete {
                display: inline-block;
                padding: 4px 8px;
                border-radius: 7px;
                background: #fff1f0;
                color: #d9534f;
                text-decoration: none;
                font-size: 10px;
                font-weight: 700;
                border: 1px solid rgba(217,83,79,0.18);
            }

            body.class-page .mobile-free {
                font-size: 11px;
                font-style: italic;
                color: #b59b8b;
                padding: 6px 2px;
            }
        }

        @media (max-width: 480px) {
            body.class-page .add-review-card {
                max-width: 360px;
                padding: 12px !important;
            }

            body.class-page .modern-form input,
            body.class-page .modern-form select {
                height: 34px !important;
                font-size: 11px;
            }

            body.class-page .add-btn {
                height: 34px;
                font-size: 11px;
            }

            body.class-page .mobile-schedule-card {
                max-width: 360px;
                padding: 12px !important;
            }

            body.class-page .mobile-schedule-title {
                font-size: 22px;
            }

            body.class-page .mobile-schedule-emoji {
                font-size: 22px;
            }

            body.class-page .mobile-week-grid {
                gap: 8px;
            }

            body.class-page .mobile-day-block {
                padding: 8px;
                min-height: 132px;
                border-radius: 14px;
            }

            body.class-page .mobile-day-label {
                font-size: 13px;
                min-width: 52px;
                padding: 5px 10px;
                margin-bottom: 7px;
            }

            body.class-page .mobile-day-classes {
                max-height: 88px;
                gap: 6px;
            }

            body.class-page .mobile-class-item {
                padding: 7px;
                border-radius: 9px;
            }

            body.class-page .mobile-class-subject {
                font-size: 10px;
            }

            body.class-page .mobile-class-time {
                font-size: 9px;
            }

            body.class-page .mobile-class-delete {
                font-size: 9px;
                padding: 3px 7px;
            }

            body.class-page .mobile-free {
                font-size: 10px;
            }
        }

        @media (max-width: 360px) {
            body.class-page .add-review-card {
                max-width: 320px;
            }

            body.class-page .mobile-schedule-title {
                font-size: 20px;
            }

            body.class-page .mobile-schedule-emoji {
                font-size: 20px;
            }

            body.class-page .mobile-week-grid {
                grid-template-columns: 1fr;
            }

            body.class-page .mobile-day-block {
                min-height: auto;
            }

            body.class-page .mobile-day-classes {
                max-height: none;
                overflow: visible;
            }
        }

        body.class-page .desktop-day-classes {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        body.class-page .modern-table td {
            padding: 10px;
            vertical-align: top;
        }

        body.class-page .modern-table td > div {
            margin-bottom: 10px;
        }

        /* ========================= */
        /* ✨ HOVER EFFECTS */
        /* ========================= */

        body.class-page .modern-table tbody td:hover {
            transform: translateY(-4px);
            transition: all 0.25s ease;
            box-shadow: 0 10px 20px rgba(0,0,0,0.08);
        }

        body.class-page .desktop-class-item:hover {
            transform: translateY(-3px) scale(1.02);
            transition: all 0.25s ease;
            box-shadow: 0 10px 18px rgba(0,0,0,0.12);
            border-left: 3px solid #c78b5a;
        }

        body.class-page .desktop-class-item.vacant-item:hover {
            border-left: 3px solid #b5a79e;
        }

        body.class-page .desktop-class-delete:hover {
            background: #ffe3e1;
            color: #c0392b;
            transform: scale(1.05);
        }

        body.class-page .modern-table thead th:hover::before {
            transform: scale(1.08);
            box-shadow: 0 6px 14px rgba(0,0,0,0.12);
            transition: all 0.25s ease;
        }

        /* ================================= */
        /* 📱 FLOATING FOOTER (NON-BLOCKING) */
        /* ================================= */
        @media (max-width: 768px) {
            .dashboard-footer {
                position: fixed;
                left: 50%;
                bottom: 10px;
                transform: translateX(-50%) translateY(40px);
                width: calc(100% - 20px);
                max-width: 420px;
                border-radius: 18px;
                z-index: 999;
                opacity: 0;
                transition: opacity 0.3s ease, transform 0.3s ease;
            }

            .dashboard-footer.show-footer {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }

            body.class-page .container.review-container {
                padding-bottom: 85px !important;
            }

            body.class-page .mobile-schedule-card {
                margin-bottom: 12px !important;
            }
        }

        /* ================================================= */
        /* ========== GIRLY CLASS PAGE OVERRIDE ============ */
        /* ================================================= */

        body.girly-class-page {
            background:
                radial-gradient(circle at top left, rgba(255, 196, 226, 0.32), transparent 28%),
                radial-gradient(circle at top right, rgba(236, 210, 255, 0.26), transparent 30%),
                linear-gradient(180deg, #fff7fb 0%, #fff0f8 48%, #fde8f3 100%) !important;
            color: #6d4f63;
        }

        body.girly-class-page::before,
        body.girly-class-page::after {
            content: "";
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            filter: blur(70px);
            opacity: 0.52;
        }

        body.girly-class-page::before {
            width: 280px;
            height: 280px;
            left: -70px;
            top: 110px;
            background: rgba(255, 170, 209, 0.40);
        }

        body.girly-class-page::after {
            width: 320px;
            height: 320px;
            right: -100px;
            bottom: 70px;
            background: rgba(215, 186, 255, 0.34);
        }

        body.girly-class-page .main-header {
            background: linear-gradient(90deg, rgba(255, 191, 222, 0.96), rgba(243, 207, 255, 0.96));
            border-bottom: 1px solid rgba(255,255,255,0.45);
            box-shadow: 0 10px 26px rgba(212, 145, 184, 0.18);
        }

        body.girly-class-page .logo,
        body.girly-class-page .welcome {
            color: #744b65 !important;
        }

        body.girly-class-page .logo-link:hover .logo {
            color: #d95c9f !important;
        }

        body.girly-class-page .nav-pill {
            background: rgba(255,255,255,0.38);
            border: 1px solid rgba(255,255,255,0.50);
            color: #7c566d;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.18);
        }

        body.girly-class-page .nav-pill:hover,
        body.girly-class-page .nav-pill.active {
            color: #b64d86;
            background: linear-gradient(135deg, rgba(255,255,255,0.56), rgba(255, 218, 238, 0.48));
            border-color: rgba(255,255,255,0.62);
            box-shadow:
                0 10px 20px rgba(220, 160, 193, 0.16),
                inset 0 0 0 1px rgba(255,255,255,0.20);
        }

        body.girly-class-page .logout-btn {
            background: linear-gradient(90deg, #ff7db5, #ff5e9d);
            color: #fff;
            box-shadow: 0 8px 18px rgba(255, 94, 157, 0.24);
        }

        body.girly-class-page .logout-btn:hover {
            background: linear-gradient(90deg, #ff69ac, #ff488f);
        }

        body.girly-class-page .header-dropdown-menu {
            background: linear-gradient(145deg, rgba(255, 231, 243, 0.98), rgba(247, 230, 255, 0.98));
            border: 1px solid rgba(255,255,255,0.60);
        }

        body.girly-class-page .dropdown-item {
            color: #754d68;
        }

        body.girly-class-page .dropdown-item.active {
            color: #b64d86;
            background: linear-gradient(135deg, rgba(255,255,255,0.62), rgba(255, 221, 240, 0.42));
            border: 1px solid rgba(255,255,255,0.62);
        }

        body.girly-class-page .dropdown-item.logout-item {
            color: #d55d98;
        }

        body.girly-class-page .add-review-card,
        body.girly-class-page .table-card,
        body.girly-class-page .mobile-schedule-card {
            background:
                radial-gradient(circle at top right, rgba(255,255,255,0.36), transparent 24%),
                linear-gradient(135deg, rgba(255, 213, 231, 0.95), rgba(248, 225, 243, 0.96), rgba(239, 226, 255, 0.97)) !important;
            border: 1px solid rgba(255,255,255,0.62);
            box-shadow:
                0 18px 38px rgba(221, 157, 193, 0.16),
                inset 0 0 0 1px rgba(255,255,255,0.28);
        }

        body.girly-class-page .section-title,
        body.girly-class-page .mobile-schedule-card .section-title {
            color: #714863 !important;
            text-shadow: none !important;
        }

        body.girly-class-page .input-label {
            color: #8d617a !important;
        }

        body.girly-class-page .modern-form input[type="text"],
        body.girly-class-page .modern-form select {
            background: rgba(255,255,255,0.42) !important;
            border: 1px solid rgba(255,255,255,0.60) !important;
            color: #734f67 !important;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.14);
        }

        body.girly-class-page .modern-form input[type="text"]::placeholder {
            color: #9b7288;
        }

        body.girly-class-page .modern-form input[type="text"]:focus,
        body.girly-class-page .modern-form select:focus {
            box-shadow:
                0 0 0 3px rgba(255, 171, 211, 0.18),
                inset 0 0 0 1px rgba(255,255,255,0.20) !important;
            border-color: rgba(255, 144, 196, 0.75) !important;
        }

        body.girly-class-page .add-btn {
            background: linear-gradient(90deg, #ff7fb7, #ff9fcb);
            color: #fff;
            box-shadow: 0 12px 24px rgba(255, 127, 183, 0.28);
            border: none;
        }

        body.girly-class-page .add-btn:hover {
            box-shadow: 0 16px 28px rgba(255, 127, 183, 0.34);
            transform: translateY(-2px) scale(1.02);
        }

        /* preserve schedule layout but recolor it */
        body.girly-class-page .table-wrapper,
        body.girly-class-page .mobile-schedule-board {
            background:
                linear-gradient(to right, rgba(206, 172, 189, 0.10) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(206, 172, 189, 0.10) 1px, transparent 1px),
                rgba(255,255,255,0.34) !important;
            border-radius: 20px;
        }

        body.girly-class-page .modern-table thead th::before,
        body.girly-class-page .mobile-day-label {
            background: linear-gradient(90deg, #ffd4e7, #f1d8ff) !important;
            color: #a85f87 !important;
            box-shadow: 0 3px 8px rgba(226, 164, 198, 0.10);
        }

        body.girly-class-page .modern-table tbody td,
        body.girly-class-page .mobile-day-block {
            background: rgba(255,255,255,0.55) !important;
            border: 1px solid rgba(255,255,255,0.55) !important;
            box-shadow: 0 8px 16px rgba(226, 164, 198, 0.08);
        }

        body.girly-class-page .desktop-class-item,
        body.girly-class-page .mobile-class-item {
            background: rgba(255,255,255,0.84) !important;
            border-left: 3px solid #f19cc4 !important;
            box-shadow: 0 4px 10px rgba(226, 164, 198, 0.08);
        }

        body.girly-class-page .desktop-class-item.vacant-item,
        body.girly-class-page .mobile-class-item.vacant-item {
            border-left-color: #d8b6de !important;
        }

        body.girly-class-page .desktop-class-subject,
        body.girly-class-page .mobile-class-subject {
            color: #7d5470 !important;
        }

        body.girly-class-page .desktop-class-time,
        body.girly-class-page .mobile-class-time,
        body.girly-class-page .desktop-free,
        body.girly-class-page .mobile-free {
            color: #9a7088 !important;
        }

        body.girly-class-page .desktop-class-delete,
        body.girly-class-page .mobile-class-delete {
            background: linear-gradient(90deg, #ff84b6, #ff6ca4) !important;
            color: #fff !important;
            border: none !important;
        }

        body.girly-class-page .desktop-class-delete:hover,
        body.girly-class-page .mobile-class-delete:hover {
            background: linear-gradient(90deg, #ff6da9, #ff558f) !important;
            color: #fff !important;
        }

        body.girly-class-page .mobile-schedule-title {
            color: #ba6f97 !important;
        }

        body.girly-class-page .dashboard-footer {
            background: linear-gradient(90deg, rgba(255, 221, 238, 0.98), rgba(245, 225, 255, 0.98));
            border-top: 1px solid rgba(255,255,255,0.65);
            box-shadow: 0 -8px 22px rgba(212, 148, 185, 0.10);
        }

        body.girly-class-page .footer-logo,
        body.girly-class-page .footer-text,
        body.girly-class-page .footer-email,
        body.girly-class-page .footer-copy,
        body.girly-class-page .footer-credit {
            color: #7a546e !important;
        }

        body.girly-class-page .footer-email:hover {
            color: #d55d99 !important;
        }

        body.girly-class-page .logout-modal {
            background: linear-gradient(145deg, #fff2f9, #fbeefe);
            color: #714b62;
            border: 1px solid rgba(255,255,255,0.75);
            box-shadow: 0 20px 40px rgba(220, 157, 191, 0.20);
        }

        body.girly-class-page .logout-modal h3 {
            color: #7d4e69;
        }

        body.girly-class-page .logout-modal p {
            color: #8e687e;
        }

        body.girly-class-page .logout-cancel-btn {
            background: rgba(255,255,255,0.62);
            color: #7a546c;
            border: 1px solid rgba(255,255,255,0.75);
        }

        body.girly-class-page .logout-confirm-btn {
            background: linear-gradient(90deg, #ff7fb7, #ff96c8);
            color: #fff;
            border: none;
        }

        @media (max-width: 768px) {
            body.girly-class-page .add-review-card,
            body.girly-class-page .mobile-schedule-card {
                border-radius: 20px !important;
            }
        }
    </style>
</head>

<body class="class-page girly-class-page">

<header class="main-header">
    <div class="header-left">
        <a href="index.php" class="logo-link">
            <h1 class="logo">🎀 EduPro</h1>
        </a>
    </div>

    <div class="header-center desktop-nav">
        <a href="review.php" class="nav-link nav-pill nav-review">Review</a>
        <a href="class.php" class="nav-link nav-pill nav-classes active">Classes</a>
        <a href="calendar.php" class="nav-link nav-pill nav-calendar">Calendar</a>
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
                <a href="class.php" class="dropdown-item active">Classes</a>
                <a href="calendar.php" class="dropdown-item">Calendar</a>
                <a href="#" class="dropdown-item logout-item" id="mobileLogoutBtn">Logout</a>
            </div>
        </div>
    </div>
</header>

<div class="container review-container">

    <div class="card fade-in review-card add-review-card">
        <h2 class="section-title">🌸 Add Class</h2>

        <form method="POST" class="review-form modern-form">
            <div class="input-group">
                <label class="input-label">Subject ✿</label>
                <input type="text" name="subject" placeholder="Enter Subject" required>
            </div>

            <div class="input-group">
                <label class="input-label">Day ♡</label>
                <select name="day" required>
                    <option value="" disabled selected>Select Day</option>
                    <?php foreach ($days as $d): ?>
                        <option value="<?php echo $d; ?>"><?php echo $d; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="input-group">
                <label class="input-label">Start Time 🎀</label>
                <select name="start_time" required>
                    <option value="" disabled selected>---</option>
                    <?php
                    for ($h = 6; $h <= 21; $h++) {
                        foreach (['00', '30'] as $m) {
                            $time = sprintf("%02d:%s", $h, $m);
                            echo "<option value='$time'>" . date("g:i A", strtotime($time)) . "</option>";
                        }
                    }
                    ?>
                </select>
            </div>

            <div class="input-group">
                <label class="input-label">End Time ✨</label>
                <select name="end_time" required>
                    <option value="" disabled selected>---</option>
                    <?php
                    for ($h = 6; $h <= 21; $h++) {
                        foreach (['00', '30'] as $m) {
                            $time = sprintf("%02d:%s", $h, $m);
                            echo "<option value='$time'>" . date("g:i A", strtotime($time)) . "</option>";
                        }
                    }
                    ?>
                </select>
            </div>

            <button type="submit" name="add" class="add-btn">Add Class</button>
        </form>
    </div>

    <!-- DESKTOP TABLE -->
    <div class="card fade-in review-card table-card">
        <h2 class="section-title">🗓 Weekly Schedule 🐱</h2>

        <div class="table-wrapper">
            <table class="modern-table" style="width:100%; border-collapse: separate; border-spacing: 5px;">
                <thead>
                    <tr>
                        <?php foreach ($days as $d): ?>
                            <th data-day="<?php echo substr($d, 0, 3); ?>"><?php echo $d; ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <?php foreach ($days as $d): ?>
                            <td valign="top">
                                <div class="desktop-day-classes">
                                    <?php
                                    if (isset($schedule[$d])) {
                                        foreach ($schedule[$d] as $class_html) {
                                            echo $class_html['desktop'];
                                        }
                                    } else {
                                        echo "<div class='desktop-free'>Free</div>";
                                    }
                                    ?>
                                </div>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MOBILE CUTE VERSION -->
    <div class="card fade-in mobile-schedule-card">
        <h2 class="section-title">🗓 Weekly Schedule</h2>

        <div class="mobile-schedule-board">
            <div class="mobile-schedule-header">
                <div class="mobile-schedule-title">My Schedules</div>
                <div class="mobile-schedule-emoji">🐱</div>
            </div>

            <div class="mobile-week-grid">
                <?php foreach ($days as $d): ?>
                    <div class="mobile-day-block">
                        <div class="mobile-day-label"><?php echo substr($d, 0, 3); ?></div>

                        <div class="mobile-day-classes">
                            <?php
                            if (isset($schedule[$d])) {
                                foreach ($schedule[$d] as $class_html) {
                                    echo $class_html['mobile'];
                                }
                            } else {
                                echo "<div class='mobile-free'>Free</div>";
                            }
                            ?>
                        </div>
                    </div>
                <?php endforeach; ?>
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

</body>
</html>