<?php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once("../../auth/auth_guard.php");
require_once("../../Shared/kapstongConnection.php");
require_once("../../Shared/functions.php");

requireRole(['supervisor']);

echo renderIncompleteLogs($conn, (int) $_SESSION['superID']);