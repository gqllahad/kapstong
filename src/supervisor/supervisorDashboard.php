<?php

session_start();
require_once("../Shared/kapstongConnection.php");
require_once("../Shared/functions.php");
require_once("../Session/sessionTimeout.php");

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

if ($_SESSION['role'] !== "supervisor") {
    header("Location: ../Session/trackerMain.php");
    exit();
}

$userID = $_SESSION['user_id'];

$stmtForce = $conn->prepare("SELECT mustChangePassword FROM users WHERE userID = ?");
$stmtForce->bind_param("i", $userID);
$stmtForce->execute();
$resultForce = $stmtForce->get_result();
$rowForce = $resultForce->fetch_assoc();

$forceChange = $rowForce['mustChangePassword'];

$superID = getSupervisorIDByUserID($conn, $userID);

$supervisorName = $_SESSION['name'] ?? 'Supervisor';

$nameParts = explode(' ', trim($supervisorName));

$initial = '';

foreach ($nameParts as $part) {

    $initial .= strtoupper(substr($part, 0, 1));

    if (strlen($initial) >= 2) {
        break;
    }
}

?>


<!DOCTYPE html>
<html lang="en">


<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Supervisor Dashboard</title>

    <link rel="icon" type="image/png" href="../../public/kapstongImage/Graduate Colleges Science Seal.png">
    <link rel="stylesheet" href="../../public/css/supervisor/supervisorDashboard2.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">


</head>


