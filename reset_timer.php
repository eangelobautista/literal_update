<?php
include "db.php";

header("Content-Type: application/json");

if (!isset($_POST['id'])) {
    echo json_encode(["status" => "invalid"]);
    exit;
}

$id = (int) $_POST['id'];

if ($id <= 0) {
    echo json_encode(["status" => "invalid"]);
    exit;
}

$stmt = $conn->prepare("SELECT original_seconds FROM review_schedule WHERE id = ?");

if (!$stmt) {
    echo json_encode(["status" => "db_error"]);
    exit;
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $originalSeconds = (int) $row['original_seconds'];

    if ($originalSeconds < 0) {
        $originalSeconds = 0;
    }

    $startTimeUnix = 0;

    $update = $conn->prepare("
        UPDATE review_schedule
        SET remaining_seconds = ?,
            status = 'stopped',
            start_time_unix = ?,
            alarm_played = 0
        WHERE id = ?
    ");

    if (!$update) {
        echo json_encode(["status" => "db_error"]);
        exit;
    }

    $update->bind_param("iii", $originalSeconds, $startTimeUnix, $id);

    if ($update->execute()) {
        echo json_encode([
            "status" => "success",
            "original_seconds" => $originalSeconds
        ]);
    } else {
        echo json_encode(["status" => "error"]);
    }

    $update->close();
} else {
    echo json_encode(["status" => "not_found"]);
}

$stmt->close();
$conn->close();
?>