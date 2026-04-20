<?php
include "db.php";

$id = $_GET['id'];

$result = $conn->query("SELECT pdf_file FROM review_schedule WHERE id=$id");
$row = $result->fetch_assoc();

if(file_exists("uploads/".$row['pdf_file'])){
    unlink("uploads/".$row['pdf_file']);
}

$conn->query("DELETE FROM review_schedule WHERE id=$id");

header("Location: review.php");
?>