<body>

    <?php if (isset($_SESSION['success'])): ?>
        <script>
            window.addEventListener("DOMContentLoaded", function() {
                showToast("<?= $_SESSION['success'] ?>", "success");
            });
        </script>
    <?php unset($_SESSION['success']);
    endif; ?>


    <?php if (isset($_SESSION['error'])): ?>
        <script>
            window.addEventListener("DOMContentLoaded", function() {
                showToast("<?= $_SESSION['error'] ?>", "error");
            });
        </script>
    <?php unset($_SESSION['error']);
    endif; ?>

    <!-- navbar -->
    <!-- <header class="navbar">
        <div class="header-title">
            <img src="../../kapstongImage/download (1).jpg" class="logo-img" style="border-radius: 50%;">
            <h1>Supervisor Dashboard</h1>
        </div>

        <button id="menuToggle">☰</button>
        <nav class="profile-menu" id="profileMenu" hidden>
            <a id="openProfileBtn">Profile</a>
            <a id="openAccountSettingsBtn">Account Setting</a>
            <hr style="width: 75%; text-align: left;">
            <a href="../logoutPhase.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </nav>
    </header> -->

    <div id="forcePasswordOverlay" style="display:none;">
        <div class="force-box">
            <div class="force-modal-header">
                <h2><i class="bi bi-exclamation-triangle"></i> Change Password Required</h2>
                <p>You must change your password before continuing.</p>
                <a href="../Session/logoutPhase.php"  class="force-modal-close-profile">&times;</a>
            </div>

            <form action="functions/settings.php" method="POST">
                <input type="hidden" name="userID" value="<?= $_SESSION['user_id']; ?>">

                <input type="password" name="newPassword" placeholder="New Password" required>
                <input type="password" name="confirmPassword" placeholder="Confirm Password" required>

                <button type="submit" name="forceChangePasswordSupervisor">
                    Update Password
                </button>
            </form>
        </div>
    </div>

    <!-- confirm modal -->
     <div class="confirm-modal" id="confirmModal">
        <div class="confirm-box">
            <h3 id="confirmTitle"></h3>
            <p id="confirmText"></p>
            <div class="confirm-actions">
                <button class="confirm-cancel" id="confirmCancel">Cancel</button>
                <button class="confirm-ok" id="confirmOk">Confirm</button>
            </div>
        </div>
    </div>


    <div class="layout">
        <!-- SIDEBAR -->
        <aside class="sidebar">

            <ul class="menu">
                <li><button id="supervisor-dashboard-btn"><i class="bi bi-house"></i> Home </button></li>
                <li>
                    <button id="supervisor-oversight-btn">
                        <i class="bi bi-check2-square"></i> Task Reviews
                        <span class="sidebar-badge" id="taskReviewBadge" style="display:none;"></span>
                    </button>
                </li>
                <li><button id="supervisor-students-btn"><i class="bi bi-people"></i>Students</button></li>
                <li><button id="supervisor-attendance-btn"><i class="bi bi-calendar-check"></i> Attendance Log</button></li>
                <li><button id="supervisor-evaluation-btn"><i class="bi bi-clipboard-data"></i> Evaluation</button></li>
                <li><button id="supervisor-activity-btn"> <i class="bi bi-activity"></i> Activity Log</button></li>
            </ul>

            <div class="sidebar-profile">

                <div class="profile-left">
                    <div class="profile-avatar">
                        <?= $initial ?>
                    </div>
                    <div class="profile-info">
                        <span class="profile-name"><?= htmlspecialchars($supervisorName) ?></span>
                        <small>Supervisor</small>
                    </div>
                </div>
                <button id="menuToggle" class="profile-trigger">
                    ☰
                </button>

                <nav class="profile-menu" id="profileMenu" hidden>
                    <a id="openAccountSettingsBtn">
                        <i class="bi bi-gear"></i>
                        Account Settings
                    </a>
                    <a id="darkModeToggle" class="dark-toggle">
                        <i class="bi bi-moon-fill"></i>
                        Dark Mode
                    </a>
                    <hr>
                    <a href="../Session/logoutPhase.php" onclick="localStorage.setItem('logout-event', Date.now())">
                        <i class="bi bi-box-arrow-right"></i>
                        Logout
                    </a>
                </nav>
            </div>
        </aside>

        <!-- CONTENT -->
        <main class="content">

            <div id="overlay" class="overlay"></div>
            <div id="toast" role="status" aria-live="polite">
                <span class="toast-dot"></span>
                <span class="toast-title"></span>
                <span class="toast-sep"></span>
                <span class="toast-detail"></span>
                <button class="toast-close" onclick="hideToast()" aria-label="Close">&times;</button>
            </div>

            <!-- modals -->

            <!-- Account settings modal (SUPERVISOR) -->
            <div class="account-settings-modal" id="account-settings-supervisor">
                <div class="modal-header">
                    <h3>Account Settings</h3>
                    <button id="closeAccountModalSupervisor" class="modal-close-profile">&times;</button>
                </div>

                <div class="form-section-account">
                    <button class="account-btn" id="openChangePasswordSupervisor">Change Password</button>
                </div>
            </div>

            <!-- change password -->
            <div class="account-settings-modal" id="change-password-modal-supervisor">
                <div class="modal-header">
                    <h3>Change Password</h3>
                    <button id="backToAccountSettingsSupervisor" class="modal-close-profile-sub"><i class="bi bi-chevron-left"></i></button>
                </div>

                <form action="functions/settings.php" method="POST" class="modal-form">
                    <div class="form-section-account">

                        <input type="hidden" name="userID" value="<?php echo $_SESSION['user_id']; ?>">

                        <div class="form-group-edit">
                            <label>Old Password</label>
                            <div class="input-wrapper">
                                <input type="password" id="oldPasswordSupervisor" name="oldPassword" placeholder="Enter old password">
                                <i class="toggle-pass" onclick="togglePassword('oldPasswordSupervisor', this)">👁</i>
                            </div>
                        </div>

                        <div class="form-group-edit">
                            <label>New Password</label>
                            <div class="input-wrapper">
                                <input type="password" id="newPasswordSupervisor" name="newPassword" placeholder="Enter new password">
                                <i class="toggle-pass" onclick="togglePassword('newPasswordSupervisor', this)">👁</i>
                            </div>
                        </div>

                        <div class="form-group-edit">
                            <label>Confirm New Password</label>
                            <div class="input-wrapper">
                                <input type="password" id="confirmPasswordSupervisor" name="confirmPassword" placeholder="Confirm new password">
                                <i class="toggle-pass" onclick="togglePassword('confirmPasswordSupervisor', this)">👁</i>
                            </div>
                        </div>

                        <div class="form-group-edit">
                            <button type="submit" class="account-btn" name="changePasswordSupervisor">
                                Save Password
                            </button>
                        </div>

                    </div>
                </form>
            </div>


            <!-- view attendance excuse -->
            <div class="attendance-excuse-container" id="attendance-excuse-container">
                <div class="modal-header">
                    <h3><i class='bx bx-error-alt'></i> Attendance Excuse</h3>
                    <button onclick="closeAttendanceExcuseModal()" class="modal-close">&times;</button>
                </div>

                <div id="attendanceExcuseBody">
                    
                </div>
            </div>

            <!-- view Evaluation breakdown -->
            <div class="student-breakdown-container" id="student-breakdown-container">
                <div class="modal-header">
                    <h3>Student Evaluation Breakdown</h3>
                    <button id="closeStudentBreakdown" class="modal-close">&times;</button>
                </div>

                <div id="reportSummary"></div>
            </div>

            <!-- final evaluation -->
            <div class="student-final-evaluation" id="student-final-evaluation">
                <div class="final-modal-header">
                    <h3>Final Evaluation</h3>
                    <button id="closeFinalEvaluation" class="modal-close">&times;</button>
                </div>

                <div class="modal-body" id="finalEvaluationContent">

                    <div class="loading-state" id="evalLoading">
                        Loading evaluation...
                    </div>

                    <div class="evaluation-wrapper" id="evaluationWrapper" style="display:none;">

                        <div class="eval-header">
                            <div class="student-header compact">
                                <div class="student-avatar" id="evalAvatar"></div>
                                <div>
                                    <h3 id="evalName"></h3>
                                    <p id="evalID"></p>
                                </div>
                            </div>

                            <div class="final-pill" id="finalScore"></div>
                        </div>

                        <div class="evaluation-grid">


                            <div class="eval-card">
                                <div class="final-section-title">Performance</div>

                                <div class="mini-score-grid">
                                    <div>Attendance <span id="attendanceScore"></span></div>
                                    <div>Performance <span id="progressScore"></span></div>
                                    <div>Tasks <span id="taskScore"></span></div>
                                </div>
                            </div>


                            <div class="eval-card">
                                <div class="final-section-title">
                                    Tasks
                                    <button class="toggle-btn" onclick="toggleTasks()">View</button>
                                </div>

                                <div class="task-list-compact collapsed" id="taskList"></div>
                            </div>

                        </div>

                        <div class="recommendation-box" id="recommendationBox"></div>

                        <div class="final-section-title">Supervisor Evaluation</div>

                        <div class="soft-skill-grid">

                            <div class="skill-card">
                                <div class="skill-header">
                                    <span>Work Ethics</span>
                                    <span id="ethicsValue">0%</span>
                                </div>
                                <input type="range" min="0" max="100" value="0" id="ethicsRating">
                                <div class="skill-labels">
                                    <span>Poor</span>
                                    <span>Excellent</span>
                                </div>
                            </div>

                            <div class="skill-card">
                                <div class="skill-header">
                                    <span>Communication</span>
                                    <span id="communicationValue">0%</span>
                                </div>
                                <input type="range" min="0" max="100" value="0" id="communicationRating">
                                <div class="skill-labels">
                                    <span>Weak</span>
                                    <span>Strong</span>
                                </div>
                            </div>

                            <div class="skill-card">
                                <div class="skill-header">
                                    <span>Initiative</span>
                                    <span id="initiativeValue">0%</span>
                                </div>
                                <input type="range" min="0" max="100" value="0" id="initiativeRating">
                                <div class="skill-labels">
                                    <span>Passive</span>
                                    <span>Proactive</span>
                                </div>
                            </div>

                            <div class="skill-card">
                                <div class="skill-header">
                                    <span>Discipline</span>
                                    <span id="disciplineValue">0%</span>
                                </div>
                                <input type="range" min="0" max="100" value="0" id="disciplineRating">
                                <div class="skill-labels">
                                    <span>Low</span>
                                    <span>High</span>
                                </div>
                            </div>

                        </div>

                        <div class="final-section-title">Supervisor Final Evaluation</div>

                        <div class="final-eval-card">

                            <div class="eval-field">
                                <label>Overall Remarks</label>
                                <textarea id="finalRemarks" placeholder="Write detailed evaluation of student's performance..."></textarea>
                            </div>

                            <div class="eval-field">
                                <label>Final Recommendation</label>
                                <select id="finalRecommendation">
                                    <option value="EXCELLENT">Excellent - Recommended for employment</option>
                                    <option value="VERY GOOD">Very Good - Approved</option>
                                    <option value="SATISFACTORY">Satisfactory - Passed</option>
                                    <option value="NEEDS IMPROVEMENT">Needs Improvement</option>
                                    <option value="FAILED">Failed</option>
                                </select>
                            </div>

                        </div>

                        <div class="evaluation-actions">
                            <button class="save-btn" onclick="saveFinalEvaluation(this)">Save Evaluation</button>
                            </button>
                        </div>

                    </div>

                </div>

            </div>

            <!-- view final evaluation -->
            <div class="final-evaluation-view" id="final-evaluation-view">
                <div class="evaluation-view-header">
                    <h3>Evaluation Report</h3>
                    <div class="evaluation-header-actions">
                        <button class="download-report-btn" onclick="downloadEvaluationReport()">
                            <i class="bi bi-download"></i>
                        </button>

                        <button id="closeFinalEvaluationView" class="modal-close">&times;</button>
                    </div>
                </div>

                <div class="evaluation-view-body" id="finalEvaluationReportBody">


                    <div class="evaluation-hero-view">

                        <div class="evaluation-hero-info-view">
                            <h2 id="reportStudentName">Student Name</h2>
                            <p id="reportStudentID">Student ID</p>
                        </div>

                        <div class="evaluation-score-badge-view" id="reportFinalScore">
                            0%
                        </div>

                    </div>

                    <div class="evaluation-metrics-view">

                        <div class="metric-card-view">
                            <span class="metric-label-view">Attendance</span>
                            <span class="metric-value-view" id="reportAttendance">0%</span>
                        </div>

                        <div class="metric-card-view">
                            <span class="metric-label-view">Performance</span>
                            <span class="metric-value-view" id="reportProgress">0%</span>
                        </div>

                        <div class="metric-card-view">
                            <span class="metric-label-view">Tasks</span>
                            <span class="metric-value-view" id="reportTasks">0%</span>
                        </div>

                    </div>

                    <div class="section-title-view">Supervisor Ratings</div>

                    <div class="ratings-grid-view">

                        <div class="rating-item-view">
                            <span>Work Ethics</span>
                            <strong id="rEthics">0</strong>
                        </div>

                        <div class="rating-item-view">
                            <span>Communication</span>
                            <strong id="rCommunication">0</strong>
                        </div>

                        <div class="rating-item-view">
                            <span>Initiative</span>
                            <strong id="rInitiative">0</strong>
                        </div>

                        <div class="rating-item-view">
                            <span>Discipline</span>
                            <strong id="rDiscipline">0</strong>
                        </div>

                    </div>

                    <div class="section-title-view">Final Recommendation</div>

                    <div class="card-view">
                        <h4 id="rRecommendationTitle"></h4>
                        <p id="rRecommendationText"></p>
                    </div>

                    <div class="section-title-view">Comments</div>

                    <div class="card-view">
                        <p id="rRemarks"></p>
                    </div>

                </div>
            </div>

            <!-- download final evaluation -->
            <!-- <div class="download-final-evaluation" id="download-final-evaluation">

             </div> -->

            <!-- view approval tasks -->
            <div class="student-application-approve" id="student-application-approve">
            </div>

            <!-- view approved/rejected tasks -->
            <div class="task-view" id="task-view">
                <div class="modal-header">
                    <h3>Task Details</h3>
                    <button id="closeTaskViewModal" class="modal-close-profile">&times;</button>
                </div>

                <div id="taskDeadlineWarning" class="task-deadline-warning" style="display:none;">
                    <span id="taskDeadlineWarningText"></span>
                </div>

                <div class="task-profile-strip">
                    <div class="task-strip-icon">
                        <i class='bx bx-task'></i>
                    </div>
                    <div class="task-strip-info">
                        <span class="task-strip-title" id="modalTaskTitle"></span>
                        <span class="task-strip-meta">Due <span id="modalTaskDueStrip"></span></span>
                    </div>
                    <span id="modalTaskStatusStrip" class="status-badge"></span>
                </div>

                <div class="table-switcher">
                    <button type="button" class="tab-btn active" data-tab="description">
                        <i class='bx bx-align-left'></i> Description
                    </button>
                    <button type="button" class="tab-btn" data-tab="progress">
                        <i class='bx bx-line-chart'></i> Progress
                    </button>
                    <button type="button" class="tab-btn" data-tab="files">
                        <i class='bx bx-file'></i> Files
                    </button>
                    <button type="button" class="tab-btn" data-tab="notes">
                        <i class='bx bx-note'></i> Notes
                    </button>
                </div>

                <div class="task-modal-content">

                    <!-- DESCRIPTION TAB -->
                    <div class="tab-panel active" id="tab-description">
                        <div class="info-card">
                            <div class="card-body">
                                <div class="info-item">
                                    <label>Description</label>
                                    <p id="modalTaskDesc"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- PROGRESS TAB -->
                    <div class="tab-panel" id="tab-progress">
                        <div class="info-card">
                            <div class="card-body">
                                <div class="info-item">
                                    <label>Status</label>
                                    <span id="modalTaskStatus" class="status-badge"></span>
                                </div>
                                <div class="info-item">
                                    <label>Due Date</label>
                                    <p id="modalTaskDue"></p>
                                </div>
                                <div class="info-item">
                                    <label>Completed Date</label>
                                    <p id="modalTaskCompleted"></p>
                                </div>
                                <div class="info-item">
                                    <label>Progress</label>
                                    <p id="modalTaskProgress"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- FILES TAB -->
                    <div class="tab-panel" id="tab-files">
                        <div class="info-card" id="uploadedFileSection">
                            <div class="card-body">
                                <div class="documents-grid">
                                    <div class="doc-card">
                                        <button
                                            id="viewUploadedFileBtn"
                                            class="btn-preview"
                                            style="display:none;"
                                            onclick="previewFile(document.getElementById('viewUploadedFileBtn').dataset.file)">
                                            👁 View File
                                        </button>

                                        <span id="uploadedFileStatus" class="status-badge missing">
                                            No File Uploaded
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- NOTES TAB -->
                    <div class="tab-panel" id="tab-notes">
                        <div class="info-card">
                            <div class="card-body">
                                <div class="info-item" id="studentNoteSection" style="display:none;">
                                    <label>Student Note</label>
                                    <p id="modalStudentNote"></p>
                                </div>

                                <div class="info-item" id="supervisorFeedbackSection" style="display:none;">
                                    <label>Supervisor Feedback</label>
                                    <p id="modalSupervisorFeedback"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- view student charts -->
            <div id="student-progress-container" class="student-progress-container">
                <div class="modal-header">
                    <h3>Student Progression</h3>
                    <button id="closeStudentProgress" class="modal-close">&times;</button>
                </div>

                <div class="chart-toggle-buttons">
                    <button class="view-student-btn active" data-view="hours">Completed Hours</button>
                    <button class="view-student-btn" data-view="attendance">Attendance</button>
                    <button class="view-student-btn" data-view="tasks">Tasks</button>
                </div>

                <div class="chart-content-wrapper">
                    <div id="hoursView" class="view-section">
                        <div style="height:300px;">
                            <canvas id="progressChart"></canvas>
                        </div>
                    </div>

                    <div id="attendanceView" class="view-section" style="display:none;">

                        <div class="chart-container">
                            <canvas id="attendanceChart"></canvas>
                        </div>

                        <div class="table-container-attendance">

                            <table>
                                <thead>
                                    <tr>
                                        <th>Student ID</th>
                                        <th>Name</th>
                                        <th>Date</th>
                                        <th>Time In</th>
                                        <th>Time Out</th>
                                        <th>Status</th>
                                        <th>Total Hours</th>
                                    </tr>
                                </thead>

                                <tbody id="attendanceReportBody">

                                </tbody>

                            </table>

                        </div>

                    </div>

                    <div id="tasksView" class="view-section" style="display:none;">
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Task Title</th>
                                        <th>Description</th>
                                        <th>Deadline</th>
                                        <th>Status</th>
                                        <th>Date Created</th>
                                    </tr>
                                </thead>

                                <tbody id="assignedStudentTaskBody">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>


            </div>

            <!-- calendar modal -->
             <div class="day-edit-container" id="day-edit-container">
                <div class="modal-header">
                    <h3 id="dayEditDateLabel">Edit Day</h3>
                    <button onclick="closeDayModal()" class="modal-close">&times;</button>
                </div>

                <form id="dayEditForm">
                    <input type="hidden" id="dayEditDate">

                    <div class="form-group">
                        <label>Day Type</label>
                        <div class="day-type-selector">
                            <input type="radio" name="dayType" id="typeWorkday" value="WORKDAY" hidden checked>
                            <label for="typeWorkday" class="day-type-pill type-workday">
                                <i class='bx bx-briefcase'></i> Regular Workday
                            </label>

                            <input type="radio" name="dayType" id="typeNoWork" value="NO_WORK" hidden>
                            <label for="typeNoWork" class="day-type-pill type-nowork">
                                <i class='bx bx-moon'></i> No Work
                            </label>

                            <input type="radio" name="dayType" id="typeHoliday" value="HOLIDAY" hidden>
                            <label for="typeHoliday" class="day-type-pill type-holiday">
                                <i class='bx bx-star'></i> Holiday
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Label</label>
                        <input type="text" id="dayEditLabel" placeholder="e.g. Independence Day, Team Bonding">
                    </div>

                    <div class="form-group">
                        <label>Applies to</label>
                        <div class="applies-to">
                            <div class="applies-head">
                            <label class="all-toggle">
                                <input type="checkbox" id="allStudents" checked>
                                <span>All students</span>
                            </label>
                            <span class="count-pill" id="selectedCount">Everyone</span>
                            </div>

                            <div class="applies-body is-disabled" id="appliesBody">
                            <div class="applies-search">
                                <input type="text" id="studentSearch" placeholder="Search student…" autocomplete="off">
                                <button type="button" id="clearStudents">Clear</button>
                            </div>
                            <div class="student-list" id="studentList"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" id="multiplierGroup" style="display:none;">
                        <label>Hour Multiplier</label>
                        <select id="dayEditMultiplier">
                            <option value="1.0">1x (Normal)</option>
                            <option value="2.0">2x (Double)</option>
                        </select>
                    </div>

                    <div class="edit-task-actions">
                        <button type="button" class="ct-cancel-btn" id="clearDayBtn">Clear / Reset</button>
                        <button type="submit" class="submit-btn">Save</button>
                    </div>
                </form>
            </div>


            <div class="acknowledge-modal" id="acknowledge-modal">
          
                    <div class="ack-modal-header">
                        <h3>Acknowledge time out</h3>
                        <button id="closeAcknowledgeModal" class="modal-close">&times;</button>
                    </div>

                    <div class="ack-field">
                        <label for="ackTime">Time out</label>
                        <input type="time" id="ackTime">
                    </div>

                    <div class="ack-field">
                        <label for="ackNote">Note <span>(optional)</span></label>
                        <input type="text" id="ackNote" placeholder="Reason or remarks">
                    </div>

                    <div class="modal-actions">
                        <button id="ackCancel" class="ack-btn ghost">Cancel</button>
                        <button id="ackSave" class="ack-btn primary">Confirm</button>
                    </div>
               
            </div>

            <!-- create task -->
            <!-- <div class="create-task-container" id="create-task-container">
                <div class="modal-header">
                        <div>
                        <h3><i class="bi bi-plus-circle"></i> Create Task</h3>
                        <div class="ct-subtitle" id="ctSubtitle">Step 1 of 2 — fill in the task details</div>
                        </div>
                        <button id="closeCreateTaskModal" class="modal-close" onclick="closeTaskModal()">&times;</button> 
                </div>

                <div class="ct-steps" id="ctSteps">
                    <div class="ct-step active" data-step="1">
                    <div class="step-num">1</div>
                    <span>Task Details</span>
                    </div>
                    <div class="ct-step" data-step="2">
                    <div class="step-num">2</div>
                    <span>Assign Students</span>
                    </div>
                </div>

                <form id="createTaskForm">

                <div class="ct-panel active" data-panel="1" id="panel-1">
 
                    <div class="info-card">
                        <div class="card-header" onclick="toggleSection(this)">
                        <h4>Task Guidelines</h4>
                        <span class="arrow">▼</span>
                        </div>
                        <div class="card-body">
                        <div class="task-guidelines">
                            <ul>
                            <li>✔ Be specific — clearly state what the student must submit</li>
                            <li>✔ Include expected output (PDF, report, screenshot, etc.)</li>
                            <li>✔ Set realistic deadlines based on workload</li>
                            <li>✔ Use action words like "Create", "Submit", "Prepare", "Develop"</li>
                            <li>✔ Avoid vague titles like "Documentation Task"</li>
                            </ul>
                        </div>
                        </div>
                    </div>

                    <div class="form-group" id="field-title">
                        <label>Task Title <span class="ct-required">Required</span></label>
                        <input type="text" name="title" id="ct-title" maxlength="120"
                            placeholder="Example: Submit Weekly Progress Report" autocomplete="off">
                        <div class="ct-char-count" id="titleCount">0 / 120</div>
                        <div class="ct-val-hint"><i class="bi bi-exclamation-circle"></i> Please enter a task title.</div>
                    </div>
                
                    <div class="form-group">
                        <label>Task Description</label>
                        <textarea name="description" id="ct-desc" maxlength="600"
                                placeholder="Describe clearly what the student needs to complete and submit..."></textarea>
                        <div class="ct-char-count" id="descCount">0 / 600</div>
                    </div>
                
                    <div class="ct-row-2">
                        <div class="form-group" id="field-due">
                        <label>Due Date <span class="ct-required">Required</span></label>
                        <input type="date" name="due_date" id="due_date" autocomplete="off">
                        <div class="ct-val-hint"><i class="bi bi-exclamation-circle"></i> A due date is required.</div>
                        </div>
                
                        <div class="form-group">
                        <label>Priority</label>
                        <div class="ct-priority-row">
                            <button type="button" class="ct-priority-btn sel-low" data-p="low" id="p-low">
                            <i class="bi bi-arrow-down-circle"></i><span> Low</span>
                            </button>
                            <button type="button" class="ct-priority-btn" data-p="medium" id="p-medium">
                            <i class="bi bi-dash-circle"></i><span> Medium</span>
                            </button>
                            <button type="button" class="ct-priority-btn" data-p="high" id="p-high">
                            <i class="bi bi-arrow-up-circle"></i><span> High</span>
                            </button>
                        </div>
                        <input type="hidden" name="priority" id="ct-priority" value="low">
                        </div>
                    </div>
                
                    <div class="ct-tip">
                        <i class="bi bi-lightbulb"></i>
                        <p>Use action words — <strong>Create, Submit, Prepare, Develop</strong>. Include the expected output format so students know exactly what to deliver.</p>
                    </div>

                    <div class="ct-footer">
                        <div class="ct-footer-meta">
                            <i class="bi bi-shield-check"></i> Task will be saved and students notified
                        </div>
                        <div class="ct-footer-actions" id="ctFooterActions">
                            <button type="button" class="ct-cancel-btn" onclick="closeTaskCreateModal()">Cancel</button>
                            <button type="button" class="submit-btn" id="ctNextBtn">
                            Next: Assign Students <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                
                </div> -->
                <!-- /panel 1 -->

                <!-- <div class="divider"></div> -->
