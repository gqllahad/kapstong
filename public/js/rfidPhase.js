const input = document.getElementById("rfidInput");
let timer = null;
let isSubmitting = false;
let lastScanTime = 0;

let allowRfidFocus = true;

let attendanceInterval;

const $ma = (id) => document.getElementById(id);
const maItems = () => [...document.querySelectorAll("#maStudentList .ma-item")];


const $em = (id) => document.getElementById(id);
const emItems = () => [...document.querySelectorAll("#emergencyList .em-item")];

const EM_REASONS = {
  Medical: ["Sudden illness / clinic visit", "Scheduled medical appointment", "Fever or migraine reported"],
  Family: ["Family emergency at home", "Relative hospitalized", "Picked up by guardian"],
  Academic: ["Urgent school requirement", "Class or exam conflict", "Called by adviser or instructor"],
  Personal: ["Transportation problem", "Urgent personal matter", "Safety or weather concern"],
};

let emMode = "scan";
let emCategory = "";

function localISO(d) {
  const p = (n) => String(n).padStart(2, "0");
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
}

function updateClock() {
    const el = document.getElementById("clock");
    if (!el) return;

    const now = new Date();
    el.innerText = now.toLocaleTimeString();
}

function showToast(message, isSuccess = true) {
    const container = document.getElementById("toastContainer");

    const toast = document.createElement("div");
    toast.classList.add("toast", isSuccess ? "success" : "error");

    const icon = document.createElement("div");
    icon.classList.add("toast-icon");
    icon.textContent = isSuccess ? "✓" : "!";
    
    const text = document.createElement("div");
    text.classList.add("toast-message");
    text.textContent = message;

    toast.appendChild(icon);
    toast.appendChild(text);
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = "0";
        toast.style.transform = "translateX(-20px)";
        toast.style.transition = "0.3s ease";

        setTimeout(() => toast.remove(), 300);
    }, 2500);
}

// function showModal(message, isSuccess = true) {
//     const modal = document.getElementById("statusModal");
//     const text = document.getElementById("modalText");
//     const icon = document.getElementById("modalIcon");

//     text.innerText = message;
//     if (isSuccess) {
//         icon.innerText = "✅";
//         text.style.color = "#00a86b";
//     } else {
//         icon.innerText = "⚠️";
//         text.style.color = "#e63946";
//     }

//     modal.classList.add("show");

//     setTimeout(closeModal, 2200);
// }

function closeModal() {
    document.getElementById("statusModal").classList.add("hide");

    setTimeout(() => {document.getElementById("statusModal").classList.remove("show")
        document.getElementById("statusModal").classList.remove("hide")
    } , 100);
    input.value = "";
    input.focus();
}


function loadAttendance() {
    fetch("get_live_attendance.php")
        .then(res => {
            if (res.status === 401 || res.status === 403) {
                clearInterval(attendanceInterval);
                window.location.href = '../Session/loginPage.php';
                return Promise.reject('unauthorized');
            }
            return res.json();
        })
        .then(data => {
           const now = new Date();

            const formattedDate = now.toLocaleDateString('en-PH', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });

            let html = `

                <div class="attendance-topbar">

                    <div class="attendance-day">
                        <i class='bx bx-calendar'></i>
                        <span>${formattedDate}</span>
                    </div>

                    <div class="attendance-count">
                        <i class='bx bx-user'></i>
                        <span>${data.length} Active Records</span>
                    </div>

                </div>

                <table class="attendance-table">

                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Hours</th>
                            <th>Status</th>
                            <th>Current State</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>

                    <tbody>
            `;

            data.forEach(row => {

                let statusClass = "present";

                if (row.status?.toLowerCase().includes("late")) {
                    statusClass = "late";
                } else if (
                    row.remarks?.toLowerCase().includes("lunch")
                ) {
                    statusClass = "lunch";
                } else if (
                    row.remarks?.toLowerCase().includes("snack")
                ) {
                    statusClass = "snack";
                } else if (
                    row.remarks?.toLowerCase().includes("completed")
                ) {
                    statusClass = "timeout";
                }

                const timeIn = row.first_time_in
                    ? new Date(row.first_time_in).toLocaleTimeString([], {
                        hour: '2-digit',
                        minute: '2-digit'
                    })
                    : '-';

                const timeOut = row.final_time_out
                    ? new Date(row.final_time_out).toLocaleTimeString([], {
                        hour: '2-digit',
                        minute: '2-digit'
                    })
                    : '-';

                html += `
                    <tr>

                        <td>
                            <span class="student-name">${row.name}</span>
                        </td>

                        <td>
                            <span class="time-badge in">
                                <i class='bx bx-log-in'></i>
                                ${timeIn}
                            </span>
                        </td>

                        <td>
                            <span class="time-badge out">
                                <i class='bx bx-log-out'></i>
                                ${timeOut}
                            </span>
                        </td>

                        <td>
                            <span class="hours-pill">
                                ${row.total_hours || 0} hrs
                            </span>
                        </td>

                        <td>
                            <span class="badge ${statusClass}">
                                ${row.status}
                            </span>
                        </td>

                        <td>
                            <span class="badge ${statusClass}">
                                ${row.current_state}
                            </span>
                        </td>

                        <td class="remarks">
                            ${row.remarks || '-'}
                        </td>

                    </tr>
                `;
            });

            html += `
                    </tbody>
                </table>
            `;

            document.getElementById("attendanceTable").innerHTML = html;
        })
        .catch(err => {
            if (err !== 'unauthorized') console.error(err);
        });
}

