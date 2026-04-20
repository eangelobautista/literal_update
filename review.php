<?php
session_start();

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include "db.php";

/* =========================
   MARK AS DONE
========================= */
if (isset($_POST['mark_done'])) {
    $id = (int)$_POST['review_id'];

    $stmt = $conn->prepare("UPDATE review_schedule SET status='done' WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: review.php");
    exit();
}

/* =========================
   ADD REVIEW
========================= */
if (isset($_POST['add'])) {

    $subject = trim($_POST['subject']);
    $hours = isset($_POST['hours']) ? (int)$_POST['hours'] : 0;
    $minutes = isset($_POST['minutes']) ? (int)$_POST['minutes'] : 0;

    if ($hours < 0) $hours = 0;
    if ($minutes < 0) $minutes = 0;
    if ($minutes > 59) $minutes = 59;

    $seconds = ($hours * 3600) + ($minutes * 60);

    if ($seconds <= 0) {
        echo "<script>alert('Please enter a valid timer.');</script>";
    } else {

        if (isset($_FILES['pdf']) && $_FILES['pdf']['error'] === 0) {

            $fileName = $_FILES['pdf']['name'];
            $fileTmp = $_FILES['pdf']['tmp_name'];
            $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if ($fileType !== "pdf") {
                echo "<script>alert('Only PDF files allowed');</script>";
            } else {

                if (!is_dir("uploads")) {
                    mkdir("uploads", 0777, true);
                }

                $safeFileName = preg_replace("/[^a-zA-Z0-9._-]/", "", $fileName);
                $newFileName = time() . "_" . $safeFileName;

                if (move_uploaded_file($fileTmp, "uploads/" . $newFileName)) {

                    $stmt = $conn->prepare("
                        INSERT INTO review_schedule 
                        (subject, remaining_seconds, original_seconds, status, pdf_file, alarm_played)
                        VALUES (?, ?, ?, 'stopped', ?, 0)
                    ");

                    $stmt->bind_param("siis", $subject, $seconds, $seconds, $newFileName);
                    $stmt->execute();

                    header("Location: review.php");
                    exit();
                } else {
                    echo "<script>alert('Failed to upload PDF file.');</script>";
                }
            }
        } else {
            echo "<script>alert('Please upload a PDF file.');</script>";
        }
    }
}

/* =========================
   PAGINATION - ACTIVE REVIEWS ONLY
========================= */
$limit = 5;

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}

