<?php
header('Content-Type: application/json');
require_once("../../auth/supervisor_auth.php");
require_once("../../Shared/kapstongConnection.php");
require_once("../../Shared/functions.php");
require_once("../../Mail/mailer.php");

enforceSessionTimeout('supervisor');
$superID = getSupervisorIDByUserID($conn, $_SESSION['user_id']);
$studentID = $_POST['studentID'] ?? '';

$stmt = $conn->prepare("SELECT 1 FROM student_supervisor WHERE studentID = ? AND superID = ? AND status = 'ACTIVE'");
$stmt->bind_param("si", $studentID, $superID);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    echo json_encode(["status" => "error", "message" => "Not your student"]);
    exit;
}

$stmt = $conn->prepare("SELECT 1 FROM warning_logs WHERE studentID = ? AND warning_type = 'ESCALATED_TO_HR' AND sent_at > NOW() - INTERVAL 7 DAY");
$stmt->bind_param("s", $studentID);
$stmt->execute();
if ($stmt->get_result()->fetch_assoc()) {
    echo json_encode(["status" => "error", "message" => "Already escalated this week"]);
    exit;
}

$stmt = $conn->prepare("INSERT INTO warning_logs (studentID, superID, warning_type) VALUES (?, ?, 'ESCALATED_TO_HR')");
$stmt->bind_param("si", $studentID, $superID);

if (!$stmt->execute()) {
    echo json_encode(["status" => "error", "message" => "Could not escalate"]);
    exit;
}

$q = $conn->prepare("SELECT name FROM users WHERE studentID = ?");
$q->bind_param("s", $studentID);
$q->execute();
$studentName = $q->get_result()->fetch_assoc()['name'] ?? $studentID;

$q = $conn->prepare("SELECT name FROM users WHERE userID = ?");
$q->bind_param("i", $_SESSION['user_id']);
$q->execute();
$supervisorName = $q->get_result()->fetch_assoc()['name'] ?? 'Supervisor';

$hr = $conn->query("SELECT email, name FROM users WHERE role = 'ADMIN'");
while ($row = $hr->fetch_assoc()) {
    if (!sendEscalationEmail($row['email'], $row['name'], $studentName, $studentID, $supervisorName)) {
        error_log("Escalation email failed for {$row['email']}");
    }
}

echo json_encode(["status" => "ok"]);