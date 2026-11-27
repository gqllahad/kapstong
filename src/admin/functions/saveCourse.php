<?php

header('Content-Type: application/json');
require_once("../../Shared/kapstongConnection.php");
require_once("../../auth/admin_auth.php");

$prg_name = $_POST['prg_name'] ?? null;
$prg_acro = $_POST['prg_acro'] ?? null;
$prg_department = $_POST['prg_department'] ?? null;
$prg_department_code = $_POST['prg_department_code'] ?? null;
$status = $_POST['prg_status'] ?? 'ACTIVE';
$defHours = (int)($_POST['default_hours_per_day'] ?? 8);
if ($defHours < 1 || $defHours > 12) {
    echo json_encode(["success" => false, "message" => "Hours per day must be between 1 and 12."]);
    exit;
}

if (
    empty($prg_name) ||
    empty($prg_acro) ||
    empty($prg_department) ||
    empty($prg_department_code)
) {
    echo json_encode([
        "success" => false,
        "message" => "Please complete all fields!"
    ]);
    exit;
}

$check = $conn->prepare("
    SELECT program_id 
    FROM program 
    WHERE prg_name = ? OR prg_acro = ?
    LIMIT 1
");

$check->bind_param("ss", $prg_name, $prg_acro);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    echo json_encode([
        "success" => false,
        "message" => "Program already exists"
    ]);
    exit;
}

$sql = "INSERT INTO program 
        (prg_name, prg_acro, prg_department, prg_department_code, default_hours_per_day, status)
        VALUES (?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ssssis",
    $prg_name,
    $prg_acro,
    $prg_department,
    $prg_department_code,
    $defHours,
    $status
);

if ($stmt->execute()) {

    echo json_encode([
        "success" => true,
        "message" => "Course created successfully"
    ]);

} else {

    echo json_encode([
        "success" => false,
        "message" => "Database insert failed"
    ]);
}

$stmt->close();
$conn->close();