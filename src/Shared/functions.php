<?php


use setasign\Fpdi\Fpdi;
require_once __DIR__ . "/evaluationCalc.php";

function logout()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();

    header("Location: ../Session/loginPage.php");
    exit;
}

 function e($val) {
        return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
    }

// rate limiting
function isRateLimited($conn, $email, $ipAddress, $maxAttempts = 5, $windowMinutes = 15) {
    $sql = "SELECT attempts, last_attempt 
            FROM login_attempts 
            WHERE (email = ? OR ip_address = ?)
            AND last_attempt > (NOW() - INTERVAL ? MINUTE)
            ORDER BY attempts DESC
            LIMIT 1";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $email, $ipAddress, $windowMinutes);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    return $result && $result['attempts'] >= $maxAttempts;
}

function recordFailedAttempt($conn, $email, $ipAddress) {
    // Try to find an existing recent row for this email
    $sql = "SELECT id, attempts, last_attempt FROM login_attempts WHERE email = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row) {
        // Row exists — increment or reset depending on whether the window has expired
        $sql = "UPDATE login_attempts 
                SET attempts = IF(last_attempt < (NOW() - INTERVAL 15 MINUTE), 1, attempts + 1),
                    ip_address = ?,
                    last_attempt = NOW()
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $ipAddress, $row['id']);
        $stmt->execute();
    } else {
        // First failed attempt for this email
        $sql = "INSERT INTO login_attempts (email, ip_address, attempts, last_attempt) 
                VALUES (?, ?, 1, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $email, $ipAddress);
        $stmt->execute();
    }
}

function clearAttempts($conn, $email) {
    $sql = "DELETE FROM login_attempts WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
}


// time out session serverside (admin/supervisor)
function enforceSessionTimeout($requiredRole, $timeoutSeconds = 600) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== $requiredRole) {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Unauthorized"]);
        exit;
    }

    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeoutSeconds)) {
        session_unset();
        session_destroy();
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Session expired"]);
        exit;
    }
    $_SESSION['last_activity'] = time();
}

// ipaddress
function getUserIP()
{
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}


// checkstudent
function isStudentIDTaken($conn, $studentID)
{
    $checkStudent = $conn->prepare("SELECT COUNT(*) FROM users WHERE studentID = ?");
    $checkStudent->bind_param("s", $studentID);
    $checkStudent->execute();

    $count = 0;
    $checkStudent->bind_result($count);
    $checkStudent->fetch();
    $checkStudent->close();

    return $count > 0;
}

function isEmailTaken($conn, $studentEmail)
{
    $checkEmail = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
    $checkEmail->bind_param("s", $studentEmail);
    $checkEmail->execute();

    $count = 0;
    $checkEmail->bind_result($count);
    $checkEmail->fetch();
    $checkEmail->close();

    return $count > 0;
}

function getStudentDocuments($conn, $studentID)
{
    $stmt = $conn->prepare("SELECT idUpload, regFormUpload, status, profilePicture FROM student_documents WHERE studentID = ?");
    $stmt->bind_param("s", $studentID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

function getStudentInfo($conn, $studentID)
{
    $stmt = $conn->prepare("
        SELECT 
            s.studentID,
            s.email,
            s.name,
            s.semester,
            s.schoolYear,
            s.mobileNumber,
            s.course,
            p.prg_name AS course_name,
            p.prg_department AS course_dpt,
            s.gender,
            s.yearLevel,
            s.birthDate,
            s.address,
            sup.superID,
            sup.name AS supervisor_name,
            sup.email AS supervisor_email,
            sup.number AS supervisor_number,
            sup.department AS supervisor_department,
            sup.company_name,
            sup.position AS supervisor_position,

            ss.status AS assignment_status,
            ss.date_assigned

        FROM ojtstudent s

        LEFT JOIN program p 
            ON s.course = p.prg_acro

        LEFT JOIN student_supervisor ss 
            ON s.studentID = ss.studentID 
            AND ss.status = 'ACTIVE'

        LEFT JOIN supervisor sup 
            ON ss.superID = sup.superID

        WHERE s.studentID = ?
    ");
    $stmt->bind_param("s", $studentID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }

    return null;
}

function renderApprovalTable($conn, $type, $verifiedFilter, $search)
{

    $sql = "SELECT users.studentID, users.name, users.isVerified, students.course, students.yearLevel
            FROM users
            LEFT JOIN ojtstudent AS students ON users.studentID = students.studentID
            WHERE users.role = ?";
    $types  = "s";
    $params = [$type];

    if (!empty($search)) {
        $sql .= " AND (users.userID LIKE ? OR users.name LIKE ?)";
        $like = "%{$search}%";
        $types .= "ss";
        array_push($params, $like, $like);
    }

    $vf = strtoupper($verifiedFilter);
    if ($vf === 'PENDING')          $sql .= " AND users.isVerified = 'PENDING'";
    elseif ($vf === 'NOT VERIFIED') $sql .= " AND users.isVerified = 'NOT VERIFIED'";

    $sql .= " ORDER BY users.dateCreated DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $output = '';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {

            $status = $row['isVerified'];

            $output .= '
            <tr>
                <td>' . $row['studentID'] . '</td>
                <td>' . $row['name'] . '</td>
                <td>' . ($row['course'] ?? '-') . '</td>
                <td>' . ($row['yearLevel'] ?? '-') . '</td>
                <td>
                    <span class="status ' . strtolower(str_replace(' ', '-', $status)) . '">' . $status . '</span>
                </td>
                <td>';

            if ($status !== 'VERIFIED') {
                $output .= '
                             <button class="view-btn" onclick="viewUser(\'' . $row['studentID'] . '\', \'main\')">View</button>
                            <button class="approve-btn" onclick="approveUser(\'' . $row['studentID'] . '\')">Approve</button>
                            <button class="reject-btn" onclick="rejectUser(\'' . $row['studentID'] . '\')">Reject</button>';
            } else {
                $output .= '<span style="color:lime;">✔</span>';
            }
        }
    } else {
        $output .= '<tr><td colspan="6" style="text-align:center;padding:15px;font-weight:500;">No records found</td></tr>';
    }

    $output .= '</tbody></table>';

    return $output;
}

function renderStudentTable($conn, $type, $verifiedFilter, $search, $department)
{
    $where  = "WHERE users.role = ?";
    $types  = "s";
    $params = [$type];

    if (!empty($search)) {
        $where .= " AND (users.userID LIKE ? OR users.name LIKE ?)";
        $like = "%$search%";
        $types .= "ss";
        $params[] = $like;
        $params[] = $like;
    }

    $vf = strtoupper($verifiedFilter);
    if ($vf === 'VERIFIED') {
        $where .= " AND users.isVerified = 'VERIFIED'";
    } elseif ($vf === 'NOT VERIFIED' || $vf === 'NOTVERIFIED') {
        $where .= " AND users.isVerified = 'NOT VERIFIED'";
    }

    if ($department !== '') {
        $where .= " AND (
            students.course IN (SELECT prg_name FROM program WHERE prg_department = ?)
            OR students.course IN (SELECT prg_acro FROM program WHERE prg_department = ?)
        )";
        $types .= "ss";
        $params[] = $department;
        $params[] = $department;
    }

    $sql = "SELECT 
        users.studentID, users.name, users.isVerified,
        students.course, students.yearLevel,
        users.rfid_uid, users.rfid_status
    FROM users users
    LEFT JOIN ojtstudent AS students ON users.studentID = students.studentID
    $where
    ORDER BY users.dateCreated DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $output = '';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {

            $status = $row['isVerified'];
            $rfid_status = $row['rfid_status'];

            $output .= '
            <tr>
                <td>' . $row['studentID'] . '</td>
                <td>' . $row['name'] . '</td>
                <td>' . ($row['course'] ?? '-') . '</td>
                <td>' . ($row['yearLevel'] ?? '-') . '</td>
                <td>
                    <span class="status ' . strtolower(str_replace(' ', '-', $status)) . '">' . $status . '</span>
                </td>
                <td>';

            if ($status === 'VERIFIED' && $rfid_status === 'Registered') {
                $output .= '
                             <button class="view-btn" onclick="viewUser(\'' . $row['studentID'] . '\', \'allStudent\')">View</button>';
            } else if ($status === 'VERIFIED' && $rfid_status === "Not Registered") {
                $output .= '
                             <button class="view-btn" onclick="viewUser(\'' . $row['studentID'] . '\', \'allStudent\')">View</button>
                             <button class="rfid-text-btn"onclick="openRFIDRegisterModal(\'' . $row['studentID'] . '\')"><i class="bi bi-credit-card"></i>Register</button>';
            } else {
                $output .= '<button class="view-btn" onclick="viewUser(\'' . $row['studentID'] . '\', \'UnverifiedStudent\')">View</button>';
            }
        }
    } else {
        $output .= '<tr><td colspan="7" style="text-align:center;padding:15px;font-weight:500;">No records found</td></tr>';
    }

    $output .= '</tbody></table>';

    return $output;
}

// supervisor table
function renderSupervisorTable($conn, $search = '')
{
    $where = "WHERE 1=1";

    if (!empty($search)) {
        $where .= " AND (
            supervisor.superID LIKE '%$search%' OR
            supervisor.name LIKE '%$search%' OR
            supervisor.department LIKE '%$search%' OR
            supervisor.company_name LIKE '%$search%' OR
            supervisor.position LIKE '%$search%'
        )";
    }

    $sql = "SELECT 
                supervisor.superID,
                supervisor.name,
                supervisor.number,
                supervisor.department,
                supervisor.company_name,
                supervisor.position,
                supervisor.date_created
            FROM supervisor
            $where
            ORDER BY supervisor.date_created DESC";

    $result = $conn->query($sql);

    $output = '';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {

            $output .= '
            <tr>
                <td>' . $row['superID'] . '</td>
                <td>' . $row['name'] . '</td>
                <td>' . $row['number'] . '</td>
                <td>' . $row['department'] . '</td>
                <td>' . $row['company_name'] . '</td>
                <td>' . $row['position'] . '</td>
                <td>' . date("M d, Y h:i A", strtotime($row['date_created'])) . '</td>
                <td>
                    <button class="view-btn" onclick="viewSupervisor(' . $row['superID'] . ')">View</button>
                </td>
            </tr>';
        }
    } else {
        $output .= '
        <tr>
            <td colspan="8" style="text-align:center;padding:15px;font-weight:500;">
                No supervisors found
            </td>
        </tr>';
    }

    $output .= '</tbody></table>';

    return $output;
}

function renderSupervisorAssignedStudents($conn, $superID)
{
    $stmt = $conn->prepare("
        SELECT 
            ojtstudent.studentID,
            ojtstudent.name,
            ojtstudent.course,
            ojtstudent.yearLevel
        FROM student_supervisor
        INNER JOIN ojtstudent 
            ON student_supervisor.studentID = ojtstudent.studentID
        WHERE student_supervisor.superID = ?
        AND student_supervisor.status = 'ACTIVE'
        ORDER BY ojtstudent.name ASC
    ");

    $stmt->bind_param("i", $superID);
    $stmt->execute();
    $result = $stmt->get_result();

    $output = '';

    if ($result->num_rows > 0) {

        // $output .= "<div class='supervisor-roster'>";
        $output .= "
                    <div class='modal-header'>
                    <h3>Assigned Students</h3>

                    <div class='header-actions'>
                        <button  onclick='closeSuperAssignedViewModal()' class='modal-close'>&times;</button>
                    </div>
                </div>
        
        <div class='student-grid-modal'>";

        while ($row = $result->fetch_assoc()) {
            $safeName      = htmlspecialchars($row['name'] ?? '', ENT_QUOTES, 'UTF-8');
            $safeID        = htmlspecialchars($row['studentID'] ?? '', ENT_QUOTES, 'UTF-8');
            $safeCourse    = htmlspecialchars($row['course'] ?? '', ENT_QUOTES, 'UTF-8');
            $safeYearLevel = htmlspecialchars($row['yearLevel'] ?? '', ENT_QUOTES, 'UTF-8');

            $jsID = json_encode($row['studentID'] ?? '');

             $output .= '
        <div class="student-box-card">
            <div class="student-box-avatar">' . strtoupper(substr($safeName, 0, 1)) . '</div>
            <div class="student-box-name">' . $safeName . '</div>
            <div class="student-box-meta">' . $safeID . '<br>' . $safeCourse . ' • ' . $safeYearLevel . '</div>
            <div class="student-box-actions">
                        
                        <button class="roster-btn roster-btn-view" onclick="viewUser(\'' . $row['studentID'] . '\', \'supervisorView\')">
                               View
                            </button>
                            <button class="roster-btn roster-btn-reassign" onclick="reAssignUser(\'' . $row['studentID'] . '\', \'supervisorView\')">
                             Reassign
                            </button>


                    </div>
                </div>';
        }

        $output .= "</div>";
    } else {
        $output = "<p class='roster-empty'>No assigned students yet.</p>";
    }

    return $output;
}

// function renderSupervisorAssignedStudents($conn, $superID)
// {
//     $stmt = $conn->prepare("
//         SELECT 
//             ojtstudent.studentID,
//             ojtstudent.name,
//             ojtstudent.course,
//             ojtstudent.yearLevel
//         FROM student_supervisor
//         INNER JOIN ojtstudent 
//             ON student_supervisor.studentID = ojtstudent.studentID
//         WHERE student_supervisor.superID = ?
//         AND student_supervisor.status = 'ACTIVE'
//         ORDER BY ojtstudent.name ASC
//     ");

//     $stmt->bind_param("i", $superID);
//     $stmt->execute();
//     $result = $stmt->get_result();

//     $output = '';

//     if ($result->num_rows > 0) {

//         $output .= "<div style='padding:10px;'>";

//         while ($row = $result->fetch_assoc()) {
//             $output .= '
//                     <div class="assigned-student-row">
                        
//                         <div class="student-info">
//                             <strong>' . $row['name'] . '</strong><br>
//                             <small>
//                                 ' . $row['studentID'] . ' • 
//                                 ' . $row['course'] . ' • 
//                                 ' . $row['yearLevel'] . '
//                             </small>
//                         </div>

//                         <div class="student-action">
//                             <button class="view-btn" onclick="viewUser(\'' . $row['studentID'] . '\', \'supervisorView\')">
//                                 View
//                             </button>
//                             <button class="view-btn" onclick="reAssignUser(\'' . $row['studentID'] . '\', \'supervisorView\')">
//                                 Reassign
//                             </button>
//                         </div>

//                     </div>';
//         }



//         $output .= "</div>";
//     } else {
//         $output = "<p style='padding:10px;color:#6b7280;'>No assigned students yet.</p>";
//     }

//     return $output;
// }

// pending approval reports(student)
function renderApprovalReportList($conn, $superID, $search = '')
{
    $where = "
        WHERE 
            student_tasks.superID = '$superID'
            AND student_tasks.status = 'SUBMITTED'
    ";

    if (!empty($search)) {
        $where .= " AND (
            student_tasks.studentID LIKE '%$search%' OR
            ojtstudent.name LIKE '%$search%' OR
            student_tasks.title LIKE '%$search%'
        )";
    }

    $sql = "
        SELECT 
            student_tasks.taskID,
            student_tasks.studentID,
            ojtstudent.name,
            student_tasks.title,
            student_tasks.date_created,
            student_tasks.priority
        FROM student_tasks
        INNER JOIN ojtstudent 
            ON student_tasks.studentID = ojtstudent.studentID
        $where
        ORDER BY student_tasks.date_created DESC
    ";

    $result = $conn->query($sql);

    $output = '';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {

        $priority = strtolower($row['priority']);

    switch ($priority) {
        case 'low':
            $priorityColor = '#10B981';
            break;

        case 'medium':
            $priorityColor = '#F59E0B';
            break;

        case 'high':
            $priorityColor = '#EF4444';
            break;

        default:
            $priorityColor = '#9CA3AF';
    }

            $output .= '
            <tr>
                <td>
            <div class="student-id-cell">
                #' . $row['studentID'] . '
            </div>
        </td>

        <td>
            <div class="student-name-cell">
                <div class="student-avatar">
                    ' . strtoupper(substr($row['name'], 0, 1)) . '
                </div>

                <span>' . $row['name'] . '</span>
            </div>
        </td>

                <td>
            <div class="task-title-cell">
                <span class="task-title">
                    ' . $row['title'] . '
                </span>

                <small class="task-subtitle">
                    Awaiting supervisor review
                </small>
            </div>
        </td>
                <td>
                    <span class="status-pill" style="
                background: ' . $priorityColor . ';
                border: 1px solid ' . $priorityColor . ';
            ">
                ' . ucfirst($priority) . '
            </span>
                </td>
                <td>
            <div class="date-cell">
                ' . date("M d, Y", strtotime($row['date_created'])) . '
                <small>
                    ' . date("h:i A", strtotime($row['date_created'])) . '
                </small>
            </div>
        </td>
                <td>
                    <button 
                        class="view-btn" 
                        onclick="previewTask(' . $row['taskID'] . ')">
                        Preview
                    </button>
                </td>
            </tr>';
        }
    } else {
        $output .= '
        <tr>
            <td colspan="6" style="text-align:center;padding:15px;font-weight:500;">
                No pending approval reports found
            </td>
        </tr>';
    }

    $output .= '</tbody></table>';

    return $output;
}