input.focus();
document.addEventListener("click", (e) => {
    if (e.target.closest("input, textarea, select, button")) return;
    if (allowRfidFocus) input.focus();
});

window.addEventListener("pageshow", () => {
    input.value = "";
    isSubmitting = false;
});

input.addEventListener("input", function () {

    if (isSubmitting) return;

    clearTimeout(timer);

    timer = setTimeout(() => {

        const rfid = input.value.trim();

        const now = Date.now();
        if (now - lastScanTime < 2000) {
            input.value = "";
            return;
        }

        if (rfid !== "") {

            isSubmitting = true;
            lastScanTime = now;

            fetch("rfid_login.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: "rfid=" + encodeURIComponent(rfid)
})
.then(res => res.text())
.then(data => {

    const isSuccess = /SUCCESS|LUNCH BREAK STARTED|RETURNED FROM LUNCH/.test(data);

    showToast(data, isSuccess);

    input.value = "";
    input.focus();

    isSubmitting = false;
})
.catch(err => {
    showToast("Server error. Try again.", false);
    isSubmitting = false;
});
        }

    }, 200);
});

function toggleDashboard() {
     const panel = document.getElementById("dashboardPanel");
    //  const Incpanel = document.getElementById("incompletePanel");
    const table = document.getElementById("attendanceTable");
    const emergency = document.getElementById("emergency-panel");
    const manual = document.getElementById("manual-attendance-panel");

    panel.classList.toggle("active");

    if (panel.classList.contains("active")) {
        
        emergency.style.display = "flex";
        manual.style.display = "flex";
        // Incpanel.style.display = ""; 
        loadAttendance();
       loadAttendance();
        // loadIncompleteLogs();
        attendanceInterval = setInterval(() => {
            loadAttendance();
            // loadIncompleteLogs();
        }, 5000);
    } 
    
    else {

        clearInterval(attendanceInterval);
        table.innerHTML = "";
        emergency.style.display = "none";
        manual.style.display = "none";
        // Incpanel.style.display = "none";

    }
}

function downloadTodayAttendance() {

    window.open(
        "download_today_attendance.php",
        "_blank"
    );
}

// function submitEmergencyTimeout() {

//     const rfid = document.getElementById("emergencyRfid").value;
//     let reason = document.getElementById("emergencyReason").value;

//     if (!rfid) {
//         showToast("Please enter RFID/studentID", false);
//         return
//     }
//     if (!reason) {
//         reason = "Emergency time out (no reason selected)";
//     }

//     fetch("emergency_timeout.php", {
//         method: "POST",
//         headers: {
//             "Content-Type": "application/x-www-form-urlencoded"
//         },
//         body:
//             "rfid=" + encodeURIComponent(rfid) +
//             "&reason=" + encodeURIComponent(reason)
//     })
//     .then(res => res.json())
//     .then(data => {
//         closeEmergencyModal();
//         loadAttendance();

