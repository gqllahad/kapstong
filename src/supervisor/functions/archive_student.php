<?php
session_start();
header('Content-Type: application/json');
require_once("../../auth/supervisor_auth.php");
require_once("../../Shared/kapstongConnection.php");

$superID   = $_SESSION['superID'] ?? 0;
$studentID = $_POST['studentID'] ?? '';
$archive   = (int)($_POST['archive'] ?? 1);

$stmt = $conn->prepare("
    UPDATE student_progress sp
    INNER JOIN student_supervisor ss ON ss.studentID = sp.studentID
    SET sp.is_archived = ?
    WHERE sp.studentID = ? AND ss.superID = ?
    AND EXISTS (SELECT 1 FROM final_evaluation fe
                WHERE fe.studentID = sp.studentID AND fe.status = 'FINALIZED')
");
$stmt->bind_param("isi", $archive, $studentID, $superID);
$stmt->execute();

echo json_encode([
    'success'  => $stmt->errno === 0 && $stmt->affected_rows > 0,
    'error'    => $stmt->error,
    'affected' => $stmt->affected_rows,
    'superID'  => $superID,
    'studentID'=> $studentID
]);