// task management (supervisor)
function renderTaskManagementList($conn, $superID, $search = '', $status = '', $deadline = '', $priority = '')
{
    $where = "
        WHERE student_tasks.superID = '$superID' 
        AND student_tasks.status != 'SUBMITTED'
    ";

    if (!empty($search)) {
        $where .= " AND (
            student_tasks.studentID LIKE '%$search%' OR
            ojtstudent.name LIKE '%$search%' OR
            student_tasks.title LIKE '%$search%'
        )";
    }

    if (!empty($deadline)) {
        $where .= " AND student_tasks.due_date = '$deadline'";
    }

    if (!empty($status)) {
        $where .= " AND student_tasks.status = '$status'";
    }

     if (!empty($priority)) {
        $where .= " AND student_tasks.priority = '$priority'";
    }

    $sql = "
        SELECT 
            student_tasks.taskID,
            student_tasks.studentID,
            ojtstudent.name,
            student_tasks.title,
            student_tasks.description,
            student_tasks.due_date,
            student_tasks.status,
            student_tasks.priority,
            student_tasks.date_created
        FROM student_tasks
        INNER JOIN ojtstudent 
            ON student_tasks.studentID = ojtstudent.studentID
        $where
        ORDER BY student_tasks.date_created DESC
    ";

    $result = $conn->query($sql);

    $output = '';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {

            $status = $row['status'];

            switch ($status) {
                case 'NOT STARTED':
                    $color = '#6B7280';
                    break;
                case 'IN PROGRESS':
                    $color = '#2563EB';
                    break;
                case 'SUBMITTED':
                    $color = '#F59E0B';
                    break;
                case 'APPROVED':
                    $color = '#059669';
                    break;
                case 'REJECTED':
                    $color = '#DC2626';
                    break;
                default:
                    $color = '#9CA3AF';
            }


            $priority = $row['priority'];

            switch($priority) {
                case 'low':
                    $priorityColor = '#10B981';
                    break;
                case 'medium':
                    $priorityColor = '#F59E0B';
                    break;
                case 'high':
                    $priorityColor = '#EF4444';
                    break;
                default:
                    $priorityColor = '#9CA3AF';
            }

            $actionButtons = '';

            if ($status === 'APPROVED' || $status === 'REJECTED') {

                $actionButtons = '
                <button class="view-btn" onclick="viewTask(' . $row['taskID'] . ')">
                    View
                </button>
            ';
            } else {

                $actionButtons = '
                <button class="edit-btn" onclick="editTask(' . $row['taskID'] . ')">
                    Edit
                </button>

                <button class="delete-btn" onclick="deleteTask(' . $row['taskID'] . ')">
                    Delete
                </button>
            ';
            }

            $output .= '
            <tr>
                <td>
                    <div class="task-title-cell">
                        <span class="task-title">
                            ' . $row['title'] . '
                        </span>

                        <small class="task-subtitle">
                             ' . $row['description'] . '
                        </small>
                    </div>
                </td>
                <td>
                    <div class="student-name-cell">
                        <div class="student-avatar">
                            ' . strtoupper(substr($row['name'], 0, 1)) . '
                        </div>

                        <span>' . $row['name'] . '</span>
                    </div>
                </td>
                <td>' . date("M d, Y", strtotime($row['due_date'])) . '</td>
                <td>
                    <span class="status-pill" style="
                        background: ' . $priorityColor . ';
                        border: 1px solid ' . $priorityColor . ';
                    ">
                        ' . ucfirst($priority) . '
                    </span>
                <td>
                    <span class="status-pill" style="
                        background: ' . $color . ';
                        border: 1px solid ' . $color . ';
                    ">
                        ' . $status . '
                    </span>
                </td>
                <td style="display:flex;flex-direction:row;gap:10px;">
                    
               ' . $actionButtons . '
                </td>
            </tr>';
        }
    } else {
        $output .= '
        <tr>
            <td colspan="5" style="text-align:center;padding:15px;font-weight:500;">
                No tasks found
            </td>
        </tr>';
    }

    return $output;
}

// student process(supervisor)
function renderStudentProgressList($conn, $superID, $search = '')
{
    $where = "
        WHERE 
            student_supervisor.superID = '$superID'
            AND student_supervisor.status = 'ACTIVE'
    ";

    if (!empty($search)) {
        $where .= " AND (
            student_supervisor.studentID LIKE '%$search%' OR
            ojtstudent.name LIKE '%$search%'
        )";
    }

    $sql = "
        SELECT 
            student_supervisor.assignmentID,
            student_supervisor.studentID,
            ojtstudent.name,
            student_progress.completed_hours,
            student_progress.required_hours,
            student_progress.remaining_hours,
            student_progress.completion_status,
            student_progress.last_updated
        FROM student_supervisor

        INNER JOIN ojtstudent 
            ON student_supervisor.studentID = ojtstudent.studentID

        LEFT JOIN student_progress 
            ON student_supervisor.studentID = student_progress.studentID

        $where

        ORDER BY ojtstudent.name ASC
    ";

    $result = $conn->query($sql);

    $output = '';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {

            $completedHours = $row['completed_hours'] ?? 0;
            $requiredHours = $row['required_hours'] ?? 500;
            $remainingHours = $row['remaining_hours'] ?? ($requiredHours - $completedHours);
            $status = $row['completion_status'] ?? 'ONGOING';

            switch ($status) {
                case 'ONGOING':
                    $statusColor = '#2563EB';
                    break;
                case 'COMPLETED':
                    $statusColor = '#059669';
                    break;
                default:
                    $statusColor = '#9CA3AF';
            }

            $output .= '
            <tr>
                <td>
                    <div class="student-name-cell">
                        <div class="student-avatar">
                            ' . strtoupper(substr($row['name'], 0, 1)) . '
                        </div>

                        <span>' . $row['name'] . '</span>
                    </div>
                </td>
                <td>' . $completedHours . '</td>
                <td>' . $requiredHours . '</td> 
                <td>' . $remainingHours . '</td>
                <td> 
                <span class="status-pill" style="
                        background: ' . $statusColor . ';
                        border: 1px solid ' . $statusColor . ';
                    ">
                        ' . $status . '
                    </span></td>
                <td>
                    <button 
                        class="view-btn" 
                        onclick="viewStudentProgress(\'' . $row['studentID'] . '\')">
                        View
                    </button>
                </td>
            </tr>';
        }
    } else {
        $output .= '
        <tr>
            <td colspan="6" style="text-align:center;padding:15px;font-weight:500;">
                No assigned students found
            </td>
        </tr>';
    }

    return $output;
}

// evaluations (sueprvisor)

function renderEvaluationList($conn, $superID, $search = '', $reportsCourse = '', $status = 'active')
{


    $where = "WHERE ss.superID = ? AND ss.status = 'ACTIVE'";
    $params = [$superID];
    $types = "i";

    if (!empty($search)) {

        $where .= "
        AND (
            u.studentID LIKE ?
            OR u.name LIKE ?
        )
    ";

        $like = "%{$search}%";

        $types .= "ss";
        $params[] = $like;
        $params[] = $like;
    }

    if (!empty($reportsCourse)) {

        $where .= "
        AND ojt.course = ?
    ";

        $types .= "s";
        $params[] = $reportsCourse;
    }


    $finalized = "EXISTS (SELECT 1 FROM final_evaluation fe
                          WHERE fe.studentID = ss.studentID AND fe.status = 'FINALIZED')";

    switch ($status) {
        case 'evaluated':
            $where .= " AND COALESCE(sp.is_archived,0) = 0 AND $finalized";
            break;
        case 'archived':
            $where .= " AND sp.is_archived = 1";
            break;
        case 'all':
            break;
        default:
            $where .= " AND COALESCE(sp.is_archived,0) = 0 AND NOT $finalized";
    }

     $sql = "
        SELECT u.studentID, u.name, ojt.course,
            sp.completion_status, COALESCE(sp.is_archived,0) AS is_archived
        FROM student_supervisor ss
        INNER JOIN ojtstudent ojt ON ss.studentID = ojt.studentID
        INNER JOIN users u ON ss.studentID = u.studentID
        LEFT JOIN student_progress sp ON sp.studentID = ss.studentID
        $where
        ORDER BY u.name ASC";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        return "<tr><td colspan='8'>Prepare Error: {$conn->error}</td></tr>";
    }

    $stmt->bind_param($types, ...$params);

    $stmt->execute();

    $result = $stmt->get_result();

    $output = '';

     while ($row = $result->fetch_assoc()) {

        $studentID = $row['studentID'];

        $attendanceScore = calcAttendanceScore($conn, $studentID);
        $progressScore   = calcProgressScore($conn, $studentID);

        // $progressData = $conn->query("
        //     SELECT completion_status
        //     FROM student_progress
        //     WHERE studentID = '$studentID'
        //     LIMIT 1
        // ")->fetch_assoc();
        $isArchived  = (int)$row['is_archived'] === 1;

        $taskResult = $conn->query("
            SELECT status
            FROM student_tasks
            WHERE studentID = '$studentID'
        ");

        $taskTotal = 0;
        $taskSum = 0;

        while ($t = $taskResult->fetch_assoc()) {

            $taskTotal++;

            switch ($t['status']) {

                case 'APPROVED':
                    $statusScore = 100;
                    break;

                case 'SUBMITTED':
                    $statusScore = 75;
                    break;

                case 'IN PROGRESS':
                    $statusScore = 50;
                    break;

                case 'NOT STARTED':
                    $statusScore = 20;
                    break;

                case 'REJECTED':
                    $statusScore = 0;
                    break;

                default:
                    $statusScore = 0;
            }

            $taskSum += $statusScore;
        }

        $taskScore = ($taskTotal > 0)
            ? ($taskSum / $taskTotal)
            : 0;

         $weightData = $conn->query("
            SELECT attendance_weight, progress_weight, task_weight
            FROM evaluation_settings
            WHERE superID IS NULL
            LIMIT 1
        ");
        $weightRow = $weightData->fetch_assoc() ?? [];

        $attendanceW = floatval($weightRow['attendance_weight'] ?? 0.33);
        $progressW   = floatval($weightRow['progress_weight'] ?? 0.33);
        $taskW       = floatval($weightRow['task_weight'] ?? 0.33);

        $totalW = $attendanceW + $progressW + $taskW;

        if ($totalW > 0) {
            $attendanceW /= $totalW;
            $progressW    /= $totalW;
            $taskW        /= $totalW;
        }

        $finalGrade =
            ($attendanceScore * $attendanceW) +
            ($progressScore * $progressW) +
            ($taskScore * $taskW);

        $remarkColor = '#DC2626';

        if ($finalGrade >= 90) {
            $remarks = "EXCELLENT";
            $remarkColor = "#059669";
        } else if ($finalGrade >= 80) {
            $remarks = "VERY GOOD";
            $remarkColor = "#2563EB";
        } else if ($finalGrade >= 70) {
            $remarks = "SATISFACTORY";
            $remarkColor = "#F59E0B";
        } else if ($finalGrade >= 60) {
            $remarks = "NEEDS IMPROVEMENT";
            $remarkColor = "#F97316";
        } else {
            $remarks = "FAILED";
            $remarkColor = '#DC2626';
        }


        $gradeColor = '#DC2626';

        if ($finalGrade >= 90) $gradeColor = '#059669';
        else if ($finalGrade >= 80) $gradeColor = '#2563EB';
        else if ($finalGrade >= 70) $gradeColor = '#F59E0B';

        $evalCheck = $conn->query("
            SELECT evaluationID
            FROM final_evaluation
            WHERE studentID = '$studentID'
            AND status = 'FINALIZED'
        ");

        $isEvaluated = $evalCheck && $evalCheck->num_rows > 0;

        $isCompleted = strtoupper($row['completion_status'] ?? '') === 'COMPLETED';

        $output .= '
        <tr>
            <td>
                    <div class="student-name-cell">
                        <div class="student-avatar">
                            ' . strtoupper(substr($row['name'], 0, 1)) . '
                        </div>
                        
                        <div class="student-info">
                            <span>' . $row['name'] . '</span>
                            <small>' . $row['studentID'] . ' - ' . $row['course'] . '</small>
                        </div>
                    </div>
            </td>

            <td>' . round($attendanceScore, 2) . '%</td>
            <td>' . round($progressScore, 2) . '%</td>
            <td>' . round($taskScore, 2) . '%</td>

            <td style="color:' . $gradeColor . '; font-weight:600;">
                ' . round($finalGrade, 2) . '%
            </td>

            <td style="color: ' . $remarkColor . '; font-weight:600;">' . $remarks . '</td>

            <td>
                <button class="view-btn"
                    onclick="viewEvaluationBreakdown(\'' . $studentID . '\')">
                    View
                </button>
                
                ' . ($isCompleted && !$isEvaluated ? '<button class="evaluate-btn" onclick="openFinalEvaluation(\'' . $studentID . '\')">Final Evaluation</button>' : '') . '
                ' . ($isEvaluated ? '<button class="report-btn" onclick="viewFinalReport(\'' . $studentID . '\')">Evaluation Report</button>' : '') . '
                ' . ($isEvaluated && !$isArchived ? '<button class="archive-btn" onclick="archiveStudent(\'' . $studentID . '\', 1)">Archive</button>' : '') . '
                ' . ($isArchived ? '<button class="archive-btn" onclick="archiveStudent(\'' . $studentID . '\', 0)">Unarchive</button>' : '') . '
                </td>

            
        </tr>';
    }

    if ($output === '') {
        $output = '
        <tr>
            <td colspan="8" style="text-align:center;padding:15px;">
                No students found
            </td>
        </tr>';
    }

    return $output;
}

// supervisor student-self task
function renderSelfTaskList($conn, $superID, $search = '', $status = '', $date = '')
{
    $where = "
        WHERE 
            sst.superID = '$superID'
    ";

    if (!empty($search)) {
        $where .= " AND (
            sst.studentID LIKE '%$search%' OR
            ojtstudent.name LIKE '%$search%' OR
            sst.title LIKE '%$search%'
        )";
    }

    if (!empty($status)) {
        $where .= " AND sst.status = '$status'";
    }

    if (!empty($date)) {
        $where .= " AND sst.activity_date = '$date'";
    }

    $sql = "
        SELECT 
            sst.selfTaskID,
            sst.title,
            sst.activity_date,
            sst.hours_spent,
            sst.status,
            sst.studentID,
            ojtstudent.name
        FROM student_self_tasks sst

        INNER JOIN ojtstudent 
            ON ojtstudent.studentID = sst.studentID

        $where

        ORDER BY sst.activity_date DESC
    ";

    $result = $conn->query($sql);

    $output = '';

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {

            $status = $row['status'];

            switch ($status) {
                case 'APPROVED':
                    $color = '#059669';
                    break;
                case 'REJECTED':
                    $color = '#DC2626';
                    break;
                default:
                    $color = '#2563EB';
                    break;
            }

            $output .= '
            <tr>
                <td>
                    <strong>' . $row['title'] . '</strong>
                </td>

                <td>
                    <div class="student-name-cell">
                        <div class="student-avatar">
                            ' . strtoupper(substr($row['name'], 0, 1)) . '
                        </div>
                        <span>' . $row['name'] . '</span>
                        <small>' . $row['studentID'] . '</small>
                    </div>
                </td>

                <td>' . date('F d, Y', strtotime($row['activity_date'])) . '</td>

                <td>' . $row['hours_spent'] . ' hrs</td>

                <td>
                    <span class="status-pill" style="
                        background: ' . $color . '20;
                        color: ' . $color . ';
                        border: 1px solid ' . $color . '40;
                    ">
                        ' . $status . '
                    </span>
                </td>

                <td>
                    <button class="view-btn" onclick="viewSelfTask(' . $row['selfTaskID'] . ')">
                        View
                    </button>

                    ' . ($status === 'PENDING' ? '
                        <button class="approve-btn" onclick="approveSelfTask(' . $row['selfTaskID'] . ')">
                            Approve
                        </button>

                        <button class="reject-btn" onclick="rejectSelfTask(' . $row['selfTaskID'] . ')">
                            Reject
                        </button>
                    ' : '') . '
                </td>
            </tr>';
        }
    } else {
        $output .= '
        <tr>
            <td colspan="6" style="text-align:center;padding:15px;font-weight:500;">
                No self-initiated tasks found
            </td>
        </tr>';
    }

    return $output;
}

// assign student-supervisor
function renderAssignStudentList($conn, $search = '')
{
    $where = "WHERE users.role = 'student'
              AND users.isVerified = 'VERIFIED'
              AND ss.studentID IS NULL";

    if (!empty($search)) {
        $where .= " AND (
            users.studentID LIKE '%$search%' OR
            users.name LIKE '%$search%' OR
            users.email LIKE '%$search%'
        )";
    }

    $sql = "SELECT 
        users.userID,
        users.studentID,
        users.name,
        users.email,
        students.course,
        students.yearLevel
    FROM users
    LEFT JOIN ojtstudent AS students
        ON users.studentID = students.studentID

        LEFT JOIN student_supervisor ss
        ON users.studentID = ss.studentID
        AND ss.status = 'ACTIVE'
    $where
    ORDER BY users.dateCreated DESC";

    $result = $conn->query($sql);

    $output = '';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {

            $output .= '
            <div class="list-item student-item"
                data-id="' . $row['studentID'] . '"
                data-user="' . $row['userID'] . '">

                <strong>' . $row['name'] . '</strong>
                <span>' . $row['studentID'] . ' • ' . ($row['course'] ?? '-') . ' • ' . ($row['yearLevel'] ?? '-') . '</span>

            </div>';
        }
    } else {
        $output .= '<div class="list-item">No students found</div>';
    }

    return $output;
}

