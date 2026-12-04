<?php

session_start();
require_once("../../auth/student_auth.php");
require_once("../../Shared/kapstongConnection.php");
require_once("../../Shared/functions.php");
require_once("../../Session/sessionTimeout.php");

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");


if ($_SESSION['role'] !== "student") {
    header("Location: ../../Session/trackerMain.php");
    exit();
}

if ($_SESSION['isVerified'] !== "NOT VERIFIED" && $_SESSION['isVerified'] !== "PENDING") {
    header("Location: ../../Session/trackerMain.php");
    exit();
}

$studentID = $_SESSION['studentID'];

if ($studentID) {
    $studentInfo = getStudentInfo($conn, $studentID);
}

$documents = getStudentDocuments($conn, $studentID);
$studentName = $_SESSION['name'];
$studentStatus = $_SESSION['isVerified'];

$nameParts = explode(' ', trim($studentName));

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
    <title>Student Dashboard</title>
    <link rel="icon" type="image/png" href="../../../public/kapstongImage/Graduate Colleges Science Seal.png">
    <link rel="stylesheet" href="../../../public/css/student/pendingStudentDashboard.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>

<body>

    <div class="layout">
        <aside class="sidebar">
            <ul class="menu">
                <li class="active">
                    <button id="unverified-student-dashboard-button"><i class="bi bi-house"></i>Home Page</button>
                </li>
                <li>
                    <button id="unverified-student-documents-button"><i class="bi bi-journal-text"></i>My Documents</button>
                </li>
                <!-- <li><button id="unverified-student-messages-button"><i class="bi bi-chat-left-text"></i> Messages</button></li> -->
            </ul>

            <div class="sidebar-profile">

                <div class="profile-left">
                    <div class="profile-avatar">
                        <?= $initial ?>
                    </div>
                    <div class="profile-info">
                        <span class="profile-name"><?= htmlspecialchars($studentName) ?></span>
                        <small>Unverified Student</small>
                    </div>
                </div>
                <button id="menuToggle" class="profile-trigger">
                    ☰
                </button>

                <nav class="profile-menu" id="profileMenu" hidden>
                    <a id="openProfilePendingBtn">
                        <i class="bi bi-person"></i>
                        Profile
                    </a>
               
                    <a id="darkModeToggle" class="dark-toggle">
                        <i class="bi bi-moon-fill"></i>
                        Dark Mode
                    </a>
                    <hr>
                    <a href="../../Session/logoutPhase.php">
                        <i class="bi bi-box-arrow-right"></i>
                        Logout
                    </a>
                </nav>
            </div>
        </aside>

        <main class="content">

            <div id="overlay" class="overlay"></div>

            <!-- response modal -->
            <div id="responseModal" class="response-modal">
                <div class="modal-content" id="modal-content-response">
                    <p id="responseMessage"></p>
                    <button class="response-btn" onclick="closeResponseModal()">OK</button>
                </div>
            </div>

            <!-- confirm modal -->
             <div class="confirm-overlay" id="confirmOverlay">
                    <div class="confirm-box">
                        <p id="confirmText"></p>
                        <div class="confirm-actions">
                            <button type="button" id="confirmCancel">Cancel</button>
                            <button type="button" id="confirmOk">Remove</button>
                        </div>
                    </div>
                </div>

  

            <!-- profile modal -->
            <div class="profile-modal" id="profilePendingModal">
                <div class="modal-header">
                    <h3>Profile</h3>
                    <button id="closeProfilePendingModal" class="modal-close-profile">&times;</button>
                </div>

                <form id="profileUpload" action="../student_functions/profile_upload.php" method="POST" enctype="multipart/form-data">
                    <input type="file" id="profileInput" name="profilePicture" accept=".jpg, .jpeg, .png" style="display:none;">
                </form>

                <div class="profile-picture-container" onclick="document.getElementById('profileInput').click();">
                    <img id="profilePic" src="<?php
                                                echo isset($documents['profilePicture']) && !empty($documents['profilePicture'])
                                                    ? '../../../uploads/student_uploads/' . $studentID . '/' . $documents['profilePicture']
                                                    : '../../../uploads/default.jpg';
                                                ?>">
                    <div class="change-overlay">Change Profile</div>
                </div>

                <div class="form-section-profile">

                    <div class="form-group-edit duos">
                        <label>Full Name</label>
                        <input type="text" name="fullName" id="fullName"
                            value="<?php echo htmlspecialchars($studentName ?? ''); ?>" readonly>
                    </div>

                    <div class="form-group-edit duos">
                        <label>Email Address</label>
                        <input type="text" name="email" id="email"
                            value="<?php echo htmlspecialchars($studentInfo['email'] ?? ''); ?>" readonly>
                    </div>

                    <div class="form-group-edit duos">
                        <label>Course</label>
                        <input type="text" value="<?php echo htmlspecialchars(
                                                        ($studentInfo['course'] ?? '') . ' - ' . ($studentInfo['course_name'] ?? '')
                                                    );  ?>" readonly>
                    </div>

                    <div class="form-group-edit duos">
                        <label>Department</label>
                        <input type="text" value="<?php echo htmlspecialchars(
                                                        ($studentInfo['course_dpt'] ?? '')
                                                    );  ?>" readonly>
                    </div>

                </div>
            </div>

            <!-- home -->
            <section class="unverified-student-dashboard" id="unverified-student-dashboard">
                <section class="page-header">
                    <h2>Welcome! <?php echo htmlspecialchars($studentName); ?>.</h2>
                    <p>Get started by verifying your account.</p>
                </section>

                <?php if ($studentStatus === 'NOT VERIFIED'): ?>
                    <div class="verify-banner" id="verify-banner">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <div>
                            <strong>Verify Your Account</strong>
                            <p>You need to upload required documents and wait for admin approval to access all features.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($studentStatus === 'PENDING'): ?>
                    <div class="pending-banner" id="pending-banner">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <div>
                            <strong>Your account is under review.</strong>
                            <p>Your documents have been submitted. Please wait for admin approval to access all features.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="unverified-dashboard-cards">
                    <div class="unverified-card profile-card">
                        <h3>Profile Info</h3>
                        <?php if (!empty($studentInfo)): ?>
                            <p><strong>Student ID:</strong> <?php echo htmlspecialchars($studentInfo['studentID']); ?></p>
                            <p><strong>Gender:</strong> <?php echo htmlspecialchars($studentInfo['gender']); ?></p>
                            <p><strong>Course:</strong> <?php echo htmlspecialchars($studentInfo['course']); ?></p>
                            <p><strong>Year Level:</strong> <?php echo htmlspecialchars($studentInfo['yearLevel']); ?></p>
                            <button class="btn-edit" id="btn-edit">Edit Info</button>
                        <?php else: ?>
                            <p>No profile information available.</p>
                        <?php endif; ?>
                    </div>

                    <div class="unverified-card unverified-documents-card">
                        <h3>Documents</h3>

                        <?php if (!$documents || $documents['status'] === 'NOT UPLOADED'): ?>
                            <p>No documents uploaded yet.</p>
                            <button class="btn-upload" id="btn-upload-now">Upload Now</button>
                        <?php else: ?>

                            <?php if ($documents['status'] !== 'APPROVED'): ?>
                                <p>Your documents is on review.</p>
                                <button class="btn-preview" id="btn-preview">Preview Files</button>
                            <?php endif; ?>

                        <?php endif; ?>
                    </div>

                    <!-- <div class="unverified-card unverified-notifications-card">
                        <h3>Announcements</h3>
                        <p>No new messages.</p>
                    </div>

                    <div class="unverified-card tips-card">
                        <h3>Need Help?</h3>
                        <p>If you need assistance, contact your OJT coordinator or click <a href="support.php">here</a>.</p>
                    </div> -->
                </div>

                <!-- edit info modal  -->
                <div id="editModal" class="edit-modal">
                    <div class="modal-header">
                        <h3>Edit your Info</h3>
                        <button id="closeEditModal" class="modal-close">&times;</button>
                    </div>
                    <form action="edit_student_action.php" method="post" class="modal-form">
                        <!-- Personal Info -->
                        <div class="form-section">
                            <h4>Personal Information</h4>

                            <div class="form-group-edit">
                                <label for="fullNameEdit">Full Name</label>
                                <input type="text" name="fullName" id="fullNameEdit"
                                    value="<?php echo htmlspecialchars($studentName ?? 'N/A'); ?>">
                            </div>

                            <div class="form-group-edit">
                                <label for="mobile">Mobile Number</label>
                                <input type="tel" name="mobileNumber" id="mobile" maxlength="11"
                                    value="<?php echo htmlspecialchars($studentInfo['mobileNumber'] ?? 'N/A'); ?>">
                            </div>

                            <div class="form-group-edit">
                                <label for="birthDate">Birth Date</label>
                                <input type="date" name="birthDate" id="birthDate"
                                    value="<?php echo htmlspecialchars($studentInfo['birthDate'] ?? 'N/A'); ?>">
                            </div>

                            <div class="form-group-edit">
                                <label for="gender">Gender</label>
                                <select name="gender" id="gender">
                                    <option value="Male" <?php if (($studentInfo['gender'] ?? '') == 'Male') echo 'selected'; ?>>Male</option>
                                    <option value="Female" <?php if (($studentInfo['gender'] ?? '') == 'Female') echo 'selected'; ?>>Female</option>
                                </select>
                            </div>
                        </div>

                        <!-- Academic Info -->
                        <div class="form-section">
                            <h4>Academic Information</h4>

                            

                            <div class="form-group-edit">
                                <label for="yearLevel">Year Level</label>
                                <select name="yearLevel" id="yearLevel">
                                    <option value="1st Year" <?php if (($studentInfo['yearLevel'] ?? '') == '1st Year') echo 'selected'; ?>>1st Year</option>
                                    <option value="2nd Year" <?php if (($studentInfo['yearLevel'] ?? '') == '2nd Year') echo 'selected'; ?>>2nd Year</option>
                                    <option value="3rd Year" <?php if (($studentInfo['yearLevel'] ?? '') == '3rd Year') echo 'selected'; ?>>3rd Year</option>
                                    <option value="4th Year" <?php if (($studentInfo['yearLevel'] ?? '') == '4th Year') echo 'selected'; ?>>4th Year</option>
                                </select>
                            </div>

                            <div class="form-group-edit">
                                <label for="semester">Semester</label>
                                <select name="semester" id="semester">
                                    <option value="1st Semester" <?php if (($studentInfo['semester'] ?? '') == '1st Semester') echo 'selected'; ?>>1st Semester</option>
                                    <option value="2nd Semester" <?php if (($studentInfo['semester'] ?? '') == '2nd Semester') echo 'selected'; ?>>2nd Semester</option>
                                </select>
                            </div>

                            <div class="form-group-edit">
                                <label for="course">Course</label>
                                <select name="course" id="edit_course" data-current="<?php echo htmlspecialchars($studentInfo['course'] ?? ''); ?>">

                                </select>
                            </div>

                            
                        </div>

                        <!-- Address -->
                        <div class="form-section">
                            <h4>Address</h4>

                            <div class="form-group-edit full-width">
                                <label for="address">Full Address</label>
                                <input type="text" name="address" id="address"
                                    value="<?php echo htmlspecialchars($studentInfo['address'] ?? ''); ?>">
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="modal-actions">                 
                            <button type="button" id="cancelEditModal" class="btn-edit">Cancel</button>
                             <button type="submit" class="btn-upload" name="editInfoStudent" id="saveBtn">
                                <span class="btn-text">Save Changes</span>
                                <span class="spinner"></span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- uploads modal -->
                <div id="uploadModal" class="upload-modal">
                    <div class="modal-header">
                        <h3>Upload Documents</h3>
                        <button id="closeModal" class="modal-close">&times;</button>
                    </div>
                    <form action="upload_documents_action.php" method="post" enctype="multipart/form-data" class="modal-form">
                        <div class="form-group">
                            <!-- <label for="idUpload"></label> -->
                            <div class="info-card">
                                <div class="card-header" onclick="toggleSection(this)">
                                    <h4>Student ID</h4>
                                    <span class="arrow">▼</span>
                                </div>
                                <div class="card-body">
                                <input type="file" name="idUpload" id="idUpload">
                                <div class="file-preview" id="idPreview"></div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="info-card">
                                <div class="card-header" onclick="toggleSection(this)">
                                    <h4>Memorandum of Agreement (Softcopy)</h4>
                                    <span class="arrow">▼</span>
                                </div>
                                <div class="card-body">
                            <!-- <label for="regFormUpload"></label> -->
                            <input type="file" name="regFormUpload" id="regFormUpload">
                            <div class="file-preview" id="regPreview"></div>
                            </div>
                        </div>
                    </div>

                        <div class="modal-actions">
                            <button type="submit" class="btn-upload" name="submitDocuments">
                                <span class="btn-text">Upload</span>
                                <span class="spinner"></span>
                            </button>
                            <button type="button" id="cancelUploadModal" class="btn-edit">Cancel</button>
                        </div>
                    </form>
                </div>
    

                <!-- preview uploads modal -->
                <div id="previewFilesModal" class="upload-modal">
                    <div class="modal-header">
                        <h3>Uploaded Documents</h3>
                        <button id="closePreviewModal" class="modal-close">&times;</button>
                    </div>

                    <div class="modal-form">
                        <div class="document-item">
                            <div class="doc-info">
                                <p><strong>ID:</strong></p>
                                <?php if (empty($documents['idUpload'])): ?>
                                    <span class="status missing">File Missing..</span>
                                <?php elseif ($documents['status'] === 'PENDING'): ?>
                                    <span class="status pending">Waiting for Approval..</span>
                                <?php elseif ($documents['status'] === 'APPROVED'): ?>
                                    <span class="status approved">Approved</span>
                                <?php endif; ?>
                            </div>
                            <div class="doc-preview show">
                                <?php if (!empty($documents['idUpload'])): ?>

                                    <?php
                                        $file = $documents['idUpload'];
                                        $filePath = "../../../uploads/student_uploads/$studentID/$file";
                                    ?>

                                    <div class="file-name-box">
                                        <p class="file-title"> Student ID</p>
                                        <p class="file-name"><?php echo $file; ?></p>

                                        <a href="<?php echo $filePath; ?>" target="_blank" class="file-open">
                                            Open File
                                        </a>
                                    </div>

                                <?php else: ?>
                                    <span class="status missing">No ID uploaded</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="document-item">
                            <div class="doc-info">
                                <p><strong>Memorandum of Agreement:</strong></p>
                                <?php if (empty($documents['regFormUpload'])): ?>
                                    <span class="status missing">File Missing..</span>
                                <?php elseif ($documents['status'] === 'PENDING'): ?>
                                    <span class="status pending">Waiting for Approval..</span>
                                <?php elseif ($documents['status'] === 'APPROVED'): ?>
                                    <span class="status approved">Approved</span>
                                <?php endif; ?>
                            </div>
                            <div class="doc-preview show">
                                    <?php if (!empty($documents['regFormUpload'])): ?>

                                        <?php
                                            $file = $documents['regFormUpload'];
                                            $filePath = "../../../uploads/student_uploads/$studentID/$file";
                                            $fileExt = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                                        ?>

                                        <div class="file-name-box">
                                            <p class="file-title"> Memorandum of Agreement</p>
                                            <p class="file-name"><?php echo $file; ?></p>

                                            <a href="<?php echo $filePath; ?>" target="_blank" class="file-open">
                                                Open File
                                            </a>
                                        </div>

                                    <?php else: ?>
                                        <span class="status missing">No file uploaded</span>
                                    <?php endif; ?>
                                </div>
                        </div>
                    </div>

                        <?php if ($documents['status'] !== 'APPROVED'): ?>
                            <div class="modal-actions">
                                <button class="btn-upload" id="btn-change-files">Change Files</button>
                                <button class="btn-delete" id="btn-remove-files">Remove Files</button>
                            </div>
                        <?php endif; ?>
                </div>

            </section>

            <!--student docuemnts -->
            <section class="unverified-student-documents" id="unverified-student-documents">
                <div class="documents-wrapper">

                    <h2>Documents</h2>

                    <div class="info-section">
                        <h3>Personal Information</h3>

                        <div class="form-grid">
                            <div class="form-group">
                                <label>Student ID</label>
                                <input type="text" value="<?php echo htmlspecialchars($studentInfo['studentID'] ?? ''); ?>" readonly>
                            </div>

                            <div class="form-group">
                                <label>Name</label>
                                <input type="text" value="<?php echo htmlspecialchars($studentInfo['name'] ?? ''); ?>" readonly>
                            </div>

                            <div class="form-group">
                                <label>Email</label>
                                <input type="text" value="<?php echo htmlspecialchars($studentInfo['email'] ?? ''); ?>" readonly>
                            </div>

                            <div class="form-group">
                                <label>Birth Date</label>
                                <input type="text" value="<?php echo htmlspecialchars($studentInfo['birthDate'] ?? ''); ?>" readonly>
                            </div>

                            <div class="form-group">
                                <label>Mobile Number</label>
                                <input type="text" value="<?php echo htmlspecialchars($studentInfo['mobileNumber'] ?? ''); ?>" readonly>
                            </div>

                            <div class="form-group">
                                <label>Gender</label>
                                <input type="text" value="<?php echo htmlspecialchars($studentInfo['gender'] ?? ''); ?>" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="info-section">
                        <h3>Academic Information</h3>

                        <div class="form-grid">
                            <div class="form-group">
                                <label>Course</label>
                                <input type="text" value="<?php echo htmlspecialchars(
                                                                ($studentInfo['course'] ?? '') . ' - ' . ($studentInfo['course_name'] ?? '')
                                                            );  ?>" readonly>
                            </div>

                            <div class="form-group">
                                <label>Program Type</label>
                                <input type="text" value="<?php echo htmlspecialchars($studentInfo['yearLevel'] ?? ''); ?>" readonly>
                            </div>

                            <div class="form-group">
                                <label>Semester</label>
                                <input type="text" value="<?php echo htmlspecialchars($studentInfo['semester'] ?? ''); ?>" readonly>
                            </div>

                            <div class="form-group">
                                <label>School Year</label>
                                <input type="text" value="<?php echo htmlspecialchars($studentInfo['schoolYear'] ?? ''); ?>" readonly>
                            </div>

                        </div>
                    </div>

                    <div class="info-section">
                        <h3>Address</h3>

                        <div class="form-group">
                            <label>Full Address</label>
                            <input type="text" value="<?php echo htmlspecialchars($studentInfo['address'] ?? ''); ?>" readonly>
                        </div>
                    </div>

                    <div class="info-section">
                        <h3>Uploaded Documents</h3>

                        <div class="documents-grid">

                            <div class="doc-card">
                                <p><strong>Student ID</strong></p>

                                <?php if (!empty($documents['idUpload'])): ?>
                                    <button class="btn-preview"
                                        onclick="previewFileUnverified('<?php echo '../../../uploads/student_uploads/' . $studentID . '/' . $documents['idUpload']; ?>')">
                                        View ID
                                    </button>
                                <?php else: ?>
                                    <span class="status missing">No file uploaded</span>
                                <?php endif; ?>
                            </div>

                            <div class="doc-card">
                                <p><strong>Memorandum of Agreement</strong></p>

                                <?php if (!empty($documents['regFormUpload'])): ?>
                                    <button class="btn-preview"
                                        onclick="previewFileUnverified('<?php echo '../../../uploads/student_uploads/' . $studentID . '/' . $documents['regFormUpload']; ?>')">
                                        View Form
                                    </button>
                                <?php else: ?>
                                    <span class="status missing">No file uploaded</span>
                                <?php endif; ?>
                            </div>

                        </div>
                    </div>

                </div>

                <!-- <div id="imageUnverifiedPreviewModal" class="image-modal">
                    <span id="closeUnverifiedImagePreview">&times;</span>
                    <img id="previewUnverifiedImg">
                </div> -->

                <div id="imagePreviewModal" class="image-modal">
                    <span id="closeImagePreview">&times;</span>

                    <div id="previewContainer"></div>
                </div>
            </section>

             <div id="inactivityModal" class="inactivity-modal">
                <div class="inactivity-box">

                    <div class="inactivity-header">
                        <div class="warning-icon">⏳</div>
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

        </main>
    </div>

    <footer class="footer">
        <p>© 2026 OJT Tracking System</p>
    </footer>

    <!-- scripts -->
     <script>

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

                window.location.replace("../../Session/logoutPhase.php");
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
    <script src="../../../public/js/student/studentDashboard.js"></script>

    <?php
    $messages = [
        'profile_success',
        'profile_error',
        'upload_success',
        'upload_error',
        'delete_success',
        'delete_error'
    ];

    foreach ($messages as $msgKey) {
        if (isset($_SESSION[$msgKey])) {
            $type = str_ends_with($msgKey, '_error') ? 'error' : 'success';
            echo "<script>showResponseModal(" . json_encode($_SESSION[$msgKey]) . ", '$type');</script>";
            unset($_SESSION[$msgKey]);
        }
    }
    ?>
</body>

</html>