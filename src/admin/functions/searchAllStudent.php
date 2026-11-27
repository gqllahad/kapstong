<?php
require_once("../../Shared/kapstongConnection.php");
require_once("../../auth/admin_auth.php");
require_once("../../Shared/functions.php");

$search = $_POST['search'] ?? '';
$status = $_POST['status'] ?? '';
$department = $_POST['department'] ?? '';
$type = 'student';

echo renderStudentTable($conn, $type, $status, $search, $department);
