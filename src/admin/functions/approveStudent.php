<?php
require_once("../../Shared/kapstongConnection.php");
require_once("../../auth/admin_auth.php");


$studentID = $_POST['studentID'] ?? null;
$rfid = $_POST['rfid'] ?? null;
$no_rfid = $_POST['no_rfid'] ?? null;
$message = '';

$shiftType = strtoupper(trim($_POST['shift_type'] ?? 'FULL'));
if (!in_array($shiftType, ['FULL', 'AM', 'PM'], true)) {
    $shiftType = 'FULL';
}


if (!$studentID) {
    exit("Invalid student");
}

if (!empty($rfid)) {

    $check = $conn->prepare("SELECT studentID FROM users WHERE rfid_uid = ?");
    $check->bind_param("s", $rfid);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        exit("RFID already registered to another student!");
    }

    $userStmt = $conn->prepare("
        UPDATE users 
        SET isVerified = 'VERIFIED',
            rfid_uid = ?,
            rfid_status = 'Registered'
        WHERE studentID = ?
    ");
    $userStmt->bind_param("ss", $rfid, $studentID);
    $userStmt->execute();

    $message = "Approved with RFID!";
}

elseif (!empty($no_rfid)) {

    $userStmt = $conn->prepare("
        UPDATE users 
        SET isVerified = 'VERIFIED',
            rfid_status = 'Not Registered'
        WHERE studentID = ?
    ");
    $userStmt->bind_param("s", $studentID);
    $userStmt->execute();

    $message = "Approved without RFID!";
}

else {
    exit("No approval action specified.");
}

 // student_documents
    $docStmt = $conn->prepare("
    UPDATE student_documents 
    SET status = 'APPROVED' 
    WHERE studentID = ?
");
    $docStmt->bind_param("s", $studentID);
    $docStmt->execute();

    // settings
    $settingStmt = $conn->prepare("
        SELECT os.settingID, os.required_hours
        FROM ojtstudent ojt
        INNER JOIN program p ON p.prg_acro = ojt.course
        INNER JOIN ojt_settings os
            ON os.programID = p.program_id
        AND os.status = 'ACTIVE'
        WHERE ojt.studentID = ?
        ORDER BY os.settingID DESC
        LIMIT 1
    ");
    $settingStmt->bind_param("s", $studentID);
    $settingStmt->execute();
    $settings = $settingStmt->get_result()->fetch_assoc();

    $settingID     = $settings['settingID'] ?? null;
    $requiredHours = $settings ? (int)$settings['required_hours'] : 500;

    // student_progress
    $checkStmt = $conn->prepare("
    SELECT progressID 
    FROM student_progress 
    WHERE studentID = ?
");

$checkStmt->bind_param("s", $studentID);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows == 0) {
    $progressStmt = $conn->prepare("
        INSERT INTO student_progress
            (studentID, settingID, required_hours, completed_hours, completion_status, shift_type)
        VALUES (?, ?, ?, 0, 'ONGOING', ?)
    ");
    $progressStmt->bind_param("siis", $studentID, $settingID, $requiredHours, $shiftType);
    $progressStmt->execute();
}elseif (isset($_POST['shift_type'])) {
    $shiftUpd = $conn->prepare("UPDATE student_progress SET shift_type = ? WHERE studentID = ?");
    $shiftUpd->bind_param("ss", $shiftType, $studentID);
    $shiftUpd->execute();
}

    echo $message;

