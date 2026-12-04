// menu profile
const menuToggle = document.getElementById("menuToggle");
const profileMenu = document.getElementById("profileMenu");

const menuItems = document.querySelectorAll('.menu li');

// table body
const approvalReport = document.getElementById("approvalReportBody");
const studentProgress = document.getElementById("studentProgressBody");
const assignTask = document.getElementById("assignedTaskBody");
const activityLogBody = document.getElementById("activityLogTableBody");

// modals
const overlay = document.getElementById("overlay");

const studentChart = document.getElementById("student-progress-container"); 
const closeStudentChart = document.getElementById("closeStudentProgress");

const studentBreakdown = document.getElementById("student-breakdown-container"); 
const closeStudentBreakdown = document.getElementById("closeStudentBreakdown");

const studentFinalEvaluation = document.getElementById("student-final-evaluation"); 
const closeSFinalEvaluation = document.getElementById("closeFinalEvaluation");

const studentFinalEvaluationView = document.getElementById("final-evaluation-view"); 
const closeSFinalEvaluationView = document.getElementById("closeFinalEvaluationView");

const createTask = document.getElementById("create-task-container");
const createTaskBtn = document.getElementById("create-task-btn"); 
const closeCreateTask = document.getElementById("closeCreateTaskModal");

const createTaskNextBtn = document.getElementById("ctNextBtn");
const createTaskSubmitBtn = document.getElementById("ctSubmitBtn");

const editTaskContainer = document.getElementById("task-edit-container");
const closeEditTask = document.getElementById("closeEditTaskModal");

const viewTaskDetails = document.getElementById("task-view");
const closeViewTaskDetails = document.getElementById("closeTaskViewModal");

const studentApplicationApprove = document.getElementById("student-application-approve");

const buttons = document.querySelectorAll(".view-student-btn");
const views = {
    hours: document.getElementById("hoursView"),
    attendance: document.getElementById("attendanceView"),
    tasks: document.getElementById("tasksView")
};

// edit tasks
const descField = document.getElementById('editDescription');
const charCounter = document.getElementById('descCharCounter');

// excuse view
const attendanceExcuse = document.getElementById("attendance-excuse-container");


// layouts
const superDashboardBtn = document.getElementById("supervisor-dashboard-btn");
const superOversightBtn = document.getElementById("supervisor-oversight-btn");
const superStudentsBtn = document.getElementById("supervisor-students-btn");
const superEvaluationBtn = document.getElementById("supervisor-evaluation-btn");
const superActivityBtn = document.getElementById("supervisor-activity-btn");
const superAttendanceBtn = document.getElementById("supervisor-attendance-btn");

const superDashboard = document.getElementById("supervisor-dashboard");
const superOversight = document.getElementById("supervisor-oversight");
const superStudents = document.getElementById("supervisor-students");
const superEvaluation = document.getElementById("supervisor-evaluation");
const superActivity = document.getElementById("supervisor-activity");
const superAttendance = document.getElementById("supervisor-attendance");

// timers
let searchTimer;
let activitySearchTimer;
let assignSearchTimer;

// steps
let currentStep = 0;
let steps = ['panel-1', 'panel-2'];

// arrays
let selectedTaskStudentIDs = [];

// assign list
const studentList = document.getElementById("taskStudentList");

// settings

const accountModal = document.getElementById("account-settings-supervisor");
const changePasswordModal = document.getElementById("change-password-modal-supervisor");

const openAccountBtn = document.getElementById("openAccountSettingsBtn");
const openChangePasswordBtn = document.getElementById("openChangePasswordSupervisor");

const closeAccountBtn = document.getElementById("closeAccountModalSupervisor");
const backBtn = document.getElementById("backToAccountSettingsSupervisor");

// toggle
const toggleBtn = document.getElementById("darkModeToggle");

// current month
window.currentMonth = null;

// task swtich
const taskManage = document.getElementById("task-manage-table");
const taskSubmit = document.getElementById("task-submit-table");
// const taskSelf = document.getElementById("task-self-table");

// manual function switch

//attendance switch
const attendanceTable = document.getElementById("attendance-table");
const attendanceCalendar = document.getElementById("attendance-calendar");
const manualFunctionTable = document.getElementById("manual-functions")

const attendanceCalendarModal = document.getElementById('day-edit-container');

let ackId = null;
const ackModal = document.getElementById("acknowledge-modal");
const ackModalBtn = document.getElementById("inc-ack-btn");
const closeAckModalBtn = document.getElementById("closeAcknowledgeModal");


const allBox   = document.getElementById('allStudents');
const bodyEl   = document.getElementById('appliesBody');
const listEl   = document.getElementById('studentList');
const searchEl = document.getElementById('studentSearch');
const countEl  = document.getElementById('selectedCount');
const selected_cl = new Set();
let students = [];



// reports switch
const evaluationTable = document.getElementById("evaluation-table");
const reportsTable = document.getElementById("reports-table");
const certificateComplete = document.getElementById("certificate-complete");

let calYear = new Date().getFullYear();
let calMonth = new Date().getMonth() + 1;

// functions

// open rfid
function openRfid() {
    window.open("../Rfid/rfid_test.php", "_blank");
}

// force
document.addEventListener("DOMContentLoaded", function () {

    const force = window.forceChangePassword;

    if (force == 1) {

        const overlayWow = document.getElementById("forcePasswordOverlay");

        overlayWow.style.display = "flex";

        document.body.style.overflow = "hidden";

        document.querySelector(".sidebar").style.pointerEvents = "none";
        document.querySelector(".content").style.pointerEvents = "none";
    }
});


document.addEventListener("keydown", e => {
    if (forceChangePassword == 1 && e.key === "Escape") {
        e.preventDefault();
    }
});


// toggles
function toggleSection(header) {
    const card = header.parentElement;

    document.querySelectorAll(".info-card").forEach(c => {
        if (c !== card) c.classList.remove("active");
    });

    card.classList.toggle("active");
}

// sidebar notif
function loadSidebarNotifications() {
    fetch("functions/getPendingCounts.php", { credentials: "include" })
        .then(res => res.json())
        .then(data => {
            updateBadge("taskReviewBadge", data.pending_tasks);
        })
        .catch(err => console.error("Notification fetch failed:", err));
}

function updateBadge(elementId, count) {
    const badge = document.getElementById(elementId);
    if (!badge) return;

    if (count > 0) {
        badge.textContent = count > 99 ? "99+" : count;
        badge.style.display = "inline-flex";
    } else {
        badge.style.display = "none";
    }
}

// excuse view
function viewAttendanceExcuse(attendanceID) {
    overlay.classList.add('show');
    attendanceExcuse.classList.add('show');

    fetch('functions/getAttendanceExcuse.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'attendanceID=' + encodeURIComponent(attendanceID)
    })
    .then(res => res.text())
    .then(html => {
        document.getElementById('attendanceExcuseBody').innerHTML = html;
    });
}

function closeAttendanceExcuseModal() {
    overlay.classList.remove('show');
    attendanceExcuse.classList.remove('show');
}


// alerts
function handleAlertAction(btn) {
    const action = btn.dataset.action;
    const id = btn.dataset.id;

    if (!action) return;

    if (typeof window[action] === 'function') {
        window[action](id);
    } else {
        console.error(`Function "${action}" not found.`);
    }
}

function remindStudent(studentID, alertType, btn) {
    btn.disabled = true;
    fetch('functions/remindStudent.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ studentID, alertType })
    })
    .then(r => r.text())
    .then(txt => {
        let d;
        try { d = JSON.parse(txt); } catch (e) { d = { status: 'error', message: 'Bad response' }; }
        btn.textContent = d.status === 'ok' ? 'Reminded ✔' : (d.message || 'Failed');
        if (d.status !== 'ok') btn.disabled = false;
    })
    .catch(err => {
        btn.disabled = false;
        btn.textContent = 'Failed';
    });
}


function escalateStudent(studentID, btn) {
    if (!confirm('Escalate this student to HR?')) return;
    const original = btn.textContent;
    btn.disabled = true;
    fetch('functions/escalateStudent.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ studentID })
    })
    .then(r => r.json())
    .then(d => {
        if (d.status === 'ok') {
            btn.textContent = 'Escalated ✔';
        } else {
            showToast(d.message || 'Failed', 'error');
            btn.textContent = original;
            btn.disabled = false;
        }
    })
    .catch(() => { btn.disabled = false; btn.textContent = original; });
}

let feedLastFocus = null;

function openFeed(tab = 'alerts') {
    feedLastFocus = document.activeElement;
    switchFeedTab(tab);
    document.getElementById('feedBackdrop').classList.add('open');
    const d = document.getElementById('feedDrawer');
    d.removeAttribute('inert');
    d.classList.add('open');
    document.body.style.overflow = 'hidden';
    d.querySelector('.feed-close').focus();
}

function closeFeed() {
    const d = document.getElementById('feedDrawer');
    if (feedLastFocus) feedLastFocus.focus();   
    else document.activeElement.blur();
    d.classList.remove('open');
    d.setAttribute('inert', '');
    document.getElementById('feedBackdrop').classList.remove('open');
    document.body.style.overflow = '';
}

// function openFeed(tab = 'alerts') {
//     switchFeedTab(tab);
//     document.getElementById('feedBackdrop').classList.add('open');
//     const d = document.getElementById('feedDrawer');
//     d.classList.add('open');
//     d.setAttribute('aria-hidden', 'false');
//     document.body.style.overflow = 'hidden';
// }

// function closeFeed() {
//     document.getElementById('feedBackdrop').classList.remove('open');
//     const d = document.getElementById('feedDrawer');
//     d.classList.remove('open');
//     d.setAttribute('aria-hidden', 'true');
//     document.body.style.overflow = '';
// }

function switchFeedTab(tab) {
    document.querySelectorAll('.feed-tab').forEach(b =>
        b.classList.toggle('active', b.dataset.tab === tab));
    document.querySelectorAll('.feed-pane').forEach(p =>
        p.classList.toggle('active', p.id === 'feedPane-' + tab));
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeFeed(); });

// charts

// student view charts 
function viewStudentProgress(studentID) {
    overlay.classList.add("show");
    studentChart.classList.add("show");

    setTimeout(() => {
        loadStudentProgressChart(studentID);
        loadStudentAttendanceChart(studentID);
        loadStudentAttendanceTable(studentID);
        loadStudentTaskTable(studentID);
        }, 200);
}

function viewEvaluationBreakdown(studentID){
    overlay.classList.add("show");
    studentBreakdown.classList.add("show");
    
    setTimeout(() => {
        viewEvaluationReport(studentID);
        }, 200);
}

function toggleTasks(){
    const el = document.getElementById("taskList");
    el.classList.toggle("expanded");
}

