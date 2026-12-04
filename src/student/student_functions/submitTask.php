<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../../../PHPMailer/src/PHPMailer.php';
require '../../../PHPMailer/src/SMTP.php';
require '../../../PHPMailer/src/Exception.php';


session_start();
header('Content-Type: application/json');

require_once("../../auth/student_auth.php");
require_once("../../Shared/kapstongConnection.php");
require_once("../../Shared/config.php"); 

if (!isset($_SESSION['studentID'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized"
    ]);
    exit();
}

$studentID = $_SESSION['studentID'];

if (!isset($_POST['taskID'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing task ID"
    ]);
    exit();
}

$taskID = $_POST['taskID'];
$student_note = $_POST['student_note'] ?? '';

$allowedTypes = [
    'image/jpeg',
    'image/png',
    'application/pdf'
];

$uploadDir = "../../../uploads/student_tasks/$studentID/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$fileNames = [];

if (!empty($_FILES['submission_file']['name'])) {

    $names = $_FILES['submission_file']['name'];
    $tmpNames = $_FILES['submission_file']['tmp_name'];
    $types = $_FILES['submission_file']['type'];

    if (!is_array($names)) {
        $names = [$names];
        $tmpNames = [$tmpNames];
        $types = [$types];
    }

    foreach ($names as $key => $name) {

        $tmpName = $tmpNames[$key];
        $type = $types[$key];

        if (!in_array($type, $allowedTypes)) {
            continue;
        }

        $ext = pathinfo($name, PATHINFO_EXTENSION);

        $newFileName = "task_" . $taskID . "_" . time() . "_" . $key . "." . $ext;

        if (move_uploaded_file($tmpName, $uploadDir . $newFileName)) {
            $fileNames[] = $newFileName;
        }
    }
}

$fileName = implode(",", $fileNames);

$stmt = $conn->prepare("
    UPDATE student_tasks
    SET
        status = 'SUBMITTED',
        student_note = ?,
        submission_file = ?,
        date_updated = NOW()
    WHERE taskID = ? AND studentID = ?
");

$stmt->bind_param("ssis", $student_note, $fileName, $taskID, $studentID);

if ($stmt->execute()) {

    try {
        $q = $conn->prepare("
            SELECT s.email, s.name AS superName, u.name AS studentName
            FROM student_supervisor ss
            INNER JOIN supervisor s ON s.superID = ss.superID
            INNER JOIN users u ON u.studentID = ss.studentID
            WHERE ss.studentID = ? AND ss.status = 'ACTIVE'
            LIMIT 1
        ");
        $q->bind_param("s", $studentID);
        $q->execute();
        $info = $q->get_result()->fetch_assoc();

        if ($info) {
            $mail = new PHPMailer(true);

            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USERNAME;
            $mail->Password   = MAIL_PASSWORD;
            $mail->SMTPSecure = 'tls';
            $mail->Port       = 587;

            $mail->setFrom(MAIL_USERNAME, 'OJT System');
            $mail->addAddress($info['email'], $info['superName']);

            $mail->isHTML(true);
            $mail->Subject = 'Task Submitted by ' . $info['studentName'];
            $mail->Body    = '<p>Hi ' . htmlspecialchars($info['superName']) . ',</p>'
                           . '<p>' . htmlspecialchars($info['studentName']) . ' submitted a task for your review.</p>'
                           . '<p>Please log in to check it.</p>';

            $mail->send();
        }
    } catch (Exception $e) {
        error_log("Email failed: " . $e->getMessage());
    }

    echo json_encode([
        "status" => "success",
        "message" => "Task submitted successfully"
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Database update failed"
    ]);
}