<!-- 
                    <div class="ct-panel" data-panel="2" id="panel-2">
                
                    <div class="form-group" style="margin-bottom:12px;" >
                        <label style="display:flex;align-items:center;gap:6px;font-size:12.5px;">
                        <i class="bi bi-people" style="color:var(--accent);"></i> Assign Students
                        </label>
                        <div class="ct-subtitle" style="margin-top:-2px;">Select one or more students for this task</div>
                    </div>
                
                    <div class="ct-search-wrap">
                        <div class="ct-search">
                        <i class="bi bi-search"></i>
                        <input type="text" id="taskStudentSearch" placeholder="Search by name, ID, course, or year level…" autocomplete="off">
                        </div>
                    </div>
                
                    <div class="ct-sel-bar">
                        <div class="ct-sel-count">
                        <span>Selected:</span>
                        <span class="ct-sel-badge" id="selBadge">0</span>
                        </div>
                        <button type="button" class="ct-clear-sel" id="clearSel">Clear all</button>
                    </div>
                
                    <div class="list-box" id="taskStudentList">
                        <?php
                        $search = $_POST['search'] ?? '';
                         renderTaskAssignStudentList($conn, $superID, $search);
                        ?>
                    </div>
                
                    <div class="ct-assign-empty-hint" id="assignEmptyHint" style="display:none;">
                        <i class="bi bi-exclamation-circle"></i> Select at least one student before creating the task.
                    </div>
                
                    <input type="hidden" id="superID" value="<?= $superID ?>">

                    <div class="ct-footer">
                                        <div class="ct-footer-meta">
                                            <i class="bi bi-shield-check"></i> Task will be saved and students notified
                                        </div>
                                        <div class="ct-footer-actions" id="ctFooterActions">
                                            <button type="button" class="ct-cancel-btn" onclick="backToStep1()">Back</button>
                                            <button type="submit" class="submit-btn"> <i class="bi bi-send"></i>
                                            Create Task & Assign 
                                            </button>
                                        </div>
                                    </div>
                
                    </div> -->
                    <!-- /panel 2 -->


                <!-- </form>
            </div> -->
           

            <!-- Edit  -->
            <div class="task-edit-container" id="task-edit-container">
                <div class="modal-header">
                    <h3><i class="bi bi-pencil-square"></i> Edit Task</h3>
                    <button id="closeEditTaskModal" class="modal-close">&times;</button>
                </div>

                <form id="editTaskForm">

                    <input type="hidden" id="editTaskID" name="taskID">

                    <div class="form-group">
                        <label>Task Title</label>
                        <input type="text" id="editTitle" name="title" placeholder="e.g. Submit weekly progress report" required>
                    </div>

                    <div class="form-group">
                        <label>
                            Description
                            <span class="char-counter" id="descCharCounter">0 / 300</span>
                        </label>
                        <textarea id="editDescription" name="description" maxlength="300" placeholder="Describe what the student needs to accomplish..."></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Due Date</label>
                            <input type="date" id="editDueDate" name="due_date" required>
                        </div>

                        <div class="form-group">
                            <label>Priority</label>
                            <div class="priority-selector" id="prioritySelector">
                                <input type="radio" name="priority" id="priorityLow" value="low" hidden>
                                <label for="priorityLow" class="priority-pill priority-low">
                                    <i class="bi bi-arrow-down-circle"></i> Low
                                </label>

                                <input type="radio" name="priority" id="priorityMedium" value="medium" hidden checked>
                                <label for="priorityMedium" class="priority-pill priority-medium">
                                    <i class="bi bi-dash-circle"></i> Medium
                                </label>

                                <input type="radio" name="priority" id="priorityHigh" value="high" hidden>
                                <label for="priorityHigh" class="priority-pill priority-high">
                                    <i class="bi bi-arrow-up-circle"></i> High
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="edit-task-actions">
                        <button type="submit" class="submit-btn" id="editTaskSubmitBtn">
                            <i class="bi bi-check-circle"></i>
                            Update Task
                        </button>
                    </div>

                </form>
            </div>

            <!-- delete modal -->
            <div id="deleteModal" class="modal-overlay">
                <div class="modal-box">

                    <h3>Delete Task</h3>

                    <p>Are you sure you want to delete this task? This action cannot be undone.</p>

                    <div class="modal-actions">
                        <button id="cancelDeleteBtn" class="btn-cancel">Cancel</button>
                        <button id="confirmDeleteBtn" class="btn-danger">Delete</button>
                    </div>

                </div>
            </div>

            <!-- supervisor dashboard -->
            <section class="supervisor-dashboard" id="supervisor-dashboard">
                <!-- <div class="title-block-bot">
                    <h2>Supervisor Dashboard</h2>
                    <p>Monitor student OJT progress and pending tasks</p>
                </div> -->

                <!-- cards -->
                <section class="cards">
                    <div class="card total-student">

                        <?php
                        $totalAssignedStudents = countTotalAssignedStudents($conn, $superID);
                        $totalAssignedTrend = getSupervisorTrend($conn, 'student_supervisor', 'superID', $superID, 'date_assigned');
                        $totalAssignedBadge = getBadge($totalAssignedStudents);
                        ?>

                        <span class="card-badge"><?= $totalAssignedBadge ?></span>

                        <div class="card-content">
                            <div>
                                <h3>Total Assigned Students</h3>
                                <p>Students currently handled by supervisor</p>

                                <span class="trend">
                                    ▲ <?= $totalAssignedTrend ?> this week
                                </span>
                            </div>

                            <h2><?= $totalAssignedStudents ?></h2>
                        </div>
                    </div>

                    <div class="card active-student">

                        <?php
                        $totalActiveStudents = countTotalActiveStudents($conn, $superID);
                        $activeTrend = getSupervisorTrend($conn, 'student_supervisor', 'superID', $superID, 'date_assigned');
                        $activeBadge = getBadge($totalActiveStudents);
                        ?>

                        <span class="card-badge"> <?= $activeBadge ?></span>

                        <div class="card-content">
                            <div>
                                <h3>Active Students</h3>
                                <p>Students with ongoing supervision and tasks</p>

                                <span class="trend">
                                    ▲ <?= $activeTrend ?> this week
                                </span>
                            </div>

                            <h2 class="white-h2"><?= $totalActiveStudents ?></h2>
                        </div>
                    </div>

                    <div class="card completed-student">

                        <?php
                        $totalCompletedStudents = countTotalCompletedStudents($conn, $superID);
                        $completedTrend = getSupervisorTrend($conn, 'student_progress', 'completion_status', 'COMPLETED', 'last_updated');
                        $completedBadge = getBadge($totalCompletedStudents);
                        ?>

                        <span class="card-badge"><?= $completedBadge ?></span>

                        <div class="card-content">
                            <div>
                                <h3>Completed Students</h3>
                                <p>Students who have finished required OJT tasks</p>

                                <span class="trend">
                                    ▲ <?= $completedTrend ?> this week
                                </span>
                            </div>

                            <h2><?= $totalCompletedStudents ?></h2>
                        </div>

                    </div>

                    <div class="card pending-task">
                        <?php
                        $pendingReports = countPendingTasks($conn, $superID);
                        $pendingTrend = getSupervisorTrend($conn, 'student_tasks', 'status', 'SUBMITTED', 'date_created');
                        $pendingBadge = getBadge($pendingReports);
                        ?>

                        <span class="card-badge"><?= $pendingBadge ?></span>

                        <div class="card-content">
                            <div>
                                <h3>Pending Task Approvals</h3>
                                <p>Submitted tasks waiting for supervisor review</p>

                                <span class="trend">
                                    ▲ <?= $pendingTrend ?> this week
                                </span>
                            </div>

                            <h2 class="white-h2"><?= $pendingReports ?></h2>
                        </div>
                    </div>

                </section>


                <?php
                    $alerts     = getSupervisorAlerts($conn, $superID);
                    $activities = getSupervisorActivities($conn, $superID);
                    $sevLabels  = ['critical' => 'High severity', 'danger' => 'Overdue', 'warning' => 'Warning'];
                    $preview    = array_slice($alerts, 0, 5);
                ?>
               <div class="dashboard-bottom">

                    <!-- ALERTS  -->
                    <div class="alerts-container">
                        <div class="panel-heading">
                            <h3><i class="bi bi-exclamation-triangle-fill"></i> Alerts</h3>
                            <?php if ($alerts): ?>
                                <span class="panel-count-badge"><?= count($alerts) ?> requiring attention</span>
                            <?php endif; ?>
                            <button class="panel-link" onclick="openFeed('alerts')">View in Drawer <i class="bi bi-chevron-right"></i></button>
                        </div>

                        <ul class="alerts-list">
                            <?php if ($preview): foreach ($preview as $a): $t = htmlspecialchars($a['type']); ?>
                                <li class="alert-item <?= $t ?>">
                                    <div class="alert-item-text">
                                        <strong class="sev-label <?= $t ?>"><?= $sevLabels[$a['type']] ?? 'Notice' ?></strong>
                                        <?= htmlspecialchars($a['message']) ?>
                                    </div>
                                    <!-- <button class="alert-btn" onclick="openFeed('alerts')">Open</button> -->
                                </li>
                            <?php endforeach; else: ?>
                                <li class="alert-item success">
                                    <i class="bi bi-check-circle-fill"></i>
                                    <span class="alert-item-text">No issues detected. All students are active.</span>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <!-- ACTIVITY  -->
                    <div class="activity-container">
                        <div class="panel-heading">
                            <h3><i class="bi bi-clock-history"></i> Recent Activity</h3>
                            <button class="panel-link" onclick="openFeed('activity')">View all <?= count($activities) ?> <i class="bi bi-chevron-right"></i></button>
                        </div>
                        <ul class="activity-list">
                            <?php if ($activities): foreach (array_slice($activities, 0, 3) as $act): ?>
                                <li class="activity-item <?= htmlspecialchars($act['type']) ?>">
                                    <i class="bi bi-arrow-repeat"></i>
                                    <div class="activity-item-body">
                                        <span><?= htmlspecialchars($act['message']) ?></span>
                                        <small><?= htmlspecialchars($act['time']) ?></small>
                                    </div>
                                </li>
                            <?php endforeach; else: ?>
                                <li class="activity-item success"><i class="bi bi-check-circle-fill"></i><span>No recent activity</span></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <section class="dashboard-charts">

                    <section class="wrapper line-chart">

                        <div class="chart-header">

                            <div class="chart-title">
                                <h2>Attendance Trends</h2>
                                <p>Track student attendance performance</p>
                            </div>

                            <div class="chart-actions">

                                <select id="monthSelector"></select>

                                <button id="downloadChartBtn">
                                    <i class="bi bi-download"></i>
                                </button>

                            </div>

                        </div>

                        <div class="chart-container">
                            <canvas id="lineChart"></canvas>
                        </div>

                    </section>

                    <section class="wrapper pie-chart">
                        <div class="chart-header">
                            <div class="chart-title">
                                <div>
                                    <h2>Overall Attendance</h2>
                                    <p>Distribution across all assigned students</p>
                                </div>
                            </div>
                            <select id="entrySourceSelector" onchange="loadPieChart()">
                                <option value="all">All Entries</option>
                                <option value="RFID">RFID Only</option>
                                <option value="MANUAL">Manual Only</option>
                            </select>
                        </div>

                        <div class="pie-container">
                            <canvas id="pieChart"></canvas>
                        </div>

                    </section>

                    <section class="quick-action-container">
                        <div class="quick-action-header">
                            <div class="quick-action-title">
                                <h2>Quick Actions</h2>
                                <p>Instant system tools & shortcuts</p>
                            </div>
                        </div>

                        <div class="quick-action-grid">
                            <button onclick="openCreateTask()">
                                <i class="bi bi-clipboard-plus"></i>
                                <span>Create Task</span>
                            </button>

                            <button onclick="openRfid()">
                                <i class="bi bi-broadcast-pin"></i>
                                <span>RFID</span>
                            </button>


                            <!-- <button onclick="generateReport()">
                                <i class="bi bi-bar-chart-fill"></i>
                                <span>Reports</span>
                            </button> -->

                            <!-- <button onclick="openStudents()">
                                <i class="bi bi-people-fill"></i>
                                <span>Students</span>
                            </button>

                            <button onclick="openLogs()">
                                <i class="bi bi-journal-text"></i>
                                <span>Logs</span>
                            </button> -->

                        </div>
                    </section>

                    <section class="wrapper bar-chart">
                        <div class="chart-header">
                            <div class="chart-title">
                                <h2>Task Completion Monitoring</h2>
                                <p>Tracking progress of all assigned students</p>
                            </div>
                        </div>
                        <canvas id="barChart"></canvas>
                    </section>
                </section>

            </section>

            <!-- supervisor oversight -->
            <section class="supervisor-oversight" id="supervisor-oversight">
                <div class="user-management">
                    <div class="title-block">
                        <h2>Oversight</h2>
                        <p>Monitor student OJT progress and pending tasks</p>
                    </div>

                    <div class="create-section-container">
                        <button class="create-btn" id="create-task-btn">
                            <span class="icon"><i class="bi bi-calendar-week"></i></span>
                            <span class="text">Create Task</span>
                        </button>
                    </div>
                </div>

                <!-- PENDING APPROVALS -->
                <div class="table-view" id="task-submit-table">
                    <div class="table-switcher">
                        <button class="tab-btn active" data-tab="manage" onclick="showManageTable()">
                            Task Management
                        </button>

                        <button class="tab-btn" data-tab="submitted" onclick="showSubmittedTable()">
                            Task Submission
                        </button>

                    </div>
                    <div class="top-bar">

                        <div class="top-header">
                            <h3 class="table-title">Submissions</h3>
                            <p>Search and review students waiting for approval.</p>
                        </div>

                        <div class="search-filter">
                            <div class="search-container">
                                <i class="bi bi-search search-icon"></i>
                                <input type="text" id="reportApprovalSearch"
                                    placeholder="Search by ID, Name, OR Email">
                            </div>
                        </div>

                    </div>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student ID</th>
                                    <th>Name</th>
                                    <th>Title</th>
                                    <th>Priority</th>
                                    <th>Date Created</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody id="approvalReportBody">
                                <?php
                                $search = $_POST['search'] ?? '';
                                echo renderApprovalReportList($conn, $superID, $search);
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Task Management -->
                <div class="table-view show" id="task-manage-table">
                    <div class="table-switcher">
                        <button class="tab-btn active" data-tab="manage" onclick="showManageTable()">
                            Task Management
                        </button>

                        <button class="tab-btn" data-tab="submitted" onclick="showSubmittedTable()">
                            Task Submission
                        </button>
                    </div>
                    <div class="top-bar">

                        <div class="top-header">
                            <h3 class="table-title">Tasks</h3>
                            <p>Search and review task created.</p>
                        </div>

                        <div class="search-filter">
                            <div class="search-container">
                                <i class="bi bi-search search-icon"></i>
                                <input type="text" id="assignedTaskSearch"
                                    placeholder="Search by Title, ID or Name...">
                            </div>

                            <div class="filter-group">

                                <select id="taskPriorityFilter">
                                    <option value="">All Priorities</option>
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                </select>

                            </div>

                            <div class="filter-group">

                                <select id="taskStatusFilter">
                                    <option value="">All Status</option>
                                    <option value="NOT STARTED">In Progress</option>         
                                    <option value="REJECTED">Rejected</option>
                                    <option value="APPROVED">Approved</option>
                                </select>

                            </div>

                            <div class="filter-group">
                                <input type="date" id="dateDeadline" title="From date">
                            </div>

                        </div>

                    </div>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Task Title</th>
                                    <th>Student Assigned</th>
                                    <th>Deadline</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody id="assignedTaskBody">
                                <?php
                                $search = $_POST['search'] ?? '';
                                $status = $_POST['status'] ?? '';
                                $priority = $_POST['priority'] ?? '';
                                $deadline = $_POST['deadline'] ?? '';
                                echo renderTaskManagementList($conn, $superID, $search, $status, $deadline, $priority);
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </section>

            <section class="supervisor-students" id="supervisor-students">
                <div class="title-block-bot">
                    <h2>Students</h2>
                    <p>Monitor Students performance and attendance.</p>
                </div>

                <!-- STUDENT PROGRESS -->
                <div>
                    <div class="top-bar">

                        <div class="top-header">
                            <h3 class="table-title">Student Progress</h3>
                            <p>Search and review students process.</p>
                        </div>

                        <div class="search-filter">
                            <div class="search-container">
                                <i class="bi bi-search search-icon"></i>
                                <input type="text" id="studentProcessSearch"
                                    placeholder="Search by ID or Name">
                            </div>
                        </div>

                    </div>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Completed Hours</th>
                                    <th>Required Hours</th>
                                    <th>Remaining Hours</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody id="studentProgressBody">
                                <?php
                                $search = $_POST['search'] ?? '';
                                echo renderStudentProgressList($conn, $superID, $search);
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </section>

            <!-- student attendances -->
            <section class="supervisor-attendance" id="supervisor-attendance">
                <div class="title-block-bot">
                    <h2>Student Attendance</h2>
                    <p>Monitor student attendance records and time logs.</p>
                </div>

                <div class="table-view show" id="attendance-table">
                    <div class="table-switcher">
                        <button class="tab-btn active" data-tab="attendance" onclick="showAttendanceTable()">
                            Attendance logs
                        </button>

                        <button class="tab-btn" data-tab="calendar" onclick="showAttendanceCalendar()">
                            Attendance calendar
                        </button>
                        <button class="tab-btn" data-tab="manual" onclick="showManualFunctions()">
                            Attendance Settings
                        </button>
                    </div>

                    <div class="top-bar">

                        <div class="top-header">
                            <h3 class="table-title">Attendance</h3>
                            <p>Search and review student attendance records.</p>
                        </div>

                        <div class="search-filter">

                            <div class="search-container">
                                <i class="bi bi-search search-icon"></i>
                                <input
                                    type="text"
                                    id="studentAttendanceSearch"
                                    placeholder="Search by RFID">
                            </div>

                            <div class="filter-group">

                                <select id="attendanceStatusFilter">
                                    <option value="">All Status</option>
                                    <option value="present">Present</option>
                                    <option value="late">Late</option>
                                    <option value="absent">Absent</option>
                                    <option value="excused">Excused</option>
                                </select>

                            </div>

                            <div class="filter-group">
                                <input type="date" id="attendanceDateFrom" title="From date">
                                <input type="date" id="attendanceDateTo" title="To date">
                            </div>

                        </div>
                    </div>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>RFID</th>
                                    <th>Date</th>
                                    <th>Time in</th>
                                    <th>Time out</th>
                                    <th>Status</th>
                                    <th>Total hours</th>
                                    <th>Remarks</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody id="studentAttendanceBody">
                                <?php
                                $search = $_POST['search'] ?? '';
                                $dateFromAttendance = $_POST['dateFromAttendance'] ?? '';
                                $dateToAttendance = $_POST['dateToAttendance'] ?? '';
                                echo renderStudentMainAttendance($conn, $superID, $search, $dateFromAttendance, $dateToAttendance);
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- calendar table -->
                <div class="table-view" id="attendance-calendar">
                    <div class="table-switcher">
                        <button class="tab-btn" data-tab="attendance" onclick="showAttendanceTable()">
                            Attendance Logs
                        </button>
                        <button class="tab-btn active" data-tab="calendar" onclick="showAttendanceCalendar()">
                            Attendance Calendar
                        </button>
                        <button class="tab-btn" data-tab="manual" onclick="showManualFunctions()">
                            Attendance Settings
                        </button>
                    </div>

                        <div class="top-bar">
                                <div class="top-header">
                                    <h3 class="table-title">Calendar</h3>
                                    <p>View calendar and set events.</p>
                                </div>
                                
                        </div>


                         <div class="calendar-container">
                            <div class="calendar-nav">
                                <button class="calendar-nav-btn" id="calPrevBtn">
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                                <h2 class="calendar-month-label" id="calMonthLabel"></h2>
                                <button class="calendar-nav-btn" id="calNextBtn">
                                    <i class="bi bi-chevron-right"></i>
                                </button>
                            </div>

                            <div class="calendar-legend">
                                <span class="legend-chip today-chip"><i class='bx bxs-circle'></i> Today</span>
                                <span class="legend-chip past-chip"><i class='bx bxs-circle'></i> Past</span>
                                <span class="legend-chip holiday-chip"><i class='bx bxs-circle'></i> Holiday</span>
                                <span class="legend-chip nowork-chip"><i class='bx bxs-circle'></i> No Work</span>
                            </div>

                            <div id="calendarBody">
                            </div>
                        </div>
                </div>
                

                <!-- manual/everything -->
                <div class="table-view" id="manual-functions">
                    <div class="table-switcher">
                        <button class="tab-btn" data-tab="attendance" onclick="showAttendanceTable()">
                            Attendance Logs
                        </button>
                        <button class="tab-btn active" data-tab="calendar" onclick="showAttendanceCalendar()">
                            Attendance Calendar
                        </button>
                        <button class="tab-btn active" data-tab="manual" onclick="showManualFunctions()">
                            Attendance Settings
                        </button>
                    </div>

                    <div class="top-bar">
                        <div class="top-header">
                            <h3 class="table-title">Forgot Time-out</h3>
                            <p>Unclosed shifts from prior sessions awaiting supervisor resolution</p>
                        </div>
                    </div>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Student Details</th>
                                    <th>Date</th>
                                    <th>Time in</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody id="manualFunctionBody">
                                <?php
                                    echo renderIncompleteLogs($conn, $superID);
                                ?>
                            </tbody>
                        </table>
                    </div>

                </div>


            </section>

            <!-- reports evaluation -->
            <section class="supervisor-evaluation" id="supervisor-evaluation">
                <div class="title-block-bot">
                    <h2>Evaluation</h2>
                    <p>Monitor Students reports and evaluations.</p>
                </div>

                <!-- pending -->
                <!-- finished -->
                <!-- Not finished -->
                <div class="table-view show" id="evaluation-table">
                
                    <div class="top-bar">

                        <div class="top-header">
                            <h3 class="table-title">Evaluations</h3>
                            <p>Review student performance, progress, and final evaluation results.</p>
                        </div>

                        <div class="search-filter">

                            <div class="search-container">
                                <i class="bi bi-search search-icon"></i>
                                <input
                                    type="text"
                                    id="reportsSearch"
                                    placeholder="Search by Student ID, or Name">
                            </div>

                            <div class="filter-group">

                                <select id="reportsCourseFilter">
                                    <?php echo getProgramOptions($conn); ?>
                                </select>

                            </div>

                            <div class="filter-group">
                                <select id="reportsStatusFilter">
                                    <option value="active" selected>Active</option>
                                    <option value="evaluated">Evaluated</option>
                                    <option value="archived">Archived</option>
                                    <option value="all">All</option>
                                </select>
                            </div>
                            
                        </div>
                    </div>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Completion Status</th>
                                    <th>Performance</th>
                                    <th>Tasks</th>
                                    <th>Final Grade</th>
                                    <th>Remarks</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody id="evaluationBody">
                                <?php
                                $reportsSearch = $_POST['search'] ?? '';
                                $reportsCourse = $_POST['course'] ?? '';
                                $reportsStatus = $_POST['status'] ?? 'active';
                                echo renderEvaluationList($conn, $superID, $reportsSearch, $reportsCourse, $reportsStatus);?>
                            </tbody>
                        </table>
                    </div>
                </div>
                  

            </section>

            <!-- activity logs -->
            <div class="supervisor-activity" id="supervisor-activity">
                <div class="top-bar">

                    <div class="top-header">
                        <h3 class="table-title">Activity Logs</h3>
                        <p>Monitor system actions and user activities.</p>
                    </div>

                    <div class="search-filter">
                        <div class="search-container">
                            <i class="bi bi-search search-icon"></i>
                            <input type="text" id="superActivityLogSearch"
                                placeholder="Search by target ID..">
                        </div>


                        <div class="filter-group">

                            <select id="moduleFilter">
                                <option value="">All Modules</option>
                                <option value="TASK">Task</option>
                                <option value="ATTENDANCE">Attendance</option>
                                <option value="ASSIGNMENT">ASSIGNMENT</option>
                                <option value="DOCUMENT">Document</option>
                                <option value="SYSTEM">System</option>
                            </select>

                        </div>

                        <div class="filter-group">
                            <input type="date" id="dateFrom" title="From date">
                            <input type="date" id="dateTo" title="To date">
                        </div>
                    </div>

                </div>

                <div class="activity-log-container">

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Role</th>
                                    <th>Activity Type</th>
                                    <th>Module</th>
                                    <th>Target Type</th>
                                    <th>Target ID</th>
                                    <th>IP Address</th>
                                    <th>Date</th>
                                </tr>
                            </thead>

                            <tbody id="activityLogTableBody">
                                <?php
                                $search = $_POST['search'] ?? '';
                                $module = $_POST['module'] ?? '';
                                $dateFrom = $_POST['dateFrom'] ?? '';
                                $dateTo = $_POST['dateTo'] ?? '';
                                echo renderSupervisorActivityLogTable($conn, $superID, $search, $module, $dateFrom, $dateTo);
                                ?>
                            </tbody>
                        </table>
                    </div>

                </div>

            </div>

            <!-- <div id="imagePreviewModal" class="image-modal">
                <span id="closeImagePreview">&times;</span>
                <img id="previewImg">
            </div> -->

            <div id="imagePreviewModal" class="image-modal">
                <span id="closeImagePreview">&times;</span>

                <div id="previewContainer"></div>
            </div>

            <div id="inactivityModal" class="inactivity-modal">
                <div class="inactivity-box">

                    <div class="inactivity-header">
                        <div class="warning-icon"><i class="bi bi-hourglass-bottom"></i></div>
                        <h3>Session Timeout Warning</h3>
                    </div>

                    <p class="inactive-text">
                        You have been inactive for a while. For your security, the system will automatically log you out.
                    </p>

                    <div class="countdown-wrapper">
                        <span class="countdown-label">Logging out in</span>
                        <span id="countdown" class="countdown-number">60</span>
                        <span class="countdown-label">seconds</span>
                    </div>

                    <button onclick="stayLoggedIn()" class="stay-btn">
                        Stay Logged In
                    </button>

                </div>
            </div>

            <hr>

            <!-- FOOTER -->
            <footer class="footer">
                <p>© 2026 OJT Tracking System</p>
            </footer>


    <!-- DRAWER -->
    <div class="feed-backdrop" id="feedBackdrop" onclick="closeFeed()"></div>

    <aside class="feed-drawer" id="feedDrawer" aria-hidden="true">
        <div class="feed-header">
            <div class="feed-title">
                <span class="feed-title-icon"><i class="bi bi-bell"></i></span>
                <div>
                    <h3>System Feed</h3>
                    <small>Alerts &amp; Historical Audit Log</small>
                </div>
            </div>
            <button class="feed-close" onclick="closeFeed()" aria-label="Close">&times;</button>
        </div>

        <div class="feed-tabs">
            <button class="feed-tab" data-tab="activity" onclick="switchFeedTab('activity')">
                Recent Activity <span class="tab-count"><?= count($activities) ?></span>
            </button>
            <button class="feed-tab active" data-tab="alerts" onclick="switchFeedTab('alerts')">
                Alerts <span class="tab-count danger"><?= count($alerts) ?> Active</span>
            </button>
        </div>

        <!-- ALERTS  -->
        <div class="feed-pane active" id="feedPane-alerts">
            <p class="feed-sub">Active Trainee Escalations (<?= count($alerts) ?>)</p>

            <?php if ($alerts): foreach ($alerts as $a): $t = htmlspecialchars($a['type']); ?>
                <article class="feed-card <?= $t ?>">
                    <div class="feed-card-top">
                        <span class="sev-badge <?= $t ?>"><?= $sevLabels[$a['type']] ?? 'Notice' ?></span>
                    </div>
                    <p class="feed-card-msg"><?= htmlspecialchars($a['message']) ?></p>

                    <?php if (!empty($a['notified'])): ?>
                        <small class="alert-notified">
                            <i class="bi bi-envelope-check"></i> Student emailed · <?= timeAgo($a['notified']) ?>
                        </small>
                    <?php endif; ?>

                    <div class="feed-card-actions">
                        <?php if (!empty($a['action'])): ?>
                            <button class="fbtn primary"
                                data-action="<?= htmlspecialchars($a['action']) ?>"
                                data-id="<?= htmlspecialchars((string) $a['id']) ?>"
                                onclick="handleAlertAction(this)">View</button>
                        <?php endif; ?>

                        <?php if (!empty($a['studentID'])): ?>
                            <button class="fbtn ghost"
                                data-student="<?= htmlspecialchars((string) $a['studentID'], ENT_QUOTES) ?>"
                                data-type="<?= $t ?>"
                                onclick="remindStudent(this.dataset.student, this.dataset.type, this)">Remind</button>
                        <?php endif; ?>

                        <?php if ($a['type'] === 'critical' && !empty($a['studentID'])): ?>
                            <button class="fbtn danger"
                                data-student="<?= htmlspecialchars((string) $a['studentID'], ENT_QUOTES) ?>"
                                onclick="escalateStudent(this.dataset.student, this)">
                                <i class="bi bi-arrow-up-circle"></i> Escalate
                            </button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; else: ?>
                <div class="feed-empty"><i class="bi bi-check-circle"></i><p>No issues detected.</p></div>
            <?php endif; ?>
        </div>

        <!-- ACTIVITY  -->
        <div class="feed-pane" id="feedPane-activity">
            <?php if ($activities): foreach ($activities as $act): ?>
                <div class="feed-activity <?= htmlspecialchars($act['type']) ?>">
                    <i class="bi bi-arrow-repeat"></i>
                    <div>
                        <span><?= htmlspecialchars($act['message']) ?></span>
                        <small><?= htmlspecialchars($act['time']) ?></small>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <div class="feed-empty"><i class="bi bi-clock-history"></i><p>No activity in the last 3 days.</p></div>
            <?php endif; ?>
        </div>
    </aside>

     <aside class="ct-drawer" id="create-task-container" aria-hidden="true" aria-label="Create tasks">

                <header class="ctd-head">
                    <div class="ctd-ico"><i class="bi bi-plus-circle"></i></div>
                    <div class="ctd-titles">
                        <h3>Create Tasks <span class="ctd-pill" id="ctdCount">1 queued</span></h3>
                        <p>Create multiple tasks in one go and assign students together or individually</p>
                    </div>
                    <button type="button" class="ctd-close" id="ctdClose" aria-label="Close"><i class="bi bi-x-lg"></i></button>
                </header>

                <form id="createTaskForm" class="ctd-form" novalidate>
                    <div class="ctd-body">

                        <section class="ctd-guide" id="ctdGuide">
                            <button type="button" class="ctd-guide-head" id="ctdGuideToggle">
                                <i class="bi bi-lightbulb"></i>
                                <span>Task guidelines &amp; quick templates</span>
                                <i class="bi bi-chevron-down ctd-chev"></i>
                            </button>
                            <div class="ctd-guide-body"><div>
                                <ul class="ctd-tips">
                                    <li><i class="bi bi-check2"></i> Be specific — state exactly what the student must submit</li>
                                    <li><i class="bi bi-check2"></i> Include the expected output (PDF, report, screenshot)</li>
                                    <li><i class="bi bi-check2"></i> Use action words: Create, Submit, Prepare, Develop</li>
                                    <li><i class="bi bi-check2"></i> Set realistic deadlines based on workload</li>
                                </ul>
                                <div class="ctd-chips" id="ctdTemplates"></div>
                            </div></div>
                        </section>

                        <div class="ctd-label-row">
                            <span class="ctd-label">Task queue</span>
                            <span class="ctd-hint-top">Fields marked Required must be filled</span>
                        </div>

                        <div class="ctd-queue" id="ctdQueue"></div>

                        <button type="button" class="ctd-add" id="ctdAdd">
                            <i class="bi bi-plus-lg"></i> Add another task
                        </button>

                        <section class="ctd-assign" id="ctdAssign">
                            <div class="ctd-label-row">
                                <span class="ctd-label"><i class="bi bi-people"></i> Assign students <span class="ctd-req">Required</span></span>
                                <div class="ctd-seg" id="ctdMode">
                                    <button type="button" class="on" data-mode="all">Apply to all tasks</button>
                                    <button type="button" data-mode="custom">Custom per task</button>
                                </div>
                            </div>

                            <div class="ctd-targets" id="ctdTargets" hidden></div>

                            <div class="ct-search-wrap">
                                <div class="ct-search">
                                    <i class="bi bi-search"></i>
                                    <input type="text" id="taskStudentSearch" placeholder="Search by name, ID, course, or year level…" autocomplete="off">
                                </div>
                            </div>

                            <div class="ct-sel-bar">
                                <div class="ct-sel-count">
                                    <span>Selected:</span>
                                    <span class="ct-sel-badge" id="selBadge">0</span>
                                </div>
                                <button type="button" class="ct-clear-sel" id="clearSel">Clear all</button>
                            </div>

                            <div class="list-box" id="taskStudentList">
                                <?php
                                $search = $_POST['search'] ?? '';
                                echo renderTaskAssignStudentList($conn, $superID, $search);
                                ?>
                            </div>

                            <input type="hidden" id="superID" value="<?= $superID ?>">
                        </section>

                    </div>

                    <footer class="ctd-foot">
                        <div class="ctd-sum">
                            <strong id="ctdSumMain">1 task · 0 students</strong>
                            <span id="ctdSumSub">Assignees applied to all tasks</span>
                        </div>
                        <button type="button" class="ctd-btn ghost" id="ctdCancel">Cancel</button>
                        <button type="submit" class="ctd-btn primary" id="ctdSubmit">
                            <i class="bi bi-send"></i> <span id="ctdSubmitText">Create 1 Task</span>
                        </button>
                    </footer>
                </form>

            </aside>


        </main>

    </div>