//         showToast(data.message, data.success);
//     })
//     .catch(err => {
//         showToast('Server error. Try again.', false);
//     });
// }

function initEmergencyForm() {
  emCategory = "";
  $em("emergencyRfid").value = "";
  $em("emergencySearch").value = "";
  $em("emergencyReason").value = "";
  $em("emSuggest").innerHTML = "";
  document.querySelectorAll(".em-cat").forEach((c) => c.classList.remove("on"));

  setEmergencyMode("scan");
  syncEmergencyMatch();
  refreshEmergencyDurations();
  loadEmergencyList();
}

/* Live on-duty list */
function loadEmergencyList() {
  fetch("emergency_onduty.php")
    .then((r) => r.text())
    .then((html) => {
      document.querySelectorAll("#emergencyList > li:not(#emNoMatch)").forEach((n) => n.remove());
      $em("emergencyList").insertAdjacentHTML("afterbegin", html);
      refreshEmergencyDurations();
      filterEmergencyList();
      syncEmergencyMatch();
    })
    .catch(() => {});
}

function refreshEmergencyDurations() {
  const now = Math.floor(Date.now() / 1000);
  document.querySelectorAll("#emergencyList .em-hours").forEach((el) => {
    const mins = Math.max(0, Math.floor((now - Number(el.dataset.start)) / 60));
    el.textContent = `${Math.floor(mins / 60)}h ${String(mins % 60).padStart(2, "0")}m`;
  });
}
setInterval(() => {
  if ($em("emergencyModal").classList.contains("show")) refreshEmergencyDurations();
}, 60000);

/* Mode */
function setEmergencyMode(mode) {
  emMode = mode;
  document.querySelectorAll(".em-tab").forEach((t) => t.classList.toggle("on", t.dataset.mode === mode));
  $em("emScanBox").hidden = mode !== "scan";
  $em("emSearchBox").hidden = mode !== "search";
  filterEmergencyList();
  (mode === "scan" ? $em("emergencyRfid") : $em("emergencySearch")).focus();
}

function filterEmergencyList() {
  const q = emMode === "search" ? $em("emergencySearch").value.trim().toLowerCase() : "";
  let shown = 0;
  emItems().forEach((li) => {
    const hit = li.dataset.search.includes(q);
    li.hidden = !hit;
    li.classList.remove("active");
    if (hit) shown++;
  });
  $em("emNoMatch").hidden = !(emItems().length && shown === 0);
}

/* Selection (emergencyRfid always holds the value sent to the server) */
function pickEmergencyStudent(li) {
  $em("emergencyRfid").value = li.dataset.id;
  syncEmergencyMatch();
}

function syncEmergencyMatch() {
  const v = $em("emergencyRfid").value.trim().toLowerCase();
  const match = v ? emItems().find((li) => li.dataset.id.toLowerCase() === v) : null;

  emItems().forEach((li) => {
    const on = li === match;
    li.classList.toggle("selected", on);
    li.setAttribute("aria-selected", on);
  });

  const s = $em("emStatus");
  s.className = "em-status" + (match ? " ok" : v ? " warn" : "");
  s.textContent = match ? "Matched" : v ? "Unverified" : "Ready";
  validateEmergencyForm();
}

function emergencyScanKeys(e) {
  if (e.key !== "Enter") return;
  e.preventDefault();
  if ($em("emergencyRfid").value.trim()) $em("emergencyReason").focus();
}

function emergencySearchKeys(e) {
  const vis = emItems().filter((li) => !li.hidden);
  if (!vis.length) return;
  let i = vis.findIndex((li) => li.classList.contains("active"));

  if (e.key === "ArrowDown" || e.key === "ArrowUp") {
    e.preventDefault();
    if (i >= 0) vis[i].classList.remove("active");
    i = e.key === "ArrowDown" ? (i + 1) % vis.length : (i - 1 + vis.length) % vis.length;
    vis[i].classList.add("active");
    vis[i].scrollIntoView({ block: "nearest" });
  } else if (e.key === "Enter") {
    e.preventDefault();
    pickEmergencyStudent(vis[Math.max(i, 0)]);
  }
}