function openFinalEvaluation(studentID){
       studentFinalEvaluation.classList.add("show");
    overlay.classList.add("show");

    const content = document.getElementById("finalEvaluationContent");

    document.getElementById("evalLoading").style.display = "block";
    document.getElementById("evaluationWrapper").style.display = "none";

    fetch("functions/getFinalEvaluation.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "studentID=" + encodeURIComponent(studentID)
    })
    .then(res => res.json())
    .then(data => {

        if (!data.success) {
            content.innerHTML = "<p>Error loading data</p>";
            return;
        }

        const student = data.student;
        const scores = data.scores;
        const tasks = data.tasks;

        document.getElementById("evalLoading").style.display = "none";
        document.getElementById("evaluationWrapper").style.display = "block";

        document.getElementById("evalAvatar").innerText =
            student.name.charAt(0).toUpperCase();

        document.getElementById("evalName").innerText = student.name;
        document.getElementById("evalID").innerText = "ID: " + student.studentID;

        document.getElementById("attendanceScore").innerText = scores.attendance + "%";
        document.getElementById("progressScore").innerText = scores.progress + "%";
        document.getElementById("taskScore").innerText = scores.tasks + "%";
        document.getElementById("finalScore").innerText = scores.final + "%";

        let taskHTML = "";

        tasks.forEach(task => {

            let color = "#9CA3AF";

            if (task.status === "APPROVED") color = "#059669";
            else if (task.status === "SUBMITTED") color = "#3B82F6";
            else if (task.status === "IN PROGRESS") color = "#F59E0B";
            else if (task.status === "REJECTED") color = "#EF4444";

            taskHTML += `
                <div class="task-mini">
                    <span>${task.title}</span>
                    <span>${task.score}%</span>
                </div>
            `;
        });

        document.getElementById("taskList").innerHTML = taskHTML;

        let final = scores.final;

        let remark = "";
        let remarkColor = "";

        if (final >= 90) {
            remark = "EXCELLENT - Recommended for certification";
            remarkColor = "#059669";
        }
        else if (final >= 80) {
            remark = "VERY GOOD - Approved";
            remarkColor = "#2563EB";
        }
        else if (final >= 70) {
            remark = "SATISFACTORY - Passed with remarks";
            remarkColor = "#F59E0B";
        }
        else if (final >= 60) {
            remark = "NEEDS IMPROVEMENT";
            remarkColor = "#F97316";
        }
        else {
            remark = "FAILED";
            remarkColor = "#DC2626";
        }

        const box = document.getElementById("recommendationBox");

        let title = "";
        let icon = "";
        let toneColor = "";
        let recommendation = "";
        let suggestions = [];
        let strengths = [];

        if (final >= 90) {

            title = "Outstanding Performance";
            icon = "🏆";
            toneColor = "#059669";

            recommendation =
                "The student has demonstrated exceptional professionalism, technical competency, and work discipline throughout the internship period.";

            strengths = [
                "Consistently completes assigned tasks with high quality",
                "Shows excellent responsibility and accountability",
                "Maintains professional communication and teamwork",
                "Demonstrates initiative and adaptability in the workplace"
            ];

            suggestions = [
                "Continue developing leadership capabilities",
                "Take on advanced technical responsibilities",
                "Mentor junior trainees when possible"
            ];
        }
        else if (final >= 80) {

            title = "Strong Performance";
            icon = "✅";
            toneColor = "#2563EB";

            recommendation =
                "The student performed very well and successfully met the internship expectations and requirements.";

            strengths = [
                "Reliable task completion",
                "Good communication and collaboration",
                "Demonstrates positive work ethics",
                "Shows willingness to learn and improve"
            ];

            suggestions = [
                "Improve confidence in decision-making",
                "Enhance problem-solving under pressure",
                "Continue refining technical proficiency"
            ];
        }
        else if (final >= 70) {

            title = "Satisfactory Performance";
            icon = "📘";
            toneColor = "#F59E0B";

            recommendation =
                "The student achieved acceptable internship performance with several areas requiring continuous improvement.";

            strengths = [
                "Completes assigned responsibilities",
                "Shows basic understanding of workflows",
                "Maintains attendance and participation"
            ];

            suggestions = [
                "Improve consistency in task execution",
                "Strengthen communication skills",
                "Develop better time management habits",
                "Increase initiative in workplace activities"
            ];
        }
        else if (final >= 60) {

            title = "Needs Improvement";
            icon = "⚠️";
            toneColor = "#F97316";

            recommendation =
                "The student requires additional supervision and improvement in several professional and technical areas.";

            strengths = [
                "Shows willingness to participate",
                "Demonstrates potential for growth"
            ];

            suggestions = [
                "Improve task completion consistency",
                "Develop stronger workplace discipline",
                "Increase engagement and communication",
                "Seek guidance proactively when difficulties arise"
            ];
        }
        else {

            title = "Performance Improvement Required";
            icon = "🚨";
            toneColor = "#DC2626";

            recommendation =
                "The student is currently below the expected internship performance standards and requires structured development support.";

            strengths = [
                "Has opportunity for professional growth",
                "Can improve with consistent guidance and mentoring"
            ];

            suggestions = [
                "Focus on attendance and punctuality",
                "Improve completion of assigned tasks",
                "Develop stronger communication habits",
                "Participate more actively in workplace responsibilities",
                "Follow supervisor feedback consistently"
            ];
        }

        box.innerHTML = `

        <div class="evaluation-summary-card">

            <div class="summary-header" style="border-left:5px solid ${toneColor}">
                <div class="summary-title">
                    <span class="summary-icon">${icon}</span>
                    <div>
                        <h3>${title}</h3>
                        <p>Supervisor Evaluation Summary</p>
                    </div>
                </div>

                <div class="summary-grade" style="background:${toneColor}">
                    ${final}%
                </div>
            </div>

            <table class="evaluation-table">

                <tr>
                    <td class="table-label">Recommendation</td>
                    <td>${recommendation}</td>
                </tr>

                <tr>
                    <td class="table-label">Key Strengths</td>
                    <td>
                        <ul>
                            ${strengths.map(item => `<li>${item}</li>`).join("")}
                        </ul>
                    </td>
                </tr>

                <tr>
                    <td class="table-label">Suggestions</td>
                    <td>
                        <ul>
                            ${suggestions.map(item => `<li>${item}</li>`).join("")}
                        </ul>
                    </td>
                </tr>

            </table>

        </div>
        `;
    })
    .catch(err => {
        console.error(err);
        content.innerHTML = "<p>Something went wrong</p>";
    });

    function bindSlider(sliderId, valueId) {
    const slider = document.getElementById(sliderId);
    const value = document.getElementById(valueId);

    if (!slider || !value) return;

        const update = () => {
            value.innerText = slider.value + "%";
        };

        slider.addEventListener("input", update);
        update();
    }

    bindSlider("ethicsRating", "ethicsValue");
    bindSlider("communicationRating", "communicationValue");
    bindSlider("initiativeRating", "initiativeValue");
    bindSlider("disciplineRating", "disciplineValue");
}

function saveFinalEvaluation(btn) {
    if (btn) btn.disabled = true;

    showToast("Saving evaluation", "loading", "Saving and sending email to the student...");

    const studentID = document.getElementById("evalID").innerText.replace("ID: ", "").trim();

    const attendance = document.getElementById("attendanceScore").innerText.replace("%", "").trim();
    const progress = document.getElementById("progressScore").innerText.replace("%", "").trim();
    const tasks = document.getElementById("taskScore").innerText.replace("%", "").trim();
    const final = document.getElementById("finalScore").innerText.replace("%", "").trim();

    const ethics = document.getElementById("ethicsRating").value;
    const communication = document.getElementById("communicationRating").value;
    const initiative = document.getElementById("initiativeRating").value;
    const discipline = document.getElementById("disciplineRating").value;

    const recommendation = document.getElementById("finalRecommendation").value;
    const remarks = document.getElementById("finalRemarks").value;

    const box = document.getElementById("recommendationBox");

    const rec_title =
        box.querySelector("h3")?.innerText || "";

    const rec_text =
        box.innerText || "";

    fetch("functions/saveFinalEvaluation.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body:
            "studentID=" + encodeURIComponent(studentID) +
            "&attendance=" + encodeURIComponent(attendance) +
            "&progress=" + encodeURIComponent(progress) +
            "&tasks=" + encodeURIComponent(tasks) +
            "&final=" + encodeURIComponent(final) +
            "&ethics=" + encodeURIComponent(ethics) +
            "&communication=" + encodeURIComponent(communication) +
            "&initiative=" + encodeURIComponent(initiative) +
            "&discipline=" + encodeURIComponent(discipline) +
            "&recommendation=" + encodeURIComponent(recommendation) +
            "&remarks=" + encodeURIComponent(remarks) +
            "&rec_title=" + encodeURIComponent(rec_title) +
            "&rec_text=" + encodeURIComponent(rec_text)
    })
     .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast("Evaluation saved", "success", "The student has been notified.");
            studentFinalEvaluation.classList.remove("show");
            overlay.classList.remove("show");
            if (typeof window.fetchReports === "function") window.fetchReports();
        } else {
            showToast("Save failed", "error", data.message || "Could not save the evaluation.");
        }
    })
    .catch(err => {
        console.error(err);
        showToast("Save failed", "error", "Please try again.");
    })
    .finally(() => {
        if (btn) btn.disabled = false;
    });
}

function viewFinalReport(studentID) {

    document.getElementById("final-evaluation-view").setAttribute("data-student-id", studentID);

     fetch("functions/getFinalReport.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "studentID=" + encodeURIComponent(studentID)
    })
    .then(res => res.json())
    .then(data => {

        if(!data.success){
            showToast("Success", "success", data.message); 
            return;
        }

        const e = data.evaluation;

        const modal = document.getElementById("final-evaluation-view");
        modal.classList.add("show");
        overlay.classList.add("show");

        document.getElementById("reportStudentName").innerText = e.student_name;
        document.getElementById("reportStudentID").innerText = e.studentID ;

        document.getElementById("reportFinalScore").innerText = e.final_score + "%";

        document.getElementById("reportAttendance").innerText = e.attendance_score + "%";
        document.getElementById("reportProgress").innerText = e.progress_score + "%";
        document.getElementById("reportTasks").innerText = e.task_score + "%";

        document.getElementById("rEthics").innerText = e.ethics_rating;
        document.getElementById("rCommunication").innerText = e.communication_rating;
        document.getElementById("rInitiative").innerText = e.initiative_rating;
        document.getElementById("rDiscipline").innerText = e.discipline_rating;

        document.getElementById("rRecommendationTitle").innerText = e.final_recommendation;
        document.getElementById("rRecommendationText").innerHTML = formatRecommendationText(cleanRecommendation(e.recommendation_text));

        document.getElementById("rRemarks").innerText = e.final_remarks;
    }).catch(err => console.error(err));
    
}

function cleanRecommendation(text) {
    return text.replace(/^[A-Z\s]+/g, "").trim();
}

function formatRecommendationText(text) {

    if (!text) return "";

    const sections = {
        recommendation: "",
        strengths: [],
        suggestions: []
    };

    let current = "";

    const lines = text.split("\n").map(l => l.trim()).filter(l => l);

    lines.forEach(line => {

        if (/recommendation/i.test(line)) {
            current = "recommendation";
            sections.recommendation = line.replace(/recommendation/i, "").trim();
        }
        else if (/strengths/i.test(line)) {
            current = "strengths";
        }
        else if (/suggestions/i.test(line)) {
            current = "suggestions";
        }
        else {
            if (current === "strengths") {
                sections.strengths.push(line);
            }
            else if (current === "suggestions") {
                sections.suggestions.push(line);
            }
            else if (current === "recommendation") {
                sections.recommendation += " " + line;
            }
        }
    });

    return `
        <div class="evaluation-summary-view">

            <div class="info-card-view">
                <div class="info-card-view-header" onclick="toggleSection(this)">
                    <h4>Recommendation</h4>
                </div>
                <div class="info-card-view-body">
                    <p>${sections.recommendation}</p>
                </div>
            </div>

            <div class="info-card-view">
                <div class="info-card-view-header" onclick="toggleSection(this)" >
                    <h4>Key Strengths</h4>
                </div>
                <div class="info-card-view-body">
                    <ul>
                        ${sections.strengths.map(s => `<li>${s}</li>`).join("")}
                    </ul>
                </div>
            </div>

            <div class="info-card-view">
                <div class="info-card-view-header" onclick="toggleSection(this)">
                    <h4>Suggestions</h4>
                </div>
                <div class="info-card-view-body">
                    <ul>
                        ${sections.suggestions.map(s => `<li>${s}</li>`).join("")}
                    </ul>
                </div>
            </div>

        </div>
    `;
}

function downloadEvaluationReport() {

    const modal = document.getElementById("final-evaluation-view");
    const studentID = modal.getAttribute("data-student-id");

    if (!studentID) {
       showToast("Student not found", "warning", "No student matches that ID.");
        return;
    }

    window.open(
        "functions/exportFinalEvaluation.php?studentID=" + encodeURIComponent(studentID),
        "_blank"
    );
}

// settings
function togglePassword(inputId, icon) {
    const input = document.getElementById(inputId);

    if (input.type === "password") {
        input.type = "text";
        icon.textContent = "Show"; 
    } else {
        input.type = "password";
        icon.textContent = "Hide";
    }
};

// toast
// function showToast(message, type = "success") {
//      const toast = document.getElementById("toast");

//     toast.innerText = message;

//     toast.style.background =
//         type === "success" ? "#28a745" :
//         type === "error" ? "#dc3545" :
//         type === "warning" ? "#ffc107" :
//         "#333";

//     toast.classList.add("show");

//     setTimeout(() => {
//         toast.classList.remove("show");
//     }, 3000);
// }

let toastTimer;

function showToast(title, type = "success", detail = "") {
    const t = document.getElementById("toast");
    t.querySelector(".toast-title").textContent = title;
    t.querySelector(".toast-detail").textContent = detail;
    t.className = "show " + type;

    clearTimeout(toastTimer);
    if (type !== "loading") {
        toastTimer = setTimeout(hideToast, 3500);
    }
}

function hideToast() {
    document.getElementById("toast").classList.remove("show");
}