// assigning task to student (supervisor)
function renderTaskAssignStudentList($conn, $superID, $search = '')
{
    $where = "
        WHERE users.role = 'student'
        AND users.isVerified = 'VERIFIED'
        AND ss.superID = '$superID'
        AND ss.status = 'ACTIVE'
    ";

    if (!empty($search)) {
        $where .= " AND (
            users.studentID LIKE '%$search%' OR
            users.name LIKE '%$search%' OR 
            ojtstudent.course LIKE '%$search%' OR
            ojtstudent.yearLevel LIKE '%$search%'
        )";
    }

    $sql = "
        SELECT 
            users.studentID,
            users.name,
            users.email,
            ojtstudent.course,
            ojtstudent.yearLevel
        FROM users

        INNER JOIN student_supervisor ss
            ON users.studentID = ss.studentID

        LEFT JOIN ojtstudent
            ON users.studentID = ojtstudent.studentID

        $where

        ORDER BY users.name ASC
    ";

    $result = $conn->query($sql);

    $output = '';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {

            $course = $row['course'] ?? 'No Course';
            $yearLevel = $row['yearLevel'] ?? '-';

            $output .= '
            <div class="task-student-item" 
                data-id="' . $row['studentID'] . '">

                <div class="student-name">
                    ' . $row['name'] . '
                </div>

                <div class="student-details">
                    ' . $row['studentID'] . ' • ' . $course . ' • ' . $yearLevel . '
                </div>

            </div>';
        }
    } else {
        $output .= '
        <div class="empty-state">
            No students found
        </div>';
    }

    return $output;
}

function renderStudentMainAttendance($conn, $superID, $search = '', $status = '', $dateFromAttendance = '', $dateToAttendance = '')
{

    $sql = "
        SELECT 
            attendance_logs.attendanceID,
            attendance_logs.log_date,
            attendance_logs.first_time_in,
            attendance_logs.final_time_out,
            attendance_logs.status,
            attendance_logs.total_hours,
            attendance_logs.remarks,
            attendance_logs.rfid_uid,
            attendance_logs.studentID,
            attendance_logs.created_at,
            attendance_logs.emergency_timeout,
            attendance_logs.emergency_reason,
            ojtstudent.name
        FROM attendance_logs
        LEFT JOIN student_supervisor 
            ON student_supervisor.studentID = attendance_logs.studentID
        LEFT JOIN ojtstudent 
            ON ojtstudent.studentID = attendance_logs.studentID
        WHERE student_supervisor.superID = ?
        AND student_supervisor.status = 'ACTIVE'
    ";

    $params = [];
    $types = "i";
    $params[] = $superID;

    if (!empty($search)) {
        $sql .= " AND (
            attendance_logs.studentID LIKE ? OR
            ojtstudent.name LIKE ? OR
            attendance_logs.rfid_uid LIKE ?
        )";
        $like = "%$search%";
        $types .= "sss";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if (!empty($status)) {
        if (in_array($status, ['incomplete', 'voided'], true)) {
            $sql .= " AND attendance_logs.current_state = ?";
            $params[] = strtoupper($status);
        } else {
            $sql .= " AND attendance_logs.status = ?";
            $params[] = $status;
        }
        $types .= "s";
    }

    if (!empty($dateFromAttendance)) {
        $sql .= " AND attendance_logs.log_date >= ?";
        $types .= "s";
        $params[] = $dateFromAttendance;
    }

    if (!empty($dateToAttendance)) {
        $sql .= " AND attendance_logs.log_date <= ?"; 
        $types .= "s";
        $params[] = $dateToAttendance;
    }

    $sql .= " ORDER BY attendance_logs.log_date DESC, attendance_logs.first_time_in DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $output = '';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {

            $state = strtoupper($row['current_state'] ?? '');

            if ($state === 'INCOMPLETE') {
                $color = '#F59E0B'; $label = 'Incomplete';
            } elseif ($state === 'VOIDED') {
                $color = '#6B7280'; $label = 'Voided';
            } else {
                $label = $row['status'];
                switch (strtolower($row['status'])) {
                    case 'present': $color = '#059669'; break;
                    case 'late': $color = '#F59E0B'; break;
                    case 'absent': $color = '#EF4444'; break;
                    case 'excused': $color = '#3B82F6'; break;
                    default: $color = '#9CA3AF'; break;
                }
            }

            $hasEmergency = $row['emergency_timeout'] == 1 || !empty($row['emergency_reason']);

            $timeIn = $row['first_time_in'] ? date('h:i A', strtotime($row['first_time_in'])) : '—';
            $timeOut = $row['final_time_out'] ? date('h:i A', strtotime($row['final_time_out'])) : '—';

            $jsAttendanceID = json_encode((int) $row['attendanceID']);

            $output .= "
            <tr>
                <td><div class='student-id-cell'>#" . e($row['rfid_uid']) . "</div></td>
                <td>" . e(date('F d, Y', strtotime($row['log_date']))) . "</td>
                <td>" . e($timeIn) . "</td>
                <td>" . e($timeOut) . "</td>
                <td>
                    <span class='status-pill' style='background: " . e($color) . ";border: 1px solid " . e($color) . ";'>
                        " . e($label). "
                    </span>
                </td>
                <td>" . e(formatHoursMinutes($row['total_hours'])) . "</td>
                <td>" . e($row['remarks']) . "</td>
                <td>" . (
                    $hasEmergency
                    ? "<button class='view-btn' onclick='viewAttendanceExcuse(" . $jsAttendanceID . ")'>
                            <i class='bx bx-error-alt'></i> View
                       </button>"
                    : "<span style='color:#9CA3AF;'>—</span>"
                ) . "
                </td>
            </tr>";
        }
    } else {
        $output .= "
        <tr>
            <td colspan='8' style='text-align:center;padding:15px'>
                No attendance records found
            </td>
        </tr>";
    }

    return $output;
}


// manual attendance inigo
// function renderManualAttendanceStudentList($conn, $superID, $role = 'supervisor'){

//     if ($role === 'ADMIN') {
//         $sql = "
//             SELECT 
//                 users.studentID,
//                 users.name,
//                 ojtstudent.course,
//                 ojtstudent.yearLevel
//             FROM users
//             LEFT JOIN ojtstudent
//                 ON users.studentID = ojtstudent.studentID
//             WHERE users.role = 'student'
//               AND users.isVerified = 'VERIFIED'
//             ORDER BY users.name ASC
//         ";
//         $result = $conn->query($sql);
//     } else {
//         $sql = "
//             SELECT 
//                 users.studentID,
//                 users.name,
//                 ojtstudent.course,
//                 ojtstudent.yearLevel
//             FROM users
//             INNER JOIN student_supervisor ss
//                 ON users.studentID = ss.studentID
//             LEFT JOIN ojtstudent
//                 ON users.studentID = ojtstudent.studentID
//             WHERE users.role = 'student'
//               AND users.isVerified = 'VERIFIED'
//               AND ss.superID = ?
//               AND ss.status = 'ACTIVE'
//             ORDER BY users.name ASC
//         ";
//         $stmt = $conn->prepare($sql);
//         $stmt->bind_param('i', $superID);
//         $stmt->execute();
//         $result = $stmt->get_result();
//     }

//     $output = '<option value="">Select a student...</option>';

//     if ($result->num_rows > 0) {
//         while ($row = $result->fetch_assoc()) {
//             $course = $row['course'] ?? 'No Course';
//             $yearLevel = $row['yearLevel'] ?? '-';
//             $studentID = $row['studentID'] ?? '';
//             $name = $row['name'] ?? '';

//             $sname = str_pad(e($name), 30, ' ');

//             $output .= '
//                   <option value="' . e($studentID) . '">
//                     ' . e($name) . ' (' . e($course) . ')
//                 </option>
//             ';
//         }
//     } else {
//         $output .= '<div class="empty-state">No students found</div>';
//     }

