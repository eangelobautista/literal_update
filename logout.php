<?php
session_start();
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="refresh" content="0;url=login.php">
    <title>Logout</title>
</head>
<body>
<script>
    localStorage.removeItem("tabHiddenAt");
    localStorage.removeItem("tabLogoutTriggered");
    window.location.replace("login.php");
</script>
</body>
</html>