// theme detector
function isDarkMode() {
    return document.body.classList.contains("dark-mode");
}

function getChartTextColor() {
    return document.body.classList.contains("dark-mode")
        ? '#e2e8f0'
        : '#000';
}

function reloadAllCharts() {

    if (window.lineChartInstance) {
        window.lineChartInstance.destroy();
    }

    if (window.pieChartInstance) {
        window.pieChartInstance.destroy();
    }

    if (window.barChartInstance) {
        window.barChartInstance.destroy();
    }

    loadTaskProgressChart();

    loadLineChart();
    loadPieChart();
}

function loadPieChart() {

    const source = document.getElementById("entrySourceSelector").value;

    fetch(`functions/getOverallAttendanceChart.php?source=${source}`, {
        credentials: "include"
    })

    .then(res => res.json())

    .then(data => {

        const ctx = document.getElementById('pieChart');

        const pieColors = data.labels.map(label => {

            if (label === "Present") return "#22c55e";
            if (label === "Late") return "#f59e0b";
            if (label === "Absent") return "#ef4444";
            if (label === "Excused") return "#3b82f6";

            return "#6b7280";
        });

        if (window.pieChartInstance) {
            window.pieChartInstance.destroy();
        }

        window.pieChartInstance = new Chart(ctx, {

            type: 'doughnut',  

            data: {

                labels: data.labels,

                datasets: [{

                    data: data.values,

                    backgroundColor: pieColors,

                    borderWidth: 0,

                    hoverOffset: 8
                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                cutout: '70%', 

                plugins: {

                    legend: {

                        position: 'bottom',

                        labels: {

                            color: getChartTextColor(),

                            usePointStyle: true,

                            pointStyle: 'circle',

                            padding: 16,

                            font: {
                                size: 13
                            }

                        }

                    },

                    tooltip: {

                        backgroundColor: '#111827',

                        titleColor: '#fff',

                        bodyColor: '#d1d5db',

                        borderColor: 'rgba(255,255,255,0.08)',

                        borderWidth: 0,

                        padding: 10

                    }

                }

            },

            plugins: [{

                    id: 'centerText',

                    beforeDraw(chart) {

                        const { width, height, ctx } = chart;

                        ctx.save();

                        const total =
                            chart.data.datasets[0].data
                            .reduce((a, b) => a + b, 0);

                        const textColor = isDarkMode() ? "#e2e8f0" : "#000";

                        ctx.font = "bold 28px sans-serif";
                        ctx.fillStyle = textColor;
                        ctx.textAlign = "center";
                        ctx.textBaseline = "middle";

                
                        ctx.fillText(total, width / 2, height / 2 - 10);

                    
                        ctx.font = "18px sans-serif";
                        ctx.fillStyle = textColor;

                        ctx.fillText("TOTAL", width / 2, height / 2 + 18);

                        ctx.restore();
                    }

                }]

        });

    })

    .catch(err => console.error("Pie chart error:", err));
}
// line chart
function populateMonthDropdown() {

    const select = document.getElementById("monthSelector");

    const months = [
        "January", "February", "March",
        "April", "May", "June",
        "July", "August", "September",
        "October", "November", "December"
    ];

    const currentDate = new Date();

    const currentMonth = currentDate.getMonth() + 1;

    const currentYear = currentDate.getFullYear();

    months.forEach((month, index) => {

        const option = document.createElement("option");

        const monthValue = String(index + 1).padStart(2, '0');

        option.value = `${currentYear}-${monthValue}`;

        option.textContent = `${month} ${currentYear}`;

        if ((index + 1) === currentMonth) {
            option.selected = true;
        }

        select.appendChild(option);

    });

}

function loadLineChart() {

    const selectedMonth =
        document.getElementById("monthSelector").value;

        window.currentMonth = selectedMonth;

    fetch(`functions/getAttendanceChart.php?month=${selectedMonth}`, {
        credentials: "include"
    })

    .then(res => res.json())

    .then(data => {

        const ctx = document.getElementById('lineChart');

        if (window.lineChartInstance) {
            window.lineChartInstance.destroy();
        }

        window.currentChartData = data;

        function pointColors(baseColor) {
            return data.labels.map((_, i) =>
                data.no_work && data.no_work[i] ? '#9CA3AF' : baseColor
            );
        }

        function pointRadii() {
            return data.labels.map((_, i) =>
                data.no_work && data.no_work[i] ? 4 : 2
            );
        }

        window.lineChartInstance = new Chart(ctx, {

            type: 'line',

            data: {

                labels: data.labels,

                datasets: [

                    {
                        label: 'Present',
                        data: data.present,
                        borderColor: '#22c55e',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        tension: 0.2,
                        pointRadius: pointRadii(),
                        pointHoverRadius: 5,
                        pointBackgroundColor: pointColors('#22c55e'),
                    },

                    {
                        label: 'Late',
                        data: data.late,
                        borderColor: '#f59e0b',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        tension: 0.2,
                        pointRadius: 2,
                        pointHoverRadius: 5
                    },

                    {
                        label: 'Excused',
                        data: data.excused,
                        borderColor: '#3b82f6',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        tension: 0.2,
                        pointRadius: 2,
                        pointHoverRadius: 5
                    },

                    {
                        label: 'Absent',
                        data: data.absent,
                        borderColor: '#ef4444',
                        backgroundColor: 'transparent',
                        borderWidth: 2,
                        tension: 0.2,
                        pointRadius: 2,
                        pointHoverRadius: 5,
                        hidden : true
                    }

                ]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                interaction: {
                    mode: 'index',
                    intersect: false
                },

                plugins: {

                    legend: {
                        position: 'top',
                        align: 'start',

                        labels: {
                            color: getChartTextColor(),
                            usePointStyle: true,
                            pointStyle: 'line',
                            padding: 16,
                            font: {
                                size: 12
                            }
                        }

                    },

                    tooltip: {
                         backgroundColor: '#111827',
                        titleColor: '#fff',
                        bodyColor: '#d1d5db',
                        borderColor: 'rgba(255,255,255,0.08)',
                        borderWidth: 1,
                        callbacks: {
                            afterTitle: function(context) {
                                const i = context[0].dataIndex;
                                return data.no_work && data.no_work[i] ? '(No-work day)' : '';
                            }
                        }
                    }

                },

                scales: {

                    x: {

                        ticks: {
                            color: isDarkMode() ? '#cbd5e1' : '#9ca3af'
                        },

                        grid: {
                            display: false
                        }

                    },

                    y: {

                        beginAtZero: true,

                        ticks: {
                            color: isDarkMode() ? '#cbd5e1' : '#9ca3af',
                            stepSize: 1
                        },

                        grid: {
                            color: isDarkMode()
                                ? 'rgba(255,255,255,0.08)'
                                : 'rgba(0,0,0,0.20)'
                        }

                    }

                },
                layout: {
                        padding: 0
                    },

            }

        });

    })

    .catch(err => console.error("Line chart error:", err));
}

function downloadAttendancePDF() {

    const superID = window.currentSuperID;
    const month = window.currentMonth || document.getElementById("monthSelector").value;

    if (!superID || !month) {
        showToast("Missing details", "error", "Supervisor or month is missing.");
        return;
    }

    const url = `functions/download_month_attendance.php?superID=${superID}&month=${month}`;

    window.open(url, "_blank");
}
// function loadLineChart() {
//     fetch("functions/getAttendanceChart.php", {credentials: "include"})
//          .then(res => res.json())
//         .then(data => {

//             const ctx = document.getElementById('lineChart');

//             if (window.lineChartInstance) {
//                 window.lineChartInstance.destroy();
//             }

//             window.lineChartInstance = new Chart(ctx, {
//                 type: 'line',
//                 data: {
//                     labels: data.labels,
//                     datasets: [
//                         {
//                             label: 'Present',
//                             data: data.present,
//                             borderColor: '#22c55e',
//                             backgroundColor: 'rgba(34, 197, 94, 0.2)',
//                             fill: true
//                         },
//                         {
//                             label: 'Late',
//                             data: data.late,
//                             borderColor: '#f59e0b',
//                             backgroundColor: 'rgba(245, 158, 11, 0.2)',
//                             fill: true
//                         },
//                         {
//                             label: 'Absent',
//                             data: data.absent,
//                             borderColor: '#ef4444',
//                             backgroundColor: 'rgba(239, 68, 68, 0.2)',
//                             fill: true
//                         }
//                     ]
//                 },
//                 options: {
//                     responsive: true,
//                     interaction : {
//                         mode :'index',
//                         intersect : false
//                     },
//                     plugins: {
//                         legend: {
//                             position: 'bottom'
//                         }
//                     },
//                     scales: {
//                         y: {
//                             beginAtZero: true
//                         }
//                     }
//                 }
//             });

//         })
//         .catch(err => console.error("Line chart error:", err));

// }

function loadTaskProgressChart() {
    fetch("functions/getTaskChart.php", { credentials: "include" })
        .then(res => res.json())
        .then(data => {

            const ctx = document.getElementById('barChart');

            if (window.barChartInstance) {
                window.barChartInstance.destroy();
            }

            window.barChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Task Completion %',
                        data: data.progress,

                        backgroundColor: data.progress.map(value => {
                            if (value >= 80) return '#22c55e';
                            if (value >= 50) return '#f59e0b';
                            return '#ef4444';
                        }),

                        borderRadius: 10,
                        barThickness: 18
                    }]
                },
                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    interaction: {
                        mode: 'index',
                        intersect: false
                    },

                    plugins: {

                        legend: {
                            display: false
                        },

                        tooltip: {

                            backgroundColor: '#111827',
                            titleColor: '#fff',
                            bodyColor: '#d1d5db',

                            callbacks: {
                                label: function(context) {
                                    return context.raw + "%";
                                }
                            }
                        }

                    },

                    scales: {

                        x: {

                            ticks: {
                                color: '#9ca3af',
                                font: {
                                    size: 11
                                },
                                callback: function(value, index) {
                                const label = this.getLabelForValue(value);
                                const maxLength = 10;
                                return label.length > maxLength 
                                    ? label.substring(0, maxLength) + '…' 
                                    : label;
                            },
                            maxRotation: 45, 
                            minRotation: 45
                            },

                            grid: {
                                display: false
                            }

                        },
                        

                        y: {

                            beginAtZero: true,
                            max: 100,

                            ticks: {
                                color: '#9ca3af',
                                callback: value => value + "%"
                            },

                            grid: {
                                color: 'rgba(0,0,0,0.20)'
                            }

                        }

                    }

                }
            });

        })
        .catch(err => console.error("Progress chart error:", err));
}

function loadStudentProgressChart(studentID) {

    fetch("functions/getStudentProgress.php?studentID=" + studentID, {credentials: "include"})
        .then(res => res.json())
        .then(data => {

            const ctx = document.getElementById('progressChart');

            if (!ctx) {
                console.error("Canvas not found");
                return;
            }

            if (window.progressChartInstance) {
                window.progressChartInstance.destroy();
            }

            window.progressChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Completed Hours', 'Remaining Hours'],
                    datasets: [{
                        label: 'OJT Progress',
                        data: [data.completed ?? 0, data.remaining ?? 0],
                        backgroundColor: ['#059669', '#2563EB']
                    }]
                },
                 options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });

        })
        .catch(err => console.error("Progress chart error:", err));
}

