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
     <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
     
    <link rel="stylesheet" href="../../public/css/rfid/toast.css">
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

    <div class="action-panels">

        <section class="action-card emergency-panel" id="emergency-panel">
            <div class="action-icon"><i class='bx bx-error-circle'></i></div>
            <div class="action-body">
            <h3>Emergency Time Out</h3>
            <p>Allow a student to time out before scheduled hours.</p>
            </div>
            <button type="button" class="action-btn emergency-btn" onclick="openEmergencyModal()">
            <i class='bx bx-exit'></i>
            <span>Authorize</span>
            </button>
        </section>

        <section class="action-card manual-attendance-panel" id="manual-attendance-panel">
            <div class="action-icon"><i class='bx bx-edit-alt'></i></div>
            <div class="action-body">
            <h3>Manual Attendance</h3>
            <p>Record attendance for a student who lost or forgot their RFID card.</p>
            </div>
            <button type="button" class="action-btn manual-attendance-trigger-btn" onclick="openManualAttendanceModal()">
            <i class='bx bx-user-check'></i>
            <span>Record</span>
            </button>
        </section>

    </div>

    <!-- <div class="emergency-panel" id="emergency-panel">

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

    </div> -->


    <!-- <div class="incomplete-panel" id="incompletePanel" hidden>
        <div class="incomplete-head">
            <i class='bx bx-time-five'></i>
            <h3>Forgot to time out</h3>
            <span class="incomplete-badge" id="incompleteBadge">0</span>
        </div>
        <div id="incomplete-list"></div>
    </div> -->

    <div class="table-wrapper">
        <div id="attendanceTable"></div>
    </div>

</div>

<div id="toastContainer"></div>

<!-- <div id="emergencyModal" class="emergency-modal">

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

</div> -->

<div id="emergencyModal" class="emergency-modal">
    <div class="emergency-box" role="dialog" aria-modal="true" aria-labelledby="emTitle">

        <div class="emergency-header">
            <div class="emergency-icon"><i class='bx bx-shield-quarter'></i></div>
            <div class="emergency-text">
                <h3 id="emTitle">Emergency Time Out Request</h3>
                <p>Process urgent student early dismissal securely</p>
            </div>
            <button type="button" class="em-close" onclick="closeEmergencyModal()" aria-label="Close">&times;</button>
        </div>

        <!-- Identify student -->
        <div class="em-field">
            <div class="em-label-row">
                <label for="emergencyRfid">Identify student <span class="em-req">*</span></label>
                <div class="em-tabs">
                    <button type="button" class="em-tab on" data-mode="scan" onclick="setEmergencyMode('scan')">
                        <i class='bx bx-scan'></i> Scan / Enter RFID
                    </button>
                    <button type="button" class="em-tab" data-mode="search" onclick="setEmergencyMode('search')">
                        <i class='bx bx-search-alt'></i> Search Without RFID
                    </button>
                </div>
            </div>

            <div class="em-input" id="emScanBox">
                <i class='bx bx-id-card'></i>
                <input type="text" id="emergencyRfid" placeholder="Scan RFID card or type ID..." autocomplete="off"
                       oninput="syncEmergencyMatch()" onkeydown="emergencyScanKeys(event)">
                <span class="em-status" id="emStatus">Ready</span>
            </div>

            <div class="em-input" id="emSearchBox" hidden>
                <i class='bx bx-search'></i>
                <input type="text" id="emergencySearch" placeholder="Search by name, course, or ID..." autocomplete="off"
                       oninput="filterEmergencyList()" onkeydown="emergencySearchKeys(event)">
            </div>
        </div>

        <div class="em-list-head">
            <span>Suggested · Currently on duty</span>
            <span>Tap to select</span>
        </div>
        <ul class="em-list" id="emergencyList" role="listbox">
            <?= renderEmergencyStudentList($conn, $superID, $role) ?>
            <li class="em-empty" id="emNoMatch" hidden>No matching student on duty</li>
        </ul>

        <!-- Category -->
        <div class="em-field">
            <div class="em-label-row">
                <label>Emergency category <span class="em-req">*</span></label>
                <span class="em-hint">Select to see suggested reasons</span>
            </div>
            <div class="em-cats">
                <button type="button" class="em-cat" data-cat="Medical" onclick="setEmergencyCategory(this)"><i class='bx bx-plus-medical'></i> Medical</button>
                <button type="button" class="em-cat" data-cat="Family" onclick="setEmergencyCategory(this)"><i class='bx bx-home-heart'></i> Family</button>
                <button type="button" class="em-cat" data-cat="Academic" onclick="setEmergencyCategory(this)"><i class='bx bx-book-open'></i> Academic</button>
                <button type="button" class="em-cat" data-cat="Personal" onclick="setEmergencyCategory(this)"><i class='bx bx-info-circle'></i> Personal</button>
            </div>
            <div class="em-suggest" id="emSuggest"></div>
        </div>

        <!-- Reason -->
        <div class="em-field">
            <div class="em-label-row">
                <label for="emergencyReason">Reason for emergency time out <span class="em-req">*</span></label>
            </div>
            <textarea id="emergencyReason" maxlength="300" placeholder="Describe the reason for early dismissal or pick a suggestion above..."></textarea>
        </div>

        <div class="emergency-actions">
            <button type="button" class="em-cancel" onclick="closeEmergencyModal()">Cancel</button>
            <button type="button" class="em-submit" id="emSubmit" onclick="submitEmergencyTimeout()" disabled>
                <i class='bx bx-exit'></i> Authorize Time Out
            </button>
        </div>

        <p class="em-foot">
            Logged under <?= $role === 'ADMIN' ? 'admin' : 'supervisor' ?> <b><?= e($_SESSION['name'] ?? 'your account') ?></b>
            · Credited hours lock at dismissal time
        </p>
    </div>
