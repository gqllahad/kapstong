<?php
require_once("../auth/auth_guard.php");
require_once("../Shared/kapstongConnection.php");
require_once("../Shared/functions.php");
require_once("../Shared/kiosk_auth.php");

if (getKioskID($conn) !== null) {
    header("Location: kiosk.php");
    exit;
}

requireRole(['ADMIN', 'supervisor']);



// $role = $_SESSION['role'];
// $superID =  $_SESSION['superID'] ?? NULL;
// $userID = $_SESSION['user_id'] ?? NULL; //both admin and supervisor selctiongs
// $superID = getSupervisorIDByUserID($conn, $userID);

$role = $_SESSION['role'];
$superID = $_SESSION['superID'] ?? NULL;
$userID = $_SESSION['user_id'] ?? NULL;
$userName = $_SESSION['name'] ?? 'Unknown User';

$isAdmin = ($role === 'ADMIN');
$isSupervisor = ($role === 'supervisor');

$roleLabel = $isAdmin ? 'Administrator' : 'Supervisor';
$roleIcon = $isAdmin ? 'bx-shield-quarter' : 'bx-user-check';
?>

<?php if(isset($_SESSION['status'])): ?>

<?php unset($_SESSION['status']); ?>
<?php endif; ?>

<!DOCTYPE html>
<html>
<head>

    <script>
        window.addEventListener('storage', function(event) {

            if (event.key === 'logout-event') {

                if (typeof attendanceInterval !== 'undefined') {
                    clearInterval(attendanceInterval);
                }

                window.close();
            }

        });
    </script>

    <meta charset="UTF-8" />
     <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>OJT Attendance</title>
    <link rel="icon" type="image/png" href="../../public/kapstongImage/Graduate Colleges Science Seal.png">
     <link rel="stylesheet" href="../../public/css/rfid/rfidPhase2.css" />
     <link
  href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css'
  rel='stylesheet'
>
     <meta name="description" content="Kapstong for you and me!" />
</head>

<body>
    
<div class="rfid-operator-badge">
        <i class='bx <?= $roleIcon ?>'></i>
        <div class="rfid-operator-info">
            <span class="rfid-operator-role"><?= htmlspecialchars($roleLabel) ?></span>
            <span class="rfid-operator-name"><?= htmlspecialchars($userName) ?></span>
        </div>
    </div>


<div class="container"> 
    
    <div class="header">
            <img class="scanner-logo" src="../../public/kapstongImage/Graduate Colleges Science Seal.png" alt="Logo">
        

        <h1>Granby On-the-Job Training Attendance System</h1>

    </div>

    <div class="subtitle">Tap your card to record attendance</div>

   
        <input 
            type="text" 
            name="rfid" 
            id="rfidInput"
            autofocus 
            placeholder="Waiting for scan..." 
            autocomplete="off"
        >
    

    <div class="status">
        <?php
        if(isset($_SESSION['status'])){
            $status = $_SESSION['status'];

            if(strpos($status, "SUCCESS") !== false){
                echo "<span class='success'>$status</span>";
            } else {
                echo "<span class='error'>$status</span>";
            }

            unset($_SESSION['status']);
        }
        ?>
    </div>

    <div class="clock" id="clock"></div>

</div>

<div class="dashboardOverlay" id="dashboardOverlay"></div>

<div id="dashboardPanel">

  <div class="dashboard-header">

        <div class="dashboard-title">
            <div class="dashboard-icon" onclick="toggleDashboard()">
                <i class='bx bx-bar-chart-alt-2'></i>
            </div>

            <div class="dashboard-text">
                <h2>Attendance Monitoring</h2>
                <p>Real-time OJT attendance activity and tracking</p>
            </div>
        </div>

       

        <div class="dashboard-actions">

             <div class="dashboard-status">
                <span class="live-dot"></span>
                <span>LIVE</span>
            </div>

            <button class="download-btn" onclick="downloadTodayAttendance()">
                <i class='bx bx-download'></i>
            </button>

        </div>

    </div>

    <div class="emergency-panel" id="emergency-panel">

        <div class="emergency-info">
            <i class='bx bx-error-circle'></i>

            <div>
                <h3>Emergency Time Out</h3>
                <p>Allow a student to time out before scheduled hours.</p>
            </div>
        </div>

        <button class="emergency-btn" onclick="openEmergencyModal()">
            <i class='bx bx-exit'></i>
            Authorize
        </button>

    </div>

    

    <div class="manual-attendance-panel" id="manual-attendance-panel">

        <div class="manual-attendance-info">
            <i class='bx bx-edit-alt'></i>

            <div>
                <h3>Manual Attendance</h3>
                <p>Record attendance for a student who lost or forgot their RFID card.</p>
            </div>
        </div>

        <button class="manual-attendance-trigger-btn" onclick="openManualAttendanceModal()">
            <i class='bx bx-user-check'></i>
            Record
        </button>

    </div>


    <div class="incomplete-panel" id="incompletePanel" hidden>
        <div class="incomplete-head">
            <i class='bx bx-time-five'></i>
            <h3>Forgot to time out</h3>
            <span class="incomplete-badge" id="incompleteBadge">0</span>
        </div>
        <div id="incomplete-list"></div>
    </div>

    <div class="table-wrapper">
        <div id="attendanceTable"></div>
    </div>