//     return $output;
// }
function renderManualAttendanceStudentList($conn, $superID, $role = 'supervisor') {

    $today = date('Y-m-d');

    $select = "
        SELECT u.studentID, u.name, o.course, o.yearLevel,
            NOT EXISTS (
                SELECT 1 FROM attendance_logs al
                WHERE al.studentID = u.studentID AND al.log_date = ?
            ) AS noClockIn
        FROM users u
        LEFT JOIN ojtstudent o ON u.studentID = o.studentID
    ";
    $where = "WHERE u.role = 'student' AND u.isVerified = 'VERIFIED'
              ORDER BY noClockIn DESC, u.name ASC";

    if ($role === 'ADMIN') {
        $stmt = $conn->prepare("$select $where");
        $stmt->bind_param('s', $today);
    } else {
        $stmt = $conn->prepare("
            $select
            INNER JOIN student_supervisor ss
                ON u.studentID = ss.studentID AND ss.superID = ? AND ss.status = 'ACTIVE'
            $where
        ");
        $stmt->bind_param('si', $today, $superID);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $out = '';
    while ($row = $result->fetch_assoc()) {
        $name     = $row['name'] ?? '';
        $course   = $row['course'] ?? 'No course';
        $id       = $row['studentID'] ?? '';
        $flag     = $row['noClockIn'] ? 'No clock-in today' : '';

        $words    = preg_split('/\s+/', trim($name));
        $initials = mb_strtoupper(mb_substr($words[0] ?? '', 0, 1) . mb_substr(end($words) ?: '', 0, 1));
        $search   = mb_strtolower("$name $course $id");

        $out .= '<li class="ma-item" role="option" aria-selected="false"'
              . ' data-id="' . e($id) . '"'
              . ' data-search="' . e($search) . '"'
              . ($flag ? ' data-flag="1"' : '')
              . ' onclick="pickManualStudent(this)">'
              . '<span class="ma-avatar">' . e($initials) . '</span>'
              . '<span class="ma-info"><b>' . e($name) . '</b><small>' . e($course) . ' · ' . e($id) . '</small></span>'
              . ($flag ? '<span class="ma-flag">' . e($flag) . '</span>' : '')
              . '</li>';
    }

    return $out ?: '<li class="ma-empty">No students found</li>';
}

function renderManualAttendanceWatchlist($conn, $threshold = 3, $daysWindow = 90) {

     $sql = "
        SELECT 
            al.studentID,
            os.name,
            os.course,
            COUNT(*) AS manual_count,
            MAX(al.log_date) AS last_manual_date,
            GROUP_CONCAT(al.manual_reason ORDER BY al.log_date DESC SEPARATOR '||') AS reasons,
            GROUP_CONCAT(al.log_date ORDER BY al.log_date DESC SEPARATOR '||') AS dates
        FROM attendance_logs al
        INNER JOIN ojtstudent os ON os.studentID = al.studentID
        LEFT JOIN (
            SELECT studentID, MAX(changed_at) AS last_change
            FROM rfid_card_history
            GROUP BY studentID
        ) rh ON rh.studentID = al.studentID
        WHERE al.entry_method = 'MANUAL'
        AND al.log_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
        AND (rh.last_change IS NULL OR al.log_date > DATE(rh.last_change))
        GROUP BY al.studentID
        HAVING manual_count >= ?
        ORDER BY manual_count DESC, last_manual_date DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $daysWindow, $threshold);
    $stmt->execute();
    $result = $stmt->get_result();

    $totalFlagged = $result->num_rows;
    $totalManualEntries = 0;
    $cardsHtml = '';

    if ($totalFlagged > 0) {
        while ($row = $result->fetch_assoc()) {
            $totalManualEntries += (int) $row['manual_count'];

            $initial = strtoupper(substr($row['name'], 0, 1));
            $reasons = explode('||', $row['reasons']);
            $dates = explode('||', $row['dates']);

            $recentList = '';
            for ($i = 0; $i < min(3, count($reasons)); $i++) {
                $formattedDate = date('M d', strtotime($dates[$i]));
                $recentList .= "<li><strong>{$formattedDate}:</strong> " . e($reasons[$i] ?: 'No reason given') . "</li>";
            }

            $riskLevel = $row['manual_count'] >= 6 ? 'critical' : ($row['manual_count'] >= 4 ? 'high' : 'medium');
            $jsStudentID = json_encode($row['studentID']);

            $cardsHtml .= "
            <div class='ris-card risk-{$riskLevel}' data-student='" . e($row['studentID']) . "'>
                <div class='ris-top'>
                    <div class='ris-avatar'>{$initial}</div>
                    <div class='ris-identity'>
                        <span class='ris-name'>" . e($row['name']) . "</span>
                        <span class='ris-meta'>" . e($row['studentID']) . " • " . e($row['course']) . "</span>
                    </div>
                    <div class='ris-badges'>
                        <span class='ris-risk-badge risk-{$riskLevel}'>{$row['manual_count']}x Manual</span>
                    </div>
                </div>

                <div class='watchlist-reasons'>
                    <span class='watchlist-reasons-label'>Recent entries</span>
                    <ul>{$recentList}</ul>
                </div>

                <div class='watchlist-actions'>
                    <span class='watchlist-last-seen'>
                        <i class='bx bx-time-five'></i> Last: " . e(date('M d, Y', strtotime($row['last_manual_date']))) . "
                    </span>
                    <button class='rfid-reregister-btn' onclick='openLostRfidModal({$jsStudentID})'>
                        <i class='bx bx-id-card'></i> Re-register RFID
                    </button>
                </div>
            </div>";
        }
    }

    $summaryBar = "
    <div class='risk-summary-bar'>
        <div class='rsb-item rsb-critical'>
            <span class='rsb-count'>{$totalFlagged}</span>
            <span class='rsb-label'>Flagged Students</span>
        </div>
    </div>";

    if ($totalFlagged === 0) {
        return $summaryBar . "
        <div class='risk-empty'>
            <i class='bx bx-check-shield'></i>
            <p>No students have hit the manual-entry threshold. RFID usage looks healthy.</p>
        </div>";
    }

    return $summaryBar . "<div class='risk-list'>{$cardsHtml}</div>";
}


// emergency
function renderEmergencyStudentList($conn, $superID, $role = 'supervisor') {

    $today = date('Y-m-d');

    $select = "
        SELECT u.studentID, u.name, o.course, al.first_time_in
        FROM attendance_logs al
        INNER JOIN users u ON u.studentID = al.studentID
        LEFT JOIN ojtstudent o ON o.studentID = u.studentID
    ";
    $where = "WHERE al.log_date = ? AND al.final_time_out IS NULL ORDER BY al.first_time_in ASC";

    if ($role === 'ADMIN') {
        $stmt = $conn->prepare("$select $where");
        $stmt->bind_param('s', $today);
    } else {
        $stmt = $conn->prepare("
            $select
            INNER JOIN student_supervisor ss
                ON ss.studentID = u.studentID AND ss.superID = ? AND ss.status = 'ACTIVE'
            $where
        ");
        $stmt->bind_param('is', $superID, $today);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $out = '';
    while ($row = $result->fetch_assoc()) {
        $name   = $row['name'] ?? '';
        $course = $row['course'] ?? 'No course';
        $id     = $row['studentID'] ?? '';
        $start  = strtotime($row['first_time_in']);

        $words    = preg_split('/\s+/', trim($name));
        $initials = mb_strtoupper(mb_substr($words[0] ?? '', 0, 1) . mb_substr(end($words) ?: '', 0, 1));
        $search   = mb_strtolower("$name $course $id");

        $out .= '<li class="em-item" role="option" aria-selected="false"'
              . ' data-id="' . e($id) . '" data-search="' . e($search) . '"'
              . ' onclick="pickEmergencyStudent(this)">'
              . '<span class="em-avatar">' . e($initials) . '</span>'
              . '<span class="em-info"><b>' . e($name) . '</b><small>' . e($course) . ' · ' . e($id) . '</small></span>'
              . '<span class="em-hours" data-start="' . (int)$start . '"></span>'
              . '</li>';
    }

    return $out ?: '<li class="em-empty">No students currently on duty</li>';
}


function renderHRAlertWatchlist($conn, $threshold = 2, $daysWindow = 7, $department = '')
{
    $sql = "
        SELECT 
            os.studentID,
            os.name,
            os.course,
            sup.name AS supervisor_name,
            sup.department,
            SUM(wl.warning_type IN ('INACTIVE_ATTENDANCE', 'OVERDUE_TASK')) AS reminder_count,
            MAX(wl.warning_type = 'ESCALATED_TO_HR') AS escalated,
            MAX(wl.sent_at) AS last_sent
        FROM warning_logs wl
        INNER JOIN student_supervisor ss 
            ON ss.studentID = wl.studentID AND ss.status = 'ACTIVE'
        INNER JOIN ojtstudent os 
            ON os.studentID = wl.studentID
        INNER JOIN supervisor sup 
            ON sup.superID = ss.superID
        WHERE wl.sent_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
          AND NOT EXISTS (
              SELECT 1 FROM attendance_logs a
              WHERE a.studentID = wl.studentID
                AND a.log_date >= DATE_SUB(CURDATE(), INTERVAL 5 DAY)
          )
    ";

    $params = [$daysWindow];
    $types = "i";

    if (!empty($department)) {
        $sql .= " AND sup.department = ?";
        $params[] = $department;
        $types .= "s";
    }

    $sql .= "
        GROUP BY os.studentID, os.name, os.course, sup.name, sup.department
        HAVING reminder_count >= ? OR escalated = 1
        ORDER BY escalated DESC, reminder_count DESC, last_sent DESC
    ";
    $params[] = $threshold;
    $types .= "i";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $h = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $total = $result->num_rows;
    $cards = '';

    while ($row = $result->fetch_assoc()) {
        $initial = strtoupper(substr($row['name'], 0, 1));
        $risk = $row['escalated'] ? 'critical' : 'high';
        $badge = $row['escalated']
            ? 'Escalated by supervisor'
            : $row['reminder_count'] . 'x Reminded';

        $cards .= "
        <div class='ris-card risk-{$risk}'>
            <div class='ris-top'>
                <div class='ris-avatar'>{$initial}</div>
                <div class='ris-identity'>
                    <span class='ris-name'>" . $h($row['name']) . "</span>
                    <span class='ris-meta'>" . $h($row['studentID']) . " • " . $h($row['course']) . "</span>
                </div>
                <div class='ris-badges'>
                    <span class='ris-risk-badge risk-{$risk}'>{$badge}</span>
                </div>
            </div>
            <div class='watchlist-actions'>
                <span class='watchlist-last-seen'>
                    Supervisor: " . $h($row['supervisor_name']) . " (" . $h($row['department']) . ")
                    • Last action: " . $h(date('M d, Y', strtotime($row['last_sent']))) . "
                </span>
            </div>
        </div>";
    }

    $summary = "
    <div class='risk-summary-bar'>
        <div class='rsb-item rsb-critical'>
            <span class='rsb-count'>{$total}</span>
            <span class='rsb-label'>Students needing HR attention</span>
        </div>
    </div>";

    if ($total === 0) {
        return $summary . "<div class='risk-empty'><p>No students need HR follow-up right now.</p></div>";
    }

    return $summary . "<div class='risk-list'>{$cards}</div>";
}

// function renderDepartmentOptions($conn)
// {
//     $sql = "SELECT DISTINCT prg_department, prg_department_code FROM program";
//     $result = $conn->query($sql);

//     $output = '<option value="">All Departments</option>';

//     if ($result->num_rows > 0) {
//         while ($row = $result->fetch_assoc()) {
//             $output .= '
//                 <option value="' . htmlspecialchars($row['prg_department']) . '">
//                     ' . htmlspecialchars($row['prg_department']) . ' (' . htmlspecialchars($row['prg_department_code']) . ')
//                 </option>
//             ';
//         }
//     }

//     return $output;
// }



// function renderTaskAssignStudentList($conn, $superID, $search = '')
// {
//     $where = "
//         WHERE users.role = 'student'
//         AND users.isVerified = 'VERIFIED'
//         AND ss.superID = '$superID'
//         AND ss.status = 'ACTIVE'
//     ";

//     if (!empty($search)) {
//         $where .= " AND (
//             users.studentID LIKE '%$search%' OR
//             users.name LIKE '%$search%' OR 
//             ojtstudent.course LIKE '%$search%' OR
//             ojtstudent.yearLevel LIKE '%$search%'
//         )";
//     }

//     $sql = "
//         SELECT 
//             users.studentID,
//             users.name,
//             users.email,
//             ojtstudent.course,
//             ojtstudent.yearLevel
//         FROM users

//         INNER JOIN student_supervisor ss
//             ON users.studentID = ss.studentID

//         LEFT JOIN ojtstudent
//             ON users.studentID = ojtstudent.studentID

//         $where

//         ORDER BY users.name ASC
//     ";

//     $result = $conn->query($sql);

//     $output = '';

//     if ($result->num_rows > 0) {
//         while ($row = $result->fetch_assoc()) {

//             $course = $row['course'] ?? 'No Course';
//             $yearLevel = $row['yearLevel'] ?? '-';

//             $output .= '
//             <div class="task-student-item" 
//                 data-id="' . $row['studentID'] . '">

//                 <div class="student-name">
//                     ' . $row['name'] . '
//                 </div>

//                 <div class="student-details">
//                     ' . $row['studentID'] . ' • ' . $course . ' • ' . $yearLevel . '
//                 </div>

//             </div>';
//         }
//     } else {
//         $output .= '
//         <div class="empty-state">
//             No students found
//         </div>';
//     }

//     return $output;
// }













// render admin student attendance
function renderAdminStudentAttendance($conn, $search = '', $status = '', $course = '', $dateFromAttendance = '', $dateToAttendance = '', $entry = '')
{

    $sql = "
        SELECT 
            attendance_logs.attendanceID,
            attendance_logs.log_date,
            attendance_logs.first_time_in,
            attendance_logs.final_time_out,
            attendance_logs.status,
            attendance_logs.current_state,
            attendance_logs.total_hours,
            attendance_logs.remarks,
            attendance_logs.rfid_uid,
            attendance_logs.studentID,
            attendance_logs.created_at,
            attendance_logs.entry_method,
            ojtstudent.name,
            ojtstudent.course,
            ojtstudent.yearLevel
        FROM attendance_logs
        LEFT JOIN ojtstudent 
            ON ojtstudent.studentID = attendance_logs.studentID
        WHERE 1=1
    ";

    $params = [];
    $types = "";

    if (!empty($search)) {
        $sql .= " AND (
            attendance_logs.studentID LIKE ? OR
            ojtstudent.name LIKE ? OR
            attendance_logs.rfid_uid LIKE ? OR
            ojtstudent.course LIKE ? OR
            attendance_logs.entry_method LIKE ?
        )";

        $like = "%$search%";
        $types .= "sssss";

        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if (!empty($status)) {
        $sql .= " AND attendance_logs.status = ?";
        $types .= "s";
        $params[] = $status;
    }

    if (!empty($course)) {
        $sql .= " AND ojtstudent.course = ?";
        $types .= "s";
        $params[] = $course;
    }

    if (!empty($dateFromAttendance)) {
        $sql .= " AND attendance_logs.log_date >= ?";
        $types .= "s";
        $params[] = $dateFromAttendance;
    }

    if (!empty($dateToAttendance)) {
        $sql .= " AND attendance_logs.log_date <= ?";
        $types .= "s";
        $params[] = $dateToAttendance;
    }

    if(!empty($entry)){
        $sql .= " AND attendance_logs.entry_method = ?";
        $types .= "s";
        $params[] = $entry;
    }

    $sql .= "
        ORDER BY 
            attendance_logs.log_date DESC,
            attendance_logs.first_time_in DESC
    ";

    $stmt = $conn->prepare($sql);

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $output = '';

    if ($result->num_rows > 0) {

        while ($row = $result->fetch_assoc()) {

            $state = strtoupper($row['current_state'] ?? '');

            if ($state === 'INCOMPLETE') {
                $color = '#F59E0B'; $label = 'Incomplete';
            } elseif ($state === 'VOIDED') {
                $color = '#6B7280'; $label = 'Voided';
            } else {
                $label = ucfirst($row['status']);
                switch (strtolower($row['status'])) {
                    case 'present': $color = '#059669'; break;
                    case 'late':    $color = '#F59E0B'; break;
                    case 'absent':  $color = '#EF4444'; break;
                    case 'excused': $color = '#3B82F6'; break;
                    default:        $color = '#9CA3AF'; break;
                }
            }

            $timeIn = !empty($row['first_time_in'])
                ? date('h:i A', strtotime($row['first_time_in']))
                : '--';

            $timeOut = !empty($row['final_time_out'])
                ? date('h:i A', strtotime($row['final_time_out']))
                : '--';

            $output .= "
            <tr>

                <td>
                    <div class='student-name-cell'>

                        <div class='student-avatar'>
                            " . e(strtoupper(mb_substr($row['name'] ?? '?', 0, 1))) . "
                        </div>

                        <div class='student-info'>

                            <span class='student-name'>
                                " . e($row['name']) . "
                            </span>

                            <small class='student-id'>
                                " . e($row['studentID']) . "
                            </small>

                        </div>
                    </div>
                </td>

                <td>
                    " . e($row['course']) . " - " . e($row['yearLevel']) . "
                </td>

                <td>
                    <div class='student-id-cell'>
                        #" . e($row['rfid_uid']) . "
                    </div>
                </td>

                <td>
                    " . e(date('F d, Y', strtotime($row['log_date']))) . "
                </td>

                <td>
                    " . e($timeIn) . "
                </td>

                <td>
                    " . e($timeOut) . "
                </td>

                <td>
                    <span class='status-pill'
                        style='background: {$color}15;
                               color: {$color};
                               border: 1px solid {$color}30;'>

                        " . e($label) . "

                    </span>
                </td>

                <td>
                    " . e(formatHoursMinutes($row['total_hours'])) . "
                </td>

                <td> ". e($row['entry_method']) . " </td>

                <td>
                    " . e($row['remarks']) . "
                </td>

            </tr>";
        }

    } else {

        $output .= "
        <tr>
            <td colspan='10'
                style='text-align:center;padding:15px;'>
                No attendance records found
            </td>
        </tr>";
    }

    return $output;
}

function renderAssignSupervisorList($conn, $search = '')
{
    $where = "WHERE 1=1";

    if (!empty($search)) {
        $where .= " AND (
            supervisor.superID LIKE '%$search%' OR
            supervisor.name LIKE '%$search%' OR
            supervisor.email LIKE '%$search%' OR
            supervisor.department LIKE '%$search%'
        )";
    }

    $sql = "SELECT superID, name, email, number, department, company_name, position
        FROM supervisor";
    $params = [];

    if (!empty($search)) {
        $sql .= " WHERE superID LIKE ? OR name LIKE ? OR email LIKE ? OR department LIKE ?";
        $like = "%$search%";
        $params = [$like, $like, $like, $like];
    }
    $sql .= " ORDER BY date_created DESC";

    $stmt = $conn->prepare($sql);
    if ($params) $stmt->bind_param("ssss", ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $output = '';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {

            $output .= '
            <div class="list-item supervisor-item"
                data-id="' . $row['superID'] . '">

                <strong>' . $row['name'] . '</strong>
                <span>' . $row['company_name'] . ' • ' . $row['position'] . ' • ' . $row['department'] . ' </span>

            </div>';
        }
    } else {
        $output .= '<div class="list-item">No supervisors found</div>';
    }

    return $output;
}

// supervisor activity log view
function renderSupervisorActivityLogTable($conn, $superID, $search = '', $module = '', $dateFrom = '', $dateTo = '')
{
    $sql = "
        SELECT 
            activity_log.logID,
            activity_log.role,
            activity_log.action,
            activity_log.module,
            activity_log.description,
            activity_log.target_type,
            activity_log.target_id,
            activity_log.ip_address,
            activity_log.created_at,
            users.name,
            users.email
        FROM activity_log
        INNER JOIN student_supervisor ss
            ON ss.studentID = activity_log.target_id
        LEFT JOIN users
            ON activity_log.userID = users.userID
        WHERE ss.superID = ?
    ";

    $params = [];
    $types = "i";
    $params[] = $superID;

    if (!empty($search)) {
        $sql .= " AND (
            users.name LIKE ? OR
            activity_log.action LIKE ? OR
            activity_log.module LIKE ? OR
            activity_log.target_id LIKE ?
        )";

        $like = "%$search%";
        $types .= "ssss";

        array_push($params, $like, $like, $like, $like);
    }

    if (!empty($module)) {
        $sql .= " AND activity_log.module = ?";
        $types .= "s";
        $params[] = $module;
    }

    if (!empty($dateFrom)) {
        $sql .= " AND DATE(activity_log.created_at) >= ?";
        $types .= "s";
        $params[] = $dateFrom;
    }

    if (!empty($dateTo)) {
        $sql .= " AND DATE(activity_log.created_at) <= ?";
        $types .= "s";
        $params[] = $dateTo;
    }

    $sql .= " ORDER BY activity_log.created_at DESC";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param($types, ...$params);

    $stmt->execute();
    $result = $stmt->get_result();

    $output = '';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {

            $role = strtoupper($row['role']);

            $roleColor = match ($role) {
                'STUDENT' => '#3B82F6',
                'SUPERVISOR' => '#F59E0B',
                'ADMIN' => '#374151',
                default => '#9CA3AF'
            };

            $output .= "
            <tr>
                <td>{$row['name']}</td>
                <td style='color:$roleColor;font-weight:600'>$role</td>
                <td>{$row['action']}</td>
                <td>{$row['module']}</td>
                <td>{$row['target_type']}</td>
                <td>{$row['target_id']}</td>
                <td>{$row['ip_address']}</td>
                <td>" . date("M d, Y h:i A", strtotime($row['created_at'])) . "</td>
            </tr>";
        }
    } else {
        $output .= "
        <tr>
            <td colspan='8' style='text-align:center;'>No supervisor activity found</td>
        </tr>";
    }

    return $output;
}

// student activity log
function renderStudentActivityLogTable($conn, $studentID, $search = '', $module = '', $dateFrom = '', $dateTo = '')
{
    $sql = "
        SELECT 
            activity_log.logID,
            activity_log.role,
            activity_log.action,
            activity_log.module,
            activity_log.description,
            activity_log.target_type,
            activity_log.target_id,
            activity_log.ip_address,
            activity_log.created_at,
            users.name,
            users.email
        FROM activity_log
        LEFT JOIN users 
            ON activity_log.userID = users.userID
        WHERE activity_log.target_id = ?
    ";

    $params = [];
    $types = "s";
    $params[] = $studentID;

    if (!empty($search)) {
        $sql .= " AND (
            users.name LIKE ? OR
            users.email LIKE ? OR
            activity_log.action LIKE ? OR
            activity_log.module LIKE ? OR
            activity_log.target_id LIKE ?
        )";

        $like = "%$search%";
        $types .= "sssss";
        array_push($params, $like, $like, $like, $like, $like);
    }

    if (!empty($module)) {
        $sql .= " AND activity_log.module = ?";
        $types .= "s";
        $params[] = $module;
    }

    if (!empty($dateFrom)) {
        $sql .= " AND DATE(activity_log.created_at) >= ?";
        $types .= "s";
        $params[] = $dateFrom;
    }

    if (!empty($dateTo)) {
        $sql .= " AND DATE(activity_log.created_at) <= ?";
        $types .= "s";
        $params[] = $dateTo;
    }

    $sql .= " ORDER BY activity_log.created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $output = '';

    if ($result->num_rows > 0) {

        while ($row = $result->fetch_assoc()) {

            $output .= "
            <tr>
                <td>{$row['action']}</td>
                <td>{$row['module']}</td>
                <td>{$row['target_type']}</td>
                <td>{$row['target_id']}</td>
                <td>{$row['ip_address']}</td>
                <td>" . date("M d, Y h:i A", strtotime($row['created_at'])) . "</td>
            </tr>";
        }
    } else {
        $output .= "
        <tr>
            <td colspan='6' style='text-align:center; padding:15px;'>
                No activity logs found
            </td>
        </tr>";
    }

    return $output;
}


// admin activity_log view
function renderActivityLogTable($conn, $search = '', $module = '', $dateFrom = '', $dateTo = '')
{
    $sql = "
        SELECT 
            activity_log.logID,
            activity_log.role,
            activity_log.action,
            activity_log.module,
            activity_log.description,
            activity_log.target_type,
            activity_log.target_id,
            activity_log.ip_address,
            activity_log.created_at,
            users.name,
            users.email
        FROM activity_log
        LEFT JOIN users 
            ON activity_log.userID = users.userID
        WHERE 1=1
    ";

    $params = [];
    $types = "";

    if (!empty($search)) {
        $sql .= " AND (
            users.name LIKE ? OR
            users.email LIKE ? OR
            activity_log.action LIKE ? OR
            activity_log.module LIKE ? OR
            activity_log.target_id LIKE ?
        )";

        $like = "%$search%";
        $types .= "sssss";
        array_push($params, $like, $like, $like, $like, $like);
    }

    if (!empty($module)) {
        $sql .= " AND activity_log.module = ?";
        $types .= "s";
        $params[] = $module;
    }

    if (!empty($dateFrom)) {
        $sql .= " AND DATE(activity_log.created_at) >= ?";
        $types .= "s";
        $params[] = $dateFrom;
    }

    if (!empty($dateTo)) {
        $sql .= " AND DATE(activity_log.created_at) <= ?";
        $types .= "s";
        $params[] = $dateTo;
    }

    $sql .= " ORDER BY activity_log.created_at DESC";

    $stmt = $conn->prepare($sql);

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $output = '';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {

            $role = strtoupper($row['role']);

            $roleColor = match ($role) {
                'STUDENT' => '#3B82F6',
                'SUPERVISOR' => '#F59E0B',
                'ADMIN' => '#374151',
                default => '#9CA3AF'
            };

            $output .= "
            <tr>
                <td>{$row['name']}</td>
                <td style='color:$roleColor;font-weight:600'>$role</td>
                <td>{$row['action']}</td>
                <td>{$row['module']}</td>
                <td>{$row['target_type']}</td>
                <td>{$row['target_id']}</td>
                <td>{$row['ip_address']}</td>
                <td>" . date("M d, Y h:i A", strtotime($row['created_at'])) . "</td>
            </tr>";
        }
    } else {
        $output .= "
        <tr>
            <td colspan='8' style='text-align:center; padding:15px;'>
                No activity logs found
            </td>
        </tr>";
    }

    return $output;
}