/* Category + reason */
function setEmergencyCategory(btn) {
  emCategory = btn.dataset.cat;
  document.querySelectorAll(".em-cat").forEach((c) => c.classList.toggle("on", c === btn));

  const box = $em("emSuggest");
  box.innerHTML = "";
  EM_REASONS[emCategory].forEach((text) => {
    const b = document.createElement("button");
    b.type = "button";
    b.textContent = "+ " + text;
    b.onclick = () => setReason(text);
    box.appendChild(b);
  });
  validateEmergencyForm();
}

function setReason(text) {
  const r = $em("emergencyReason");
  r.value = text;
  r.dispatchEvent(new Event("input"));
  r.focus();
}

$em("emergencyReason").addEventListener("input", validateEmergencyForm);

function validateEmergencyForm() {
  $em("emSubmit").disabled = !(
    $em("emergencyRfid").value.trim() &&
    emCategory &&
    $em("emergencyReason").value.trim()
  );
}

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape" && $em("emergencyModal").classList.contains("show")) closeEmergencyModal();
});

/* Submit */
function submitEmergencyTimeout() {
  const btn = $em("emSubmit");
  if (btn.disabled) return;
  btn.disabled = true;

  const body = new URLSearchParams({
    rfid: $em("emergencyRfid").value.trim(),
    reason: $em("emergencyReason").value.trim(),
    category: emCategory,
  });

  fetch("emergency_timeout.php", { method: "POST", body })
    .then((res) => res.json())
    .then((data) => {
      if (data.success) {
        closeEmergencyModal();
        loadAttendance();
      }
      showToast(data.message, data.success);
    })
    .catch(() => showToast("Server error. Try again.", false))
    .finally(validateEmergencyForm);
}

function openEmergencyModal() {
    allowRfidFocus = false;
    const panel = document.getElementById("dashboardPanel");
     const modal = document.getElementById("emergencyModal");
     const emergency = document.getElementById("emergency-panel");
    //  const inc = document.getElementById("incompletePanel");
     const manual = document.getElementById("manual-attendance-panel");
    const input = document.getElementById("emergencyRfid");
    const table = document.getElementById("attendanceTable");
    const overlay = document.getElementById("dashboardOverlay");

     panel.classList.remove("active");
    clearInterval(attendanceInterval);
    table.innerHTML = "";
    emergency.style.display = "none";
    // inc.style.display = "none";
    manual.style.display = "none";

     modal.classList.add("show");
     overlay.classList.add("show");

    setTimeout(() => {
        input.focus();
    }, 50);
}

function closeEmergencyModal() {
    const overlay = document.getElementById("dashboardOverlay");
    document.getElementById("emergencyModal").classList.remove("show");
    document.getElementById("emergencyRfid").value = "";
    overlay.classList.remove("show");

     allowRfidFocus = true;
    input.focus();
}

function setReason(text) {
    const reasonInput = document.getElementById("emergencyReason");
    reasonInput.value = text;
}

document.getElementById("emergencyModal").addEventListener("click", (e) => {
    e.stopPropagation();
});

// incomplete logs
// const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

// function loadIncompleteLogs() {
//     const panel = document.getElementById("incompletePanel");
//     if (panel.classList.contains("open") && panel.contains(document.activeElement)) return;
//     const box   = document.getElementById("incomplete-list");
//     const badge = document.getElementById("incompleteBadge");

//     fetch("getIncompleteLogs.php")
//         .then(r => r.json())
//         .then(rows => {
//             badge.textContent = rows.length;
//             panel.hidden = !rows.length;
//             if (!rows.length) { box.innerHTML = ""; return; }

//             box.innerHTML = rows.map(r => {
//                 const acked = !!r.ack_at;
//                 const time = acked ? r.ack_time_out.slice(0, 5) : (r.default_out || "17:00").slice(0, 5);

