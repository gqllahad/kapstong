<?php
require_once("../Shared/kapstongConnection.php");
require_once("../Shared/kiosk_auth.php");

if (getKioskID($conn) === null) {
    http_response_code(403);
    exit("This device is not registered as a kiosk. Ask an admin to register it.");
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OJT Attendance</title>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../public/css/rfid/rfidPhase2.css">
    <link rel="stylesheet" href="../../public/css/rfid/toast.css">
</head>
<body>
<div class="container">
    <div class="header">
        <img class="scanner-logo" src="../../public/kapstongImage/Graduate Colleges Science Seal.png" alt="Logo">
        <h1>Granby On-the-Job Training Attendance System</h1>
    </div>
    <div class="subtitle">Tap your card to record attendance</div>
    <input type="text" id="rfidInput" autofocus autocomplete="off" placeholder="Waiting for scan...">
    <div class="clock" id="clock"></div>
</div>
<div id="toastContainer"></div>
 <script src="../../public/js/toast.js"></script>
<script src="../../public/js/kiosk.js"></script>
</body>
</html>


