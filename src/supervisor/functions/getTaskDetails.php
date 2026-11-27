<?php
require_once("../../auth/supervisor_auth.php");
require_once("../../Shared/kapstongConnection.php");

$taskID = $_GET['taskID'] ?? '';

if (empty($taskID)) {
    echo json_encode(["status" => "error", "message" => "No task selected"]);
    exit;
}

$stmt = $conn->prepare("
    SELECT taskID, title, description, due_date, priority, attachment_name
    FROM student_tasks
    WHERE taskID = ?
    LIMIT 1
");
$stmt->bind_param("i", $taskID);
$stmt->execute();
$task = $stmt->get_result()->fetch_assoc();

echo json_encode($task ?: ["status" => "error", "message" => "Task not found"]);