function loadStudentAttendanceChart(studentID) {

    fetch("functions/getStudentAttendance.php?studentID=" + studentID, {credentials: "include"})
        .then(res => res.json())
        .then(data => {

            const ctx = document.getElementById('attendanceChart');

            if (!ctx) {
                console.error("Canvas not found");
                return;
            }

            if (window.attendanceChartInstance) {
                window.attendanceChartInstance.destroy();
            }

            window.attendanceChartInstance = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Present', 'Late', 'Absent', 'Excused'],
                    datasets: [{
                        data: [
                            data.present ?? 0,
                            data.late ?? 0,
                            data.absent ?? 0,
                            data.excused ?? 0
                        ],
                        backgroundColor: [
                            '#16a34a',
                            '#f59e0b',
                            '#ef4444',
                            '#3b82f6'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

        })
        .catch(err => console.error("Attendance chart error:", err));
}

function loadStudentAttendanceTable(studentID) {

    fetch("functions/getStudentAttendanceTable.php?studentID=" + studentID, {credentials: "include"})
        .then(res => res.text())
        .then(data => {
            document.getElementById("attendanceReportBody").innerHTML = data;
        })
        .catch(err => console.error("Table load error:", err));
}

function loadStudentTaskTable(studentID) {

    fetch("functions/getStudentTaskTable.php?studentID=" + studentID, {credentials: "include"})
        .then(res => res.text())
        .then(data => {
            document.getElementById("assignedStudentTaskBody").innerHTML = data;
        })
        .catch(err => console.error("Table load error:", err));
}

function getRemarkClass(remark) {
    switch (remark) {
        case "EXCELLENT":
            return "excellent";
        case "VERY GOOD":
            return "very-good";
        case "SATISFACTORY":
            return "satisfactory";
        case "NEEDS IMPROVEMENT":
        case "FAILED":
            return "needs-improvement";
        default:
            return "";
    }
}

// quick actions
function openCreateTask(){
    createTask.classList.add("show");
    overlay.classList.add("show");
}


function viewEvaluationReport(studentID) {

    fetch("functions/getStudentEvaluationReport.php?studentID=" + studentID, {credentials: "include"})
        .then(res => res.json())
        .then(data => {

            document.getElementById("reportSummary").innerHTML = `
                <div class="report-card">

                    <h2><i class="bi bi-bar-chart-fill"></i> Student Evaluation Report</h2>

                    <div class="eval-grid">

                        <div class="eval-box blue">
                            <h3>Attendance</h3>
                            <p><b>${data.attendance.score}%</b></p>
                            <small>
                                Present: ${data.attendance.present} |
                                Late: ${data.attendance.late} |
                                Absent: ${data.attendance.absent} |
                                Excused: ${data.attendance.excused}
                            </small>
                        </div>

                        <div class="eval-box green">
                            <h3>Progress</h3>
                            <p><b>${data.progress.score.toFixed(2)}%</b></p>
                            <small>
                                ${data.progress.completed ?? 0} / ${data.progress.required} hours
                            </small>
                        </div>

                        <div class="eval-box orange">
                            <h3>Tasks</h3>
                            <p><b>${data.tasks.score.toFixed(2)}%</b></p>
                            <small>
                                Approved: ${data.tasks.approved} |
                                Submitted: ${data.tasks.submitted} |
                                In Progress: ${data.tasks.in_progress}
                            </small>
                        </div>

                    </div>

                    <hr>

                    <div class="final-grade">
                        <h2>Final Grade: ${data.final_grade}%</h2>
                      <h3 class="remarks ${getRemarkClass(data.remarks)}">
                            ${data.remarks}
                        </h3>
                    </div>

                </div>
            `;
        });
}

function previewTask(taskID) {

    overlay.classList.add("show");
    studentApplicationApprove.classList.add("show");

    studentApplicationApprove.innerHTML = '';

    fetch("functions/getTaskApproveData.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "taskID=" + encodeURIComponent(taskID)
    })
    .then(res => res.text())
    .then(data => {
        studentApplicationApprove.innerHTML = data;
        reloadApprovalReportTable();
    });
}

function updateTaskStatus(taskID, status) {

    const feedback = document.getElementById("supervisorFeedback")?.value.trim() || "";
    
    if (status === "REJECTED" && !feedback) {
        showToast("Feedback required", "warning", "Add supervisor feedback before rejecting the task.");
        return;
    }

    fetch("functions/updateTaskStatus.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "taskID=" + encodeURIComponent(taskID) +
              "&status=" + encodeURIComponent(status) +
              "&supervisor_feedback=" + encodeURIComponent(feedback)
              
    })
    .then(async res => {

    const text = await res.text();

    return JSON.parse(text);
})
    .then(data => {
        
        showToast("Success", "success", data.message); 

        if (data.status === "success") {
            overlay.classList.remove("show");
            studentApplicationApprove.classList.remove("show");
            reloadAllCharts();
            reloadApprovalReportTable();
            loadSidebarNotifications();

            if(status === "REJECTED"){
                showToast("Task Rejected!.", "warning");
            }else{
                showToast("Task approved successfully.", "success");
            }
        
        }
    }).catch(err => {
        console.error(err);
        showToast("Something went wrong", "error", "Please try again.");  
    });
}

// function previewImage(src) {

//     const modal = document.getElementById("imagePreviewModal");
//     const img = document.getElementById("previewImg");

//     const files = src.split(",");

//     const cleanSrc = files[0].trim();

//     img.src = cleanSrc;
//     modal.style.display = "flex";
// }

// preview Imgae



function previewFile(src) {

    const modal = document.getElementById("imagePreviewModal");
    const container = document.getElementById("previewContainer");

    const cleanSrc = src.trim();
    const safeSrc = encodeURI(cleanSrc);

    const extension = cleanSrc.split('.').pop().toLowerCase();

    container.innerHTML = "";

    if (["jpg", "jpeg", "png", "gif", "webp"].includes(extension)) {

        container.innerHTML = `
           <img src="${safeSrc}" style="max-width:100%; max-height:85vh; border-radius:10px; object-fit:contain;">
        `;

    } 
    else if (extension === "pdf") {

        container.innerHTML = `
            <iframe src="${safeSrc}" 
    style="width:100%;height:80vh;border:none;border-radius:10px;"></iframe>

<p style="margin-top:10px; color:#cbd5e1; font-size:13px;">
    If the PDF doesn't load,
    <a href="${safeSrc}" target="_blank">Click here to open file</a>
</p>
        `;

    } 
    else {

        container.innerHTML = `
                <div style="display:flex; flex-direction:column; gap:10px; align-items:center;">
                    <img src="${safeSrc}" style="max-width:100%; max-height:85vh; border-radius:10px; object-fit:contain;">

                    <a href="${safeSrc}" download 
                    style="
                            text-decoration:none;
                            padding:10px 14px;
                            background:rgba(34,197,94,0.15);
                            color:#22c55e;
                            border-radius:8px;
                            font-weight:600;
                            border:1px solid rgba(34,197,94,0.3);
                    ">
                        Download Image
                    </a>
                </div>
            `;
    }

    modal.style.display = "flex";
}

function previewImage(src) {
    previewFile(src);
}

document.getElementById("closeImagePreview").addEventListener("click", function () {
    document.getElementById("imagePreviewModal").style.display = "none";
});

document.getElementById("imagePreviewModal").addEventListener("click", function (e) {
    if (e.target.id === "imagePreviewModal") {
        this.style.display = "none";
    }
});

// view task
function viewTask(taskID) {
    overlay.classList.add("show");
    viewTaskDetails.classList.add("show");

    fetch("functions/getTaskDetailsFinished.php?taskID=" + taskID, {credentials: "include"})
        .then(res => res.json())
        .then(data => {

            const fileBtn = document.getElementById("viewUploadedFileBtn");
            const fileStatus = document.getElementById("uploadedFileStatus");

            if (data.submission_file) {
                const files = data.submission_file.split(",");
                const firstFile = files[0].trim();

                const filePath = "../../uploads/student_tasks/" +
                    data.studentID + "/" + firstFile;

                fileBtn.dataset.file = filePath;
                fileBtn.style.display = "inline-block";

                fileStatus.innerText = "Uploaded";
                fileStatus.className = "status-badge success";
            } else {
                fileBtn.style.display = "none";

                fileStatus.innerText = "No File Uploaded";
                fileStatus.className = "status-badge missing";
            }

            document.getElementById("modalTaskTitle").innerText = data.title;
            document.getElementById("modalTaskDesc").innerText = data.description;
            document.getElementById("modalTaskStatus").innerText = data.status;
            document.getElementById("modalTaskDue").innerText = data.due_date;

            document.getElementById("modalTaskDueStrip").innerText = data.due_date;
            document.getElementById("modalTaskStatusStrip").innerText = data.status;
            document.getElementById("modalTaskStatusStrip").className = "status-badge " + (data.status || '').toLowerCase();

            document.getElementById("modalTaskCompleted").innerText =
                data.completed_at ? data.completed_at : "Not completed yet";

            document.getElementById("modalTaskProgress").innerText =
                data.progress + "%";

            const warningBox = document.getElementById("taskDeadlineWarning");
            const warningText = document.getElementById("taskDeadlineWarningText");

            warningBox.style.display = "none";
            warningBox.className = "task-deadline-warning";

            if (data.due_date) {

                const today = new Date();
                const dueDate = new Date(data.due_date);

                today.setHours(0,0,0,0);
                dueDate.setHours(0,0,0,0);

                const diffTime = dueDate - today;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

                const taskStatus = data.status;

                if (taskStatus !== "APPROVED" && taskStatus !== "REJECTED") {

                    if (diffDays < 0) {

                        warningBox.style.display = "flex";
                        warningBox.classList.add("danger");

                        warningText.innerHTML =
                            "⚠ This task is overdue.";

                    }
                    else if (diffDays <= 2) {

                        warningBox.style.display = "flex";
                        warningBox.classList.add("danger");

                        warningText.innerHTML =
                            "⚠ This task is nearing its deadline. Due in " +
                            diffDays + " day(s).";

                    }
                    else if (diffDays <= 5) {

                        warningBox.style.display = "flex";
                        warningBox.classList.add("warning");

                        warningText.innerHTML =
                            " This task is close to its due date.";

                    }
                }

                if(taskStatus === "APPROVED"){
                     warningBox.style.display = "flex";
                    warningBox.classList.add("success");

                    warningText.innerHTML =
                        "This task is approved.";
                }

                if(taskStatus === "REJECTED"){
                    warningBox.style.display = "flex";
                    warningBox.classList.add("danger");

                    warningText.innerHTML =
                        "This task is rejected.";
                }
            }

            document.getElementById("modalStudentNote").innerText =
                data.student_note ? data.student_note : "No student note provided";

            document.getElementById("modalSupervisorFeedback").innerText =
                data.supervisor_feedback ? data.supervisor_feedback : "No supervisor feedback";

            document.getElementById("studentNoteSection").style.display = "block";
            document.getElementById("supervisorFeedbackSection").style.display = "block";
        });
}


function todayStr() {
    const d = new Date();
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().split("T")[0];
}

// edit tasks
function editTask(taskID) {

    fetch("functions/getTaskDetails.php?taskID=" + taskID, {credentials: "include"})
        .then(res => res.json())
        .then(data => {

            const dueInput = document.getElementById("editDueDate");
            const today = todayStr();

            dueInput.value = data.due_date;
            document.getElementById("editTaskID").value = data.taskID;
            document.getElementById("editTitle").value = data.title;
            document.getElementById("editDescription").value = data.description;
            dueInput.min = data.due_date < today ? data.due_date : today;
        
            // document.getElementById("editPriority").value = data.priority;

            const priorityRadio = document.getElementById("priority" + capitalize(data.priority));
            if (priorityRadio) {
                priorityRadio.checked = true;
            }

            document.getElementById("editDescription").dispatchEvent(new Event('input'));

            overlay.classList.add("show");
            editTaskContainer.classList.add("show");
        });
}

function capitalize(str) {
    if (!str) return '';
    return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase();
}

// delete task
function deleteTask(taskID) {
const modal = document.getElementById("deleteModal");

modal.classList.add("show");
overlay.classList.add("show");

document.getElementById("cancelDeleteBtn").onclick = () => {
    const modal = document.getElementById("deleteModal");

      modal.classList.remove("show");
      overlay.classList.remove("show");
};

document.getElementById("confirmDeleteBtn").onclick = () => {

    if (!taskID) return;

    const formData = new FormData();
    formData.append("taskID", taskID);

    fetch("functions/deleteTask.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.json())
    .then(data => {

       showToast(data.status === "success" ? "Success" : "Error", data.status, data.message);

        if (data.status === "success") {
        reloadTaskTable();
    }
    });

    modal.classList.remove("show");
    overlay.classList.remove("show");
};

    // if (!confirm("Are you sure you want to delete this task?")) {
    //     return;
    // }

    // const formData = new FormData();
    // formData.append("taskID", taskID);

    // fetch("functions/deleteTask.php", {
    //     method: "POST",
    //     body: formData
    // })
    // .then(res => res.json())
    // .then(data => {
    //     showToast(data.message, "success");

    //     if (data.status === "success") {
    //         location.reload();
    //     }
    // });
}

// task table reload
function reloadTaskTable() {

    const formData = new FormData();

    formData.append(
        "search",
        document.getElementById("assignedTaskSearch").value
    );

    formData.append(
        "status",
        document.getElementById("taskStatusFilter").value
    );

    formData.append(
        "priority",
        document.getElementById("taskPriorityFilter").value
    );


    formData.append(
        "deadline",
        document.getElementById("dateDeadline").value
    );

    fetch("functions/searchTask.php", {
        method: "POST",
        body: formData
    })
    .then(res => res.text())
    .then(html => {
        document.getElementById("assignedTaskBody").innerHTML = html;
    });
}

// approval table task reload

function reloadApprovalReportTable() {

    // const search = document.getElementById("reportApprovalSearch")?.value || "";

     const formData = new FormData();

     formData.append(
        "search",
        document.getElementById("reportApprovalSearch").value
    );

    fetch("functions/searchApprovalReport.php", {
        method: "POST",
        headers: {
            "Content-Type":
                "application/x-www-form-urlencoded"
        },
        body: formData
    })
    .then(res => res.text())
    .then(html => {
        document.getElementById("approvalReportBody").innerHTML = html;
    });
}

function closeTaskModal(){
    studentApplicationApprove.classList.remove("show");
    overlay.classList.remove("show");
}

closeViewTaskDetails.addEventListener("click", () => {
    overlay.classList.remove("show");
    viewTaskDetails.classList.remove("show");
});

// task switch
function setActiveTab(tabName) {

    document.querySelectorAll(".tab-btn").forEach(btn => {

        btn.classList.toggle(
            "active",
            btn.dataset.tab === tabName
        );
    });
}
function showManageTable() {

    taskSubmit.classList.remove("show");
    // taskSelf.classList.remove("show");
    taskManage.classList.add("show");

    setActiveTab("manage");
}

function showSubmittedTable() {

    taskManage.classList.remove("show");
    // taskSelf.classList.remove("show");
    taskSubmit.classList.add("show");

    setActiveTab("submitted");
}

function showSelfTable() {

    taskManage.classList.remove("show");
    taskSubmit.classList.remove("show");
    // taskSelf.classList.add("show");

    setActiveTab("self");
}


function showAttendanceTable() {
    attendanceCalendar.classList.remove("show");
    manualFunctionTable.classList.remove("show");
    attendanceTable.classList.add("show");

    setActiveTab("attendance");
    
}

function showAttendanceCalendar() {
    attendanceTable.classList.remove("show");
    manualFunctionTable.classList.remove("show");
    attendanceCalendar.classList.add("show");

    document.querySelectorAll('.tab-btn[data-tab]').forEach(b => b.classList.remove('active'));
    document.querySelector('[data-tab="calendar"]').classList.add('active');
    loadCalendar();
    loadStudents();

    setActiveTab("calendar");
}

function showManualFunctions() {
    attendanceTable.classList.remove("show");
    attendanceCalendar.classList.remove("show");
    manualFunctionTable.classList.add("show");


    document.querySelectorAll('.tab-btn[data-tab]').forEach(b => b.classList.remove('active'));
    document.querySelector('[data-tab="manual"]').classList.add('active');
    loadIncompleteLogs();

    setActiveTab("manual");
}


// calendar

function loadCalendar() {
    document.getElementById('calMonthLabel').textContent =
        new Date(calYear, calMonth - 1).toLocaleString('default', { month: 'long', year: 'numeric' });

    fetch('functions/getCalendarMonth.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `year=${calYear}&month=${calMonth}`
    })
    .then(res => res.text())
    .then(html => {
        document.getElementById('calendarBody').innerHTML = html;
    });
}

function openDayModal(dateStr) {

    const today = new Date().toISOString().split('T')[0]; 
    if (dateStr < today) {
        return; 
    }

    document.getElementById('dayEditDate').value = dateStr;
    document.getElementById('dayEditDateLabel').textContent = new Date(dateStr).toLocaleDateString('default', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });

    fetch('functions/getDayEvent.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'date=' + encodeURIComponent(dateStr)
    })
    .then(res => res.json())
    .then(data => {
        document.getElementById('dayEditLabel').value = data.label || '';
        document.getElementById('dayEditMultiplier').value = data.hour_multiplier || '1.0';

        selected_cl.clear();
        (data.students || []).forEach(id => selected_cl.add(String(id)));
        allBox.checked = selected_cl.size === 0;
        searchEl.value = '';
        renderStudents();
        updateState();

        const type = data.type || 'WORKDAY';
        document.getElementById('type' + type.charAt(0) + type.slice(1).toLowerCase().replace('_w', 'W')).checked = true;

        toggleMultiplierField(type);

        overlay.classList.add('show');
        attendanceCalendarModal.classList.add('show');
    });
}