</div>

<div id="toastContainer"></div>

<div id="emergencyModal" class="emergency-modal">

    <div class="emergency-box">

    <div class="emergency-header">
           <div class="emergency-icon">
        <i class='bx bx-shield-quarter'></i>
    </div>

    <div class="emergency-text">
        <h3>Emergency Time Out Request</h3>
        <p>Process urgent student early dismissal securely</p>
    </div>
    </div>

        <input type="text" id="emergencyRfid" placeholder="Scan or type RFID">

         <textarea id="emergencyReason" placeholder="Reason for emergency time out..."></textarea>

         <div class="reason-chips compact">

            <button type="button" onclick="setReason('Medical emergency')"> 
                    <i class='bx bx-plus-medical'></i>
                            Medical</button>

            <button type="button" onclick="setReason('Family emergency')"> <i class='bx bx-home-heart'></i>
    Family</button>

            <button type="button" onclick="setReason('School-related urgent matter')"><i class='bx bx-book-open'></i>
    Academic</button>

            <button type="button" onclick="setReason('Personal urgent reason')"> <i class='bx bx-error-circle'></i>
    Personal</button>

        </div>

        <div class="emergency-actions">
          
            <button onclick="closeEmergencyModal()">Cancel</button>
              <button onclick="submitEmergencyTimeout()">Confirm</button>
        </div>

    </div>

</div>

<!-- incomplee fonfirm -->
 <div id="confirmModal" class="confirm-modal">
        <div class="confirm-box">
            <h3 id="confirmTitle"></h3>
            <p id="confirmText"></p>
            <div class="confirm-actions">
                <button type="button" id="confirmCancel">Cancel</button>
                <button type="button" id="confirmOk">Confirm</button>
            </div>
        </div>
    </div>

<!-- manual attendance -->
<div class="manual-attendance-modal" id="manual-attendance-modal">
    <div class="modal-header">
        <h3><i class='bx bx-edit-alt'></i> Manual Attendance Entry</h3>
        <button onclick="closeManualAttendanceModal()" class="modal-close">&times;</button>
    </div>

        <div class="form-group">
            <label>Student</label>
            <select id="manualStudentSelect" required>
                <!-- inigo -->
                <?= 
                renderManualAttendanceStudentList($conn, $superID, $role)
                 ?>
            </select>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Date</label>
                <input type="date" id="manualDate" min="<?= date('Y-m-d', strtotime('-10 days')) ?>" max="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select id="manualStatus" required>
                    <option value="present">Present</option>
                    <option value="late">Late</option>
                    <option value="excused">Excused</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Time In</label>
                <input type="time" id="manualTimeIn" required>
            </div>
            <div class="form-group">
                <label>Time Out</label>
                <input type="time" id="manualTimeOut" required>
            </div>
            <div class="form-group">
                <label>Break Duration</label>
                    <input 
                        type="number" 
                        id="manualBreak"
                        min="0"
                        max="480"
                        value="60"
                        required
                    >
</div>
        </div>

        <div class="form-group">
            <label>Reason for Manual Entry <span class="required-mark">*</span></label>
            <textarea id="manualReason" placeholder="e.g. Student forgot/lost RFID card, verified in person" required maxlength="300"></textarea>
        </div>

        <div class="manual-warning">
            <i class='bx bx-info-circle'></i>
            <span>This entry will be flagged as manually recorded and logged under your account for audit purposes.</span>
        </div>

        <div class="edit-task-actions">
            <button type="button" class="cancel-btn" onclick="closeManualAttendanceModal()">Cancel</button>
            <button onclick="submitManualAttendance()" class="submit-btn">Record Attendance</button>
        </div>
</div>

<!-- scroipts -->
<script>const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;</script>
<script src="../../public/js/rfidPhase.js"></script>

</body>

</html>