//                 const controls = IS_ADMIN
//                     ? `<input type="time" class="inc-time" value="${time}">
//                        <div class="inc-actions">
//                            <button class="inc-count" ${acked ? "" : "disabled title='Waiting for supervisor'"}>Count</button>
//                            <button class="inc-void">Void</button>
//                        </div>`
//                     : acked
//                         ? `<span class="inc-done">Acknowledged · ${esc(time)}</span>`
//                         : `<input type="time" class="inc-time" value="${time}">
//                            <input type="text" class="inc-note" placeholder="Note (optional)">
//                            <div class="inc-actions">
//                                <button class="inc-ack">Acknowledge</button>
//                            </div>`;

//                 return `
//                     <div class="inc-row" data-id="${r.attendanceID}">
//                         <strong>${esc(r.name ?? "Unknown")}</strong>
//                         <span>${esc(r.studentID)} · ${esc(r.log_date)} · In ${esc(r.first_time_in.slice(11, 16))}</span>
//                         ${controls}
//                         ${r.ack_note ? `<small>${esc(r.ack_note)}</small>` : ""}
//                     </div>`;
//             }).join("");
//         })
//         .catch(err => {
//             panel.hidden = false;
//             box.innerHTML = "<p>Failed to load.</p>";
//             console.error(err);
//         });
// }

// function confirmAction(title, text, danger = false) {
//     return new Promise(resolve => {
//         const modal = document.getElementById("confirmModal");
//         const ok = document.getElementById("confirmOk");
//         const cancel = document.getElementById("confirmCancel");

//         document.getElementById("confirmTitle").textContent = title;
//         document.getElementById("confirmText").textContent = text;
//         ok.classList.toggle("danger", danger);
//         modal.classList.add("show");

//         const close = result => {
//             modal.classList.remove("show");
//             ok.onclick = cancel.onclick = null;
//             resolve(result);
//         };
//         ok.onclick = () => close(true);
//         cancel.onclick = () => close(false);
//     });
// }

// function resolveLog(id, action, timeOut, note) {
//     const body = new URLSearchParams({ attendanceID: id, action });
//     if (timeOut) body.append("time_out", timeOut);
//     if (note) body.append("note", note);

//     return fetch("resolveIncompleteLog.php", { method: "POST", body })
//         .then(r => r.json())
//         .then(res => {
//             showToast(res.message, res.success)
//             if (res.success) loadIncompleteLogs(true);
//         })
//         .catch(err => {
//             console.error(err);
//             showToast("Request failed.", "error");
//         });
// }

// document.addEventListener("click", async (e) => {
//     const row = e.target.closest(".inc-row");
//     if (!row) return;
//     const id = row.dataset.id;

//     if (e.target.classList.contains("inc-count")) {
//         const t = row.querySelector(".inc-time").value;
//         if (await confirmAction("Count this log?", `Time out will be set to ${t}.`))
//             resolveLog(id, "count", t);
//     }

//     if (e.target.classList.contains("inc-void")) {
//         if (await confirmAction("Void this log?", "No hours will be credited.", true))
//             resolveLog(id, "void");
//     }

//     if (e.target.classList.contains("inc-ack")) {
//         const t = row.querySelector(".inc-time").value;
//         const n = row.querySelector(".inc-note").value;
//         if (await confirmAction("Acknowledge this log?", `Confirm the student actually left at ${t}.`))
//             resolveLog(id, "acknowledge", t, n);
//     }
// });

// document.querySelector(".incomplete-head").addEventListener("click", () => {
//     document.getElementById("incompletePanel").classList.toggle("open");
// });


// manual attendance
function openManualAttendanceModal(){
    allowRfidFocus = false;
    const panel = document.getElementById("dashboardPanel");
     const modal = document.getElementById("manual-attendance-modal");
     const emergency = document.getElementById("emergency-panel");
    //  const inc = document.getElementById("incompletePanel")
     const manual = document.getElementById("manual-attendance-panel");
    const input = document.getElementById("emergencyRfid");
    const table = document.getElementById("attendanceTable");
    const overlay = document.getElementById("dashboardOverlay");

     panel.classList.remove("active");
    clearInterval(attendanceInterval);
    table.innerHTML = "";
    emergency.style.display = "none";
    // inc.style.display = "none";
    manual.style.display = "none";

     modal.classList.add("show");
     overlay.classList.add("show");

    setTimeout(() => {
        input.focus();
    }, 50);
}