function loadStudents() {
    fetch('functions/getMyStudents.php')
        .then(res => res.json())
        .then(list => {
            students = list.map(s => ({ id: String(s.studentID), name: s.name }));
            renderStudents();
        });
}

function closeDayModal() {
    overlay.classList.remove('show');
    attendanceCalendarModal.classList.remove('show');
}

function toggleMultiplierField(type) {
    document.getElementById('multiplierGroup').style.display = type === 'HOLIDAY' ? 'block' : 'none';
}

function esc(str) {
    return String(str ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
}

function renderStudents() {
    const q = searchEl.value.trim().toLowerCase();
    const rows = students.filter(s => s.name.toLowerCase().includes(q));

    listEl.innerHTML = rows.length
        ? rows.map(s => `
            <label class="student-row ${selected_cl.has(s.id) ? 'selected' : ''}">
                <input type="checkbox" value="${esc(s.id)}" ${selected_cl.has(s.id) ? 'checked' : ''}>
                <span class="student-name">${esc(s.name)}</span>
            </label>`).join('')
        : '<div class="student-empty">No students found</div>';
}

function updateState() {
    const all = allBox.checked;
    bodyEl.classList.toggle('is-disabled', all);
    countEl.textContent = all ? 'Everyone' : `${selected_cl.size} selected`;
}

listEl.addEventListener('change', e => {
    const id = e.target.value;
    e.target.checked ? selected_cl.add(id) : selected_cl.delete(id);
    e.target.closest('.student-row').classList.toggle('selected', e.target.checked);
    updateState();
});

allBox.addEventListener('change', updateState);
searchEl.addEventListener('input', renderStudents);

document.getElementById('clearStudents').addEventListener('click', () => {
    selected_cl.clear();
    renderStudents();
    updateState();
});

// document.getElementById('dayEditForm').addEventListener('submit', function (e) {
//     e.preventDefault();

//     const date = document.getElementById('dayEditDate').value;
//     const type = document.querySelector('input[name="dayType"]:checked').value;
//     const label = document.getElementById('dayEditLabel').value;
//     const multiplier = document.getElementById('dayEditMultiplier').value;

//     fetch('functions/saveDayEvent.php', {
//         method: 'POST',
//         headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
//         body: `date=${encodeURIComponent(date)}&type=${type}&label=${encodeURIComponent(label)}&multiplier=${multiplier}`
//     })
//     .then(res => res.json())
//     .then(data => {
//         showToast("Updated Calendar.", "success");
//         closeDayModal();
//         loadCalendar();
//     });
// });


document.getElementById('dayEditForm').addEventListener('submit', function (e) {
    e.preventDefault();

    const date = document.getElementById('dayEditDate').value;
    const type = document.querySelector('input[name="dayType"]:checked').value;
    const label = document.getElementById('dayEditLabel').value;
    const multiplier = document.getElementById('dayEditMultiplier').value;

    // const students = [...document.querySelectorAll('input[name="students[]"]:checked')].map(c => c.value);

    const studentIds = allBox.checked ? [] : [...selected_cl];

    if (!allBox.checked && studentIds.length === 0) {
        showToast("Select at least one student.", "error");
        return;
    }

    const params = new URLSearchParams({ date, type, label, multiplier });
    studentIds.forEach(s => params.append('students[]', s));

    if (!allBox.checked && students.length === 0) {
        showToast("Select at least one student.", "error");
        return;
    }

    fetch('functions/saveDayEvent.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    })
    .then(res => res.json())
    .then(data => {
        if (data.status !== 'success') {
            showToast(data.message || "Failed to save.", "error");
            return;
        }
        showToast("Updated Calendar.", "success");
        closeDayModal();
        loadCalendar();
       
    });
});

document.getElementById('clearDayBtn').addEventListener('click', () => {
    const date = document.getElementById('dayEditDate').value;

    fetch('functions/deleteDayEvent.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'date=' + encodeURIComponent(date)
    })
    .then(() => {
        showToast("Removed event.", "success");
        closeDayModal();
        loadCalendar();
    });
});


document.querySelectorAll('input[name="dayType"]').forEach(radio => {
    radio.addEventListener('change', (e) => toggleMultiplierField(e.target.value));
});

document.getElementById('calPrevBtn').addEventListener('click', () => {
    calMonth--;
    if (calMonth < 1) { calMonth = 12; calYear--; }
    loadCalendar();
});


document.getElementById('calNextBtn').addEventListener('click', () => {
    calMonth++;
    if (calMonth > 12) { calMonth = 1; calYear++; }
    loadCalendar();
});



// manual

function loadIncompleteLogs() {
    const body = document.getElementById("manualFunctionBody");
    if (!body || body.contains(document.activeElement)) return;

    fetch("functions/getIncompleteData.php")
        .then(res => res.text())
        .then(html => { body.innerHTML = html; })
        .catch(err => console.error("Incomplete logs fetch error:", err));
}

function confirmAction(title, text, danger = false) {
    return new Promise(resolve => {
        const modal = document.getElementById("confirmModal");
        const ok = document.getElementById("confirmOk");
        const cancel = document.getElementById("confirmCancel");

        document.getElementById("confirmTitle").textContent = title;
        document.getElementById("confirmText").textContent = text;
        ok.classList.toggle("danger", danger);
        modal.classList.add("show");

        const close = result => {
            modal.classList.remove("show");
            ok.onclick = cancel.onclick = null;
            resolve(result);
        };
        ok.onclick = () => close(true);
        cancel.onclick = () => close(false);
    });
}

function resolveLog(id, action, timeOut, note) {
    const body = new URLSearchParams({ attendanceID: id, action });
    if (timeOut) body.append("time_out", timeOut);
    if (note) body.append("note", note);

    return fetch("functions/getIncompleteStudentLogs.php", { method: "POST", body })
        .then(r => r.json())
        .then(res => {
            showToast(res.message, res.success)
            if (res.success) loadIncompleteLogs(true);
            overlay.classList.remove("show");
        })
        .catch(err => {
            console.error(err);
            showToast("Request failed.", "error");
        });
}


document.addEventListener("click", e => {
    const btn = e.target.closest(".inc-ack");
    if (!btn) return;

    ackId = btn.dataset.id;
    document.getElementById("ackTime").value = btn.dataset.time;
    document.getElementById("ackNote").value = "";
    ackModal.classList.add("show");
    overlay.classList.add("show");
});

document.getElementById("ackCancel").onclick = () => ackModal.classList.remove("show");

document.getElementById("ackSave").onclick = () => {
    const time = document.getElementById("ackTime").value;
    const note = document.getElementById("ackNote").value;
    ackModal.classList.remove("show");
    ackModal.classList.remove("show");
    resolveLog(ackId, "acknowledge", time, note);
};

ackModalBtn.addEventListener("click", () => {
    overlay.classList.add("show");

    ackModal.classList.add("show");
});

closeAckModalBtn.addEventListener("click", () => {
    overlay.classList.remove("show");

    ackModal.classList.remove("show");

})




// reports switcher

// function showEvaluation(){
//     evaluationTable.classList.remove("show");
//     // certificateComplete.classList.remove("show");
//     evaluationTable.classList.add("show");

//     document.querySelectorAll('.tab-btn[data-tab]').forEach(b => b.classList.remove('active'));
//     document.querySelector('[data-tab="evaluation"]').classList.add('active');

//     setActiveTab("evaluation");
// }

// function showReports(){
//     evaluationTable.classList.remove("show");
//     // certificateComplete.classList.remove("show");
//     reportsTable.classList.add("show");

//     document.querySelectorAll('.tab-btn[data-tab]').forEach(b => b.classList.remove('active'));
//     document.querySelector('[data-tab="reports"]').classList.add('active');

//     setActiveTab("reports");
// }

// function showCompletion(){
//     reportsTable.classList.remove("show");
//     evaluationTable.classList.remove("show");
//     // certificateComplete.classList.add("show");

//     document.querySelectorAll('.tab-btn[data-tab]').forEach(b => b.classList.remove('active'));
//     document.querySelector('[data-tab="completion"]').classList.add('active');

//     setActiveTab("completion");
// }



// profile menu
menuToggle.addEventListener("click", (e) => {
    e.stopPropagation();
    profileMenu.hidden = !profileMenu.hidden;
});

document.addEventListener("click", (e) => {
    if (!menuToggle.contains(e.target) && !profileMenu.contains(e.target)) {
        profileMenu.hidden = true;
    }
});

menuItems.forEach(item => {
    item.addEventListener('click', () => {

        menuItems.forEach(li => li.classList.remove('active'));

        item.classList.add('active');

    });
});

// layouts

superDashboardBtn.addEventListener("click", () => {
    superDashboard.style.display = "block";

    superOversight.style.display = "none";
     superStudents.style.display = "none";
     superEvaluation.style.display = "none";
     superActivity.style.display = "none";
     superAttendance.style.display = "none";
});

superOversightBtn.addEventListener("click", () => {
    superOversight.style.display = "block";

    superDashboard.style.display = "none";
    superStudents.style.display = "none";
    superEvaluation.style.display = "none";
    superActivity.style.display = "none";
    superAttendance.style.display = "none";

});

superStudentsBtn.addEventListener("click", () => {
    superStudents.style.display = "block";

    superDashboard.style.display = "none";
    superOversight.style.display = "none";
    superActivity.style.display = "none";
    superEvaluation.style.display = "none";
    superAttendance.style.display = "none";
});

superEvaluationBtn.addEventListener("click", () => {
    superEvaluation.style.display = "block";
    
    superStudents.style.display = "none";
    superDashboard.style.display = "none";
    superActivity.style.display = "none";
    superOversight.style.display = "none";
    superAttendance.style.display = "none";
    
});

superActivityBtn.addEventListener("click", () => {
    superActivity.style.display = "block";
    
    superEvaluation.style.display = "none";
    superStudents.style.display = "none";
    superDashboard.style.display = "none";
    superOversight.style.display = "none";
    superAttendance.style.display = "none";
    
});

superAttendanceBtn.addEventListener("click", () => {
    superAttendance.style.display = "block";
    
    superEvaluation.style.display = "none";
    superStudents.style.display = "none";
    superDashboard.style.display = "none";
    superOversight.style.display = "none";
    superActivity.style.display = "none";
});

// search tables
document.getElementById("reportApprovalSearch").addEventListener("keyup", function () {
    clearTimeout(searchTimer);

    let value = this.value;

    searchTimer = setTimeout(() => {

        approvalReport.classList.add("fade-out");

        fetch("functions/searchApprovalReport.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "search=" + encodeURIComponent(value)
        })
        .then(res => res.text())
        .then(data => {
            setTimeout(() => {
                approvalReport.innerHTML = data;

                approvalReport.classList.remove("fade-out");
                approvalReport.classList.add("fade-in");

                setTimeout(() => {
                    approvalReport.classList.remove("fade-in");
                }, 200);

            }, 200);
        });

    }, 300);
});