</div>

<!-- incomplee fonfirm -->
 <!-- <div id="confirmModal" class="confirm-modal">
        <div class="confirm-box">
            <h3 id="confirmTitle"></h3>
            <p id="confirmText"></p>
            <div class="confirm-actions">
                <button type="button" id="confirmCancel">Cancel</button>
                <button type="button" id="confirmOk">Confirm</button>
            </div>
        </div>
    </div> -->

<!-- manual attendance -->
<div class="manual-attendance-modal" id="manual-attendance-modal" role="dialog" aria-modal="true">

    <div class="ma-header">
        <div class="ma-header-icon"><i class='bx bx-edit-alt'></i></div>
        <div class="ma-header-text">
            <h3 id="maTitle">Manual Attendance Entry</h3>
            <p>Search a student or pick from the suggestions below</p>
        </div>
        <button type="button" class="modal-close" onclick="closeManualAttendanceModal()" aria-label="Close">&times;</button>
    </div>

    <div class="ma-field">
        <div class="ma-label-row">
            <label for="manualStudentSearch">Student <span class="required-mark">*</span></label>
            <span class="ma-count" id="maSuggestCount"></span>
        </div>

        <input type="hidden" id="manualStudentSelect">

        <div class="ma-search">
            <i class='bx bx-search'></i>
            <input type="text" id="manualStudentSearch" placeholder="Search student name, course, or ID..." autocomplete="off"
                   oninput="filterManualStudents()" onkeydown="manualSearchKeys(event)">
        </div>

        <ul class="ma-list" id="maStudentList" role="listbox">
            <?= renderManualAttendanceStudentList($conn, $superID, $role) ?>
            <li class="ma-empty" id="maNoMatch" hidden>No matching student</li>
        </ul>
    </div>

    <div class="ma-row">
        <div class="ma-field">
            <div class="ma-label-row">
                <label for="manualDate">Date</label>
                <div class="ma-chips">
                    <button type="button" class="ma-chip" data-offset="0" onclick="setManualDate(0)">Today</button>
                    <button type="button" class="ma-chip" data-offset="1" onclick="setManualDate(1)">Yesterday</button>
                </div>
            </div>
            <input type="date" id="manualDate" min="<?= date('Y-m-d', strtotime('-10 days')) ?>" max="<?= date('Y-m-d') ?>" oninput="syncDateChips()">
        </div>

        <div class="ma-field">
            <div class="ma-label-row"><label for="manualStatus">Status</label></div>
            <select id="manualStatus">
                <option value="present">Present</option>
                <option value="late">Late</option>
                <option value="excused">Excused</option>
            </select>
        </div>
    </div>

    <div class="ma-row ma-row-3">
        <div class="ma-field">
            <div class="ma-label-row"><label for="manualTimeIn">Time in</label></div>
            <input type="time" id="manualTimeIn" value="08:00">
        </div>
        <div class="ma-field">
            <div class="ma-label-row"><label for="manualTimeOut">Time out</label></div>
            <input type="time" id="manualTimeOut" value="17:00">
        </div>
        <div class="ma-field">
            <div class="ma-label-row"><label for="manualBreak">Break (min)</label></div>
            <input type="number" id="manualBreak" min="0" max="480" value="60">
        </div>
    </div>

    <div class="ma-summary" id="maSummary">
        <span>Break is deducted from total time</span>
        <span>Est. credited <b id="maCredited">—</b></span>
    </div>

    <div class="ma-field">
        <div class="ma-label-row">
            <label for="manualReason">Reason <span class="required-mark">*</span></label>
            <span class="ma-count"><span id="maReasonCount">0</span>/300</span>
        </div>
        <div class="ma-chips ma-chips-wrap">
            <button type="button" class="ma-chip" data-reason="Forgot RFID card">Forgot RFID card</button>
            <button type="button" class="ma-chip" data-reason="Lost / damaged RFID">Lost / damaged RFID</button>
            <button type="button" class="ma-chip" data-reason="Scanner offline">Scanner offline</button>
            <button type="button" class="ma-chip" data-reason="Field assignment">Field assignment</button>
        </div>
        <textarea id="manualReason" maxlength="300" placeholder="e.g. Student forgot RFID card, verified in person"></textarea>
    </div>

    <div class="manual-warning">
        <i class='bx bx-info-circle'></i>
        <span>Flagged as manually recorded and logged under <b><?= e($_SESSION['name'] ?? 'your account') ?></b> for audit.</span>
    </div>

    <div class="ma-actions">
        <button type="button" class="cancel-btn" onclick="closeManualAttendanceModal()">Cancel</button>
        <button type="button" class="submit-btn" id="maSubmit" onclick="submitManualAttendance()" disabled>
            <i class='bx bx-user-check'></i> Record attendance
        </button>
    </div>
</div>

<!-- scroipts -->
<script>const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;</script>
<script src="../../public/js/toast.js"></script>
<script src="../../public/js/rfidPhase.js"></script>

</body>

</html>
