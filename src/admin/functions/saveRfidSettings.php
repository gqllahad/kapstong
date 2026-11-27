<?php
header('Content-Type: application/json');
require_once("../../Shared/kapstongConnection.php");
require_once("../../auth/admin_auth.php");


$rfid_enabled = ((int) ($_POST['rfid_enabled'] ?? 0)) === 1 ? 1 : 0;
$allowed_late_minutes = max(0, (int) ($_POST['allowed_late_minutes'] ?? 0));

$morning_time_in = !empty($_POST['morning_time_in'])
    ? date("H:i:s", strtotime($_POST['morning_time_in']))
    : null;

$morning_time_out = !empty($_POST['morning_time_out'])
    ? date("H:i:s", strtotime($_POST['morning_time_out']))
    : null;

$afternoon_time_in = !empty($_POST['afternoon_time_in'])
    ? date("H:i:s", strtotime($_POST['afternoon_time_in']))
    : null;

$afternoon_time_out = !empty($_POST['afternoon_time_out'])
    ? date("H:i:s", strtotime($_POST['afternoon_time_out']))
    : null;

$late_time = !empty($_POST['late_time'])
    ? date("H:i:s", strtotime($_POST['late_time']))
    : null;

$am_time_out = !empty($_POST['am_time_out'])
    ? date("H:i:s", strtotime($_POST['am_time_out']))
    : null;


if (!$morning_time_in || !$morning_time_out) {
    echo json_encode([
        "status" => false,
        "message" => "Morning time fields are required."
    ]);
    exit;
}

if ($am_time_out && $am_time_out <= $morning_time_in) {
    echo json_encode(["status" => false, "message" => "AM shift time out must be after morning time in."]);
    exit;
}

$settings = [
    "rfid_enabled" => $rfid_enabled,
    "morning_time_in" => $morning_time_in,
    "morning_time_out" => $morning_time_out,
    "am_time_out" => $am_time_out,
    "afternoon_time_in" => $afternoon_time_in,
    "afternoon_time_out" => $afternoon_time_out,
    "late_threshold_minutes" => $allowed_late_minutes,
    "late_time" => $late_time
];

$stmt = $conn->prepare("
    UPDATE attendance_settings
    SET setting_value = ?
    WHERE setting_key = ?
");

foreach ($settings as $key => $value) {
    if ($value === null) continue;  

    $stmt->bind_param("ss", $value, $key);
    $stmt->execute();
}

echo json_encode([
    "status" => true,
    "message" => "RFID settings updated successfully!"
]);
?>