document.getElementById("studentProcessSearch").addEventListener("keyup", function () {
    clearTimeout(searchTimer);

    let value = this.value;

    searchTimer = setTimeout(() => {

        studentProgress.classList.add("fade-out");

        fetch("functions/searchStudentProgress.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "search=" + encodeURIComponent(value)
        })
        .then(res => res.text())
        .then(data => {
            setTimeout(() => {
                studentProgress.innerHTML = data;

                studentProgress.classList.remove("fade-out");
                studentProgress.classList.add("fade-in");

                setTimeout(() => {
                    studentProgress.classList.remove("fade-in");
                }, 200);

            }, 200);
        });

    }, 300);
});

// tasks
document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("assignedTaskSearch");
    const statusFilter = document.getElementById("taskStatusFilter");
    const deadlineDate = document.getElementById("dateDeadline");
    const priorityFilter = document.getElementById("taskPriorityFilter");  
    const tableBody = document.getElementById("assignedTaskBody");

    if (!searchInput || !statusFilter || !tableBody || !deadlineDate) return;

    let timer;

    function fetchLogs() {

        const search = searchInput.value;
        const status = statusFilter.value.toUpperCase();
        const deadline = deadlineDate.value;
        const priority = priorityFilter.value;

        fetch("functions/searchTask.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body:
                "search=" + encodeURIComponent(search) +
                "&status=" + encodeURIComponent(status) +
                "&deadline=" + encodeURIComponent(deadline) + 
                "&priority=" + encodeURIComponent(priority)
              
        })
        .then(res => res.text())
        .then(data => {
            tableBody.innerHTML = data;
        });
    }

    searchInput.addEventListener("keyup", function () {
        clearTimeout(timer);
        timer = setTimeout(fetchLogs, 300);
    });

    statusFilter.addEventListener("change", fetchLogs);
    deadlineDate.addEventListener("change", fetchLogs);
    priorityFilter.addEventListener("change", fetchLogs);

    fetchLogs();
});


document.addEventListener('click', function (e) {
  const btn = e.target.closest('.tab-btn');
    if (!btn) return;

    const taskView = btn.closest('.task-view');
    if (!taskView) return;

  const tabsBar = btn.closest('.table-switcher');
  const content = tabsBar.nextElementSibling;

  tabsBar.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
  content.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));

  btn.classList.add('active');
  content.querySelector('#tab-' + btn.dataset.tab).classList.add('active');
});

// modals
overlay.addEventListener("click", () => {
    overlay.classList.remove('show');

    // createTask.classList.remove("show");
     ackModal.classList.remove("show");
    studentChart.classList.remove("show");
    studentBreakdown.classList.remove("show");
    editTaskContainer.classList.remove("show");
    studentApplicationApprove.classList.remove("show");
    viewTaskDetails.classList.remove("show");
     accountModal.classList.remove('show');
      changePasswordModal.classList.remove('show');
      studentFinalEvaluation.classList.remove("show");
      studentFinalEvaluationView.classList.remove("show");
      attendanceExcuse.classList.remove("show");
      attendanceCalendarModal.classList.remove("show");
});


// createTaskBtn.addEventListener("click", () => {
//     overlay.classList.add("show");

//     createTask.classList.add("show");
// });

closeStudentBreakdown.addEventListener("click", () => {
    overlay.classList.remove("show");
    studentBreakdown.classList.remove("show");
});

closeSFinalEvaluation.addEventListener("click", () => {
    overlay.classList.remove("show");
    studentFinalEvaluation.classList.remove("show");

});

closeSFinalEvaluationView.addEventListener("click", () => {
    overlay.classList.remove("show");
    studentFinalEvaluationView.classList.remove("show");

});

// closeCreateTask.addEventListener("click", () => {
//     overlay.classList.remove("show");

//     createTask.classList.remove("show");
// });

closeStudentChart.addEventListener("click", () => {
    overlay.classList.remove("show");
    studentChart.classList.remove("show");

    if (window.progressChartInstance) {
        window.progressChartInstance.destroy();
        window.progressChartInstance = null;
    }
});


// assigning task to students
studentList.addEventListener("click", function (e) {

    const item = e.target.closest(".task-student-item");

    if (!item) return;

    item.classList.toggle("selected-student");

    let id = item.dataset.id;

    if (selectedTaskStudentIDs.includes(id)) {
        selectedTaskStudentIDs = selectedTaskStudentIDs.filter(i => i !== id);
    } else {
        selectedTaskStudentIDs.push(id);
    }
});

document.getElementById("taskStudentSearch").addEventListener("keyup", function () {
    clearTimeout(assignSearchTimer);

    let value = this.value;

    assignSearchTimer = setTimeout(() => {

        studentList.classList.add("fade-out");

        fetch("functions/searchAssignTaskStudent.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body: "search=" + encodeURIComponent(value)
        })
        .then(res => res.text())
        .then(data => {

            setTimeout(() => {
                studentList.innerHTML = data;

                studentList
                    .querySelectorAll(".task-student-item")
                    .forEach(student => {

                        if (selectedTaskStudentIDs.includes(student.dataset.id)) {
                            student.classList.add("selected-student");
                        }

                    });

                studentList.classList.remove("fade-out");
                studentList.classList.add("fade-in");

                setTimeout(() => {
                    studentList.classList.remove("fade-in");
                }, 200);

                updateSelectionState();

            }, 200);

        });

    }, 300);
});


document.getElementById("createTaskForm").addEventListener("submit", function (e) {
    e.preventDefault();

    if (selectedTaskStudentIDs.length === 0) {
        showToast("No students selected", "warning", "Select at least one student.");
        return;
    }

    const formData = new FormData(this);

    const selectedSupervisorID = document.getElementById("superID").value;

    formData.append("superID", selectedSupervisorID);

    selectedTaskStudentIDs.forEach(id => {
        formData.append("studentIDs[]", id);
    });

    fetch("functions/createAndAssignTask.php", {
    method: "POST",
    body: formData
})
.then(async res => {
    const text = await res.text();
    return JSON.parse(text);
})
.then(data => {

    if (data.status === "success") {
        reloadApprovalReportTable();
        reloadTaskTable();
        document.getElementById("createTaskForm").reset();
        resetPriorityUI();

        selectedTaskStudentIDs = [];
        
        createTask.classList.remove("show");
        overlay.classList.remove("show");

        showToast("Success", "success", data.message);
    }
})
.catch(err => {
    showToast("Something went wrong", "error", "Please try again.");  
});
    
});


