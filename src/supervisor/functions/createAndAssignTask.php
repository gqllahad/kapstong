<?php
session_start();
header('Content-Type: application/json');
require_once("../../auth/supervisor_auth.php");
require_once("../../Shared/kapstongConnection.php");
require_once("../../Shared/functions.php");
date_default_timezone_set('Asia/Manila');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'supervisor') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$superID         = $_POST['superID'] ?? '';
$title           = trim($_POST['title'] ?? '');
$taskDescription = trim($_POST['description'] ?? '');
$due_date        = $_POST['due_date'] ?? '';
$studentIDs      = $_POST['studentIDs'] ?? [];
$priority        = strtolower($_POST['priority'] ?? 'low');
if (!in_array($priority, ['low', 'medium', 'high'], true)) {
    $priority = 'low';
}

if (empty($superID) || empty($title) || empty($studentIDs)) {
    echo json_encode(["status" => "error", "message" => "Missing required fields"]);
    exit;
}

if (empty($due_date) || $due_date < date("Y-m-d")) {
    echo json_encode(["status" => "error", "message" => "Invalid due date selected"]);
    exit;
}

$attachmentPath = null;
$attachmentName = null;

if (!empty($_FILES['attachment']['name'])) {
    $file = $_FILES['attachment'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(["status" => "error", "message" => "Upload failed"]);
        exit;
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        echo json_encode(["status" => "error", "message" => "File must be 5MB or less"]);
        exit;
    }

    $allowed = [
        'pdf'  => 'application/pdf',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
    ];

    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

    if (!isset($allowed[$ext]) || $allowed[$ext] !== $mime) {
        echo json_encode(["status" => "error", "message" => "Invalid file type"]);
        exit;
    }

    $dir = __DIR__ . "/../../uploads/tasks/";
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $attachmentPath = bin2hex(random_bytes(16)) . "." . $ext;
    $attachmentName = basename($file['name']);

    if (!move_uploaded_file($file['tmp_name'], $dir . $attachmentPath)) {
        echo json_encode(["status" => "error", "message" => "Could not save file"]);
        exit;
    }
}

$stmt = $conn->prepare("
    INSERT INTO student_tasks
    (studentID, superID, title, description, status, due_date, priority, attachment_path, attachment_name)
    VALUES (?, ?, ?, ?, 'NOT STARTED', ?, ?, ?, ?)
");

$log = $conn->prepare("
    INSERT INTO activity_log
    (userID, role, action, module, description, target_type, target_id, ip_address)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");

$ip          = getUserIP();
$userID      = $_SESSION['user_id'];
$role        = "SUPERVISOR";
$action      = "Assign Task";
$module      = "TASK";
$target_type = "assignment";
$successCount = 0;

foreach ($studentIDs as $studentID) {
    $stmt->bind_param(
        "sissssss",
        $studentID, $superID, $title, $taskDescription,
        $due_date, $priority, $attachmentPath, $attachmentName
    );

    if ($stmt->execute()) {
        $successCount++;

        $logDesc   = "Assigned task '$title' to student ID $studentID";
        $target_id = $studentID;

        $log->bind_param(
            "isssssss",
            $userID, $role, $action, $module,
            $logDesc, $target_type, $target_id, $ip
        );
        $log->execute();
    }
}

echo json_encode([
    "status"  => "success",
    "message" => "$successCount task(s) created successfully"
]);