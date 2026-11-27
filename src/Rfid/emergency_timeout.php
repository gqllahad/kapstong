<?php

session_start();
require_once("../Shared/kapstongConnection.php");
require_once("../Shared/functions.php");
require_once("../auth/auth_guard.php");
requireRole(['ADMIN', 'supervisor']);
header('Content-Type: application/json');

date_default_timezone_set('Asia/Manila');
$today = date('Y-m-d');

if (!isset($_SESSION['user_id'])) {
     echo json_encode([
        "success" => false,
        "message" => "UNAUTHORIZED"
    ]);
    exit();
}

$role = $_SESSION['role'] ?? null;
$superID = $_SESSION['superID'] ?? null;

if (isset($_POST['rfid'])) {

    $rfid = trim($_POST['rfid']);
    $reason = $_POST['reason'] ?? 'No reason provided';

    if (empty($rfid)) {
        echo json_encode([
        "success" => false,
        "message" => "RFID REQUIRED"
    ]);
    exit();
    }

    $stmt = $conn->prepare("
        SELECT userID, studentID, name 
        FROM users 
        WHERE rfid_uid = ?
    ");
    $stmt->bind_param("s", $rfid);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
       echo json_encode([
        "success" => false,
        "message" => "RFID NOT REGISTERED"
    ]);
    exit();
    }

    $user = $result->fetch_assoc();
    $studentID = $user['studentID'];

    if ($role === "supervisor") {

        $check = $conn->prepare("
            SELECT 1 
            FROM student_supervisor
            WHERE studentID = ?
            AND superID = ?
            AND status = 'ACTIVE'
            LIMIT 1
        ");

        $check->bind_param("si", $studentID, $superID);
        $check->execute();

        $res = $check->get_result();

        if ($res->num_rows == 0) {
            echo json_encode([
            "success" => false,
            "message" => "STUDENT NOT ASSIGNED TO YOU"
        ]);
        exit();
        }
    }

    $stmtAttendance = $conn->prepare("
        SELECT * FROM attendance_logs
        WHERE studentID = ?
        AND log_date = CURDATE()
        LIMIT 1
    ");

    $stmtAttendance->bind_param("s", $studentID);
    $stmtAttendance->execute();
    $row = $stmtAttendance->get_result()->fetch_assoc();

    if (!$row) {
         echo json_encode([
        "success" => false,
        "message" => "NO ATTENDANCE RECORD TODAY"
    ]);
    exit();
    }

    if (in_array($row['current_state'], ['TIMED_OUT', 'VOIDED', 'INCOMPLETE'], true)) {
        echo json_encode([
            "success" => false,
            "message" => "THIS RECORD CAN'T BE EMERGENCY TIMED OUT (" . $row['current_state'] . ")"
        ]);
        exit();
    }

    $now = date("Y-m-d H:i:s");

    $remarks = "EMERGENCY TIME OUT: " . $reason;
    $status = "excused";

    $firstIn = strtotime($row['first_time_in']);
    $finalOut = time();

    $totalSecondsWorked = $finalOut - $firstIn;

    $lunchBreakSeconds = 0;

        if (
        !empty($row['lunch_break_out']) &&
        !empty($row['lunch_break_in'])
    ) {

        $lunchOut = strtotime($row['lunch_break_out']);
        $lunchIn = strtotime($row['lunch_break_in']);

        $lunchBreakSeconds = $lunchIn - $lunchOut;
    }

    $snackBreakSeconds = 0;

    if (
        !empty($row['snack_break_out']) &&
        !empty($row['snack_break_in'])
    ) {

        $snackOut = strtotime($row['snack_break_out']);
        $snackIn = strtotime($row['snack_break_in']);

        $snackBreakSeconds = $snackIn - $snackOut;
    }

    $finalWorkedSeconds = $totalSecondsWorked - $lunchBreakSeconds - $snackBreakSeconds;

    $workedHours = round(max(0, $finalWorkedSeconds) / 3600, 2);
    $workedHours = roundHoursWithThreshold(min($workedHours, getDailyHourCap($conn, $studentID)));

    // holiday multiplier
    $ownerStmt = $conn->prepare("SELECT superID FROM student_supervisor WHERE studentID = ? AND status = 'ACTIVE' LIMIT 1");
    $ownerStmt->bind_param("s", $studentID);
    $ownerStmt->execute();
    $studentSuperID = (int)($ownerStmt->get_result()->fetch_column() ?: 0);

    $calStmt = $conn->prepare("
        SELECT type, label, hour_multiplier FROM calendar_events
        WHERE event_date = ? AND superID IN (?, 0) AND studentID IN (?, '')
        ORDER BY (studentID <> '') DESC, superID DESC LIMIT 1
    ");
    $calStmt->bind_param("sis", $today, $studentSuperID, $studentID);
    $calStmt->execute();
    $cal = $calStmt->get_result()->fetch_assoc();
    $hourMultiplier = $cal ? (float)$cal['hour_multiplier'] : 1.0;

    $creditedHours = round($workedHours * $hourMultiplier, 2);

    $pg = $conn->prepare("SELECT COALESCE(completed_hours,0) AS done, required_hours FROM student_progress WHERE studentID = ?");
    $pg->bind_param("s", $studentID);
    $pg->execute();
    $prog = $pg->get_result()->fetch_assoc();
    if ($prog) {
        $creditedHours = min($creditedHours, max(0, round($prog['required_hours'] - $prog['done'], 2)));
    }

    if ($hourMultiplier != 1.0) {
        $remarks .= " (credited {$creditedHours}h, {$hourMultiplier}x" . (!empty($cal['label']) ? ", {$cal['label']}" : "") . ")";
    }

    $stmt = $conn->prepare("
        UPDATE attendance_logs
        SET
            final_time_out = ?,
            total_hours = ?,
            current_state = 'TIMED_OUT',
            remarks = ?,
            status = ?,
            emergency_timeout = 1,
            emergency_reason = ?
        WHERE attendanceID = ?
    ");

    $stmt->bind_param("sdsssi", $now, $creditedHours, $remarks, $status, $reason, $row['attendanceID']);

    $stmt->execute();

    $updateProgress = $conn->prepare("
        UPDATE student_progress
        SET completed_hours   = LEAST(required_hours, COALESCE(completed_hours, 0) + ?),
            completion_status = IF(completed_hours >= required_hours, 'COMPLETED', completion_status),
            ojt_end_date      = IF(completed_hours >= required_hours AND ojt_end_date IS NULL, ?, ojt_end_date)
        WHERE studentID = ?
    ");
    $updateProgress->bind_param("dss", $creditedHours, $today, $studentID);
    $updateProgress->execute();


    $userID = $_SESSION['user_id'];
    $activityStmt = $conn->prepare("
        INSERT INTO activity_log (userID, role, action, module, description, target_type, target_id, ip_address)
        VALUES (?, ?, 'Emergency Time Out', 'ATTENDANCE', ?, 'student', ?, ?)
    ");
    $description = "Emergency time out for student {$studentID} ({$creditedHours}h). Reason: {$reason}";
    $ip = $_SERVER['REMOTE_ADDR'];
    $activityStmt->bind_param("issss", $userID, $role, $description, $studentID, $ip);
    $activityStmt->execute();
  

    echo json_encode([
        "success" => true,
        "message" => "Emergency Time Out Successful",
        "student" => $user['name']
    ]);
}
?>