function closeManualAttendanceModal() {
    const overlay = document.getElementById("dashboardOverlay");
    document.getElementById("manual-attendance-modal").classList.remove("show");
    // document.getElementById("emergencyRfid").value = "";
    overlay.classList.remove("show");

     allowRfidFocus = true;
    input.focus();
}


// function submitManualAttendance(){

//     const studentID = document.getElementById("manualStudentSelect").value;
//     const date = document.getElementById("manualDate").value;
//     const status = document.getElementById("manualStatus").value;
//     const timeIn = document.getElementById("manualTimeIn").value;
//     const timeOut = document.getElementById("manualTimeOut").value;
//     const breakTime = document.getElementById("manualBreak").value;
//     const reason = document.getElementById("manualReason").value;


//     if(!studentID){
//         showToast("Please select a student.", false);
//         return; 
//     }
//     if(!date){
//         showToast("Please select a date..", false);
//         return; 
//     }
//     if(!timeIn){
//         showToast("Please fill out time in..", false);
//         return; 
//     }
//     if(!timeOut){
//         showToast("Please fill out time out..", false);
//         return; 
//     }
//     if(!breakTime){
//         showToast("Please fill out break time..", false);
//         return; 
//     }
//     if(!reason){
//         showToast("Please fill out reason for manual attendance..", false);
//         return; 
//     }

//     fetch("saveManualAttendance.php", {
//         method: "POST",
//         headers: {
//             "Content-Type": "application/x-www-form-urlencoded"
//         },
//         body:
//             "studentID=" + encodeURIComponent(studentID) +
//             "&date=" + encodeURIComponent(date) +
//             "&status=" + encodeURIComponent(status) +
//             "&timeIn=" + encodeURIComponent(timeIn) +
//             "&timeOut=" + encodeURIComponent(timeOut) +
//             "&breakTime=" + encodeURIComponent(breakTime) +
//             "&reason=" + encodeURIComponent(reason) 
//     })
//     .then(res => res.json())
//     .then(data => {
//         if (data.success) {
//             document.getElementById("manualStudentSelect").value = "";
//             document.getElementById("manualDate").value = "";
//             document.getElementById("manualStatus").value = "present";
//             document.getElementById("manualTimeIn").value = "";
//             document.getElementById("manualTimeOut").value = "";
//             document.getElementById("manualBreak").value = "60";
//             document.getElementById("manualReason").value = "";

//             closeManualAttendanceModal();
//             loadAttendance();
//         }

//         showToast(data.message, data.success);
//     })
//     .catch(err => {
//         showToast('Server error. Try again.', false);
//     });
// }
function initManualForm() {
  $ma("manualStudentSelect").value = "";
  $ma("manualStudentSearch").value = "";
  $ma("manualStatus").value = "present";
  $ma("manualTimeIn").value = "08:00";
  $ma("manualTimeOut").value = "17:00";
  $ma("manualBreak").value = "60";
  $ma("manualReason").value = "";
  $ma("maReasonCount").textContent = "0";

  maItems().forEach((li) => {
    li.classList.remove("selected", "active");
    li.setAttribute("aria-selected", "false");
  });

  const flagged = document.querySelectorAll("#maStudentList .ma-item[data-flag]").length;
  $ma("maSuggestCount").textContent = flagged ? `${flagged} suggested` : "";

  setManualDate(0);
  filterManualStudents();
}

/* Student search */
function filterManualStudents() {
  const q = $ma("manualStudentSearch").value.trim().toLowerCase();
  let shown = 0;
  maItems().forEach((li) => {
    const hit = li.dataset.search.includes(q);
    li.hidden = !hit;
    li.classList.remove("active");
    if (hit) shown++;
  });
  $ma("maNoMatch").hidden = shown > 0;
}

function pickManualStudent(li) {
  maItems().forEach((i) => {
    i.classList.remove("selected");
    i.setAttribute("aria-selected", "false");
  });
  li.classList.add("selected");
  li.setAttribute("aria-selected", "true");
  $ma("manualStudentSelect").value = li.dataset.id;
  validateManualForm();
}