// admin final evaluation
function renderAdminFinalEvaluation($conn, $search = '', $course = '', $superID = '')
{

    $sql = "
    SELECT 
        fe.evaluationID,
        fe.studentID,
        fe.superID,
        fe.final_remarks,
        fe.status,
        fe.created_at,

        o.name AS student_name,
        o.course,
        o.yearLevel,

        s.name AS supervisor_name

    FROM final_evaluation fe

    LEFT JOIN ojtstudent o
        ON o.studentID = fe.studentID

    LEFT JOIN users s
    ON s.userID = fe.superID

    WHERE fe.status = 'FINALIZED'
";

    $params = [];
    $types = "";

    if (!empty($search)) {

        $sql .= " AND (
            fe.studentID LIKE ? OR
            o.name LIKE ? OR
            o.course LIKE ? OR
            s.name LIKE ?
        )";

        $like = "%$search%";

        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;

        $types .= "ssss";
    }

    if (!empty($course)) {
        $sql .= " AND o.course = ?";
        $params[] = $course;
        $types .= "s";
    }

    $sql .= "
        ORDER BY fe.created_at DESC
    ";

    $stmt = $conn->prepare($sql);

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $output = '';

    if ($result->num_rows > 0) {

        while ($row = $result->fetch_assoc()) {

            $status = strtolower($row['status']);

            $color = match ($status) {
                'finalized' => '#059669',
                'incomplete' => '#F59E0B',
                default => '#9CA3AF'
            };

            $output .= "
            <tr>

                <td>
                    <div class='student-name-cell'>
                        <div class='student-avatar'>
                            " . strtoupper(substr($row['student_name'], 0, 1)) . "
                        </div>

                        <div class='student-info'>
                            <span class='student-name'>{$row['student_name']}</span>
                            <small class='student-id'>{$row['studentID']}</small>
                        </div>
                    </div>
                </td>

                <td>{$row['supervisor_name']}</td>

                <td>
                    <span class='status-pill'
                        style='background: {$color}15;
                               color: {$color};
                               border: 1px solid {$color}30;'>
                        " . ucfirst($row['status']) . "
                    </span>
                </td>

                <td>" . date('F d, Y', strtotime($row['created_at'])) . "</td>

                <td>
                    <button class='btn-preview' onclick='previewEvaluation({$row['evaluationID']})'>
                        <i class='bi bi-eye'></i> Preview
                    </button>
                    <button class='btn-export' onclick='exportEvaluation({$row['evaluationID']}, this)'>
                        <i class='bi bi-envelope-paper'></i> Export
                    </button>
                </td>

            </tr>";
        }
    } else {

        $output .= "
        <tr>
            <td colspan='10' style='text-align:center;padding:15px;'>
                No evaluation records found
            </td>
        </tr>";
    }

    return $output;
}


function getEvaluationData($conn, $evaluationID) {
 $stmt = $conn->prepare("
        SELECT fe.*, o.name AS student_name, o.email AS student_email, o.course, o.yearLevel,
               o.semester, o.schoolYear, s.name AS supervisor_name
        FROM final_evaluation fe
        LEFT JOIN ojtstudent o ON o.studentID = fe.studentID
        LEFT JOIN users s ON s.userID = fe.superID
        WHERE fe.evaluationID = ? AND fe.status = 'FINALIZED'
    ");
    $stmt->bind_param("i", $evaluationID);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function buildEvaluationHTML($r) {
    $e = fn($v) => htmlspecialchars((string)$v);

    $scoreColor = function ($s) {
        $s = (float)$s;
        if ($s >= 90) return '#059669';
        if ($s >= 75) return '#2563EB';
        if ($s >= 60) return '#D97706';
        return '#DC2626';
    };

    $bar = function ($label, $val) use ($e, $scoreColor) {
        $pct   = max(0, min(100, (float)$val));
        $color = $scoreColor($pct);
        $rest  = 100 - $pct;
        $fill  = $pct > 0 ? "<td width='{$pct}%' style='background:{$color};height:8px;'></td>" : "";
        $empty = $rest > 0 ? "<td width='{$rest}%' style='background:#E5E7EB;height:8px;'></td>" : "";
        return "
        <table width='100%' cellspacing='0' cellpadding='0' style='margin-bottom:10px;'>
            <tr>
                <td class='ev-bar-label'>{$e($label)}</td>
                <td class='ev-bar-val' align='right'>{$e($val)}</td>
            </tr>
            <tr><td colspan='2'>
                <table width='100%' cellspacing='0' cellpadding='0'><tr>{$fill}{$empty}</tr></table>
            </td></tr>
        </table>";
    };

    $rating = function ($label, $val) use ($e) {
        $val = max(0, min(5, (int)$val));
        $dots = str_repeat("<span class='ev-dot-on'>&#9679;</span>", $val)
              . str_repeat("<span class='ev-dot-off'>&#9679;</span>", 5 - $val);
        return "
        <tr>
            <td class='ev-rate-label'>{$e($label)}</td>
            <td class='ev-rate-dots'>{$dots}</td>
            <td class='ev-rate-num' align='right'>{$val}/5</td>
        </tr>";
    };

    $finalColor = $scoreColor($r['final_score']);

    return "
    <div class='ev'>

        <div class='ev-header'>
            <h2>OJT Final Evaluation</h2>
            <p>{$e($r['schoolYear'])} &bull; {$e($r['semester'])}</p>
        </div>

        <div class='ev-section'>Student Information</div>
        <table class='ev-info' width='100%' cellspacing='0' cellpadding='0'>
            <tr>
                <td><small>Student</small><b>{$e($r['student_name'])}</b><br>{$e($r['studentID'])}</td>
                <td><small>Supervisor</small><b>{$e($r['supervisor_name'])}</b></td>
            </tr>
            <tr>
                <td><small>Course</small>{$e($r['course'])}</td>
                <td><small>Program Type</small>{$e($r['yearLevel'])}</td>
            </tr>
        </table>

        <div class='ev-section'>Performance Scores</div>
        <table width='100%' cellspacing='0' cellpadding='0'>
            <tr>
                <td width='32%' valign='middle'>
                    <div class='ev-final'>
                        <div class='ev-final-num' style='color:{$finalColor};'>{$e($r['final_score'])}</div>
                        <div class='ev-final-lbl'>Final Score</div>
                    </div>
                </td>
                <td width='4%'></td>
                <td width='64%' valign='middle'>
                    {$bar('Attendance', $r['attendance_score'])}
                    {$bar('Progress', $r['progress_score'])}
                    {$bar('Tasks', $r['task_score'])}
                </td>
            </tr>
        </table>

        <div class='ev-section'>Supervisor Ratings</div>
        <table width='100%' cellspacing='0' cellpadding='0'>
            {$rating('Work Ethics', $r['ethics_rating'])}
            {$rating('Communication', $r['communication_rating'])}
            {$rating('Initiative', $r['initiative_rating'])}
            {$rating('Discipline', $r['discipline_rating'])}
        </table>

        <div class='ev-section'>Recommendation</div>
        <div class='ev-reco' style='border-left-color:{$finalColor};'>
            <p class='ev-reco-title'>{$e($r['recommendation_title'])}</p>
            <p>{$e($r['recommendation_text'])}</p>
        </div>

        <div class='ev-section'>Supervisor Remarks</div>
        <div class='ev-remarks'>" . nl2br($e($r['final_remarks'])) . "</div>

    </div>";
}


function buildEvaluationDocument($r) {
    $css = file_get_contents(__DIR__ . '/../../public/css/admin/evaluation.css');
    return "<html><head><meta charset='UTF-8'><style>{$css}</style></head><body>"
         . buildEvaluationHTML($r)
         . "</body></html>";
}

function generateCertificatePdf($conn, $studentName, $studentID, $courseName = '') {
    $stmt = $conn->prepare("SELECT file_path FROM certificate_template ORDER BY uploaded_at DESC LIMIT 1");
    $stmt->execute();
    $templateRow = $stmt->get_result()->fetch_assoc();

    if (!$templateRow || !file_exists($templateRow['file_path'])) {
        return null;
    }
    $path = $templateRow['file_path'];
    $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));

    $q = $conn->prepare("SELECT course, schoolYear FROM ojtstudent WHERE studentID = ?");
    $q->bind_param("s", $studentID);
    $q->execute();
    $info = $q->get_result()->fetch_assoc() ?: [];

    $courseName = $info['course'] ?? $courseName;

    $pr = $conn->prepare("SELECT prg_name, prg_department FROM program WHERE prg_name = ? OR prg_acro = ? LIMIT 1");
    $pr->bind_param("ss", $courseName, $courseName);
    $pr->execute();
    $pg = $pr->get_result()->fetch_assoc() ?: [];
    $programName = $pg['prg_name'] ?? $courseName;
    $department  = $pg['prg_department'] ?? '';

    $issued = date('F j, Y');
    $certNo = 'OJT-' . date('Y') . '-' . $studentID;


    $schoolYear = $info['schoolYear'] ?? '';

    $p = $conn->prepare("
        SELECT p.completed_hours, p.ojt_start_date, p.ojt_end_date, o.semester
        FROM student_progress p
        LEFT JOIN ojtstudent o ON o.studentID = p.studentID
        WHERE p.studentID = ?
    ");
    $p->bind_param("s", $studentID);
    $p->execute();
    $prog = $p->get_result()->fetch_assoc() ?: [];

    $hours = isset($prog['completed_hours']) ? rtrim(rtrim(number_format($prog['completed_hours'], 2), '0'), '.') : '';
    $fmt   = fn($d) => $d ? date('F j, Y', strtotime($d)) : '';
    $start = $fmt($prog['ojt_start_date'] ?? null);
    $end   = $fmt($prog['ojt_end_date'] ?? null);
    $sem   = $prog['semester'] ?? '';

    // TODO: load from DB
    $supervisorName  = '';
    $sv = $conn->prepare("
        SELECT u.name FROM final_evaluation fe
        JOIN users u ON u.userID = fe.superID
        WHERE fe.studentID = ? ORDER BY fe.created_at DESC LIMIT 1
    ");
    $sv->bind_param("s", $studentID);
    $sv->execute();
    $supervisorName = $sv->get_result()->fetch_assoc()['name'] ?? '';

    $co = $conn->query("SELECT name FROM users WHERE role = 'admin' ORDER BY userID LIMIT 1")->fetch_assoc();
    $coordinatorName = $co['name'] ?? '';

    $enc = fn($t) => iconv('UTF-8', 'windows-1252//TRANSLIT', (string)$t);

    $details = "Student ID: {$studentID}";
    if ($courseName) $details .= "  |  {$courseName}";
    if ($schoolYear) $details .= "  |  S.Y. {$schoolYear}";

    $pdf = new Fpdi();
    $pageCount = ($ext === 'pdf') ? $pdf->setSourceFile($path) : 1;

    for ($i = 1; $i <= $pageCount; $i++) {
        if ($ext === 'pdf') {
            $tpl  = $pdf->importPage($i);
            $size = $pdf->getTemplateSize($tpl);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($tpl);
        } else {
            $size = ['width' => 210, 'height' => 297];
            $pdf->AddPage('P', 'A4');
            $pdf->Image($path, 0, 0, 210, 297);
        }

        if ($i === 1) {
            $w = $size['width']; $h = $size['height'];
            $pdf->SetTextColor(11, 31, 75);

            // student name
            $pdf->SetFont('Helvetica', 'B', 24);
            $pdf->SetXY(0, $h * 0.473 - 5);
            $pdf->Cell($w, 10, $enc(strtoupper($studentName)), 0, 1, 'C');

            // details
            $pdf->SetFont('Helvetica', 'B', 9);
            $pdf->SetXY(0, $h * 0.513 - 3);
            $pdf->Cell($w, 6, $enc($details), 0, 1, 'C');


            // subtitle (between the gold lines)
            $pdf->SetFont('Helvetica', 'I', 8);
            $pdf->SetTextColor(90, 90, 90);
            $pdf->SetXY(0, $h * 0.390 - 2.5);
            $pdf->Cell($w, 5, 'On-the-Job Training Completion', 0, 1, 'C');

            // intro
            $pdf->SetFont('Helvetica', '', 10);
            $pdf->SetTextColor(60, 60, 60);
            $pdf->SetXY($w * 0.15, $h * 0.552);
            $pdf->MultiCell($w * 0.70, 5, $enc('In recognition of the successful completion of the required On-the-Job Training as part of the academic requirements of the program.'), 0, 'C');

            // title between the rules
            $pdf->SetTextColor(11, 31, 75);
            $pdf->SetFont('Helvetica', 'B', 18);
            $pdf->SetXY(0, $h * 0.622);
            $pdf->Cell($w, 8, 'ON-THE-JOB TRAINING', 0, 1, 'C');
            if ($hours !== '') {
                $pdf->SetFont('Helvetica', 'B', 11);
                $pdf->SetXY(0, $h * 0.658);
                $pdf->Cell($w, 6, $hours . ' HOURS', 0, 1, 'C');
            }

            // closing paragraph
            $pdf->SetFont('Helvetica', '', 10);
            $pdf->SetTextColor(60, 60, 60);
            $line = "Having rendered {$hours} hours of training";
            if ($start && $end) $line .= " from {$start} to {$end}";
            $line .= ", in accordance with the requirements of the OJT program";
            if ($schoolYear) $line .= " for S.Y. {$schoolYear}" . ($sem ? ", {$sem}" : '');
            $line .= '.';
            $pdf->SetXY($w * 0.16, $h * 0.698);
            $pdf->MultiCell($w * 0.68, 5, $enc($line), 0, 'C');

            // signature names
            $y = $h * 0.842;
            foreach ([
                [0.246, $supervisorName,  'OJT SUPERVISOR'],
                [0.758, $coordinatorName, 'OJT COORDINATOR'],
            ] as [$cx, $nm, $role]) {
                $pdf->SetFont('Helvetica', 'B', 9);
                $pdf->SetXY($w * $cx - 30, $y);
                $pdf->Cell(60, 5, $enc($nm), 0, 0, 'C');
                $pdf->SetFont('Helvetica', '', 7);
                $pdf->SetXY($w * $cx - 30, $y + 5);
                $pdf->Cell(60, 4, $role, 0, 0, 'C');
            }

            // department + program (header)
            $pdf->SetTextColor(11, 31, 75);
            if ($department) {
                $pdf->SetFont('Helvetica', 'B', 8);
                $pdf->SetXY(0, $h * 0.2715 - 2.5);
                $pdf->Cell($w, 5, $enc(strtoupper($department)), 0, 1, 'C');
            }
            $pdf->SetFont('Helvetica', 'I', 9);
            $pdf->SetTextColor(90, 90, 90);
            $pdf->SetXY(0, $h * 0.291 - 2.5);
            $pdf->Cell($w, 5, $enc($programName), 0, 1, 'C');

            // date issued
            $pdf->SetFont('Helvetica', 'B', 9);
            $pdf->SetTextColor(11, 31, 75);
            $pdf->SetXY($w * 0.5 - 30, $h * 0.842);
            $pdf->Cell(60, 5, $issued, 0, 0, 'C');
            $pdf->SetFont('Helvetica', '', 7);
            $pdf->SetXY($w * 0.5 - 30, $h * 0.842 + 5);
            $pdf->Cell(60, 4, 'DATE ISSUED', 0, 0, 'C');

            // certificate number (bottom)
            $pdf->SetFont('Helvetica', '', 7);
            $pdf->SetTextColor(150, 150, 150);
            $pdf->SetXY(0, $h * 0.915);
            $pdf->Cell($w, 4, 'Certificate No. ' . $certNo, 0, 0, 'C');
        }
    }

    return $pdf->Output('S');
}

// function renderActivityLogTable($conn, $search = '', $module = '')
// {
//     $sql = "
//         SELECT 
//             activity_log.logID,
//             activity_log.role,
//             activity_log.action,
//             activity_log.module,
//             activity_log.description,
//             activity_log.target_type,
//             activity_log.target_id,
//             activity_log.ip_address,
//             activity_log.created_at,
//             users.name,
//             users.email
//         FROM activity_log
//         LEFT JOIN users 
//             ON activity_log.userID = users.userID
//         WHERE 1=1
//     ";

//     $params = [];
//     $types = "";

//     if (!empty($search)) {
//         $sql .= " AND (
//             users.name LIKE ? OR
//             users.email LIKE ? OR
//             activity_log.action LIKE ? OR
//             activity_log.module LIKE ? OR
//             activity_log.target_id LIKE ?
//         )";

//         $like = "%$search%";
//         $types .= "sssss";
//         array_push($params, $like, $like, $like, $like, $like);
//     }

//     if (!empty($module)) {
//         $sql .= " AND activity_log.module = ?";
//         $types .= "s";
//         $params[] = $module;
//     }

//     $sql .= " ORDER BY activity_log.created_at DESC";

//     $stmt = $conn->prepare($sql);

//     if (!empty($params)) {
//         $stmt->bind_param($types, ...$params);
//     }

//     $stmt->execute();
//     $result = $stmt->get_result();

//     $output = '';

//     if ($result->num_rows > 0) {
//         while ($row = $result->fetch_assoc()) {

//             $role = strtoupper($row['role']);

//             $roleColor = match ($role) {
//                 'STUDENT' => '#3B82F6',
//                 'SUPERVISOR' => '#F59E0B',
//                 'ADMIN' => '#374151',
//                 default => '#9CA3AF'
//             };

//             $output .= "
//             <tr>
//                 <td>{$row['name']}</td>
//                 <td style='color:$roleColor;font-weight:600'>$role</td>
//                 <td>{$row['action']}</td>
//                 <td>{$row['module']}</td>
//                 <td>{$row['target_type']}</td>
//                 <td>{$row['target_id']}</td>
//                 <td>{$row['ip_address']}</td>
//                 <td>" . date("M d, Y h:i A", strtotime($row['created_at'])) . "</td>
//             </tr>";
//         }
//     } else {
//         $output .= "
//         <tr>
//             <td colspan='8' style='text-align:center; padding:15px;'>
//                 No activity logs found
//             </td>
//         </tr>";
//     }

//     return $output;
// }

// ojt settings


// function renderOJTSettingsTable($conn)
// {
//     $sql = "SELECT
//                 os.settingID,
//                 os.academic_year,
//                 os.semester,
//                 os.required_hours,
//                 os.start_date,
//                 os.end_date,
//                 os.status,
//                 p.prg_acro
//             FROM ojt_settings AS os
//             LEFT JOIN program AS p
//                 ON os.programID = p.program_id
//             ORDER BY os.settingID DESC";

//     $result = $conn->query($sql);

//     if (!$result || $result->num_rows === 0) {
//         return '
//             <tr>
//                 <td colspan="8" style="text-align: center;">
//                     No OJT settings found.
//                 </td>
//             </tr>
//         ';
//     }

//     $html = '';

//     while ($row = $result->fetch_assoc()) {
//         $settingID = htmlspecialchars((string) $row['settingID'], ENT_QUOTES, 'UTF-8');
//         $program = htmlspecialchars($row['prg_acro'] ?? 'Not Assigned', ENT_QUOTES, 'UTF-8');
//         $academicYear = htmlspecialchars($row['academic_year'], ENT_QUOTES, 'UTF-8');
//         $semester = htmlspecialchars($row['semester'] ?? 'N/A', ENT_QUOTES, 'UTF-8');
//         $hours = htmlspecialchars((string) $row['required_hours'], ENT_QUOTES, 'UTF-8');
//         $startDate = htmlspecialchars($row['start_date'], ENT_QUOTES, 'UTF-8');
//         $endDate = htmlspecialchars($row['end_date'], ENT_QUOTES, 'UTF-8');
//         $status = htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8');

//         $html .= '
//             <tr>
//                 <td>' . $settingID . '</td>
//                 <td>' . $program . '</td>
//                 <td>' . $academicYear . '</td>
//                 <td>' . $semester . '</td>
//                 <td>' . $hours . '</td>
//                 <td>' . $startDate . '</td>
//                 <td>' . $endDate . '</td>
//                 <td>
//                     <span class="ojt-status ' . strtolower($status) . '">
//                         ' . $status . '
//                     </span>
//                 </td>
//                 <td><button>Edit</button></td>
//             </tr>
//         ';
//     }

//     return $html;
// }

function renderOJTSettingsTable($conn, $department = '')
{
    $where = "";

    if (!empty($department)) {
        $where = "WHERE p.prg_department = '" . $conn->real_escape_string($department) . "'";
    }

    $sql = "SELECT s.settingID, s.programID, p.prg_acro, p.prg_name,
                   s.academic_year, s.semester, s.required_hours,
                   s.start_date, s.end_date, s.status
            FROM ojt_settings s
            LEFT JOIN program p ON p.program_id = s.programID
            $where
            ORDER BY s.created_at DESC";

    $result = $conn->query($sql);

    date_default_timezone_set('Asia/Manila');
    $today = date('Y-m-d');

    $output = '';

    if ($result && $result->num_rows > 0) {

        while ($row = $result->fetch_assoc()) {

            $status = strtoupper($row['status'] ?? '');
            $statusColor = ($status == "ACTIVE") ? "#22C55E" : "#EF4444";

            if ($row['status'] !== 'ACTIVE')         $phase = 'Inactive';
            elseif ($today < $row['start_date'])     $phase = 'Upcoming';
            elseif ($today <= $row['end_date'])      $phase = 'Ongoing';
            else                                     $phase = 'Ended';

            $phaseClass = strtolower($phase);

            $output .= '
            <tr>

                <td>
                    ' . htmlspecialchars($row['prg_acro'] ?? 'N/A') . ' <br>
                    <small style="color:gray;">' . htmlspecialchars($row['prg_name'] ?? '') . '</small>
                </td>

                <td>' . htmlspecialchars($row['academic_year']) . '</td>

                <td>' . htmlspecialchars($row['semester'] ?? 'N/A') . '</td>

                <td>' . (int)$row['required_hours'] . ' hrs</td>

                <td>' . date('M d, Y', strtotime($row['start_date'])) . '</td>

                <td>' . date('M d, Y', strtotime($row['end_date'])) . '</td>

                <td><span class="status-pill ' . $phaseClass . '">' . $phase . '</span></td>

                <td>
                    <button
                        class="edit-settings-btn"
                        data-id="' . (int)$row['settingID'] . '"
                        data-program="' . (int)$row['programID'] . '"
                        data-year="' . htmlspecialchars($row['academic_year']) . '"
                        data-semester="' . htmlspecialchars($row['semester'] ?? '') . '"
                        data-hours="' . (int)$row['required_hours'] . '"
                        data-start="' . htmlspecialchars($row['start_date']) . '"
                        data-end="' . htmlspecialchars($row['end_date']) . '"
                        data-status="' . htmlspecialchars($row['status'] ?? '') . '">
                        Edit
                    </button>
                </td>
            </tr>';
        }
    } else {

        $output .= '
        <tr>
            <td colspan="9" style="text-align:center; padding:15px;">
                No settings found
            </td>
        </tr>';
    }

    return $output;
}

function renderActiveOJTCard($conn)
{
    $sql = "SELECT academic_year, required_hours, start_date, end_date, status
            FROM ojt_settings
            WHERE status = 'ACTIVE'
            ORDER BY settingID DESC
            LIMIT 1";

    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {

        $row = $result->fetch_assoc();

        return '
            <div class="ojt-card-box">
                <h4>Current Active OJT Setup</h4>

                <p><strong>Academic Year:</strong> ' . htmlspecialchars($row['academic_year']) . '</p>

                <p><strong>Required Hours:</strong> ' . htmlspecialchars($row['required_hours']) . ' Hours</p>

                <p><strong>Status:</strong> 
                    <span class="active-status">ACTIVE</span>
                </p>
            </div>
        ';
    }

    return '
        <div class="ojt-card-box empty">
            <p>No active OJT setup found.</p>
        </div>
    ';
}

// attendance settings
function getAttendanceSetting($conn, $key, $default = null)
{

    $stmt = $conn->prepare("
        SELECT setting_value
        FROM attendance_settings
        WHERE setting_key = ?
    ");

    $stmt->bind_param("s", $key);
    $stmt->execute();

    $result = $stmt->get_result()->fetch_assoc();

    return $result['setting_value'] ?? $default;
}

// department management table
function renderDepartmentManagementTable($conn, $department = '')
{
    $where = "";

    if (!empty($department)) {
        $where = "WHERE prg_department = '" . $conn->real_escape_string($department) . "'";
    }

    $sql = "SELECT program_id, prg_name, prg_acro, prg_department, prg_department_code, status
            FROM program 
            $where
            ORDER BY prg_department ASC";

    $result = $conn->query($sql);

    $output = '';

    if ($result->num_rows > 0) {

        while ($row = $result->fetch_assoc()) {

            $status = strtoupper($row['status']);

            if ($status == "ACTIVE") {
                $statusColor = "#22C55E";
            } else {
                $statusColor = "#EF4444";
            }

            $output .= '
            <tr>
                <td>' . htmlspecialchars($row['prg_name']) . '</td>

                <td>' . htmlspecialchars($row['prg_acro']) . '</td>

                <td>
                    ' . htmlspecialchars($row['prg_department']) . '
                    <small style="color:gray;">(' . htmlspecialchars($row['prg_department_code']) . ')</small>
                </td>

                <td style="color: ' . $statusColor . '; font-weight:600;">
                    ' . htmlspecialchars($row['status']) . '
                </td>

                <td>
                    <button 
                        class="edit-program-btn"
                        data-id="' . $row['program_id'] . '"
                        data-name="' . htmlspecialchars($row['prg_name']) . '"
                        data-acro="' . htmlspecialchars($row['prg_acro']) . '"
                        data-department="' . htmlspecialchars($row['prg_department']) . '"
                        data-departmentcode="' . htmlspecialchars($row['prg_department_code']) . '"
                        data-status="' . htmlspecialchars($row['status']) . '">
                        Edit
                    </button>
                    <button class="delete-program-btn" data-id="' . $row['program_id'] . '">Delete</button>
                </td>
            </tr>';
        }
    } else {

        $output .= '
        <tr>
            <td colspan="5" style="text-align:center; padding:15px;">
                No programs found
            </td>
        </tr>';
    }

    return $output;
}

function renderDepartmentOptions($conn)
{
    $sql = "SELECT DISTINCT prg_department, prg_department_code FROM program";
    $result = $conn->query($sql);

    $output = '<option value="">All Departments</option>';

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $output .= '
                <option value="' . htmlspecialchars($row['prg_department']) . '">
                    ' . htmlspecialchars($row['prg_department']) . ' (' . htmlspecialchars($row['prg_department_code']) . ')
                </option>
            ';
        }
    }

    return $output;
}


function renderProgramOptions($conn)
{
    $result = $conn->query("SELECT program_id, prg_acro, prg_name, default_hours_per_day
                            FROM program
                            WHERE status = 'ACTIVE'
                            ORDER BY prg_name");
    $output = '<option value="" data-hours="8">Select program</option>';
    while ($row = $result->fetch_assoc()) {
        $output .= '<option value="' . (int)$row['program_id'] . '" data-hours="' . (int)$row['default_hours_per_day'] . '">'
                 . htmlspecialchars($row['prg_acro']) . ' - ' . htmlspecialchars($row['prg_name'])
                 . '</option>';
    }
    return $output;
}

// function renderProgramOptions($conn){

//     $sql = "
//         SELECT 
//             program_id,
//             prg_name,
//             prg_acro
//         FROM program
//         WHERE status = 'ACTIVE'
//         ORDER BY prg_name ASC
//     ";

//     $result = $conn->query($sql);

//     $output = '<option value="">All Courses</option>';

//     if($result && $result->num_rows > 0){

//         while($row = $result->fetch_assoc()){

//             $output .= '
//                 <option value="' . htmlspecialchars($row['prg_acro']) . '">
//                     ' . htmlspecialchars($row['prg_name']) . ' 
//                     (' . htmlspecialchars($row['prg_acro']) . ')
//                 </option>
//             ';
//         }
//     }

//     return $output;
// }

function renderSelectOptions($conn, $type)
{

    $output = '';

    switch ($type) {

        case 'program':

            $sql = "
                SELECT prg_name, prg_acro
                FROM program
                WHERE status = 'ACTIVE'
                ORDER BY prg_name ASC
            ";

            $result = $conn->query($sql);

            $output .= '<option value="">All Courses</option>';

            while ($row = $result->fetch_assoc()) {

                $output .= '
                    <option value="' . $row['prg_acro'] . '">
                        ' . $row['prg_name'] . ' (' . $row['prg_acro'] . ')
                    </option>
                ';
            }

            break;

        case 'year':

            $sql = "
                SELECT DISTINCT yearLevel
                FROM ojtstudent
                ORDER BY yearLevel ASC
            ";

            $result = $conn->query($sql);

            $output .= '<option value="">All Year Levels</option>';

            while ($row = $result->fetch_assoc()) {

                $output .= '
                    <option value="' . $row['yearLevel'] . '">
                        ' . $row['yearLevel'] . '
                    </option>
                ';
            }

            break;

        case 'department':
            $sql = "SELECT program_id, prg_name, prg_acro, prg_department, prg_department_code 
            FROM program 
            WHERE status = 'ACTIVE'
            ORDER BY prg_name ASC";

            $result = $conn->query($sql);

            $output = '<option value="">All Programs</option>';

            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {

                    $label = $row['prg_name'] . ' (' . $row['prg_acro'] . ') - ' . $row['prg_department_code'];

                    $output .= '
                    <option value="' . $row['program_id'] . '">
                        ' . $row['prg_acro'] . ' - ' . $row['prg_department'] . '
                    </option>';
                }
            }

            break;
    }

    return $output;
}

// evaluation settings
function renderActiveEvaluationCard($conn)
{
    $sql = "SELECT attendance_weight, progress_weight, task_weight, date_updated
            FROM evaluation_settings
            ORDER BY settingID DESC
            LIMIT 1";

    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {

        $row = $result->fetch_assoc();

        $attendance = $row['attendance_weight'] * 100;
        $progress = $row['progress_weight'] * 100;
        $task = $row['task_weight'] * 100;

        return '
        <div class="eval-card">
            <h4>Current Evaluation Settings</h4>

            <div class="eval-grid">
                <div class="eval-item">
                    <span>Attendance</span>
                    <strong>' . $attendance . '%</strong>
                </div>

                <div class="eval-item">
                    <span>Performance</span>
                    <strong>' . $progress . '%</strong>
                </div>

                <div class="eval-item">
                    <span>Task Completion</span>
                    <strong>' . $task . '%</strong>
                </div>
            </div>

            <small>Last updated: ' . date("M d, Y h:i A", strtotime($row['date_updated'])) . '</small>
        </div>';
    }

    return '
    <div class="eval-card empty">
        <p>No evaluation settings found.</p>
    </div>';
}


// admin daashboard cards
function countStudents($conn)
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM users 
        WHERE role = 'student' AND isVerified = 'VERIFIED'
    ");
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['total'];
}