(() => {
  const MAX_TASKS = 20;
  const ENDPOINT = "functions/createAndAssignTask.php";
  const TEMPLATES = [
    { title: "Submit Weekly Progress Report", description: "Summarize key milestones completed this week, blockers encountered, and next week priorities.", priority: "medium" },
    { title: "Prepare Daily Activity Log", description: "List the tasks you worked on each day with time spent. Submit as PDF.", priority: "low" },
    { title: "Create Final Output Documentation", description: "Compile your final output with screenshots and a short summary. Submit as PDF.", priority: "high" },
  ];

  const $ = id => document.getElementById(id);

  const drawer = $("create-task-container");
    document.body.appendChild(drawer);
  const form = $("createTaskForm");
  const queueEl = $("ctdQueue");
  const listEl = $("taskStudentList");
  const targetsEl = $("ctdTargets");
  const searchEl = $("taskStudentSearch");
  const badge = $("selBadge");

  let tasks = [];
  let uid = 0;
  let mode = "all";
  let target = null;
  const shared = new Set();
  const perTask = new Map();

  const esc = s => String(s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const today = () => new Date(Date.now() - new Date().getTimezoneOffset() * 6e4).toISOString().slice(0, 10);
  const find = id => tasks.find(t => t.id === id);
  const cardEl = id => queueEl.querySelector(`[data-id="${id}"]`);
  const setOf = id => perTask.get(id) || perTask.set(id, new Set()).get(id);
  const activeSet = () => (mode === "all" ? shared : setOf(target));
  const idsFor = t => [...(mode === "all" ? shared : setOf(t.id))];

  const newTask = (d = {}) => ({ id: ++uid, title: "", description: "", due_date: "", priority: "low", open: true, ...d });

  function cardHTML(t, i) {
    const only = tasks.length === 1;
    return `
    <article class="ctd-task ${t.open ? "open" : ""}" data-id="${t.id}">
      <div class="ctd-task-head" data-act="toggle">
        <span class="ctd-num">#${i + 1}</span>
        <span class="ctd-task-name ${t.title ? "" : "empty"}">${esc(t.title) || "Untitled task"}</span>
        <span class="ctd-prio ctd-prio-${t.priority}">${t.priority}</span>
        <button type="button" class="ctd-ibtn" data-act="dup" title="Duplicate" ${tasks.length >= MAX_TASKS ? "disabled" : ""}><i class="bi bi-copy"></i></button>
        <button type="button" class="ctd-ibtn" data-act="del" title="Remove" ${only ? "disabled" : ""}><i class="bi bi-trash"></i></button>
        <i class="bi bi-chevron-up ctd-chev"></i>
      </div>
      <div class="ctd-task-body"><div class="ctd-fields">
        <div class="ctd-field" data-w="title">
          <label><span class="l">Task Title <span class="ctd-req">Required</span></span><span class="ctd-count">${t.title.length} / 120</span></label>
          <input type="text" data-f="title" maxlength="120" value="${esc(t.title)}" placeholder="Example: Submit Weekly Progress Report" autocomplete="off">
          <div class="msg">Please enter a task title.</div>
        </div>
        <div class="ctd-field">
          <label><span class="l">Task Description</span><span class="ctd-count">${t.description.length} / 600</span></label>
          <textarea data-f="description" maxlength="600" placeholder="Describe what the student needs to complete and submit...">${esc(t.description)}</textarea>
        </div>
        <div class="ctd-row">
        <div class="ctd-field">
            <label><span class="l">Reference File</span><span class="ctd-count">Optional · 5MB</span></label>
            <input type="file" data-file accept=".pdf,.doc,.docx,.png,.jpg,.jpeg">
            <div class="msg file-msg"></div>
            <small class="ctd-file-name">${t.file ? esc(t.file.name) : ""}</small>
        </div>
          <div class="ctd-field" data-w="due_date">
            <label><span class="l">Due Date <span class="ctd-req">Required</span></span></label>
            <input type="date" data-f="due_date" min="${today()}" value="${t.due_date}">
            <div class="msg">A due date is required.</div>
          </div>
          <div class="ctd-field">
            <label><span class="l">Priority</span></label>
            <div class="ctd-prio-row">
              ${["low", "medium", "high"].map(p => `<button type="button" class="ctd-p ${t.priority === p ? "on" : ""}" data-p="${p}">${p[0].toUpperCase() + p.slice(1)}</button>`).join("")}
            </div>
          </div>
        </div>
      </div></div>
    </article>`;
  }

  function renderQueue() {
    queueEl.innerHTML = tasks.map(cardHTML).join("");
    refresh();
  }

  function refresh() {
    const n = tasks.length;
    $("ctdCount").textContent = `${n} queued`;
    $("ctdSubmitText").textContent = `Create ${n} Task${n > 1 ? "s" : ""}`;
    $("ctdAdd").disabled = n >= MAX_TASKS;
    $("ctdSumMain").textContent = mode === "all"
      ? `${n} task${n > 1 ? "s" : ""} · ${shared.size} student${shared.size === 1 ? "" : "s"}`
      : `${n} task${n > 1 ? "s" : ""} · custom assignees`;
    $("ctdSumSub").textContent = mode === "all" ? "Assignees applied to all tasks" : "Assignees set per task";

    targetsEl.hidden = mode === "all";
    if (mode === "custom") {
      if (!find(target)) target = tasks[0]?.id;
      targetsEl.innerHTML = tasks.map((t, i) =>
        `<button type="button" class="ctd-target ${t.id === target ? "on" : ""}" data-target="${t.id}">#${i + 1} ${esc(t.title.slice(0, 18)) || "Untitled"} <b>${setOf(t.id).size}</b></button>`
      ).join("");
    }
    syncList();
  }

  function syncList() {
    const set = activeSet();
    listEl.querySelectorAll("[data-id]").forEach(el => el.classList.toggle("selected", set.has(el.dataset.id)));
    badge.textContent = set.size;
  }

  function addTask(d, collapseOthers = true) {
    if (tasks.length >= MAX_TASKS) return;
    if (collapseOthers) tasks.forEach(t => (t.open = false));
    const t = newTask(d);
    tasks.push(t);
    renderQueue();
    const el = cardEl(t.id);
    el.scrollIntoView({ behavior: "smooth", block: "nearest" });
    el.querySelector("[data-f=title]").focus({ preventScroll: true });
  }

  queueEl.addEventListener("change", e => {
  if (!e.target.matches("[data-file]")) return;
  const card = e.target.closest(".ctd-task");
  const t = find(+card.dataset.id);
  const f = e.target.files[0];
  const msg = card.querySelector(".file-msg");

  if (f && f.size > 5 * 1024 * 1024) {
    e.target.value = "";
    t.file = null;
    msg.textContent = "File must be 5MB or less.";
    card.querySelector(".ctd-file-name").textContent = "";
    return;
  }
  msg.textContent = "";
  t.file = f || null;
  card.querySelector(".ctd-file-name").textContent = f ? f.name : "";
});

  queueEl.addEventListener("click", e => {
    const card = e.target.closest(".ctd-task");
    if (!card) return;
    const id = Number(card.dataset.id);
    const t = find(id);

    const p = e.target.closest("[data-p]");
    if (p) {
      t.priority = p.dataset.p;
      card.querySelectorAll(".ctd-p").forEach(b => b.classList.toggle("on", b === p));
      const tag = card.querySelector(".ctd-prio");
      tag.className = `ctd-prio ctd-prio-${t.priority}`;
      tag.textContent = t.priority;
      return;
    }

    const act = e.target.closest("[data-act]")?.dataset.act;
    if (act === "toggle") {
      t.open = !t.open;
      card.classList.toggle("open", t.open);
    } else if (act === "dup") {
      const i = tasks.indexOf(t);
      const { id: _, ...rest } = t;
      const copy = newTask({ ...rest, open: true });
      tasks.splice(i + 1, 0, copy);
      perTask.set(copy.id, new Set(setOf(t.id)));
      renderQueue();
    } else if (act === "del") {
      tasks = tasks.filter(x => x.id !== id);
      perTask.delete(id);
      renderQueue();
    }
  });

  queueEl.addEventListener("input", e => {
    const f = e.target.dataset.f;
    if (!f) return;
    const card = e.target.closest(".ctd-task");
    const t = find(Number(card.dataset.id));
    t[f] = e.target.value;

    if (f === "title" || f === "description") {
      e.target.closest(".ctd-field").querySelector(".ctd-count").textContent = `${e.target.value.length} / ${f === "title" ? 120 : 600}`;
    }
    if (f === "title") {
      const name = card.querySelector(".ctd-task-name");
      name.textContent = t.title || "Untitled task";
      name.classList.toggle("empty", !t.title);
    }
    if (e.target.value.trim()) e.target.closest(".ctd-field").classList.remove("err");
    if (mode === "custom" && f === "title") refresh();
  });

  $("ctdAdd").addEventListener("click", () => addTask());

  $("ctdTemplates").innerHTML = TEMPLATES.map((t, i) => `<button type="button" class="ctd-chip" data-t="${i}">+ ${esc(t.title)}</button>`).join("");
  $("ctdTemplates").addEventListener("click", e => {
    const b = e.target.closest("[data-t]");
    if (!b) return;
    const tpl = TEMPLATES[b.dataset.t];
    const last = tasks[tasks.length - 1];
    if (tasks.length === 1 && !last.title && !last.description) {
      Object.assign(last, tpl);
      renderQueue();
    } else {
      addTask(tpl);
    }
  });

  $("ctdGuideToggle").addEventListener("click", () => $("ctdGuide").classList.toggle("open"));

  $("ctdMode").addEventListener("click", e => {
    const b = e.target.closest("[data-mode]");
    if (!b) return;
    mode = b.dataset.mode;
    $("ctdMode").querySelectorAll("button").forEach(x => x.classList.toggle("on", x === b));
    if (mode === "custom" && !find(target)) target = tasks[0]?.id;
    refresh();
  });

  targetsEl.addEventListener("click", e => {
    const b = e.target.closest("[data-target]");
    if (!b) return;
    target = Number(b.dataset.target);
    refresh();
  });

  listEl.addEventListener("click", e => {
    const item = e.target.closest("[data-id]");
    if (!item || !listEl.contains(item)) return;
    const set = activeSet();
    const id = item.dataset.id;
    set.has(id) ? set.delete(id) : set.add(id);
    refresh();
  });

  new MutationObserver(syncList).observe(listEl, { childList: true });

  searchEl.addEventListener("input", () => {
    const q = searchEl.value.trim().toLowerCase();
    listEl.querySelectorAll("[data-id]").forEach(el => {
      el.style.display = el.textContent.toLowerCase().includes(q) ? "" : "none";
    });
  });

  $("clearSel").addEventListener("click", () => {
    activeSet().clear();
    refresh();
  });

  function validate() {
    let first = null;
    tasks.forEach(t => {
      const el = cardEl(t.id);
      const bad = { title: !t.title.trim(), due_date: !t.due_date };
      Object.entries(bad).forEach(([k, v]) => el.querySelector(`[data-w=${k}]`).classList.toggle("err", v));
      if (bad.title || bad.due_date) {
        t.open = true;
        el.classList.add("open");
        first ??= el;
      }
    });
    if (first) {
      first.scrollIntoView({ behavior: "smooth", block: "center" });
      showToast("Missing details", "warning", "Fill in the required fields on the highlighted tasks.");
      return false;
    }

    const missing = mode === "all" ? (shared.size ? null : tasks[0]) : tasks.find(t => !setOf(t.id).size);
    if (missing) {
      if (mode === "custom") { target = missing.id; refresh(); }
      $("ctdAssign").scrollIntoView({ behavior: "smooth", block: "start" });
      showToast("No students selected", "warning", mode === "all" ? "Select at least one student." : `Select students for "${missing.title}".`);
      return false;
    }
    return true;
  }

  form.addEventListener("submit", async e => {
    e.preventDefault();
    if (!validate()) return;

    const btn = $("ctdSubmit");
    btn.disabled = true;
    const superID = $("superID").value;
    const done = [];

    for (const t of tasks) {
      const fd = new FormData();
      fd.append("title", t.title.trim());
      fd.append("description", t.description.trim());
      fd.append("due_date", t.due_date);
      fd.append("priority", t.priority);
      fd.append("superID", superID);
      if (t.file) fd.append("attachment", t.file);
      idsFor(t).forEach(id => fd.append("studentIDs[]", id));
      try {
        const res = await fetch(ENDPOINT, { method: "POST", body: fd });
        const data = JSON.parse(await res.text());
        if (data.status === "success") done.push(t.id);
      } catch (_) {}
    }

    btn.disabled = false;
    if (done.length) {
      reloadApprovalReportTable();
      reloadTaskTable();
    }

    if (done.length === tasks.length) {
      close();
      showToast("Success", "success", `${done.length} task${done.length > 1 ? "s" : ""} created and assigned.`);
    } else {
      tasks = tasks.filter(t => !done.includes(t.id));
      renderQueue();
      showToast(done.length ? "Partially created" : "Something went wrong", done.length ? "warning" : "error",
        done.length ? `${done.length} created. ${tasks.length} failed — review and retry.` : "Please try again.");
    }
  });

  function reset() {
    tasks = [newTask()];
    mode = "all";
    target = null;
    shared.clear();
    perTask.clear();
    searchEl.value = "";
    searchEl.dispatchEvent(new Event("input"));
    $("ctdMode").querySelectorAll("button").forEach(b => b.classList.toggle("on", b.dataset.mode === "all"));
    renderQueue();
  }

  function open() {
    reset();
    overlay.classList.add("show");
    drawer.classList.add("show");
    drawer.setAttribute("aria-hidden", "false");
    setTimeout(() => queueEl.querySelector("[data-f=title]")?.focus(), 300);
  }

  function close() {
    drawer.classList.remove("show");
    overlay.classList.remove("show");
    drawer.setAttribute("aria-hidden", "true");
  }

  createTaskBtn.addEventListener("click", open);
  $("ctdClose").addEventListener("click", close);
  $("ctdCancel").addEventListener("click", close);
  overlay.addEventListener("click", close);
  document.addEventListener("keydown", e => {
    if (e.key === "Escape" && drawer.classList.contains("show")) close();
  });
    reset();
  window.openCreateDrawer = open;
  window.closeCreateDrawer = close;
})();

// edit tasks

descField.addEventListener('input', () => {
  const len = descField.value.length;
  charCounter.textContent = `${len} / 300`;
  charCounter.classList.toggle('near-limit', len >= 270);
});

document.getElementById("editTaskForm").addEventListener("submit", function (e) {
    e.preventDefault();

    const btn = document.getElementById("editTaskSubmitBtn");
    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-arrow-repeat"></i> Updating...';

    fetch("functions/updateTask.php", { method: "POST", body: new FormData(this) })
        .then(res => res.json())
        .then(data => {
            showToast(data.message, data.status === "success" ? "success" : "error");

            if (data.status === "success") {
                reloadTaskTable();
                editTaskContainer.classList.remove("show");
                overlay.classList.remove("show");
            }
        })
        .catch(() => showToast("Something went wrong", "error"))
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = original;
        });
});

closeEditTask.addEventListener("click", () => {
    overlay.classList.remove("show");
    editTaskContainer.classList.remove("show");

});


// view task btns
document.addEventListener("click", (e) => {
    const btn = e.target.closest(".supervisor-tabs .tab-btn");
    if (!btn) return;

    const modal = btn.closest(".supervisor-tabs").parentElement;

    modal.querySelectorAll(".supervisor-tabs .tab-btn")
        .forEach(b => b.classList.toggle("active", b === btn));

    modal.querySelectorAll(".tab-panel")
        .forEach(p => p.classList.toggle("active", p.dataset.tab === btn.dataset.tab));
});

