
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

const input = document.getElementById("rfidInput");
let timer = null, isSubmitting = false, lastScan = 0;

function updateClock() {
    document.getElementById("clock").innerText = new Date().toLocaleTimeString();
}

setInterval(updateClock, 1000); updateClock();

input.focus();
input.addEventListener("blur", () => setTimeout(() => input.focus(), 50));

function submitTap() {
    const rfid = input.value.trim();
    input.value = "";
    if (!rfid || isSubmitting) return;

    const now = Date.now();
    if (now - lastScan < 2000) return;
    lastScan = now;
    isSubmitting = true;

    fetch("rfid_login.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "rfid=" + encodeURIComponent(rfid)
    })
    .then(res => {
        if (!res.ok) throw new Error("Device not authorized");
        return res.text();
    })
    .then(text => {
        if (text.trim().startsWith("<")) throw new Error("Device not authorized");
        const [type, data] = parseScan(text, rfid);
        showRfidToast(type, data);
    })
    .catch(err => showRfidToast("error", { message: err.message || "Server error. Try again." }))
    .finally(() => { isSubmitting = false; input.focus(); });
}

input.addEventListener("keydown", e => { if (e.key === "Enter") { e.preventDefault(); clearTimeout(timer); submitTap(); } });
input.addEventListener("input", () => { clearTimeout(timer); timer = setTimeout(submitTap, 300); });