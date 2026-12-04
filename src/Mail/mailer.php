<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../../PHPMailer/src/Exception.php';

require_once __DIR__ . '/../Shared/config.php';


function createMailer(): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USERNAME;
    $mail->Password   = MAIL_PASSWORD;
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;
    $mail->setFrom(MAIL_USERNAME, 'Granby OJT System Tracking System');
    $mail->isHTML(true);
    return $mail;
}

function sendEvaluationEmail($toEmail, $studentName, $finalScore, $recommendationText)
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        $mail->Username = MAIL_USERNAME;
        $mail->Password = MAIL_PASSWORD;

        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom(MAIL_USERNAME, 'Granby OJT System Tracking System');
        $mail->addAddress($toEmail);

        $mail->isHTML(true);
        $mail->Subject = 'Final Evaluation Result';

        $mail->Body = "
            <h2>Final Evaluation Completed</h2>
            <p>Good day <b>{$studentName}</b>,</p>

            <p>Your OJT final evaluation has been completed by your supervisor.</p>

            <p><b>Final Score:</b> {$finalScore}%</p>

            <p><b>Remarks:</b> {$recommendationText}</p>

            <br>
            <p>You may now log in to view your full evaluation report.</p>
        ";

        $mail->send();
        return true;

    } catch (\Throwable $e) {
        error_log("Mail error: " . $e->getMessage());
        return false;
    }
}


function sendTaskStatusEmail($toEmail, $studentName, $taskTitle, $status, $feedback = '')
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        $mail->Username = MAIL_USERNAME;
        $mail->Password = MAIL_PASSWORD;

        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom(MAIL_USERNAME, 'Granby OJT System Tracking System');
        $mail->addAddress($toEmail, $studentName);

        $approved = ($status === 'APPROVED');

        $studentName = htmlspecialchars($studentName);
        $taskTitle   = htmlspecialchars($taskTitle);
        $feedbackHtml = !empty($feedback)
            ? "<p><b>Supervisor Feedback:</b><br>" . nl2br(htmlspecialchars($feedback)) . "</p>"
            : "";

        $mail->isHTML(true);
        $mail->Subject = $approved
            ? "Task Approved: {$taskTitle}"
            : "Task Rejected: {$taskTitle}";

        if ($approved) {
            $mail->Body = "
                <h2>Task Approved</h2>
                <p>Good day <b>{$studentName}</b>,</p>
                <p>Your task <b>{$taskTitle}</b> has been <b style='color:#16a34a'>approved</b> by your supervisor.</p>
                {$feedbackHtml}
                <br>
                <p>Great work! You may log in to view your task progress.</p>
            ";
        } else {
            $mail->Body = "
                <h2>Task Rejected</h2>
                <p>Good day <b>{$studentName}</b>,</p>
                <p>Your task <b>{$taskTitle}</b> has been <b style='color:#dc2626'>rejected</b> by your supervisor.</p>
                {$feedbackHtml}
                <br>
                <p>Please review the feedback, make the necessary changes, and resubmit your task.</p>
            ";
        }

        $mail->send();
        return true;

    } catch (\Throwable $e) {
        error_log("Task status mail error: " . $e->getMessage());
        return false;
    }
}


function sendEscalationEmail($toEmail, $hrName, $studentName, $studentID, $supervisorName)
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = MAIL_USERNAME;
        $mail->Password = MAIL_PASSWORD;
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom(MAIL_USERNAME, 'Granby OJT System Tracking System');
        $mail->addAddress($toEmail, $hrName);

        $hrName         = htmlspecialchars($hrName);
        $studentName    = htmlspecialchars($studentName);
        $studentID      = htmlspecialchars($studentID);
        $supervisorName = htmlspecialchars($supervisorName);

        $mail->isHTML(true);
        $mail->Subject = "Student Escalated: {$studentName}";
        $mail->Body = "
            <h2>Student Escalated to HR</h2>
            <p>Good day <b>{$hrName}</b>,</p>
            <p>Supervisor <b>{$supervisorName}</b> has escalated the following student for HR attention:</p>
            <p><b>Student:</b> {$studentName} ({$studentID})</p>
            <br>
            <p>Please log in to the system to review the student's attendance, tasks, and performance.</p>
        ";

        $mail->send();
        return true;

    } catch (\Throwable $e) {
        error_log("Escalation mail error: " . $e->getMessage());
        return false;
    }
}


function sendPendingReminderEmail($toEmail, array $students, int $days)
{
    try {
        $mail = createMailer(); 
        $mail->addAddress($toEmail);

        $rows = '';
        foreach ($students as $s) {
            $rows .= "<li><b>" . htmlspecialchars($s['fullName']) . "</b> ("
                   . htmlspecialchars($s['studentID']) . ") - submitted "
                   . date('M d, Y', strtotime($s['submitted_at'])) . "</li>";
        }

        $mail->Subject = "Reminder: {$days}-day pending verification";
        $mail->Body = "
            <h2>Pending Student Verification</h2>
            <p>These students have been waiting <b>{$days} days</b> for document verification:</p>
            <ul>{$rows}</ul>
            <p>Please log in to review their documents.</p>
        ";
        $mail->send();
        return true;
    } catch (\Throwable $e) {
        error_log("Pending reminder mail error: " . $e->getMessage());
        return false;
    }
}


function sendNewDocumentsEmail($toEmail, $studentName, $studentID)
{
    try {
        $mail = createMailer();
        $mail->addAddress($toEmail);
        $mail->Subject = "New documents submitted: " . $studentName;
        $mail->Body = "
            <h2>Documents Submitted</h2>
            <p><b>" . htmlspecialchars($studentName) . "</b> (" . htmlspecialchars($studentID) . ") has uploaded their ID and registration form for verification.</p>
            <p>Please log in to review.</p>
        ";
        $mail->send();
        return true;
    } catch (\Throwable $e) {
        error_log("New documents mail error: " . $e->getMessage());
        return false;
    }
}

