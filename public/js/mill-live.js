"use strict";
/* Milling page: ticking timers, the switch to "Not running" when the limit passes, and a quiet 30-second check. */
(function () {
    const root = document.getElementById("mill-live");
    if (!root) return;

    const pad = (n) => String(n).padStart(2, "0");

    function fmt(sec) {
        sec = Math.max(0, Math.floor(sec));
        const d = Math.floor(sec / 86400);
        const h = Math.floor((sec % 86400) / 3600);
        const m = Math.floor((sec % 3600) / 60);
        const s = sec % 60;
        return (d ? d + "d " : "") + pad(h) + ":" + pad(m) + ":" + pad(s);
    }

    function minutesText(min) {
        const h = Math.floor(min / 60),
            m = min % 60;
        return ((h ? h + " h " : "") + (m ? m + " min" : "")).trim();
    }

    // Use the server's clock so a wrong clock on this PC does not skew the timers.
    const offset = Number(root.dataset.serverNow) * 1000 - Date.now();
    const nowSec = () => (Date.now() + offset) / 1000;
    const downAfter = Number(root.dataset.downAfter);
    const cards = [...root.querySelectorAll(".live-banner[data-mill]")];

    function setStopped(card) {
        card.dataset.liveState = "stopped";
        card.classList.remove("crusher-running");
        card.classList.add("crusher-stopped");

        const icon = card.querySelector(".crusher-icon");
        icon.classList.remove("is-running");
        icon.classList.add("is-closed");

        const dot = card.querySelector(".state-dot");
        dot.classList.remove("running");
        dot.classList.add("stopped");

        card.querySelector("[data-status-text]").textContent = "Not running";
        const label = card.querySelector("[data-since-label]");
        if (label) label.textContent = "No reading for";

        card.querySelector("[data-chip-feed]")?.remove();
        const reason = document.createElement("span");
        reason.className = "live-chip bad";
        reason.textContent = "No reading for over " + minutesText(downAfter);
        card.querySelector("[data-chips]").prepend(reason);
    }

    function tick() {
        const now = nowSec();
        cards.forEach((card) => {
            const timer = card.querySelector("[data-since]");
            if (timer)
                timer.textContent = fmt(now - Number(timer.dataset.since));

            if (
                card.dataset.liveState === "running" &&
                card.dataset.downAt &&
                now >= Number(card.dataset.downAt)
            ) {
                setStopped(card);
            }
        });
    }
    tick();
    setInterval(tick, 1000);

    // Tell the user when readings changed elsewhere; never reload (it would wipe a half-filled form).
    const notice = document.getElementById("live-refresh");

    async function poll() {
        if (document.visibilityState !== "visible" || !notice || !notice.hidden)
            return;
        try {
            const res = await fetch(root.dataset.statusUrl, {
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                credentials: "same-origin",
            });
            if (
                !res.ok ||
                !(res.headers.get("content-type") || "").includes(
                    "application/json",
                )
            )
                return;
            const d = await res.json();

            const changed = cards.some((card) => {
                const s = d.mills && d.mills[card.dataset.mill];
                return (
                    s &&
                    (String(s.since ?? "") !== (card.dataset.liveLast || "") ||
                        s.state !== card.dataset.liveState)
                );
            });
            const shiftChanged = d.shift && d.shift !== root.dataset.shift;
            if (changed || shiftChanged) notice.hidden = false;
        } catch (e) {
            /* network blip: try again next time */
        }
    }
    setInterval(poll, 30000);

    document
        .getElementById("live-reload")
        ?.addEventListener("click", () => window.location.reload());

    /* ---------- Switch off / Switch on ---------- */
    function plantNow() {
        const c = window.PLANT_NOW;
        if (!c) return { date: "", time: "" };
        const d = new Date(
            c.epoch * 1000 + (Date.now() - c.loaded) + c.offset * 60000,
        );
        return {
            date: `${d.getUTCFullYear()}-${pad(d.getUTCMonth() + 1)}-${pad(d.getUTCDate())}`,
            time: `${pad(d.getUTCHours())}:${pad(d.getUTCMinutes())}`,
        };
    }

    function openSwitchModal(mill, action, trigger) {
        const off = action === "off";
        const now = plantNow();
        returnFocus = trigger;

        const body =
            `<div class="edit-grid">` +
            (off
                ? `<div class="full"><label for="mm-reason">Reason</label>` +
                  `<input id="mm-reason" type="text" maxlength="255" autocomplete="off" placeholder="e.g. mill choke, power failure, liner change"></div>`
                : "") +
            `<div><label for="mm-date">Date</label><input id="mm-date" type="date" value="${now.date}" max="${now.date}"></div>` +
            `<div><label for="mm-time">Time</label><input id="mm-time" type="time" value="${now.time}"></div>` +
            `</div>`;

        openModal(
            `${mill} · ${off ? "switch off" : "switch on"}`,
            `<span><b>Section:</b> Milling</span><span><b>Mill:</b> ${esc(mill)}</span>`,
            body,
            off ? "Switch off" : "Switch on",
            async () => {
                const reason = off
                    ? document.getElementById("mm-reason").value.trim()
                    : "";
                if (off && !reason) {
                    setModalError(
                        "Enter the reason the mill was switched off.",
                    );
                    document.getElementById("mm-reason").focus();
                    return;
                }

                const confirmBtn = document.getElementById("preview-confirm");
                confirmBtn.disabled = true;
                const res = await api("POST", root.dataset.eventUrl, {
                    mill,
                    event: off ? "Stopped" : "Started",
                    reason,
                    reading_date: document.getElementById("mm-date").value,
                    reading_time: document.getElementById("mm-time").value,
                });
                confirmBtn.disabled = false;

                if (res.ok) {
                    closeModal();
                    flashToast(res.data.message || "Saved");
                    window.location.reload();
                    return;
                }

                const firstError = res.data.errors
                    ? Object.values(res.data.errors)[0][0]
                    : null;
                setModalError(
                    firstError ||
                        res.data.message ||
                        "Could not save. Try again.",
                );
            },
            "Cancel",
        );
    }

    root.addEventListener("click", (e) => {
        const btn = e.target.closest("[data-mill-action]");
        if (btn)
            openSwitchModal(btn.dataset.millName, btn.dataset.millAction, btn);
    });
})();