// activity search
// document.getElementById("superActivityLogSearch").addEventListener("keyup", function () {

//     clearTimeout(activitySearchTimer);

//     let value = this.value;

//     const superID = document.getElementById("superID").value;

//     activitySearchTimer = setTimeout(() => {

//         activityLogBody.classList.add("fade-out");

//         fetch("functions/searchSupervisorActivityLog.php", {
//             method: "POST",
//             headers: {
//                 "Content-Type": "application/x-www-form-urlencoded"
//             },
//             body: "search=" + encodeURIComponent(value) +
//                   "&superID=" + encodeURIComponent(superID)
//         })
//         .then(res => res.text())
//         .then(data => {

//             setTimeout(() => {
//                 activityLogBody.innerHTML = data;

//                 activityLogBody.classList.remove("fade-out");
//                 activityLogBody.classList.add("fade-in");

//                 setTimeout(() => {
//                     activityLogBody.classList.remove("fade-in");
//                 }, 200);

//             }, 200);

//         });

//     }, 300);
// });



// buttons student dashboard view
buttons.forEach(btn => {
    btn.addEventListener("click", () => {

        buttons.forEach(b => b.classList.remove("active"));
        btn.classList.add("active");

        Object.values(views).forEach(v => v.style.display = "none");

        const selected = btn.getAttribute("data-view");
        views[selected].style.display = "block";
    });
});

// windows (onload)
window.addEventListener("DOMContentLoaded", () => {
    loadLineChart();
    loadPieChart();
    loadTaskProgressChart();
   
});

document.addEventListener("DOMContentLoaded", () => {

    populateMonthDropdown();

    loadLineChart();

    document
        .getElementById("monthSelector")
        .addEventListener("change", loadLineChart);

    document
        .getElementById("downloadChartBtn")
        .addEventListener("click", downloadAttendancePDF);

});

document.getElementById("darkModeToggle").addEventListener("click", () => {

    profileMenu.hidden = true;

     setTimeout(reloadAllCharts, 100);
});


// activity log
document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("superActivityLogSearch");
    const moduleFilter = document.getElementById("moduleFilter");
    const dateFromInput = document.getElementById("dateFrom");
    const dateToInput = document.getElementById("dateTo");
    const tableBody = document.getElementById("activityLogTableBody");

    if (!searchInput || !moduleFilter || !tableBody || !dateFromInput || !dateToInput) return;

    let timer;

    function fetchLogs() {

        const search = searchInput.value;
        const module = moduleFilter.value.toUpperCase();
        const dateFrom = dateFromInput.value;
        const dateTo = dateToInput.value;

        fetch("functions/searchSupervisorActivityLog.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body:
                "search=" + encodeURIComponent(search) +
                "&module=" + encodeURIComponent(module) +
                "&dateFrom=" + encodeURIComponent(dateFrom) +
                "&dateTo=" + encodeURIComponent(dateTo)
              
        })
        .then(res => res.text())
        .then(data => {
            tableBody.innerHTML = data;
        });
    }

    searchInput.addEventListener("keyup", function () {
        clearTimeout(timer);
        timer = setTimeout(fetchLogs, 300);
    });

    moduleFilter.addEventListener("change", fetchLogs);
    dateFromInput.addEventListener("change", fetchLogs);
    dateToInput.addEventListener("change", fetchLogs);

    fetchLogs();
});

// supervisor search
document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("studentAttendanceSearch");
    const statusFilter = document.getElementById("attendanceStatusFilter");
    const AttendanceDateFromInput = document.getElementById("attendanceDateFrom");
    const AttendanceDateToInput = document.getElementById("attendanceDateTo");
    const tableBody = document.getElementById("studentAttendanceBody");

    

    if (!searchInput || !statusFilter || !tableBody || !AttendanceDateFromInput || !AttendanceDateToInput) return;

    let timer;

    function fetchAttendance() {

        const search = searchInput.value;
        const status = statusFilter.value;
        const attendanceFrom = AttendanceDateFromInput.value;
        const attendanceTo = AttendanceDateToInput.value;

        fetch("functions/searchStudentAttendance.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded"
            },
            body:
                "search=" + encodeURIComponent(search) +
                "&status=" + encodeURIComponent(status) + 
                "&attendanceFrom=" + encodeURIComponent(attendanceFrom) +
                "&attendanceTo=" + encodeURIComponent(attendanceTo)
        })
        .then(res => res.text())
        .then(data => {
            tableBody.innerHTML = data;
        })
        .catch(err => {
            console.error("Attendance fetch error:", err);
        });
    }

    searchInput.addEventListener("keyup", function () {
        clearTimeout(timer);
        timer = setTimeout(fetchAttendance, 300);
    });

    statusFilter.addEventListener("change", fetchAttendance);
    AttendanceDateFromInput.addEventListener("change", fetchAttendance);
    AttendanceDateToInput.addEventListener("change", fetchAttendance);

    fetchAttendance();
});

// document.addEventListener("DOMContentLoaded", function () {

//     const searchInput = document.getElementById("reportsSearch");
//     const courseFilter = document.getElementById("reportsCourseFilter");
//     const tableBody = document.getElementById("evaluationBody");

//     if (!searchInput || !tableBody || !courseFilter) return;

//     let timer;

//     function fetchReports() {

//         const search = searchInput.value;
//         const course = courseFilter.value;

//         fetch("functions/searchStudentReports.php", {
//             method: "POST",
//             headers: {
//                 "Content-Type": "application/x-www-form-urlencoded"
//             },
//             body:
//                 "search=" + encodeURIComponent(search) +
//                 "&course=" + encodeURIComponent(course)
//         })
//         .then(res => res.text())
//         .then(data => {
//             tableBody.innerHTML = data;
//         })
//         .catch(err => {
//             console.error("Reports fetch error:", err);
//         });
//     }

//     window.fetchReports = fetchReports;

//     searchInput.addEventListener("keyup", function () {
//         clearTimeout(timer);
//         timer = setTimeout(fetchReports, 300);
//     });

//     courseFilter.addEventListener("change", fetchReports);

//     fetchReports();
// });



document.addEventListener("DOMContentLoaded", function () {

    const searchInput  = document.getElementById("reportsSearch");
    const courseFilter = document.getElementById("reportsCourseFilter");
    const statusFilter = document.getElementById("reportsStatusFilter");
    const tableBody    = document.getElementById("evaluationBody");

    if (!searchInput || !tableBody || !courseFilter || !statusFilter) return;

    let timer;

    function fetchReports() {
        const body = new URLSearchParams({
            search: searchInput.value,
            course: courseFilter.value,
            status: statusFilter.value
        });

        fetch("functions/searchStudentReports.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body
        })
        .then(res => res.text())
        .then(data => { tableBody.innerHTML = data; })
        .catch(err => console.error("Reports fetch error:", err));
    }

    window.fetchReports = fetchReports;

    searchInput.addEventListener("keyup", function () {
        clearTimeout(timer);
        timer = setTimeout(fetchReports, 300);
    });

    courseFilter.addEventListener("change", fetchReports);
    statusFilter.addEventListener("change", fetchReports);

    fetchReports();
});

async function archiveStudent(studentID, archive) {
    const confirmed = await confirmAction(
        archive ? "Archive Student" : "Restore Student",
        archive
            ? "This student will be moved to the archive."
            : "This student will be moved back to the list."
    );

    if (!confirmed) return;

    try {
        const res = await fetch("functions/archive_student.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: new URLSearchParams({ studentID, archive })
        });
        const data = await res.json();

        if (data.success) window.fetchReports();
        else console.error("Archive failed");
    } catch (err) {
        console.error(err);
    }
}

// (function () {

//     const dropzone = document.getElementById("certDropzone");
//     const fileInput = document.getElementById("certFileInput");
//     const browseBtn = document.getElementById("certBrowseBtn");
//     const emptyState = document.getElementById("certEmptyState");
//     const previewState = document.getElementById("certPreviewState");
//     const fileNameEl = document.getElementById("certFileName");
//     const fileSizeEl = document.getElementById("certFileSize");
//     const replaceBtn = document.getElementById("certReplaceBtn");
//     const removeBtn = document.getElementById("certRemoveBtn");
//     const saveBtn = document.getElementById("certSaveBtn");
//     const statusEl = document.getElementById("certStatus");

//     let selectedFile = null;

//     function formatSize(bytes) {
//         if (bytes < 1024) return bytes + " B";
//         if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + " KB";
//         return (bytes / (1024 * 1024)).toFixed(1) + " MB";
//     }

//     function showPreview(file) {
//         selectedFile = file;
//         fileNameEl.textContent = file.name;
//         fileSizeEl.textContent = formatSize(file.size);
//         emptyState.style.display = "none";
//         previewState.style.display = "flex";
//         saveBtn.disabled = false;
//         statusEl.textContent = "";
//         statusEl.className = "cert-status";
//     }

//     function resetDropzone() {
//         selectedFile = null;
//         fileInput.value = "";
//         emptyState.style.display = "flex";
//         previewState.style.display = "none";
//         saveBtn.disabled = true;
//     }

//     function handleFile(file) {
//         const allowed = ["application/pdf", "image/png", "image/jpeg"];
//         if (!allowed.includes(file.type)) {
//             statusEl.textContent = "Unsupported file type.";
//             statusEl.className = "cert-status error";
//             return;
//         }
//         if (file.size > 10 * 1024 * 1024) {
//             statusEl.textContent = "File exceeds 10MB limit.";
//             statusEl.className = "cert-status error";
//             return;
//         }
//         showPreview(file);
//     }

//     browseBtn.addEventListener("click", () => fileInput.click());
//     replaceBtn.addEventListener("click", (e) => {
//         e.stopPropagation();
//         fileInput.click();
//     });
//     removeBtn.addEventListener("click", (e) => {
//         e.stopPropagation();
//         resetDropzone();
//     });

//     fileInput.addEventListener("change", () => {
//         if (fileInput.files.length) handleFile(fileInput.files[0]);
//     });

//     dropzone.addEventListener("dragover", (e) => {
//         e.preventDefault();
//         dropzone.classList.add("drag-over");
//     });

//     dropzone.addEventListener("dragleave", () => {
//         dropzone.classList.remove("drag-over");
//     });

//     dropzone.addEventListener("drop", (e) => {
//         e.preventDefault();
//         dropzone.classList.remove("drag-over");
//         if (e.dataTransfer.files.length) handleFile(e.dataTransfer.files[0]);
//     });

//     saveBtn.addEventListener("click", () => {
//         if (!selectedFile) return;

//         const formData = new FormData();
//         formData.append("certificate", selectedFile);

//         saveBtn.disabled = true;
//         statusEl.textContent = "Uploading...";
//         statusEl.className = "cert-status";

//         fetch("functions/uploadCertificateTemplate.php", {
//             method: "POST",
//             credentials: "include",
//             body: formData
//         })
//         .then(res => res.json())
//         .then(data => {
//             if (data.success) {
//                 statusEl.textContent = "Template saved.";
//                 statusEl.className = "cert-status success";
//             } else {
//                 statusEl.textContent = data.message || "Upload failed.";
//                 statusEl.className = "cert-status error";
//                 saveBtn.disabled = false;
//             }
//         })
//         .catch(() => {
//             statusEl.textContent = "Upload failed. Try again.";
//             statusEl.className = "cert-status error";
//             saveBtn.disabled = false;
//         });
//     });

// })();





// settings
openAccountBtn.addEventListener("click", () => {
    overlay.classList.add("show");
    accountModal.classList.add("show");
});

closeAccountBtn.addEventListener("click", () => {
    overlay.classList.remove("show");
    accountModal.classList.remove("show");
});

document.getElementById('openChangePasswordSupervisor').addEventListener('click', () => {
    accountModal.classList.remove('show');
    changePasswordModal.classList.add('show');
});

document.getElementById('backToAccountSettingsSupervisor').addEventListener('click', () => {
    changePasswordModal.classList.remove('show');
    accountModal.classList.add('show');
});

// dark mode
toggleBtn.addEventListener("click", () => {

    document.body.classList.toggle("dark-mode");

    if (document.body.classList.contains("dark-mode")) {
        localStorage.setItem("theme", "dark");
    } else {
        localStorage.setItem("theme", "light");
    }
});

document.addEventListener("DOMContentLoaded", loadSidebarNotifications);

window.addEventListener("DOMContentLoaded", () => {

    const savedTheme = localStorage.getItem("theme");

    if (savedTheme === "dark") {
        document.body.classList.add("dark-mode");
    }
});

