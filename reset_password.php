<?php
session_start();
include "db.php";

if (!isset($_SESSION['reset_user'])) {
    header("Location: login.php");
    exit();
}

$message = "";
$success = false;

if (isset($_POST['reset_password'])) {

    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    $username = $_SESSION['reset_user'];

    if ($new_password === "" || $confirm_password === "") {
        $message = "Please fill in both password fields.";
    } elseif ($new_password !== $confirm_password) {
        $message = "Passwords do not match. Please try again.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE username=?");
        $stmt->bind_param("ss", $new_password, $username);

        if ($stmt->execute()) {
            unset($_SESSION['reset_user']);
            $success = true;
        } else {
            $message = "Something went wrong. Please try again.";
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password</title>
    <link rel="stylesheet" href="style.css?v=6">
    <link rel="icon" type="image/png" href="logo1.png">
</head>
<body class="login-page<?php echo $success ? ' modal-open' : ''; ?>">

    <div class="login-bg-shape shape1"></div>
    <div class="login-bg-shape shape2"></div>

    <div class="login-wrapper">
        <div class="reset-box minimized-card" id="resetBox">
            <span class="neon-line top-left"></span>
            <span class="neon-line right-mid"></span>
            <span class="neon-line left-mid"></span>
            <span class="neon-line bottom-right"></span>

            <span class="spark pink"></span>
            <span class="spark blue"></span>

            <div class="mini-card-label">❤ RESET ❤</div>

            <div class="reset-panel">
                <div class="reset-title">NEW PASSWORD</div>

                <?php if ($message != ""): ?>
                    <div class="reset-message"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <form method="POST" class="reset-form" autocomplete="off">
                    <input type="password" name="new_password" placeholder="New Password" required>
                    <input type="password" name="confirm_password" placeholder="Confirm Password" required>

                    <button type="submit" name="reset_password" class="reset-btn">Update Password</button>
                    <a href="forgot_password.php" class="reset-back">← Back</a>
                </form>
            </div>
        </div>
    </div>

    <?php if ($success): ?>
    <div id="passwordSuccessModal" class="logout-modal-overlay show success-modal-overlay">
        <div class="logout-modal success-modal">
            <button type="button" class="logout-modal-close" id="closePasswordSuccessModal">&times;</button>

            <div class="logout-modal-icon success-modal-icon">✅</div>
            <h3>Password Changed</h3>
            <p>Your password has been successfully changed.</p>

            <div class="logout-modal-actions success-modal-actions">
                <button type="button" class="success-login-btn" id="goToLoginBtn">Go to Login</button>
            </div>
        </div>
    </div>

    <script>
        const passwordSuccessModal = document.getElementById("passwordSuccessModal");
        const closePasswordSuccessModal = document.getElementById("closePasswordSuccessModal");
        const goToLoginBtn = document.getElementById("goToLoginBtn");

        function closeSuccessModal() {
            if (passwordSuccessModal) {
                passwordSuccessModal.classList.remove("show");
                document.body.classList.remove("modal-open");
            }
        }

        if (closePasswordSuccessModal) {
            closePasswordSuccessModal.addEventListener("click", function () {
                window.location.href = "login.php";
            });
        }

        if (goToLoginBtn) {
            goToLoginBtn.addEventListener("click", function () {
                window.location.href = "login.php";
            });
        }

        if (passwordSuccessModal) {
            passwordSuccessModal.addEventListener("click", function (e) {
                if (e.target === passwordSuccessModal) {
                    closeSuccessModal();
                }
            });
        }

        document.addEventListener("keydown", function (e) {
            if (e.key === "Escape") {
                closeSuccessModal();
            }
        });
    </script>
    <?php endif; ?>

    <script>
        const resetBox = document.getElementById("resetBox");

        function isMobileView() {
            return window.innerWidth <= 768;
        }

        function applyResetMode() {
            if (isMobileView()) {
                resetBox.classList.remove("minimized-card");
            } else if (!<?php echo $success ? 'true' : 'false'; ?>) {
                resetBox.classList.add("minimized-card");
            }
        }

        applyResetMode();
        window.addEventListener("resize", applyResetMode);

        resetBox.addEventListener("mouseenter", function () {
            if (!isMobileView() && !<?php echo $success ? 'true' : 'false'; ?>) {
                resetBox.classList.remove("minimized-card");
            }
        });

        resetBox.addEventListener("mouseleave", function () {
            if (!isMobileView() && !<?php echo $success ? 'true' : 'false'; ?>) {
                resetBox.classList.add("minimized-card");
            }
        });

        resetBox.addEventListener("click", function () {
            if (isMobileView()) {
                resetBox.classList.remove("minimized-card");
            }
        });
    </script>

</body>
</html>