function countUnverifiedStudents($conn)
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM users 
        WHERE role = 'student' AND isVerified = 'NOT VERIFIED'
    ");
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['total'];
}

function countPendingStudents($conn)
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM users 
        WHERE role = 'student' AND isVerified = 'PENDING'
    ");
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['total'];
}

function countSupervisors($conn)
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM users 
        WHERE role = 'supervisor'
    ");
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['total'];
}

function countRfidManualFlags($conn) {
    $sql = "
        SELECT COUNT(*) AS total FROM (
            SELECT studentID
            FROM (
                SELECT
                    studentID,
                    entry_method,
                    ROW_NUMBER() OVER (
                        PARTITION BY studentID
                        ORDER BY log_date DESC, attendanceID DESC
                    ) AS rn
                FROM attendance_logs
            ) ranked
            WHERE rn <= 3
            GROUP BY studentID
            HAVING SUM(entry_method = 'MANUAL') = 3
        ) flagged
    ";

    $result = $conn->query($sql);
    return (int)$result->fetch_assoc()['total'];
}

function countUnassignedStudents($conn) {
    $sql = "
        SELECT COUNT(*) AS total
        FROM users u
        WHERE u.role = 'student'
        AND u.isVerified = 'VERIFIED'
        AND u.status = 'ACTIVE'
        AND NOT EXISTS (
            SELECT 1
            FROM student_supervisor ss
            WHERE ss.studentID = u.studentID
            AND ss.status = 'ACTIVE'
        )
    ";

    $result = $conn->query($sql);
    return (int)$result->fetch_assoc()['total'];
}

// trend takings
function getTrend($conn, $role, $status)
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM users 
        WHERE role = ? 
        AND isVerified = ?
        AND dateCreated >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");

    $stmt->bind_param("ss", $role, $status);
    $stmt->execute();

    $recent = $stmt->get_result()->fetch_assoc()['total'];

    $stmt2 = $conn->prepare("
        SELECT COUNT(*) AS total 
        FROM users 
        WHERE role = ? 
        AND isVerified = ?
    ");

    $stmt2->bind_param("ss", $role, $status);
    $stmt2->execute();

    $total = $stmt2->get_result()->fetch_assoc()['total'];

    if ($total == 0) return "0%";

    $percent = ($recent / $total) * 100;

    return round($percent, 1) . "%";
}


function getUnassignedTrend($conn)
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM users u
        WHERE u.role = 'student'
        AND u.isVerified = 'VERIFIED'
        AND u.dateCreated >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        AND NOT EXISTS (
            SELECT 1 FROM student_supervisor ss
            WHERE ss.studentID = u.studentID
            AND ss.status = 'ACTIVE'
        )
    ");
    $stmt->execute();
    $recent = $stmt->get_result()->fetch_assoc()['total'];

    $stmt2 = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM users u
        WHERE u.role = 'student'
        AND u.isVerified = 'VERIFIED'
        AND NOT EXISTS (
            SELECT 1 FROM student_supervisor ss
            WHERE ss.studentID = u.studentID
            AND ss.status = 'ACTIVE'
        )
    ");
    $stmt2->execute();
    $total = $stmt2->get_result()->fetch_assoc()['total'];

    if ($total == 0) return "0%";

    $percent = ($recent / $total) * 100;
    return round($percent, 1) . "%";
}

// badges
function getBadge($count)
{
    if ($count >= 10) return "Attention";
    if ($count >= 3) return "New";
    return "Stable";
}

// supervisor cards

// getting superID
function getSupervisorIDByUserID($conn, $userID)
{
    $stmt = $conn->prepare("
        SELECT superID 
        FROM supervisor 
        WHERE email = (
            SELECT email FROM users WHERE userID = ?
        )
        LIMIT 1
    ");

    $stmt->bind_param("i", $userID);
    $stmt->execute();

    return $stmt->get_result()->fetch_assoc()['superID'] ?? null;
}

function countTotalAssignedStudents($conn, $superID)
{
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT ss.studentID) AS total
        FROM student_supervisor ss
        INNER JOIN users u ON u.studentID = ss.studentID
        WHERE ss.superID = ?
    ");
    $stmt->bind_param("i", $superID);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_assoc()['total'];
}

function countTotalActiveStudents($conn, $superID)
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total FROM student_supervisor WHERE superID = ? AND status = 'ACTIVE';
    ");
    $stmt->bind_param("i", $superID);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['total'];
}

function countTotalCompletedStudents($conn, $superID)
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total FROM student_supervisor WHERE superID = ? AND status = 'COMPLETED';
    ");
    $stmt->bind_param("i", $superID);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['total'];
}

function countPendingTasks($conn, $superID)
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM student_tasks
        WHERE superID = ?
        AND status = 'SUBMITTED'
    ");

    $stmt->bind_param("i", $superID);
    $stmt->execute();

    return $stmt->get_result()->fetch_assoc()['total'];
}

// super trend
function getSupervisorTrend($conn, $table, $column, $value, $dateColumn)
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM $table
        WHERE $column = ?
        AND $dateColumn >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");

    $stmt->bind_param("s", $value);
    $stmt->execute();
    $recent = $stmt->get_result()->fetch_assoc()['total'];

    $stmt2 = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM $table
        WHERE $column = ?
    ");

    $stmt2->bind_param("s", $value);
    $stmt2->execute();
    $total = $stmt2->get_result()->fetch_assoc()['total'];

    if ($total == 0) return "0%";

    return round(($recent / $total) * 100, 1) . "%";
}