$totalResult = $conn->query("
    SELECT COUNT(*) AS total 
    FROM review_schedule
    WHERE status IS NULL OR status != 'done'
");
$totalRow = $totalResult->fetch_assoc();
$totalReviews = (int)$totalRow['total'];

$totalPages = ($totalReviews > 0) ? (int)ceil($totalReviews / $limit) : 1;

if ($page > $totalPages) {
    $page = $totalPages;
}

$start = ($page - 1) * $limit;

/* ACTIVE REVIEWS */
$result = $conn->query("
    SELECT * FROM review_schedule
    WHERE status IS NULL OR status != 'done'
    ORDER BY id DESC
    LIMIT $start, $limit
");

/* FINISHED REVIEWS */
$finishedResult = $conn->query("
    SELECT * FROM review_schedule
    WHERE status = 'done'
    ORDER BY id DESC
");

$finishedCountResult = $conn->query("
    SELECT COUNT(*) AS total 
    FROM review_schedule
    WHERE status = 'done'
");
$finishedCountRow = $finishedCountResult->fetch_assoc();
$finishedTotal = (int)$finishedCountRow['total'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Review Schedule</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="logo1.png">

    <style>
/* ================================================= */
/* ========= REVIEW INNER BOXES DESKTOP =========== */
/* ================================================= */

.table-card .modern-table td.subject-cell,
.table-card .modern-table td.timer,
.table-card .modern-table td.pdf-cell {
    padding: 18px 12px !important;
    vertical-align: middle;
}

.review-info-box,
.pdf-link-box {
    width: 100%;
    min-height: 52px;
    padding: 10px 14px;
    border-radius: 14px;
    background: linear-gradient(180deg, rgba(255,255,255,0.08), rgba(255,255,255,0.04));
    border: 1px solid rgba(255,255,255,0.10);
    box-shadow:
        0 4px 12px rgba(0,0,0,0.15),
        inset 0 1px 0 rgba(255,255,255,0.05);
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: #fff;
    font-weight: 600;
    transition: all 0.25s ease;
}

.review-info-box:hover,
.pdf-link-box:hover {
    transform: translateY(-2px);
    border-color: rgba(120, 220, 255, 0.35);
    box-shadow:
        0 8px 18px rgba(0,0,0,0.22),
        0 0 0 1px rgba(120, 220, 255, 0.08);
}

.subject-box {
    word-break: break-word;
}

.timer-box {
    font-weight: 700;
    letter-spacing: 0.2px;
    white-space: nowrap;
}

.pdf-box {
    padding: 0;
    background: transparent;
    border: none;
    box-shadow: none;
}

.pdf-link-box {
    color: #8fe8ff;
    font-weight: 700;
    text-decoration: none;
    border-color: rgba(143, 232, 255, 0.22);
}

.pdf-link-box:hover {
    color: #baf3ff;
}

/* ================================================= */
/* ===== REVIEW MOBILE CARD FINAL (ALIGN FIX) ====== */
/* ================================================= */

@media (max-width: 768px) {

    .review-container {
        gap: 18px;
    }

    .container.review-container {
        padding: 10px !important;
    }

    .add-review-card,
    .table-card {
        max-width: 420px;
        width: 100%;
        margin-left: auto !important;
        margin-right: auto !important;
        border-radius: 16px !important;
        box-sizing: border-box;
    }

    .add-review-card {
        padding: 16px !important;
    }

    .table-card {
        padding: 16px !important;
    }

    .table-card .section-title {
        font-size: 16px;
        margin-bottom: 6px !important;
    }

    .table-card .table-wrapper {
        margin-top: 0 !important;
        padding: 0 !important;
        overflow: visible !important;
    }

    .table-card .modern-table,
    .table-card table {
        width: 100% !important;
        min-width: 0 !important;
        margin-top: 0 !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
        table-layout: auto !important;
    }

    .table-card .modern-table tr,
    .table-card table tr {
        display: grid !important;
        grid-template-columns: minmax(0, 1fr) 96px;
        gap: 10px !important;
        padding: 12px !important;
        margin-bottom: 10px !important;
        border-radius: 14px;
        background: rgba(255,255,255,0.08);
        align-items: start;
    }

    .table-card th {
        display: none !important;
    }

    .table-card td {
        display: block !important;
        width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
        background: transparent !important;
        border: none !important;
    }

    .table-card td:not(.action-buttons) {
        margin-bottom: 8px !important;
    }

    .table-card td[data-label]::before {
        content: attr(data-label);
        display: block;
        font-size: 10px !important;
        font-weight: 700;
        text-transform: uppercase;
        opacity: 0.75;
        margin-bottom: 6px !important;
        letter-spacing: 0.5px;
    }

    .table-card .subject-cell {
        grid-column: 1 / 2;
        grid-row: 1;
    }

    .table-card .timer {
        grid-column: 2 / 3;
        grid-row: 1;
    }

    .table-card .pdf-cell {
        grid-column: 1 / 2;
        grid-row: 2;
    }

    .table-card .action-buttons {
        grid-column: 2 / 3;
        grid-row: 2;
        display: flex !important;
        flex-direction: column !important;
        gap: 8px !important;
        align-items: stretch !important;
    }

    .table-card .action-buttons::before {
        content: attr(data-label);
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        opacity: 0.75;
        margin-bottom: 2px;
        letter-spacing: 0.5px;
    }

    .table-card .action-buttons button,
    .table-card .action-buttons .done-btn,
    .table-card .action-buttons .delete-btn {
        width: 100% !important;
        min-width: 0 !important;
        height: 30px !important;
        padding: 6px 8px !important;
        font-size: 10px !important;
        border-radius: 7px !important;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 !important;
    }

    .table-card .action-buttons .timer-reset-btn {
        width: 100% !important;
        min-width: 0 !important;
        max-width: none !important;
        flex: 0 0 auto !important;
    }

    .table-card .delete-btn {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .review-info-box,
    .pdf-link-box {
        min-height: 46px !important;
        padding: 10px 12px !important;
        border-radius: 12px !important;
        font-size: 13px !important;
    }

    .timer-box {
        min-height: 72px !important;
        padding: 10px 8px !important;
        font-size: 14px !important;
        line-height: 1.2 !important;
        white-space: nowrap !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        text-align: center !important;
    }

    .finished-toggle {
        font-size: 13px !important;
        padding: 12px 14px !important;
    }
}

/* SMALL PHONES */
@media (max-width: 480px) {

    .table-card .modern-table tr {
        grid-template-columns: minmax(0, 1fr) 90px !important;
        gap: 9px !important;
    }

    .table-card .action-buttons {
        gap: 7px !important;
    }

    .table-card .action-buttons button,
    .table-card .action-buttons .done-btn,
    .table-card .action-buttons .delete-btn {
        height: 28px !important;
        font-size: 9px !important;
        padding: 5px 6px !important;
        border-radius: 6px !important;
    }

    .timer-box {
        min-height: 68px !important;
        font-size: 13px !important;
        white-space: nowrap !important;
    }
}

/* ================================================= */
/* ============ FINISHED REVIEWS TOGGLE ============ */
/* ================================================= */

.finished-review-wrap {
    margin-top: 18px;
}

.finished-toggle {
    width: 100%;
    border: none;
    cursor: pointer;
    padding: 14px 18px;
    border-radius: 14px;
    background: linear-gradient(135deg, rgba(255,255,255,0.08), rgba(255,255,255,0.04));
    color: #fff;
    font-size: 14px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: 0.3s ease;
    box-shadow: inset 0 0 0 1px rgba(255,255,255,0.06);
}

.finished-toggle:hover {
    transform: translateY(-1px);
    background: linear-gradient(135deg, rgba(255,255,255,0.12), rgba(255,255,255,0.06));
}

.finished-toggle-left {
    display: flex;
    align-items: center;
    gap: 10px;
}

.finished-count-badge {
    min-width: 28px;
    height: 28px;
    padding: 0 10px;
    border-radius: 999px;
    background: linear-gradient(90deg, #00c6ff, #0072ff);
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 700;
}

.finished-arrow {
    font-size: 16px;
    transition: transform 0.3s ease;
}

.finished-toggle.active .finished-arrow {
    transform: rotate(180deg);
}

.finished-reviews-panel {
    max-height: 0;
    overflow: hidden;
    opacity: 0;
    margin-top: 0;
    transition: max-height 0.4s ease, opacity 0.3s ease, margin-top 0.3s ease;
}

.finished-reviews-panel.show {
    max-height: 1200px;
    opacity: 1;
    margin-top: 14px;
}

.finished-inner-card {
    padding: 14px;
    border-radius: 16px;
    background: rgba(255,255,255,0.05);
    box-shadow: inset 0 0 0 1px rgba(255,255,255,0.05);
}

.finished-label {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 90px;
    padding: 6px 12px;
    border-radius: 999px;
    background: rgba(46, 204, 113, 0.15);
    color: #8cffb0;
    font-size: 12px;
    font-weight: 700;
}

.finished-empty {
    text-align: center;
    color: rgba(255,255,255,0.75);
    padding: 18px 10px;
    font-size: 14px;
}

/* ================================================= */
/* =============== TIMER BUTTON STATES ============= */
/* ================================================= */

.action-buttons button:disabled {
    opacity: 0.45;
    cursor: not-allowed;
    pointer-events: none;
    box-shadow: none !important;
    transform: none !important;
    filter: grayscale(20%);
}

/* ================================================= */
/* ========== GIRLY REVIEW PAGE OVERRIDE =========== */
/* ================================================= */

body.girly-review-page {
    background:
        radial-gradient(circle at top left, rgba(255, 195, 225, 0.34), transparent 28%),
        radial-gradient(circle at top right, rgba(243, 210, 255, 0.26), transparent 30%),
        linear-gradient(180deg, #fff7fb 0%, #ffeef7 45%, #fde8f3 100%);
    color: #6d4f63;
}

body.girly-review-page::before,
body.girly-review-page::after {
    content: "";
    position: fixed;
    border-radius: 50%;
    pointer-events: none;
    z-index: 0;
    filter: blur(70px);
    opacity: 0.55;
}

body.girly-review-page::before {
    width: 280px;
    height: 280px;
    left: -70px;
    top: 100px;
    background: rgba(255, 170, 209, 0.42);
}

body.girly-review-page::after {
    width: 320px;
    height: 320px;
    right: -110px;
    bottom: 60px;
    background: rgba(214, 183, 255, 0.34);
}

body.girly-review-page .main-header {
    background: linear-gradient(90deg, rgba(255, 191, 222, 0.96), rgba(243, 207, 255, 0.96));
    border-bottom: 1px solid rgba(255,255,255,0.45);
    box-shadow: 0 10px 26px rgba(212, 145, 184, 0.18);
}

body.girly-review-page .logo,
body.girly-review-page .welcome {
    color: #744b65 !important;
}

body.girly-review-page .logo-link:hover .logo {
    color: #d95c9f !important;
}

body.girly-review-page .nav-pill {
    background: rgba(255,255,255,0.38);
    border: 1px solid rgba(255,255,255,0.50);
    color: #7c566d;
    box-shadow: inset 0 0 0 1px rgba(255,255,255,0.18);
}

body.girly-review-page .nav-pill:hover,
body.girly-review-page .nav-pill.active {
    color: #b64d86;
    background: linear-gradient(135deg, rgba(255,255,255,0.56), rgba(255, 218, 238, 0.48));
    border-color: rgba(255,255,255,0.62);
    box-shadow:
        0 10px 20px rgba(220, 160, 193, 0.16),
        inset 0 0 0 1px rgba(255,255,255,0.20);
}

body.girly-review-page .logout-btn {
    background: linear-gradient(90deg, #ff7db5, #ff5e9d);
    color: #fff;
    box-shadow: 0 8px 18px rgba(255, 94, 157, 0.24);
}

body.girly-review-page .logout-btn:hover {
    background: linear-gradient(90deg, #ff69ac, #ff488f);
}

body.girly-review-page .header-dropdown-menu {
    background: linear-gradient(145deg, rgba(255, 231, 243, 0.98), rgba(247, 230, 255, 0.98));
    border: 1px solid rgba(255,255,255,0.60);
}

body.girly-review-page .dropdown-item {
    color: #754d68;
}

body.girly-review-page .dropdown-item.active {
    color: #b64d86;
    background: linear-gradient(135deg, rgba(255,255,255,0.62), rgba(255, 221, 240, 0.42));
    border: 1px solid rgba(255,255,255,0.62);
}

body.girly-review-page .dropdown-item.logout-item {
    color: #d55d98;
}

body.girly-review-page .add-review-card,
body.girly-review-page .table-card {
    background:
        radial-gradient(circle at top right, rgba(255,255,255,0.36), transparent 24%),
        linear-gradient(135deg, rgba(255, 213, 231, 0.95), rgba(248, 225, 243, 0.96), rgba(239, 226, 255, 0.97));
    border: 1px solid rgba(255,255,255,0.62);
    box-shadow:
        0 18px 38px rgba(221, 157, 193, 0.16),
        inset 0 0 0 1px rgba(255,255,255,0.28);
}

body.girly-review-page .section-title {
    color: #714863;
    text-shadow: none;
}

body.girly-review-page .modern-form label,
body.girly-review-page .input-group label,
body.girly-review-page .timer-help-text {
    color: #8d617a !important;
    font-weight: 700;
}

body.girly-review-page .modern-form input,
body.girly-review-page .modern-form select,
body.girly-review-page .custom-file-btn,
body.girly-review-page .file-name-wrap {
    background: rgba(255,255,255,0.42) !important;
    border: 1px solid rgba(255,255,255,0.60) !important;
    color: #734f67 !important;
    box-shadow: inset 0 0 0 1px rgba(255,255,255,0.14);
}

body.girly-review-page .modern-form input::placeholder {
    color: #9b7288;
}

body.girly-review-page .modern-form input:focus,
body.girly-review-page .modern-form select:focus {
    box-shadow:
        0 0 0 3px rgba(255, 171, 211, 0.18),
        inset 0 0 0 1px rgba(255,255,255,0.20) !important;
    border-color: rgba(255, 144, 196, 0.75) !important;
}

body.girly-review-page .add-btn {
    background: linear-gradient(90deg, #ff7fb7, #ff9fcb);
    color: #fff;
    box-shadow: 0 12px 24px rgba(255, 127, 183, 0.28);
}

body.girly-review-page .add-btn:hover {
    box-shadow: 0 16px 28px rgba(255, 127, 183, 0.34);
    transform: translateY(-2px) scale(1.02);
}

body.girly-review-page .table-wrapper {
    background: rgba(255,255,255,0.10);
    border-radius: 20px;
}

body.girly-review-page .modern-table th {
    background: linear-gradient(90deg, rgba(255, 191, 221, 0.75), rgba(235, 211, 255, 0.72));
    color: #764b66;
    border: none !important;
}

body.girly-review-page .modern-table td {
    background: rgba(255,255,255,0.08);
}

body.girly-review-page .modern-table tr:hover td {
    background: rgba(255,255,255,0.11);
}

body.girly-review-page .review-info-box,
body.girly-review-page .pdf-link-box {
    background: linear-gradient(180deg, rgba(255,255,255,0.42), rgba(255,255,255,0.20));
    border: 1px solid rgba(255,255,255,0.55);
    color: #734c67;
    box-shadow:
        0 8px 18px rgba(226, 164, 198, 0.12),
        inset 0 1px 0 rgba(255,255,255,0.28);
}

body.girly-review-page .review-info-box:hover,
body.girly-review-page .pdf-link-box:hover {
    transform: translateY(-2px);
    border-color: rgba(255, 162, 206, 0.60);
    box-shadow:
        0 12px 22px rgba(226, 164, 198, 0.20),
        0 0 0 1px rgba(255, 173, 213, 0.18);
}

body.girly-review-page .pdf-link-box {
    color: #c3538c;
}

body.girly-review-page .pdf-link-box:hover {
    color: #a43d72;
}

body.girly-review-page .start-btn {
    background: linear-gradient(90deg, #ff87bd, #ff70a8) !important;
    color: #fff !important;
    border: none !important;
}

body.girly-review-page .stop-btn {
    background: linear-gradient(90deg, #f3a3c7, #e688b7) !important;
    color: #fff !important;
    border: none !important;
}

body.girly-review-page .timer-reset-btn {
    background: linear-gradient(90deg, #e7b6ff, #d49fff) !important;
    color: #fff !important;
    border: none !important;
}

body.girly-review-page .done-btn {
    background: linear-gradient(90deg, #ff9ed0, #ff7fbc) !important;
    color: #fff !important;
    border: none !important;
}

body.girly-review-page .delete-btn {
    background: linear-gradient(90deg, #ff6d9f, #ff4e87) !important;
    color: #fff !important;
    border: none !important;
}

body.girly-review-page .page-btn {
    background: rgba(255,255,255,0.42);
    color: #8a5d76;
    border: 1px solid rgba(255,255,255,0.62);
    box-shadow: 0 8px 16px rgba(224, 166, 197, 0.10);
}

body.girly-review-page .page-btn.active,
body.girly-review-page .page-btn:hover {
    background: linear-gradient(90deg, #ff7fb7, #ff96c8);
    color: #fff;
    border-color: transparent;
}

body.girly-review-page .pagination-info {
    color: #8a6179;
}

body.girly-review-page .finished-toggle {
    background: linear-gradient(135deg, rgba(255,255,255,0.42), rgba(255,255,255,0.24));
    color: #744c66;
    border: 1px solid rgba(255,255,255,0.55);
    box-shadow: 0 10px 20px rgba(222, 161, 195, 0.10);
}

body.girly-review-page .finished-toggle:hover {
    background: linear-gradient(135deg, rgba(255,255,255,0.52), rgba(255,255,255,0.28));
}

body.girly-review-page .finished-count-badge {
    background: linear-gradient(90deg, #ff7fb7, #ff96c8);
}

body.girly-review-page .finished-inner-card {
    background: rgba(255,255,255,0.14);
    box-shadow: inset 0 0 0 1px rgba(255,255,255,0.18);
}

body.girly-review-page .finished-label {
    background: rgba(255, 145, 196, 0.18);
    color: #c2528b;
}

body.girly-review-page .finished-empty {
    color: #8d667d;
}

body.girly-review-page .dashboard-footer {
    background: linear-gradient(90deg, rgba(255, 221, 238, 0.98), rgba(245, 225, 255, 0.98));
    border-top: 1px solid rgba(255,255,255,0.65);
    box-shadow: 0 -8px 22px rgba(212, 148, 185, 0.10);
}

body.girly-review-page .footer-logo,
body.girly-review-page .footer-text,
body.girly-review-page .footer-email,
body.girly-review-page .footer-copy,
body.girly-review-page .footer-credit {
    color: #7a546e !important;
}

body.girly-review-page .footer-email:hover {
    color: #d55d99 !important;
}

body.girly-review-page .logout-modal,
body.girly-review-page .timer-finished-modal {
    background: linear-gradient(145deg, #fff2f9, #fbeefe);
    color: #714b62;
    border: 1px solid rgba(255,255,255,0.75);
    box-shadow: 0 20px 40px rgba(220, 157, 191, 0.20);
}

body.girly-review-page .logout-modal h3,
body.girly-review-page .timer-finished-modal h3 {
    color: #7d4e69;
}

body.girly-review-page .logout-modal p,
body.girly-review-page .timer-finished-modal p {
    color: #8e687e;
}

body.girly-review-page .logout-cancel-btn {
    background: rgba(255,255,255,0.62);
    color: #7a546c;
    border: 1px solid rgba(255,255,255,0.75);
}

body.girly-review-page .logout-confirm-btn,
body.girly-review-page .timer-finished-btn {
    background: linear-gradient(90deg, #ff7fb7, #ff96c8);
    color: #fff;
    border: none;
}

@media (max-width: 768px) {
    body.girly-review-page .add-review-card,
    body.girly-review-page .table-card {
        border-radius: 20px !important;
    }

    body.girly-review-page .table-card .modern-table tr,
    body.girly-review-page .table-card table tr {
        background: rgba(255,255,255,0.26) !important;
        border: 1px solid rgba(255,255,255,0.45);
        box-shadow: 0 8px 18px rgba(226, 164, 198, 0.08);
    }

    body.girly-review-page .table-card td[data-label]::before,
    body.girly-review-page .table-card .action-buttons::before {
        color: #a16c86;
        opacity: 1;
    }

    body.girly-review-page .section-title {
        font-size: 17px !important;
    }
}

/* ================================================= */
/* =========== READABILITY FIX FOR REVIEW ========== */
/* ================================================= */

body.girly-review-page {
    color: #65465d !important;
}

body.girly-review-page .section-title {
    color: #6e415d !important;
    font-weight: 800 !important;
}

body.girly-review-page .modern-form label,
body.girly-review-page .input-group label,
body.girly-review-page .timer-help-text {
    color: #7b546b !important;
    font-weight: 700 !important;
}

body.girly-review-page .modern-form input,
body.girly-review-page .modern-form select {
    background: rgba(255, 255, 255, 0.72) !important;
    border: 1px solid rgba(222, 174, 202, 0.85) !important;
    color: #5f4255 !important;
    font-weight: 600 !important;
}

body.girly-review-page .modern-form input::placeholder {
    color: #8e6a80 !important;
    opacity: 1 !important;
}

body.girly-review-page .custom-file-btn,
body.girly-review-page .file-name-wrap {
    background: rgba(255, 255, 255, 0.78) !important;
    border: 1px solid rgba(221, 178, 203, 0.9) !important;
    color: #664658 !important;
    font-weight: 700 !important;
}

body.girly-review-page .custom-file-btn:hover {
    background: rgba(255, 255, 255, 0.92) !important;
}

body.girly-review-page .file-name-wrap {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    min-width: 0;
}

body.girly-review-page .file-name {
    color: #6b4a5d !important;
    font-weight: 700 !important;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

body.girly-review-page .file-name:not(.has-file) {
    color: #8a7080 !important;
    opacity: 1 !important;
}

body.girly-review-page .remove-file-btn {
    color: #c44f84 !important;
    background: rgba(255,255,255,0.75) !important;
    border: 1px solid rgba(221, 178, 203, 0.9) !important;
}

body.girly-review-page .add-btn {
    background: linear-gradient(90deg, #f56cab, #f88cbd) !important;
    color: #ffffff !important;
    font-weight: 800 !important;
    letter-spacing: 0.2px;
}

body.girly-review-page .modern-table th {
    color: #6a445a !important;
    font-weight: 800 !important;
}

body.girly-review-page .modern-table td {
    color: #67485c !important;
}

body.girly-review-page .review-info-box,
body.girly-review-page .pdf-link-box {
    background: linear-gradient(180deg, rgba(255,255,255,0.68), rgba(255,255,255,0.42)) !important;
    border: 1px solid rgba(221, 181, 205, 0.9) !important;
    color: #67485c !important;
    font-weight: 700 !important;
}

body.girly-review-page .subject-box {
    color: #66485b !important;
}

body.girly-review-page .timer-box {
    color: #65455a !important;
    font-weight: 800 !important;
}

body.girly-review-page .pdf-link-box {
    color: #bf4e87 !important;
    text-decoration: none !important;
    font-weight: 800 !important;
}

body.girly-review-page .pdf-link-box:hover {
    color: #9d3469 !important;
}

body.girly-review-page .start-btn,
body.girly-review-page .stop-btn,
body.girly-review-page .timer-reset-btn,
body.girly-review-page .done-btn,
body.girly-review-page .delete-btn {
    color: #ffffff !important;
    font-weight: 800 !important;
    text-shadow: none !important;
}

body.girly-review-page .action-buttons button:disabled {
    opacity: 0.65 !important;
    color: #fff !important;
}

body.girly-review-page .finished-toggle {
    color: #6f4c60 !important;
    font-weight: 800 !important;
}

body.girly-review-page .finished-count-badge {
    color: #fff !important;
}

body.girly-review-page .finished-empty,
body.girly-review-page .empty-reviews,
body.girly-review-page .pagination-info {
    color: #7a5a6e !important;
    font-weight: 600 !important;
}

.review-form.improved-form {
    display: grid;
    grid-template-columns: 1.15fr 1.15fr 1.2fr 1fr;
    gap: 16px;
    align-items: end;
}

.review-form.improved-form .input-group {
    min-width: 0;
}

.review-form.improved-form .btn-group {
    display: flex;
    align-items: end;
}

.review-form.improved-form .btn-group .add-btn {
    width: 100%;
    min-height: 48px;
}

.timer-fields {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.custom-file-upload {
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 10px;
    align-items: center;
}

@media (max-width: 992px) {
    .review-form.improved-form {
        grid-template-columns: 1fr 1fr;
    }

    .review-form.improved-form .btn-group {
        grid-column: 1 / -1;
    }
}

@media (max-width: 768px) {
    .review-form.improved-form {
        grid-template-columns: 1fr;
        gap: 14px;
    }

    .custom-file-upload {
        grid-template-columns: 1fr;
    }

    body.girly-review-page .file-name-wrap {
        min-height: 44px;
    }

    body.girly-review-page .modern-form label,
    body.girly-review-page .timer-help-text,
    body.girly-review-page .file-name,
    body.girly-review-page .review-info-box,
    body.girly-review-page .pdf-link-box {
        font-size: 13px !important;
    }
}
</style>
</head>
<body class="review-page girly-review-page">

<header class="main-header">
    <div class="header-left">
        <a href="index.php" class="logo-link">
            <h1 class="logo">🎀 EduPro</h1>
        </a>
    </div>

    <div class="header-center desktop-nav">
        <a href="review.php" class="nav-link nav-pill nav-review active">Review</a>
        <a href="class.php" class="nav-link nav-pill nav-classes">Classes</a>
        <a href="calendar.php" class="nav-link nav-pill nav-calendar">Calendar</a>
    </div>

    <div class="header-right">
        <span class="welcome">
            Hi, <?php echo htmlspecialchars($_SESSION['username']); ?>
        </span>

        <a href="#" class="logout-btn desktop-logout" id="desktopLogoutBtn">Logout</a>

        <div class="header-menu-wrap">
            <button type="button" class="menu-toggle-btn" id="menuToggleBtn" aria-label="Open menu">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <div class="header-dropdown-menu" id="headerDropdownMenu">
                <a href="review.php" class="dropdown-item active">Review</a>
                <a href="class.php" class="dropdown-item">Classes</a>
                <a href="calendar.php" class="dropdown-item">Calendar</a>
                <a href="#" class="dropdown-item logout-item" id="mobileLogoutBtn">Logout</a>
            </div>
        </div>
    </div>
</header>

<div class="container review-container">

    <div class="card fade-in review-card add-review-card">
        <h2 class="section-title">🌸 Add Review</h2>

        <form method="POST" enctype="multipart/form-data" class="review-form modern-form improved-form">

            <div class="input-group">
                <label>Subject ✿</label>
                <input type="text" name="subject" placeholder="Enter subject" required>
            </div>

            <div class="input-group timer-input-group">
                <label>Timer Duration ♡</label>
                <div class="timer-fields">
                    <input type="number" name="hours" placeholder="Hours" min="0" value="0" required>
                    <input type="number" name="minutes" placeholder="Minutes" min="0" max="59" value="0" required>
                </div>
                <small class="timer-help-text">Set hours and/or minutes</small>
            </div>

            <div class="input-group file-group">
                <label>Upload PDF 🎀</label>

                <div class="custom-file-upload">
                    <input type="file" name="pdf" id="pdfInput" accept="application/pdf" required>

                    <label for="pdfInput" class="custom-file-btn">Choose File</label>

                    <div class="file-name-wrap">
                        <span id="fileName" class="file-name">No file chosen</span>

                        <button type="button" id="removeFileBtn" class="remove-file-btn" aria-label="Remove selected file">
                            &times;
                        </button>
                    </div>
                </div>
            </div>

            <div class="input-group btn-group">
                <button type="submit" name="add" class="add-btn">Add Review</button>
            </div>

        </form>
    </div>

    <div class="card fade-in review-card table-card">
        <h2 class="section-title">🎀 Your Reviews</h2>

        <div class="table-wrapper">
            <table class="modern-table">
                <tr>
                    <th>Subject</th>
                    <th>Timer</th>
                    <th>PDF</th>
                    <th>Actions</th>
                </tr>

                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <?php
                            $reviewId = (int)$row['id'];
                            $startUnix = isset($row['start_time_unix']) ? (int)$row['start_time_unix'] : 0;
                            $remainingSeconds = isset($row['remaining_seconds']) ? (int)$row['remaining_seconds'] : 0;
                            $originalSeconds = isset($row['original_seconds']) ? (int)$row['original_seconds'] : 0;
                            $status = isset($row['status']) ? $row['status'] : 'stopped';

                            $isRunning = ($status === 'running' && $remainingSeconds > 0);
                            $hasStarted = ($remainingSeconds < $originalSeconds) || $isRunning;

                            $startDisabled = $isRunning ? 'disabled' : '';
                            $stopDisabled  = $isRunning ? '' : 'disabled';
                            $resetDisabled = $hasStarted ? '' : 'disabled';

                            $hrs  = floor($remainingSeconds / 3600);
                            $mins = floor(($remainingSeconds % 3600) / 60);
                            $secs = $remainingSeconds % 60;
                            $formattedTime = $hrs . "h " . $mins . "m " . $secs . "s";
                        ?>
                        <tr>
                            <td class="subject-cell" data-label="Subject">
                                <div class="review-info-box subject-box">
                                    <?php echo htmlspecialchars($row['subject']); ?>
                                </div>
                            </td>

                            <td class="timer"
                                data-label="Timer"
                                data-id="<?php echo $reviewId; ?>"
                                data-seconds="<?php echo $remainingSeconds; ?>"
                                data-original-seconds="<?php echo $originalSeconds; ?>"
                                data-status="<?php echo htmlspecialchars($status); ?>"
                                data-start-unix="<?php echo $startUnix; ?>"
                                data-subject="<?php echo htmlspecialchars($row['subject']); ?>"
                                data-alarm-played="<?php echo isset($row['alarm_played']) ? (int)$row['alarm_played'] : 0; ?>">
                                <div class="review-info-box timer-box">
                                    <?php echo $formattedTime; ?>
                                </div>
                            </td>

                            <td class="pdf-cell" data-label="PDF">
                                <div class="review-info-box pdf-box">
                                    <a class="pdf-link pdf-link-box"
                                       href="uploads/<?php echo htmlspecialchars($row['pdf_file']); ?>"
                                       target="_blank">
                                       View PDF
                                    </a>
                                </div>
                            </td>

                            <td class="action-buttons" data-label="Actions">
                                <button
                                    type="button"
                                    id="start-btn-<?php echo $reviewId; ?>"
                                    class="start-btn"
                                    onclick="startTimer(<?php echo $reviewId; ?>)"
                                    <?php echo $startDisabled; ?>>
                                    Start
                                </button>

                                <button
                                    type="button"
                                    id="stop-btn-<?php echo $reviewId; ?>"
                                    class="stop-btn"
                                    onclick="stopTimer(<?php echo $reviewId; ?>)"
                                    <?php echo $stopDisabled; ?>>
                                    Stop
                                </button>

                                <button
                                    type="button"
                                    id="reset-btn-<?php echo $reviewId; ?>"
                                    class="timer-reset-btn"
                                    onclick="resetTimer(<?php echo $reviewId; ?>)"
                                    <?php echo $resetDisabled; ?>>
                                    Reset
                                </button>

                                <button
                                    type="button"
                                    class="done-btn open-done-modal"
                                    data-review-id="<?php echo $reviewId; ?>">
                                    Done
                                </button>

                                <a class="delete-btn delete-review-btn"
                                   href="delete_review.php?id=<?php echo $reviewId; ?>">
                                   Delete
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="empty-reviews">No active reviews found.</td>
                    </tr>
                <?php endif; ?>
            </table>
        </div>

        <?php if ($totalReviews > 0): ?>
            <div class="pagination-wrap">
                <div class="pagination-info">
                    Showing <?php echo $start + 1; ?>-<?php echo min($start + $limit, $totalReviews); ?> of <?php echo $totalReviews; ?> reviews
                </div>

                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="review.php?page=<?php echo $page - 1; ?>" class="page-btn">Prev</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="review.php?page=<?php echo $i; ?>" class="page-btn <?php echo ($i == $page) ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="review.php?page=<?php echo $page + 1; ?>" class="page-btn">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="finished-review-wrap">
            <button type="button" class="finished-toggle" id="finishedToggleBtn">
                <span class="finished-toggle-left">
                    <span>🌷 Finished Reviews</span>
                    <span class="finished-count-badge"><?php echo $finishedTotal; ?></span>
                </span>
                <span class="finished-arrow" id="finishedArrow">▼</span>
            </button>

            <div class="finished-reviews-panel" id="finishedReviewsPanel">
                <div class="finished-inner-card">
                    <?php if ($finishedResult && $finishedResult->num_rows > 0): ?>
                        <div class="table-wrapper">
                            <table class="modern-table">
                                <tr>
                                    <th>Subject</th>
                                    <th>Status</th>
                                    <th>PDF</th>
                                    <th>Actions</th>
                                </tr>

                                <?php while ($doneRow = $finishedResult->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="Subject" class="subject-cell">
                                            <div class="review-info-box subject-box">
                                                <?php echo htmlspecialchars($doneRow['subject']); ?>
                                            </div>
                                        </td>

                                        <td data-label="Status">
                                            <div class="review-info-box">
                                                <span class="finished-label">✔ Finished</span>
                                            </div>
                                        </td>

                                        <td data-label="PDF" class="pdf-cell">
                                            <div class="review-info-box pdf-box">
                                                <a class="pdf-link pdf-link-box"
                                                   href="uploads/<?php echo htmlspecialchars($doneRow['pdf_file']); ?>"
                                                   target="_blank">
                                                   View PDF
                                                </a>
                                            </div>
                                        </td>

                                        <td class="action-buttons" data-label="Actions">
                                            <a class="delete-btn delete-review-btn"
                                               href="delete_review.php?id=<?php echo (int)$doneRow['id']; ?>">
                                               Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="finished-empty">No finished reviews yet.</div>
                    <?php endif; ?>
                </div>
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

<div id="timerFinishedModal" class="timer-finished-overlay">
    <div class="timer-finished-modal">
        <div class="timer-finished-icon">⏰</div>
        <h3>Time's Up!</h3>
        <p id="timerFinishedText">Your review timer has finished.</p>
        <button type="button" id="closeTimerFinishedModal" class="timer-finished-btn">OK</button>
    </div>
</div>

<div id="deleteModal" class="logout-modal-overlay">
    <div class="logout-modal">
        <button type="button" class="logout-modal-close" id="closeDeleteModal">&times;</button>

        <div class="logout-modal-icon">🗑️</div>
        <h3>Confirm Delete</h3>
        <p>Are you sure you want to delete this review?</p>

        <div class="logout-modal-actions">
            <button type="button" class="logout-cancel-btn" id="cancelDeleteBtn">Cancel</button>
            <button type="button" class="logout-confirm-btn" id="confirmDeleteBtn">Yes, Delete</button>
        </div>
    </div>
</div>

<div id="doneModal" class="logout-modal-overlay">
    <div class="logout-modal">
        <button type="button" class="logout-modal-close" id="closeDoneModal">&times;</button>

        <div class="logout-modal-icon">✅</div>
        <h3>Confirm Done</h3>
        <p>Are you sure you're done with this review?</p>

        <div class="logout-modal-actions">
            <button type="button" class="logout-cancel-btn" id="cancelDoneBtn">Cancel</button>

            <form method="POST" id="doneForm" style="display:inline;">
                <input type="hidden" name="review_id" id="doneReviewId">
                <button type="submit" name="mark_done" class="logout-confirm-btn">Yes, I'm Done</button>
            </form>
        </div>
    </div>
</div>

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
            <div class="footer-text">
                Angelo B.
            </div>

            <a href="https://mail.google.com/mail/?view=cm&fs=1&to=edwinangelobautista7@gmail.com"
                target="_blank"
               class="footer-email">
                📧 edwinangelobautista7@gmail.com
            </a>
        </div>

        <div style="text-align:right">
            <div class="footer-copy">
                © <?php echo date("Y"); ?> EduPro
            </div>
            <div class="footer-credit">
                Made for you to focus with love.
            </div>
        </div>
    </div>
</footer>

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
        if (window.scrollY > 120) {
            footer.classList.add("show-footer");
        } else {
            footer.classList.remove("show-footer");
        }
    }

    window.addEventListener("scroll", checkFooter);
    checkFooter();

    const doneModal = document.getElementById("doneModal");
    const closeDoneModal = document.getElementById("closeDoneModal");
    const cancelDoneBtn = document.getElementById("cancelDoneBtn");
    const doneReviewId = document.getElementById("doneReviewId");
    const openDoneButtons = document.querySelectorAll(".open-done-modal");

    function openDoneModal(reviewId) {
        doneReviewId.value = reviewId;
        doneModal.classList.add("show");
        document.body.classList.add("modal-open");
    }

    function hideDoneModal() {
        doneModal.classList.remove("show");
        document.body.classList.remove("modal-open");
    }

    openDoneButtons.forEach(function (button) {
        button.addEventListener("click", function () {
            const reviewId = this.getAttribute("data-review-id");
            openDoneModal(reviewId);
        });
    });

    if (closeDoneModal) {
        closeDoneModal.addEventListener("click", hideDoneModal);
    }

    if (cancelDoneBtn) {
        cancelDoneBtn.addEventListener("click", hideDoneModal);
    }

    if (doneModal) {
        doneModal.addEventListener("click", function (e) {
            if (e.target === doneModal) {
                hideDoneModal();
            }
        });
    }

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
    const pdfInput = document.getElementById("pdfInput");
    const fileName = document.getElementById("fileName");
    const removeFileBtn = document.getElementById("removeFileBtn");

    if (!pdfInput || !fileName || !removeFileBtn) return;

    function resetFileInput() {
        pdfInput.value = "";
        fileName.textContent = "No file chosen";
        fileName.classList.remove("has-file");
        removeFileBtn.classList.remove("show");
    }

    pdfInput.addEventListener("change", function () {
        if (pdfInput.files && pdfInput.files.length > 0) {
            fileName.textContent = pdfInput.files[0].name;
            fileName.classList.add("has-file");
            removeFileBtn.classList.add("show");
        } else {
            resetFileInput();
        }
    });

    removeFileBtn.addEventListener("click", function () {
        resetFileInput();
    });
});
</script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const finishedToggleBtn = document.getElementById("finishedToggleBtn");
    const finishedReviewsPanel = document.getElementById("finishedReviewsPanel");

    if (finishedToggleBtn && finishedReviewsPanel) {
        finishedToggleBtn.addEventListener("click", function () {
            finishedToggleBtn.classList.toggle("active");
            finishedReviewsPanel.classList.toggle("show");
        });
    }
});
</script>

</body>
</html>