</body>

<script>
    window.forceChangePassword = <?= json_encode($forceChange) ?>;
    window.currentSuperID = <?= json_encode($superID); ?>;

    let inactivityTimer;
    let countdownTimer;
    let countdownValue = 60;
    let warningActive = false;

    const modal = document.getElementById("inactivityModal");
    const countdownEl = document.getElementById("countdown");

    function startCountdown() {
         warningActive = true;

        countdownValue = 60;
        countdownEl.innerText = countdownValue;

        modal.style.display = "flex";

        countdownTimer = setInterval(() => {

            countdownValue--;
            countdownEl.innerText = countdownValue;

            if (countdownValue <= 10) {
                countdownEl.style.color = "#dc2626";
                countdownEl.style.transform = "scale(1.2)";
            }

            if (countdownValue <= 0) {
                clearInterval(countdownTimer);
                clearTimeout(inactivityTimer);

                localStorage.setItem('logout-event', Date.now());

                window.location.replace("../Session/logoutPhase.php");
            }


        }, 1200000);
    }

    function resetTimer() {
         if (warningActive) return;

        clearTimeout(inactivityTimer);
        clearInterval(countdownTimer);

        modal.style.display = "none";

        inactivityTimer = setTimeout(() => {
            startCountdown();
        }, 1200000);
    }

    function stayLoggedIn() {
        warningActive = false;

        clearTimeout(inactivityTimer);
        clearInterval(countdownTimer);

        modal.style.display = "none";

        resetTimer();
    }

    window.onload = resetTimer;
    document.onmousemove = resetTimer;
    document.onkeypress = resetTimer;
    document.onclick = resetTimer;
    document.onscroll = resetTimer;
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../../public/js/supervisor/supervisorDashboard.js"></script>

</html>