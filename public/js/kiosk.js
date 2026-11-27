const input = document.getElementById("rfidInput");
let timer = null, isSubmitting = false, lastScan = 0;

function showToast(message, ok = true) {
    const box = document.getElementById("toastContainer");
    const t = document.createElement("div");
    t.classList.add("toast", ok ? "success" : "error");
    t.innerHTML = `<div class="toast-icon">${ok ? "✓" : "!"}</div><div class="toast-message"></div>`;
    t.querySelector(".toast-message").textContent = message;
    box.appendChild(t);
    setTimeout(() => t.remove(), 3500);
}

function updateClock() {
    document.getElementById("clock").innerText = new Date().toLocaleTimeString();
}
setInterval(updateClock, 1000); updateClock();

// keep the cursor in the scan box, since the reader types into whatever has focus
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
        const ok = /SUCCESS|LUNCH BREAK STARTED|RETURNED FROM LUNCH/.test(text);
        showToast(text, ok);
    })
    .catch(err => showToast(err.message || "Server error. Try again.", false))
    .finally(() => { isSubmitting = false; input.focus(); });
}

input.addEventListener("keydown", e => { if (e.key === "Enter") { e.preventDefault(); clearTimeout(timer); submitTap(); } });
input.addEventListener("input", () => { clearTimeout(timer); timer = setTimeout(submitTap, 300); });