function timeAgo($datetime)
{
    $time = time() - strtotime($datetime);

    if ($time < 60) return "Just now";
    if ($time < 3600) return floor($time / 60) . " mins ago";
    if ($time < 86400) return floor($time / 3600) . " hrs ago";
    return floor($time / 86400) . " days ago";
}

// supervisor alerts
function getSupervisorAlerts($conn, $superID)
{
    $alerts = [];
    $criticalIDs = [];
    $notifiedMap = [];
    $stmtN = $conn->prepare("
            SELECT wl.studentID, wl.warning_type, wl.ref_id, MAX(wl.sent_at) AS last_sent
            FROM warning_logs wl
            INNER JOIN student_supervisor ss 
                ON ss.studentID = wl.studentID AND ss.status = 'ACTIVE'
            WHERE ss.superID = ?
            AND wl.sent_at > NOW() - INTERVAL 30 DAY
            GROUP BY wl.studentID, wl.warning_type, wl.ref_id
        ");
        $stmtN->bind_param("i", $superID);
        $stmtN->execute();
        $resN = $stmtN->get_result();
        while ($r = $resN->fetch_assoc()) {
            $notifiedMap[$r['studentID'] . '|' . $r['warning_type'] . '|' . ($r['ref_id'] ?? '')] = $r['last_sent'];
        }

    $sql3 = "
        SELECT x.studentID, x.name
        FROM (
            SELECT s.studentID, s.name,
                   COALESCE(
                       (SELECT MAX(a.log_date) FROM attendance_logs a WHERE a.studentID = s.studentID),
                       DATE(ss.date_assigned)
                   ) AS ref_date
            FROM ojtstudent s
            INNER JOIN student_supervisor ss 
                ON ss.studentID = s.studentID
            WHERE ss.superID = ?
              AND ss.status = 'ACTIVE'
              AND NOT EXISTS (
                  SELECT 1 FROM attendance_logs a
                  WHERE a.studentID = s.studentID
                    AND a.log_date >= DATE_SUB(CURDATE(), INTERVAL 5 DAY)
              )
              AND NOT EXISTS (
                  SELECT 1 FROM student_tasks t
                  WHERE t.studentID = s.studentID
                    AND t.status IN ('IN PROGRESS', 'SUBMITTED', 'APPROVED')
              )
        ) x
        WHERE x.ref_date < DATE_SUB(CURDATE(), INTERVAL 5 DAY)
          AND x.ref_date >= DATE_SUB(CURDATE(), INTERVAL 26 DAY)
    ";

    $stmt3 = $conn->prepare($sql3);
    $stmt3->bind_param("i", $superID);
    $stmt3->execute();
    $result3 = $stmt3->get_result();

    while ($row = $result3->fetch_assoc()) {
        $criticalIDs[] = $row['studentID'];

        $alerts[] = [
            "type" => "critical",
            "priority" => 3,
            "message" => $row['name'] . " is inactive (no attendance + no task activity)",
            "action" => "viewStudentProgress",
            "id" => $row['studentID'],
            "studentID" => $row['studentID'],                              
            "notified" => $notifiedMap[$row['studentID'] . '|INACTIVE_ATTENDANCE|'] ?? null  
        ];
    }

    $sql1 = "
        SELECT s.studentID, s.name,
               MAX(a.log_date) AS last_attendance,
               MAX(ss.date_assigned) AS assigned_on
        FROM ojtstudent s
        INNER JOIN student_supervisor ss 
            ON ss.studentID = s.studentID
        LEFT JOIN attendance_logs a 
            ON s.studentID = a.studentID
        WHERE ss.superID = ?
          AND ss.status = 'ACTIVE'
        GROUP BY s.studentID, s.name
        HAVING 
            (last_attendance IS NULL 
                AND DATE(assigned_on) < DATE_SUB(CURDATE(), INTERVAL 5 DAY)
                AND DATE(assigned_on) >= DATE_SUB(CURDATE(), INTERVAL 26 DAY))
            OR
            (last_attendance < DATE_SUB(CURDATE(), INTERVAL 5 DAY)
                AND last_attendance >= DATE_SUB(CURDATE(), INTERVAL 26 DAY))
    ";

    $stmt1 = $conn->prepare($sql1);
    $stmt1->bind_param("i", $superID);
    $stmt1->execute();
    $result1 = $stmt1->get_result();

    while ($row = $result1->fetch_assoc()) {
        if (in_array($row['studentID'], $criticalIDs)) continue;

        $alerts[] = [
            "type" => "warning",
            "priority" => 1,
            "message" => $row['name'] . " has not recorded attendance for 5 days",
            "action" => "viewStudentProgress",
            "id" => $row['studentID'],
            "studentID" => $row['studentID'],
            "notified" => $notifiedMap[$row['studentID'] . '|INACTIVE_ATTENDANCE|'] ?? null                          
        ];
    }

    $sql2 = "
        SELECT s.studentID, s.name, t.title, t.taskID                    
        FROM student_tasks t
        INNER JOIN ojtstudent s 
            ON t.studentID = s.studentID
        INNER JOIN student_supervisor ss 
            ON ss.studentID = s.studentID
        WHERE ss.superID = ?
          AND ss.status = 'ACTIVE'
          AND t.status IN ('NOT STARTED', 'IN PROGRESS')
          AND t.due_date < CURDATE()
          AND t.due_date >= DATE_SUB(CURDATE(), INTERVAL 2 DAY)
    ";

    $stmt2 = $conn->prepare($sql2);
    $stmt2->bind_param("i", $superID);
    $stmt2->execute();
    $result2 = $stmt2->get_result();

    while ($row = $result2->fetch_assoc()) {
        $alerts[] = [
            "type" => "danger",
            "priority" => 2,
            "message" => $row['name'] . " - Task '" . $row['title'] . "' is overdue",
            "action" => "viewTask",
            "id" => $row['taskID'],
            "studentID" => $row['studentID'],
            "notified" => $notifiedMap[$row['studentID'] . '|OVERDUE_TASK|' . $row['taskID']] ?? null                           
        ];
    }

    $sqlSoon = "
    SELECT s.studentID, s.name, t.title, t.taskID,
           DATEDIFF(t.due_date, CURDATE()) AS days_left
    FROM student_tasks t
    INNER JOIN ojtstudent s 
        ON t.studentID = s.studentID
    INNER JOIN student_supervisor ss 
        ON ss.studentID = s.studentID
    WHERE ss.superID = ?
      AND ss.status = 'ACTIVE'
      AND t.status IN ('NOT STARTED', 'IN PROGRESS')
      AND t.due_date >= CURDATE()
      AND t.due_date < DATE_ADD(CURDATE(), INTERVAL 4 DAY)
";

    $stmtSoon = $conn->prepare($sqlSoon);
    $stmtSoon->bind_param("i", $superID);
    $stmtSoon->execute();
    $resultSoon = $stmtSoon->get_result();

    while ($row = $resultSoon->fetch_assoc()) {
        $d = (int) $row['days_left'];
        $when = $d === 0 ? 'today' : ($d === 1 ? 'tomorrow' : "in {$d} days");

        $alerts[] = [
            "type" => "warning",
            "priority" => 1,
            "message" => $row['name'] . " - Task '" . $row['title'] . "' is due " . $when,
            "action" => "viewTask",
            "id" => $row['taskID'],
            "studentID" => $row['studentID'],
            "notified" => $notifiedMap[$row['studentID'] . '|TASK_DUE_SOON|' . $row['taskID']] ?? null
        ];
    }

    usort($alerts, function ($a, $b) {
        return $b['priority'] <=> $a['priority'];
    });

    return $alerts;
}

// recent activitylogs
function getSupervisorActivities($conn, $superID)
{
    $activities = [];

    $sql = "
        SELECT 
            al.description,
            al.target_type,
            al.created_at

        FROM activity_log al

        WHERE al.target_type IN ('attendance', 'assignment')

        AND (
            al.target_id IN (
                SELECT ss.studentID
                FROM student_supervisor ss
                WHERE ss.superID = ?
                AND ss.status = 'ACTIVE'
            )
        )
        AND al.created_at >= NOW() - INTERVAL 3 DAY

        ORDER BY al.created_at DESC
        LIMIT 10
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $superID);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $type = "info";

        if ($row['target_type'] === 'attendance') {
            $type = "primary";
        } elseif ($row['target_type'] === 'assignment') {
            $type = "success";
        } elseif (strpos(strtolower($row['description']), 'late') !== false) {
            $type = "warning";
        } elseif (strpos(strtolower($row['description']), 'failed') !== false) {
            $type = "danger";
        } else {
            $type = "info";
        }

        $activities[] = [
            "type" => $type,
            "message" => $row['description'],
            "time" => timeAgo($row['created_at'])
        ];
    }

    return $activities;
}


// student alerts
function getStudentAlerts($conn, $studentID)
{
    $alerts = [];

    $sql2 = "
        SELECT taskID, title
        FROM student_tasks
        WHERE studentID = ?
        AND status IN ('NOT STARTED', 'IN PROGRESS')
        AND due_date < CURDATE()
    ";

    $stmt2 = $conn->prepare($sql2);

    if (!$stmt2) {
        die("SQL2 Error: " . $conn->error);
    }

    $stmt2->bind_param("s", $studentID);
    $stmt2->execute();

    $taskResults = $stmt2->get_result();

    while ($row = $taskResults->fetch_assoc()) {

        $alerts[] = [
            "type" => "danger",
            "priority" => 2,
            "message" => "Task '" . $row['title'] . "' is overdue.",
            "action" => "viewTask",
            "id" => $row['taskID'] ?? null
        ];
    }

    $sql3 = "
        SELECT required_hours, completed_hours
        FROM student_progress
        WHERE studentID = ?
    ";

    $stmt3 = $conn->prepare($sql3);

    if (!$stmt3) {
        die("SQL3 Error: " . $conn->error);
    }

    $stmt3->bind_param("s", $studentID);
    $stmt3->execute();

    $progress = $stmt3->get_result()->fetch_assoc();

    if ($progress) {

        $requiredHours = (int)$progress['required_hours'];
        $completedHours = (int)$progress['completed_hours'];

        $progressPercentage = 0;

        if ($requiredHours > 0) {
            $progressPercentage = ($completedHours / $requiredHours) * 100;
        }

        if ($progressPercentage < 50) {

            $alerts[] = [
                "type" => "critical",
                "priority" => 3,
                "message" => "You are at risk of not completing your required OJT hours.",
                "action" => "viewProgress",
                "id" => null
            ];
        }
    }

    $sqlNotif = "
    SELECT notificationID, title, message, type, created_at
    FROM notifications
    WHERE userID = ?
      AND is_read = 0
    ORDER BY created_at DESC
    LIMIT 10
";

    $stmtNotif = $conn->prepare($sqlNotif);
    $stmtNotif->bind_param("s", $studentID);
    $stmtNotif->execute();
    $notifResult = $stmtNotif->get_result();

    while ($n = $notifResult->fetch_assoc()) {
        $alerts[] = [
            "type" => "info",
            "priority" => 5,
            "message" => $n['title'] . ": " . $n['message'],
            "action" => "viewNotification",
            "id" => $n['notificationID'],
            "is_read" => 0,
            "time" => timeAgo($n['created_at'])
        ];
    }

    $sqlStage = "
            SELECT COALESCE(SUM(total_hours), 0) as hours
            FROM attendance_logs
            WHERE studentID = ?
        ";

    $stmtStage = $conn->prepare($sqlStage);

    if (!$stmtStage) {
        die("STAGE SQL Error: " . $conn->error);
    }

    $stmtStage->bind_param("s", $studentID);
    $stmtStage->execute();

    $stageData = $stmtStage->get_result()->fetch_assoc();

    $hours = floatval($stageData['hours'] ?? 0);

    if ($hours <= 20) {

        $alerts[] = [
            "type" => "info",
            "priority" => 3,
            "message" => "ORIENTATION stage is now active (0–20 hours).",
            "action" => "viewStage",
            "id" => "ORIENTATION"
        ];
    } elseif ($hours <= 100) {

        $alerts[] = [
            "type" => "info",
            "priority" => 3,
            "message" => "You are now in BASIC TRAINING stage (21–100 hours).",
            "action" => "viewStage",
            "id" => "BASIC_TRAINING"
        ];
    } elseif ($hours <= 250) {

        $alerts[] = [
            "type" => "info",
            "priority" => 3,
            "message" => "SKILL DEVELOPMENT stage is now active.",
            "action" => "viewStage",
            "id" => "SKILL_DEVELOPMENT"
        ];
    } elseif ($hours <= 400) {

        $alerts[] = [
            "type" => "info",
            "priority" => 3,
            "message" => "ACTIVE DEPLOYMENT stage started. Handle real tasks carefully.",
            "action" => "viewStage",
            "id" => "ACTIVE_DEPLOYMENT"
        ];
    } else {

        $alerts[] = [
            "type" => "success",
            "priority" => 0,
            "message" => "FINAL PHASE reached. Prepare your final report.",
            "action" => "viewStage",
            "id" => "FINAL_PHASE"
        ];
    }

    usort($alerts, function ($a, $b) {
        return $b['priority'] <=> $a['priority'];
    });

    return $alerts;
}


function prepareStudentAlerts($conn, $studentID)
{
    $icons = [
        'warning'  => 'bi-exclamation-triangle-fill',
        'danger'   => 'bi-alarm-fill',
        'critical' => 'bi-exclamation-octagon-fill',
        'success'  => 'bi-check-circle-fill',
        'info'     => 'bi-info-circle-fill',
    ];

    $alerts = getStudentAlerts($conn, $studentID);

    foreach ($alerts as &$a) {
        $a['type'] = isset($icons[$a['type']]) ? $a['type'] : 'info';
        $a['counts'] = isset($a['is_read']) ? !$a['is_read'] : false;
    }
    unset($a);

    $badgeCount = count(array_filter($alerts, fn($a) => $a['counts']));

    return [
        'alerts'     => $alerts,
        'icons'      => $icons,
        'badgeCount' => $badgeCount,
    ];
}

// student attendance card
function renderStudentAttendanceTable($conn, $studentID, $category = '', $dateFrom = '', $dateTo = '')
{

    $sql = "
        SELECT 
            log_date,
            first_time_in,
            final_time_out,
            lunch_break_out,
            lunch_break_in,
            snack_break_out,
            snack_break_in,
            status,
            total_hours,
            remarks
        FROM attendance_logs
        WHERE studentID = ?
    ";

    $params = [$studentID];
    $types = "s";

    if (!empty($category)) {
        $sql .= " AND status = ?";
        $params[] = $category;
        $types .= "s";
    }

    if (!empty($dateFrom)) {
        $sql .= " AND log_date >= ?";
        $params[] = $dateFrom;
        $types .= "s";
    }

    if (!empty($dateTo)) {
        $sql .= " AND log_date <= ?";
        $params[] = $dateTo;
        $types .= "s";
    }

    $sql .= " ORDER BY log_date DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    $result = $stmt->get_result();

    $output = '';

    if ($result->num_rows > 0) {

        while ($row = $result->fetch_assoc()) {

            $status = strtolower($row['status']);

            $color = match ($status) {
                'present' => '#059669',
                'late' => '#F59E0B',
                'absent' => '#EF4444',
                'excused' => '#3B82F6',
                default => '#9CA3AF'
            };

            $timeIn = $row['first_time_in']
                ? date('h:i A', strtotime($row['first_time_in']))
                : '--';

            $timeOut = $row['final_time_out']
                ? date('h:i A', strtotime($row['final_time_out']))
                : '--';

            $breaks = "";

            if ($row['lunch_break_out'] || $row['lunch_break_in']) {
                $breaks .= "Lunch: "
                    . ($row['lunch_break_out'] ? date('h:i A', strtotime($row['lunch_break_out'])) : '--')
                    . " - "
                    . ($row['lunch_break_in'] ? date('h:i A', strtotime($row['lunch_break_in'])) : '--')
                    . "<br>";
            }

            if ($row['snack_break_out'] || $row['snack_break_in']) {
                $breaks .= "Snack: "
                    . ($row['snack_break_out'] ? date('h:i A', strtotime($row['snack_break_out'])) : '--')
                    . " - "
                    . ($row['snack_break_in'] ? date('h:i A', strtotime($row['snack_break_in'])) : '--');
            }

            if ($breaks === "") {
                $breaks = "<span style='color:#94a3b8;'>No breaks</span>";
            }

            $hours = number_format($row['total_hours'] ?? 0, 2);

            $output .= "
            <tr>

                <td>
                    <div class='date-cell'>
                        <i class='bi bi-calendar3'></i>
                        " . date('M d, Y', strtotime($row['log_date'])) . "
                    </div>
                </td>

                <td>{$timeIn}</td>

                <td class='break-cell'>{$breaks}</td>

                <td>{$timeOut}</td>

                <td>
                    <span class='status-pill'
                        style='background: {$color}15;
                               color: {$color};
                               border: 1px solid {$color}30;'>
                        " . ucfirst($status) . "
                    </span>
                </td>

                <td>
                    <strong>{$hours} hrs</strong>
                </td>

                <td class='remarks-cell'>
                    " . ($row['remarks']
                ? htmlspecialchars($row['remarks'])
                : "<span style='color:#94a3b8;'>No remarks</span>") . "
                </td>

            </tr>";
        }
    } else {

        $output .= "
        <tr>
            <td colspan='7' class='empty-state'>
                <i class='bi bi-inbox'></i>
                <p>No attendance records found</p>
            </td>
        </tr>";
    }

    return $output;
}

