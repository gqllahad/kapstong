<?php
require_once("../../auth/supervisor_auth.php");
require_once("../../Shared/kapstongConnection.php");
require_once("../../Shared/functions.php");
date_default_timezone_set('Asia/Manila');

$taskID      = $_POST['taskID'] ?? '';
$title       = trim($_POST['title'] ?? '');
$description = $_POST['description'] ?? '';
$due_date    = $_POST['due_date'] ?? '';
$priority    = $_POST['priority'] ?? '';

if (empty($taskID) || empty($title) || empty($due_date) || empty($priority)) {
    echo json_encode(["status" => "error", "message" => "Please complete required fields"]);
    exit;
}

$getTask = $conn->prepare("SELECT studentID, due_date FROM student_tasks WHERE taskID = ?");
$getTask->bind_param("i", $taskID);
$getTask->execute();
$task = $getTask->get_result()->fetch_assoc();

if (!$task) {
    echo json_encode(["status" => "error", "message" => "Task not found"]);
    exit;
}

if ($due_date < date('Y-m-d') && $due_date !== $task['due_date']) {
    echo json_encode(["status" => "error", "message" => "Due date cannot be in the past"]);
    exit;
}

$stmt = $conn->prepare("
    UPDATE student_tasks
    SET title = ?, description = ?, due_date = ?, priority = ?
    WHERE taskID = ?
");
$stmt->bind_param("ssssi", $title, $description, $due_date, $priority, $taskID);

if ($stmt->execute()) {

    $ip          = getUserIP();
    $userID      = $_SESSION['user_id'];
    $role        = "SUPERVISOR";
    $action      = "Update Task";
    $module      = "TASK";
    $logDesc     = "Updated task '$title' (ID: $taskID) assigned to student ID {$task['studentID']}";
    $target_type = "task";
    $target_id   = $taskID;

    $log = $conn->prepare("
        INSERT INTO activity_log
        (userID, role, action, module, description, target_type, target_id, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $log->bind_param("isssssis", $userID, $role, $action, $module, $logDesc, $target_type, $target_id, $ip);
    $log->execute();

    echo json_encode(["status" => "success", "message" => "Task updated successfully"]);
} else {
    echo json_encode(["status" => "error", "message" => $conn->error]);
}