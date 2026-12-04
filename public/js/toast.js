const TOAST_MAX = 4;

const nm = d => d.name ? `, <b>${d.name}</b>` : "";
const lateNote = d => d.late === true ? " <em>Marked late.</em>" : d.late > 0 ? ` <em>${d.late} min late.</em>` : "";

const TOAST_TYPES = {
  in: {
    icon: "bx-log-in", badge: "bx-check", title: "Time In Recorded", tag: "Timed In",
    msg: d => `Welcome${nm(d)}. Your OJT shift has started.${lateNote(d)}`
  },
  out: {
    icon: "bx-log-out", badge: "bx-check", title: "Time Out Recorded", tag: "Shift Ended",
    msg: d => `Great work today${nm(d)}.${d.duration ? ` Logged <em>${d.duration}</em> for this session.` : ""}`
  },
  done: {
    icon: "bx-award", badge: "bx-check", title: "OJT Hours Completed!", tag: "100% Done",
    msg: d => `Congratulations${nm(d)}! You've completed all${d.total ? ` <em>${d.total}</em>` : ""} required OJT hours.`,
    duration: 8000
  },
  lunch: {
    icon: "bx-restaurant", badge: "bx-time-five", title: "Lunch Break Started", tag: "On Break",
    msg: d => `Enjoy your break${nm(d)}. Scan again ${d.minutes ? `after <em>${d.minutes} min</em>` : "when it's over"}.`
  },
  back: {
    icon: "bx-log-in-circle", badge: "bx-check", title: "Back From Lunch", tag: "Working",
    msg: d => `Welcome back${nm(d)}. Your shift continues.`
  },
  success: {
    icon: "bx-check-circle", badge: "bx-check", title: "Success", tag: "Done",
    msg: d => d.message || ""
  },
  error: {
    icon: "bx-error-circle", badge: "bx-x", title: "Action Failed", tag: "Error",
    msg: d => d.message || "Please try again."
  },
  unknown: {
    icon: "bx-id-card", badge: "bx-error", title: "RFID Not Registered", tag: "Unrecognized",
    msg: () => `This badge isn't linked to an active profile. Try another card or ask an admin to register it.`,
    duration: 6000
  }
};

function esc(s) {
  const el = document.createElement("div");
  el.textContent = s ?? "";
  return el.innerHTML;
}

function showRfidToast(type, data = {}) {
  const cfg = TOAST_TYPES[type];
  if (!cfg) return;

  const box = document.getElementById("toastContainer");
  while (box.children.length >= TOAST_MAX) box.firstElementChild.remove();

  const safe = { ...data, name: esc(data.name), duration: esc(data.duration), total: esc(data.total), message: esc(data.message) };

  const chips = [];
  if (data.time)  chips.push(`<span class="toast-chip"><i class='bx bx-time-five'></i>${esc(data.time)}</span>`);
  if (data.hours != null) chips.push(`<span class="toast-chip"><i class='bx ${type === "done" ? "bxs-badge-check" : "bx-hourglass"}'></i>${esc(data.hours)} / ${esc(data.total || 300)} hrs</span>`);
  if (data.id)    chips.push(`<span class="toast-chip"><i class='bx bx-chip'></i>ID ${esc(data.id)}</span>`);

  const t = document.createElement("div");
  t.className = `toast ${type}`;
  t.style.setProperty("--dur", (cfg.duration || 4500) + "ms");
  t.setAttribute("role", type === "unknown" ? "alert" : "status");
  t.innerHTML = `
    <div class="toast-icon">
      <i class='bx ${cfg.icon}'></i>
      <span class="toast-badge"><i class='bx ${cfg.badge}'></i></span>
    </div>
    <div class="toast-body">
      <div class="toast-head">
        <span class="toast-title">${cfg.title}</span>
        <span class="toast-tag">${cfg.tag}</span>
      </div>
      <div class="toast-message">${cfg.msg(safe)}</div>
      ${chips.length ? `<div class="toast-foot"><div class="toast-chips">${chips.join("")}</div></div>` : ""}
    </div>
  `;

  const dismiss = () => {
    if (t.classList.contains("leaving")) return;
    t.classList.add("leaving");
    setTimeout(() => t.remove(), 250);
  };

  t.onclick = dismiss;
  t.addEventListener("animationend", e => { if (e.animationName === "toastProgress") dismiss(); });

  box.appendChild(t);
}

function showToast(message, ok = true) {
  showRfidToast(ok ? "success" : "error", { message });
}

function parseScan(text, rfid) {
  const t = text.trim();
  const time = new Date().toLocaleTimeString("en-PH", { hour: "2-digit", minute: "2-digit" });

  if (/^TIME IN SUCCESS/i.test(t)) return ["in", { time, late: /\(late\)/i.test(t) }];

  const out = t.match(/^TIME OUT SUCCESS \(([\d.]+) hrs\)/i);
  if (out) {
    const mins = Math.round(parseFloat(out[1]) * 60);
    return ["out", { time, duration: `${Math.floor(mins / 60)}h ${mins % 60}m` }];
  }

  if (/LUNCH BREAK STARTED/i.test(t)) return ["lunch", { time }];
  if (/RETURNED FROM LUNCH/i.test(t)) return ["back", { time }];
  if (/not registered/i.test(t))      return ["unknown", { id: rfid }];

  return ["error", { message: t }];
}