// student reports
function renderReports($conn, $studentID)
{
    $progressData = $conn->query("
        SELECT completed_hours, required_hours
        FROM student_progress
        WHERE studentID = '$studentID'
        LIMIT 1
    ")->fetch_assoc();

    $completed = floatval($progressData['completed_hours'] ?? 0);
    $required = floatval($progressData['required_hours'] ?? 500);

    $percent = ($required > 0)
        ? ($completed / $required) * 100
        : 0;

    $stages = [
        [
            "type" => "ORIENTATION_REPORT",
            "title" => "Orientation Report",
            "desc" => "Submit onboarding reflection",
            "min" => 0,
            "max" => 20
        ],
        [
            "type" => "WEEKLY_REPORT",
            "title" => "Weekly Training Report",
            "desc" => "Submit weekly learning progress",
            "min" => 20,
            "max" => 60
        ],
        [
            "type" => "DEPLOYMENT_REPORT",
            "title" => "Deployment Report",
            "desc" => "Worksite performance report",
            "min" => 60,
            "max" => 90
        ],
        [
            "type" => "FINAL_REPORT",
            "title" => "Final Report",
            "desc" => "Final internship summary",
            "min" => 90,
            "max" => 100
        ]
    ];

    $output = '<div class="report-cards">';

    foreach ($stages as $stage) {

        $isUnlocked = $percent >= $stage['min'];

        $class = $isUnlocked ? "clickable" : "locked";
        $status = $isUnlocked ? "active" : "locked";
        $text = $isUnlocked ? "Click to submit →" : "Locked";

        $onclick = $isUnlocked
            ? "openReportForm('{$stage['type']}', 1)"
            : "";

        $output .= "
        <div class='report-card $class' onclick=\"$onclick\">

            <div class='card-header'>
                <div>
                    <h4>{$stage['title']}</h4>
                    <small>{$stage['min']}% - {$stage['max']}% Progress</small>
                </div>

                <span class='status $status'>
                    " . strtoupper($status) . "
                </span>
            </div>

            <div class='card-body'>
                <p>{$stage['desc']}</p>

                <div class='card-action-hint'>
                    $text
                </div>
            </div>

        </div>";
    }

    $output .= '</div>';

    return $output;
}

function renderProgressHeader($conn, $studentID)
{
    $progress = $conn->query("
        SELECT completed_hours, required_hours
        FROM student_progress
        WHERE studentID = '$studentID'
        LIMIT 1
    ")->fetch_assoc();

    $hours = floatval($progress['completed_hours'] ?? 0);
    $required = floatval($progress['required_hours'] ?? 500);

    $percent = $required > 0 ? min(($hours / $required) * 100, 100) : 0;

    if ($hours <= 20) {
        $stage = "Orientation Stage";
        $next = "Training Stage";
        $nextThreshold = 21;
    } elseif ($hours <= 200) {
        $stage = "Training Stage";
        $next = "Deployment Stage";
        $nextThreshold = 201;
    } elseif ($hours <= 400) {
        $stage = "Deployment Stage";
        $next = "Final Stage";
        $nextThreshold = 401;
    } else {
        $stage = "Final Stage";
        $next = "Completed";
        $nextThreshold = $required;
    }

    return "
    <div class='reports-progress-header'>

        <div class='reports-progress-info'>
            <h3>{$stage}</h3>
            <p>You are currently in: {$hours} / {$required} hours</p>
        </div>

        <div class='reports-progress-bar'>
            <div class='reports-progress-fill' style='width: {$percent}%;'></div>
        </div>

        <div class='reports-progress-meta'>
            <span>Next: {$next} ({$nextThreshold} hrs)</span>
        </div>

    </div>
    ";
}

function getProgramOptions($conn)
{

    $sql = "SELECT prg_acro, prg_name 
            FROM program 
            WHERE status = 'ACTIVE'
            ORDER BY prg_acro ASC";

    $result = $conn->query($sql);

    $html = '<option value="">All Courses</option>';

    while ($row = $result->fetch_assoc()) {

        $html .= "
            <option value='{$row['prg_acro']}'>
                {$row['prg_acro']} - {$row['prg_name']}
            </option>
        ";
    }

    return $html;
}

function getSupervisorOptions($conn)
{

    $sql = "SELECT superID, name, company_name 
            FROM supervisor
            ORDER BY name ASC";

    $result = $conn->query($sql);

    $html = '<option value="">All Supervisors</option>';

    while ($row = $result->fetch_assoc()) {

        $html .= "
            <option value='{$row['superID']}'>
                {$row['name']} - {$row['company_name']}
            </option>
        ";
    }

    return $html;
}

// academic year options
//  TODO: DRop column start_date and End_date ojtsettings
function academicYearOptions($conn)
{
     $sql = "SELECT academic_year FROM ojt_settings WHERE status = 'ACTIVE' LIMIT 1";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return $row ? htmlspecialchars($row['academic_year']) : '';
}


// calendar (supervisor)
function renderAttendanceCalendar($conn, $year, $month, $ownerID) {

    $month = (int)$month; 
    $firstDay = sprintf("%04d-%02d-01", $year, $month);
    $daysInMonth = date('t', strtotime($firstDay));
    $startWeekday = date('w', strtotime($firstDay));

    $stmt = $conn->prepare("
        SELECT event_date, type, label, hour_multiplier, studentID
        FROM calendar_events
        WHERE event_date BETWEEN ? AND ? AND superID = ?
    ");
    $lastDay = date('Y-m-t', strtotime($firstDay));
    $stmt->bind_param("ssi", $firstDay, $lastDay, $ownerID);
    $stmt->execute();
    $result = $stmt->get_result();

    $events = [];
    while ($row = $result->fetch_assoc()) {
        $d = $row['event_date'];
        if (!isset($events[$d])) {
            $events[$d] = $row + ['count' => 0, 'all' => false];
        }
        if ($row['studentID'] === '') {
            $events[$d]['all'] = true;
        } else {
            $events[$d]['count']++;
        }
    }

    $today = date('Y-m-d');
    $output = '<div class="calendar-grid">';

    $weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    foreach ($weekdays as $wd) {
        $output .= "<div class='calendar-weekday'>" . e($wd) . "</div>";
    }

    for ($i = 0; $i < $startWeekday; $i++) {
        $output .= "<div class='calendar-day empty'></div>";
    }

    for ($d = 1; $d <= $daysInMonth; $d++) {
        $dateStr = sprintf("%04d-%02d-%02d", $year, $month, $d); 

        $event = $events[$dateStr] ?? null;

        $classes = ['calendar-day'];
        $badge = '';

        if ($dateStr < $today) {
            $classes[] = 'past';
        } elseif ($dateStr === $today) {
            $classes[] = 'today';
        } else {
            $classes[] = 'future';
        }

        $isWeekend = in_array(date('w', strtotime($dateStr)), [0, 6]);
        if ($isWeekend) $classes[] = 'weekend';

        if ($event) {
            $classes[] = 'has-event';
            $classes[] = 'event-' . strtolower($event['type']);

            $icon = $event['type'] === 'HOLIDAY' ? 'bx-star' : 'bx-moon';
            $multiplierText = ($event['type'] === 'HOLIDAY' && $event['hour_multiplier'] > 1)
                ? '<span class="calendar-multiplier">' . e($event['hour_multiplier']) . 'x</span>'
                : '';
            
            $scope = $event['all'] ? '' : " ({$event['count']} student" . ($event['count'] == 1 ? '' : 's') . ")";

            $badge = "<div class='calendar-event-badge'><i class='bx {$icon}'></i>" . e($event['label']) . "{$multiplierText}</div>";
        }

        $classAttr = implode(' ', $classes);
        $jsDate = json_encode($dateStr);

        $output .= "
            <div class='{$classAttr}' onclick='openDayModal({$jsDate})'>
                <span class='calendar-date-number'>{$d}</span>
                {$badge}
            </div>";
    }

    $output .= '</div>';
    return $output;
}

// predictive attendance eval
function getStudentForecast($conn, $studentID, $minDays = 14, $windowDays = 28, $graceDays = 7)
{
    $today = new DateTimeImmutable('today');
    //TODO:Chagen this to start_date end_date in the student progress
    $stmt = $conn->prepare("
        SELECT sp.required_hours,
               COALESCE(sp.completed_hours, 0) AS completed_hours,
               COALESCE(
                   o.end_date,
                   (SELECT end_date FROM ojt_settings WHERE status = 'ACTIVE' ORDER BY settingID DESC LIMIT 1)
               ) AS end_date
        FROM student_progress sp
        LEFT JOIN ojt_settings o ON o.settingID = sp.settingID
        WHERE sp.studentID = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $studentID);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    if (!$p) return null;

    $required  = (float) $p['required_hours'];
    $completed = (float) $p['completed_hours'];
    $remaining = max(0, $required - $completed);
    $endDate   = $p['end_date'] ? new DateTimeImmutable($p['end_date']) : null;

    $base = [
        'completed' => $completed,
        'required'  => $required,
        'remaining' => $remaining,
        'end_date'  => $endDate ? $endDate->format('Y-m-d') : null,
        'projected_date' => null,
        'hours_per_week' => null,
        'hours_per_day'  => null,
        'needed_per_day' => null,
        'days_late'      => null,
    ];

    if ($remaining <= 0) return ['status' => 'COMPLETED'] + $base;

    $stmt = $conn->prepare("
        SELECT MIN(log_date) AS first_log 
        FROM attendance_logs 
        WHERE studentID = ? AND status <> 'voided'
    ");
    $stmt->bind_param("s", $studentID);
    $stmt->execute();
    $firstLog = $stmt->get_result()->fetch_assoc()['first_log'] ?? null;
    if (!$firstLog) return ['status' => 'NOT_ENOUGH_DATA'] + $base;

    $first     = new DateTimeImmutable($firstLog);
    $yesterday = $today->modify('-1 day');
    $daysTracked = (int) $first->diff($yesterday)->format('%r%a') + 1;
    if ($daysTracked < $minDays) return ['status' => 'NOT_ENOUGH_DATA'] + $base;

    $windowStart = max($first, $today->modify("-{$windowDays} days"));

    $o = $conn->prepare("SELECT superID FROM student_supervisor WHERE studentID = ? AND status = 'ACTIVE' LIMIT 1");
    $o->bind_param("s", $studentID);
    $o->execute();
    $ownerID = (int) ($o->get_result()->fetch_column() ?: 0);

    $events = [];
    $stmt = $conn->prepare("
        SELECT event_date, type FROM calendar_events
        WHERE event_date >= ? AND superID IN (?, 0) AND studentID IN (?, '')
        ORDER BY (studentID <> '') ASC, superID ASC
    ");
    $ws = $windowStart->format('Y-m-d');
    $stmt->bind_param("sis", $ws, $ownerID, $studentID);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $events[$r['event_date']] = $r['type'];  
    }

    $isWorkday = function (DateTimeImmutable $d) use ($events) {
        $key = $d->format('Y-m-d');
        if (isset($events[$key])) return $events[$key] !== 'NO_WORK';
        return (int) $d->format('N') <= 5;   
    };

    $workdaysWindow = 0;
    for ($d = $windowStart; $d <= $yesterday; $d = $d->modify('+1 day')) {
        if ($isWorkday($d)) $workdaysWindow++;
    }
    if ($workdaysWindow === 0) return ['status' => 'NOT_ENOUGH_DATA'] + $base;

    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(total_hours), 0) AS hrs
        FROM attendance_logs
        WHERE studentID = ? AND status <> 'voided'
          AND log_date BETWEEN ? AND ?
    ");
    $ye = $yesterday->format('Y-m-d');
    $stmt->bind_param("sss", $studentID, $ws, $ye);
    $stmt->execute();
    $hoursWindow = (float) $stmt->get_result()->fetch_assoc()['hrs'];

    $pace = $hoursWindow / $workdaysWindow;               
    $windowLen = (int) $windowStart->diff($yesterday)->format('%a') + 1;
    $base['hours_per_day']  = round($pace, 1);
    $base['hours_per_week'] = round($hoursWindow / ($windowLen / 7), 1);

    if ($endDate) {
        $daysLeft = 0;
        for ($d = $today->modify('+1 day'); $d <= $endDate; $d = $d->modify('+1 day')) {
            if ($isWorkday($d)) $daysLeft++;
        }
        $base['needed_per_day'] = $daysLeft > 0 ? round($remaining / $daysLeft, 1) : null;
    }

    if ($pace <= 0) return ['status' => 'STALLED'] + $base;

    $acc = 0.0;
    $d = $today->modify('+1 day');
    $guard = 0;
    while ($guard < 730) {
        if ($isWorkday($d)) $acc += $pace;
        if ($acc >= $remaining) break;
        $d = $d->modify('+1 day');
        $guard++;
    }
    if ($guard >= 730) return ['status' => 'STALLED'] + $base;

    $base['projected_date'] = $d->format('Y-m-d');

    if (!$endDate) return ['status' => 'NO_DEADLINE'] + $base;

    $daysLate = (int) $endDate->diff($d)->format('%r%a');   
    $base['days_late'] = $daysLate;

    return ['status' => $daysLate > $graceDays ? 'AT_RISK' : 'ON_TRACK'] + $base;
}


// rfid hours recalculation
function roundHoursWithThreshold($totalHours, $thresholdMinutes = 30) {
    $totalMinutes = $totalHours * 60;

    $blocks = floor($totalMinutes / 30);
    $remainder = $totalMinutes - ($blocks * 30);

    if ($remainder >= $thresholdMinutes) {
        $blocks++; 
    }

    $roundedHours = ($blocks * 30) / 60;

    return $roundedHours;
}

function formatHoursMinutes($decimalHours) {
    if ($decimalHours === null || $decimalHours === '') {
        return '—';
    }

    $totalMinutes = round($decimalHours * 60);
    $hours = floor($totalMinutes / 60);
    $minutes = $totalMinutes % 60;

    if ($hours == 0 && $minutes == 0) {
        return '0m';
    }

    $parts = [];
    if ($hours > 0) {
        $parts[] = $hours . 'h';
    }
    if ($minutes > 0) {
        $parts[] = $minutes . 'm';
    }

    return implode(' ', $parts);
}

function getDailyHourCap(mysqli $conn, string $studentID): int
{
    $stmt = $conn->prepare("SELECT shift_type FROM student_progress WHERE studentID = ? LIMIT 1");
    $stmt->bind_param("s", $studentID);
    $stmt->execute();
    $shift = $stmt->get_result()->fetch_column() ?: 'FULL';

    return $shift === 'FULL'
        ? (int) getAttendanceSetting($conn, 'max_hours_per_day', 8)
        : (int) getAttendanceSetting($conn, 'max_hours_half_day', 4);
}


// manual

function renderIncompleteLogs($conn, $superID = null)
{
    $isAdmin = $superID === null;
    $cols = $isAdmin ? 7 : 5;

    $sql = "
        SELECT al.attendanceID, al.log_date, al.first_time_in, al.rfid_uid,
               al.ack_at, al.ack_time_out, al.ack_note, o.name,
               (SELECT setting_value FROM attendance_settings
                WHERE setting_key = IF(
                    (SELECT shift_type FROM student_progress
                     WHERE studentID = al.studentID LIMIT 1) = 'AM',
                    'am_time_out', 'afternoon_time_out')
               ) AS default_out
        FROM attendance_logs al
        LEFT JOIN ojtstudent o ON o.studentID = al.studentID
        WHERE al.current_state = 'INCOMPLETE'
          AND al.final_time_out IS NULL
          AND al.log_date < CURDATE()";

    if (!$isAdmin) {
        $sql .= " AND EXISTS (SELECT 1 FROM student_supervisor ss
                              WHERE ss.studentID = al.studentID
                                AND ss.superID = ? AND ss.status = 'ACTIVE')";
    }
    $sql .= " ORDER BY al.log_date DESC, al.first_time_in DESC";

    $stmt = $conn->prepare($sql);
    if (!$isAdmin) $stmt->bind_param("i", $superID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        return "<tr><td colspan='$cols' style='text-align:center;padding:15px'>No unclosed shifts</td></tr>";
    }

     $out = '';
    while ($row = $result->fetch_assoc()) {
        $id    = (int) $row['attendanceID'];
        $acked = !empty($row['ack_at']);
        $color = $acked ? '#3B82F6' : '#F59E0B';
        $label = $acked ? 'Acknowledged' : 'Pending';
        $time  = substr($acked ? $row['ack_time_out'] : ($row['default_out'] ?: '17:00'), 0, 5);

        if ($isAdmin) {
            $action = $acked
                ? "<button class='inc-count' data-id='$id' data-time='" . e($time) . "'>Count</button>
                   <button class='inc-void' data-id='$id'>Void</button>"
                : "<button class='inc-void' data-id='$id'>Void</button>";
        } else {
            $action = $acked
                ? "<span style='color:#9CA3AF;'>—</span>"
                : "<button class='inc-ack' id='inc-ack-btn' data-id='$id' data-time='" . e($time) . "'>
                       <i class='bx bx-check'></i> Acknowledge
                   </button>";
        }

        $timeOut = $acked ? date('h:i A', strtotime($row['ack_time_out'])) : '—';
        $remarks = e($row['ack_note'] ?: '—');

        $extraTime    = $isAdmin ? "<td>$timeOut</td>" : '';
        $extraRemarks = $isAdmin ? "<td>$remarks</td>" : '';

        $out .= "
        <tr class='inc-row'>
            <td><div class='student-id-cell'>#" . e($row['rfid_uid']) . "</div><small>" . e($row['name'] ?? 'Unknown') . "</small></td>
            <td>" . e(date('F d, Y', strtotime($row['log_date']))) . "</td>
            <td>" . e(date('h:i A', strtotime($row['first_time_in']))) . "</td>
            $extraTime
            <td><span class='status-pill' style='background:$color;border:1px solid $color;'>$label</span></td>
            $extraRemarks
            <td>$action</td>
        </tr>";
    }

    return $out;
}