function manualSearchKeys(e) {
  const vis = maItems().filter((li) => !li.hidden);
  if (!vis.length) return;
  let i = vis.findIndex((li) => li.classList.contains("active"));

  if (e.key === "ArrowDown" || e.key === "ArrowUp") {
    e.preventDefault();
    if (i >= 0) vis[i].classList.remove("active");
    i = e.key === "ArrowDown" ? (i + 1) % vis.length : (i - 1 + vis.length) % vis.length;
    vis[i].classList.add("active");
    vis[i].scrollIntoView({ block: "nearest" });
  } else if (e.key === "Enter") {
    e.preventDefault();
    pickManualStudent(vis[Math.max(i, 0)]);
  }
}

/* Date chips */
function setManualDate(offset) {
  const d = new Date();
  d.setDate(d.getDate() - offset);
  $ma("manualDate").value = localISO(d);
  syncDateChips();
}

function syncDateChips() {
  const v = $ma("manualDate").value;
  document.querySelectorAll(".ma-chip[data-offset]").forEach((c) => {
    const d = new Date();
    d.setDate(d.getDate() - Number(c.dataset.offset));
    c.classList.toggle("on", localISO(d) === v);
  });
  validateManualForm();
}

/* Credited estimate + validation */
function manualWorkedMinutes() {
  const [ih, im] = ($ma("manualTimeIn").value || "").split(":").map(Number);
  const [oh, om] = ($ma("manualTimeOut").value || "").split(":").map(Number);
  if ([ih, im, oh, om].some(Number.isNaN)) return null;
  return oh * 60 + om - (ih * 60 + im) - (Number($ma("manualBreak").value) || 0);
}

function validateManualForm() {
  const mins = manualWorkedMinutes();
  const ok = mins !== null && mins > 0;
  const box = $ma("maSummary");

  box.classList.toggle("error", mins !== null && !ok);
  $ma("maCredited").textContent = ok ? `${Math.floor(mins / 60)}h ${String(mins % 60).padStart(2, "0")}m` : "—";
  box.firstElementChild.textContent =
    mins !== null && !ok ? "Time out must be after time in, after break" : "Break is deducted from total time";

  $ma("maSubmit").disabled = !(
    ok &&
    $ma("manualStudentSelect").value &&
    $ma("manualDate").value &&
    $ma("manualReason").value.trim()
  );
}

/* Bindings */
["manualTimeIn", "manualTimeOut", "manualBreak"].forEach((id) => $ma(id).addEventListener("input", validateManualForm));

$ma("manualReason").addEventListener("input", (e) => {
  $ma("maReasonCount").textContent = e.target.value.length;
  validateManualForm();
});

document.querySelectorAll(".ma-chip[data-reason]").forEach((c) =>
  c.addEventListener("click", () => {
    $ma("manualReason").value = c.dataset.reason;
    $ma("manualReason").dispatchEvent(new Event("input"));
    $ma("manualReason").focus();
  })
);

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape" && $ma("manual-attendance-modal").classList.contains("show")) closeManualAttendanceModal();
});

/* Submit */
function submitManualAttendance() {
  const btn = $ma("maSubmit");
  if (btn.disabled) return;
  btn.disabled = true;

  const body = new URLSearchParams({
    studentID: $ma("manualStudentSelect").value,
    date: $ma("manualDate").value,
    status: $ma("manualStatus").value,
    timeIn: $ma("manualTimeIn").value,
    timeOut: $ma("manualTimeOut").value,
    breakTime: $ma("manualBreak").value || 0,
    reason: $ma("manualReason").value.trim(),
  });

  fetch("saveManualAttendance.php", { method: "POST", body })
    .then((res) => res.json())
    .then((data) => {
      if (data.success) {
        closeManualAttendanceModal();
        loadAttendance();
      }
      showToast(data.message, data.success);
    })
    .catch(() => showToast("Server error. Try again.", false))
    .finally(validateManualForm);
}

// clock
window.onload = function () {
    updateClock();
    setInterval(updateClock, 1000);
};