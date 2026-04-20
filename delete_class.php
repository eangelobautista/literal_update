<?php
include "db.php";
$id = $_GET['id'];
$conn->query("DELETE FROM class_schedule WHERE id=$id");
header("Location: class.php");
?>