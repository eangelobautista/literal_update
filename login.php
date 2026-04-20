<?php
session_start();
include "db.php";

$message = "";

if(isset($_POST['login'])){

    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows > 0){
        $user = $result->fetch_assoc();

        if($password == $user['password']){
            $_SESSION['username'] = $user['username'];
            header("Location: index.php");
            exit();
        }
    }

    $message = "Invalid username or password. Please try again.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="logo1.png">
</head>
<body class="login-page">

    <div class="tulip-layer back" id="tulipBack"></div>
    <div class="tulip-layer mid" id="tulipMid"></div>
    <div class="tulip-layer front" id="tulipFront"></div>

    <div class="login-bg-shape shape1"></div>
    <div class="login-bg-shape shape2"></div>

    <div class="login-wrapper">
        <div class="login-box minimized" id="loginBox">
            <span class="neon-line top-left"></span>
            <span class="neon-line right-mid"></span>
            <span class="neon-line left-mid"></span>
            <span class="neon-line bottom-right"></span>

            <span class="spark pink"></span>
            <span class="spark blue"></span>

            <div class="mini-login-label" id="miniLabel">❤ LOGIN ❤</div>

            <div class="login-panel">
                <div class="login-title">❤ LOGIN ❤</div>

                <?php if($message != ""): ?>
                    <div class="login-message"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <form method="POST" class="login-form" autocomplete="off">
                    <input type="text" name="username" placeholder="Username" required>
                    <input type="password" name="password" placeholder="Password" required>

                    <button type="submit" name="login" class="login-btn">Sign in</button>

                    <div class="login-bottom">
                        <a href="forgot_password.php" class="login-forgot">Forgot Password?</a>
                        <span class="login-heart">❤</span>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- CLEAR OLD AFK DATA WHEN USER IS ON LOGIN PAGE -->
    <script>
        localStorage.removeItem("tabHiddenAt");
        localStorage.removeItem("tabLogoutTriggered");
    </script>

    <script>
        const loginBox = document.getElementById("loginBox");

        function isMobileView() {
            return window.innerWidth <= 768;
        }

        function applyLoginMode() {
            if (isMobileView()) {
                loginBox.classList.remove("minimized");
            } else {
                loginBox.classList.add("minimized");
            }
        }

        applyLoginMode();
        window.addEventListener("resize", applyLoginMode);

        loginBox.addEventListener("mouseenter", function () {
            if (!isMobileView()) {
                loginBox.classList.remove("minimized");
            }
        });

        loginBox.addEventListener("mouseleave", function () {
            if (!isMobileView()) {
                loginBox.classList.add("minimized");
            }
        });

        loginBox.addEventListener("click", function () {
            if (isMobileView()) {
                loginBox.classList.remove("minimized");
            }
        });
    </script>

    <script>
    const tulipBack = document.getElementById("tulipBack");
    const tulipMid = document.getElementById("tulipMid");
    const tulipFront = document.getElementById("tulipFront");
    const tulipColors = ["pink", "purple", "yellow", "red"];

    let mouseX = window.innerWidth / 2;
    let mouseY = window.innerHeight / 2;

    const isMobileDevice = window.innerWidth <= 768;

    document.addEventListener("mousemove", function(e) {
        if (isMobileDevice) return;
        mouseX = e.clientX;
        mouseY = e.clientY;
    });

    function updateParallax() {
        if (isMobileDevice) {
            tulipBack.style.transform = "translate(0, 0)";
            tulipMid.style.transform = "translate(0, 0)";
            tulipFront.style.transform = "translate(0, 0)";
            requestAnimationFrame(updateParallax);
            return;
        }

        const xPercent = (mouseX / window.innerWidth - 0.5);
        const yPercent = (mouseY / window.innerHeight - 0.5);

        tulipBack.style.transform = `translate(${xPercent * 8}px, ${yPercent * 5}px)`;
        tulipMid.style.transform = `translate(${xPercent * 14}px, ${yPercent * 9}px)`;
        tulipFront.style.transform = `translate(${xPercent * 20}px, ${yPercent * 12}px)`;

        requestAnimationFrame(updateParallax);
    }
    updateParallax();

    function createSparkle(layer, tulip, color, headOffsetY) {
        if (!tulip.isConnected) return;

        const sparkle = document.createElement("div");

        const sparkColors = {
            pink: "spark-pink",
            purple: "spark-purple",
            yellow: "spark-yellow",
            red: "spark-red"
        };

        sparkle.className = "tulip-sparkle " + sparkColors[color];

        const tulipRect = tulip.getBoundingClientRect();
        const layerRect = layer.getBoundingClientRect();

        const sparkleX = tulipRect.left - layerRect.left + (tulipRect.width * 0.5) + (Math.random() * 20 - 10);
        const sparkleY = tulipRect.top - layerRect.top + headOffsetY + (Math.random() * 10 - 5);

        sparkle.style.left = sparkleX + "px";
        sparkle.style.top = sparkleY + "px";
        sparkle.style.setProperty("--drift", (Math.random() * 40 - 20) + "px");
        sparkle.style.animationDuration = (2.2 + Math.random() * 1.2) + "s";

        layer.appendChild(sparkle);

        setTimeout(() => {
            sparkle.remove();
        }, 3200);

        setTimeout(() => {
            createSparkle(layer, tulip, color, headOffsetY);
        }, 900 + Math.random() * 700);
    }

    function createFallingPetal(layer, tulip, color) {
        if (!tulip.isConnected) return;

        const petal = document.createElement("div");
        petal.className = "falling-petal " + color;

        const tulipRect = tulip.getBoundingClientRect();
        const layerRect = layer.getBoundingClientRect();

        petal.style.left = (tulipRect.left - layerRect.left + tulipRect.width / 2 + (Math.random() * 12 - 6)) + "px";
        petal.style.top = (tulipRect.top - layerRect.top + 18 + (Math.random() * 8)) + "px";
        petal.style.setProperty("--fall-x", (Math.random() * 80 - 40) + "px");
        petal.style.setProperty("--fall-rot", (Math.random() * 180 - 90) + "deg");
        petal.style.animationDuration = (4.2 + Math.random() * 1.5) + "s";

        layer.appendChild(petal);

        setTimeout(() => {
            petal.remove();
        }, 6000);

        setTimeout(() => {
            createFallingPetal(layer, tulip, color);
        }, 3200 + Math.random() * 2200);
    }

    function createTulip() {
        const tulip = document.createElement("div");
        const color = tulipColors[Math.floor(Math.random() * tulipColors.length)];

        tulip.className = "tulip " + color;

        const depth = Math.random();

        let layer;
        let scale;
        let speed;
        let opacity;
        let headOffsetY;

        if (depth < 0.33) {
            layer = tulipBack;
            scale = 0.65 + Math.random() * 0.18;
            speed = 20 + Math.random() * 7;
            opacity = 0.28 + Math.random() * 0.12;
            headOffsetY = 28;
        } else if (depth < 0.66) {
            layer = tulipMid;
            scale = 0.9 + Math.random() * 0.25;
            speed = 14 + Math.random() * 5;
            opacity = 0.45 + Math.random() * 0.14;
            headOffsetY = 34;
        } else {
            layer = tulipFront;
            scale = 1.1 + Math.random() * 0.35;
            speed = 10 + Math.random() * 4;
            opacity = 0.68 + Math.random() * 0.14;
            headOffsetY = 40;
        }

        tulip.style.left = Math.random() * 100 + "vw";
        tulip.style.animationDuration = speed + "s";
        tulip.style.animationDelay = Math.random() * 1.5 + "s";
        tulip.style.opacity = opacity;
        tulip.style.transform = "scale(" + scale + ")";

        tulip.innerHTML = `
            <div class="flower">
                <span class="petal left"></span>
                <span class="petal center"></span>
                <span class="petal right"></span>
            </div>
            <span class="stem"></span>
            <span class="leaf left"></span>
            <span class="leaf right"></span>
        `;

        layer.appendChild(tulip);

        if (!isMobileDevice && Math.random() > 0.45) {
            setTimeout(() => {
                createSparkle(layer, tulip, color, headOffsetY);
            }, 400);
        }

        if (!isMobileDevice && Math.random() > 0.6) {
            setTimeout(() => {
                createFallingPetal(layer, tulip, color);
            }, 1400);
        }

        setTimeout(() => {
            tulip.remove();
        }, 24000);
    }

    function createButterfly() {
        if (isMobileDevice) return;

        const butterfly = document.createElement("div");
        butterfly.className = "butterfly";
        butterfly.style.left = Math.random() * 100 + "vw";
        butterfly.style.top = (45 + Math.random() * 35) + "vh";
        butterfly.style.animationDuration = (14 + Math.random() * 6) + "s";
        butterfly.style.opacity = 0.25 + Math.random() * 0.25;

        butterfly.innerHTML = `
            <span class="wing left"></span>
            <span class="wing right"></span>
            <span class="body"></span>
        `;

        tulipFront.appendChild(butterfly);

        setTimeout(() => {
            butterfly.remove();
        }, 20000);
    }

    function createFirefly() {
        const firefly = document.createElement("div");
        firefly.className = "firefly";
        firefly.style.left = Math.random() * 100 + "vw";
        firefly.style.top = Math.random() * 85 + "vh";
        firefly.style.animationDuration = (7 + Math.random() * 4) + "s";
        firefly.style.animationDelay = Math.random() * 2 + "s";

        tulipMid.appendChild(firefly);

        setTimeout(() => {
            firefly.remove();
        }, 11000);
    }

    function createStar() {
        const star = document.createElement("div");
        star.className = "star";
        const size = Math.random() * 2 + 1;

        star.style.width = size + "px";
        star.style.height = size + "px";
        star.style.left = Math.random() * 100 + "vw";
        star.style.top = Math.random() * 50 + "vh";
        star.style.animationDuration = (3 + Math.random() * 3) + "s";
        star.style.animationDelay = Math.random() * 2 + "s";

        tulipBack.appendChild(star);
    }

    const starCount = isMobileDevice ? 10 : 18;
    const tulipCount = isMobileDevice ? 5 : 9;
    const fireflyCount = isMobileDevice ? 3 : 5;
    const butterflyCount = 0;

    for (let i = 0; i < starCount; i++) {
        createStar();
    }

    for (let i = 0; i < tulipCount; i++) {
        setTimeout(createTulip, i * 900);
    }

    for (let i = 0; i < fireflyCount; i++) {
        setTimeout(createFirefly, i * 1400);
    }

    for (let i = 0; i < butterflyCount; i++) {
        setTimeout(createButterfly, i * 2500);
    }

    setInterval(createTulip, isMobileDevice ? 2600 : 1800);
    setInterval(createFirefly, isMobileDevice ? 3200 : 2400);
    </script>

</body>
</html>