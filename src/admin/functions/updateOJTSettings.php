<?php
header('Content-Type: application/json');
require_once("../../Shared/kapstongConnection.php");
require_once("../../auth/admin_auth.php");

date_default_timezone_set('Asia/Manila');

function academicYearFor(string $date): string
{
    $y = (int)date('Y', strtotime($date));
    $m = (int)date('n', strtotime($date));
    return $m >= 6 ? "$y-" . ($y + 1) : ($y - 1) . "-$y";
}

function calcEndDate(string $start, int $hours, int $perDay): string
{
    $d = new DateTime($start);
    $days = (int)ceil($hours / $perDay);

    while ((int)$d->format('N') >= 6) $d->modify('+1 day');
    $days--;

    while ($days > 0) {
        $d->modify('+1 day');
        if ((int)$d->format('N') < 6) $days--;
    }
    return $d->format('Y-m-d');
}

$id       = (int)($_POST['settingID'] ?? 0);
$program  = (int)($_POST['programID'] ?? 0);
$year     = trim($_POST['academic_year'] ?? '');
$semester = trim($_POST['semester'] ?? '');
$hours    = (int)($_POST['required_hours'] ?? 0);
$start    = $_POST['start_date'] ?? '';
$status   = ($_POST['status'] ?? '') === 'INACTIVE' ? 'INACTIVE' : 'ACTIVE';

if (!$id || !$program || $year === '' || $hours <= 0 || !$start) {
    echo json_encode(['success' => false, 'message' => 'Please complete all fields.']);
    exit;
}

if (!in_array($semester, ['1st Semester', '2nd Semester'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid semester.']);
    exit;
}

if ($year !== academicYearFor($start)) {
    echo json_encode(['success' => false, 'message' => 'Academic year does not match the start date.']);
    exit;
}

$cur = $conn->prepare("SELECT start_date FROM ojt_settings WHERE settingID = ?");
$cur->bind_param("i", $id);
$cur->execute();
$cur->bind_result($oldStart);
if (!$cur->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Setting not found.']);
    exit;
}
$cur->close();

if ($start !== $oldStart && $start < date('Y-m-d')) {
    echo json_encode(['success' => false, 'message' => 'Start date cannot be in the past.']);
    exit;
}

$q = $conn->prepare("SELECT default_hours_per_day FROM program WHERE program_id = ?");
$q->bind_param("i", $program);
$q->execute();
$q->bind_result($perDay);
if (!$q->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Program not found.']);
    exit;
}
$q->close();

if ($perDay < 1 || $perDay > 12) {
    echo json_encode(['success' => false, 'message' => 'Hours per day must be between 1 and 12.']);
    exit;
}

$end = calcEndDate($start, $hours, $perDay);

try {
    $stmt = $conn->prepare("UPDATE ojt_settings
        SET programID = ?, academic_year = ?, semester = ?, required_hours = ?,
            hours_per_day = ?, start_date = ?, end_date = ?, status = ?
        WHERE settingID = ?");
    $stmt->bind_param("issiisssi", $program, $year, $semester, $hours, $perDay, $start, $end, $status, $id);
    $stmt->execute();

    echo json_encode(['success' => true, 'message' => 'OJT settings updated.']);
} catch (mysqli_sql_exception $e) {
    $msg = $e->getCode() == 1062
        ? 'Settings for that program and term already exist.'
        : 'Failed to update settings.';
    echo json_encode(['success' => false, 'message' => $msg]);
}

$conn->close();