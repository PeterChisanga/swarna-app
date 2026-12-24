"use strict";
/*
 * Milling page: Production forms (hourly reading with an optional density block, and the density reading).
 * Every form shows a preview pop-up before anything is saved.
 * Depends on app.js (E, esc, api, openModal, closeModal, setModalError, toast, flashToast, fmtDate,
 * millShift, millOperatingDate).
 */
(function () {
    const fieldEls = (form) => [...form.querySelectorAll("[data-capture]")];
    const val = (form, name) =>
        form.querySelector(`[name="${name}"]`)?.value.trim() ?? "";
    const DENSITY_BLOCK = [
        "ball_mill_density",
        "classifier_density",
        "water_flowrate_m3h",
        "water_totalizer_m3",
    ];
    const fmtNum = (n) =>
        Number(n).toLocaleString("en-US", { maximumFractionDigits: 4 });

    /* Milling readings are reported at the end of the hour they cover: 08:00 belongs to Night, 18:00 to Day. */
    function millShift(time) {
        const t = String(time).slice(0, 5);
        return t > PLANT.dayStart && t <= PLANT.dayEnd ? "Day" : "Night";
    }

    function millOperatingDate(date, time) {
        if (String(time).slice(0, 5) > PLANT.dayStart) return date;
        const d = new Date(date + "T12:00:00Z");
        d.setUTCDate(d.getUTCDate() - 1);
        return d.toISOString().slice(0, 10);
    }

    /* ---------- plant clock (server time in the plant time zone) ---------- */
    function plantNow() {
        const c = window.PLANT_NOW;
        if (!c) return null;
        const d = new Date(
            c.epoch * 1000 + (Date.now() - c.loaded) + c.offset * 60000,
        );
        const p = (n) => String(n).padStart(2, "0");
        return {
            date: `${d.getUTCFullYear()}-${p(d.getUTCMonth() + 1)}-${p(d.getUTCDate())}`,
            time: `${p(d.getUTCHours())}:${p(d.getUTCMinutes())}`,
        };
    }

    /* ---------- validation ---------- */
    function clearErrors(form) {
        form.querySelectorAll(".field-error").forEach((x) => {
            x.textContent = "";
        });
        form.querySelectorAll("[aria-invalid]").forEach((x) =>
            x.removeAttribute("aria-invalid"),
        );
    }

    function showError(form, name, message) {
        const err = form.querySelector(`[data-error-for="${name}"]`);
        const input = form.querySelector(`[name="${name}"]`);
        if (err) err.textContent = message;
        if (input) input.setAttribute("aria-invalid", "true");
        return input;
    }

    function validate(form) {
        clearErrors(form);
        let first = null;
        const fail = (name, msg) => {
            const el = showError(form, name, msg);
            first = first || el;
        };

        fieldEls(form).forEach((el) => {
            const v = el.value.trim();
            const label = el.dataset.label;

            if (el.dataset.required === "1" && !v)
                return fail(el.name, `${label} is required.`);

            if (v && el.dataset.kind === "number") {
                if (!/^-?(?:\d+\.?\d*|\.\d+)$/.test(v))
                    return fail(
                        el.name,
                        `Enter a number for ${label} (for example 2.5).`,
                    );
                const min = el.dataset.min,
                    max = el.dataset.max;
                if (
                    (min !== undefined && Number(v) < Number(min)) ||
                    (max !== undefined && Number(v) > Number(max))
                ) {
                    return fail(
                        el.name,
                        `${label} is outside the possible range. Check the value.`,
                    );
                }
            }
        });

        // Hourly screen: any density value makes both densities required.
        if (
            form.dataset.form === "hourly" &&
            DENSITY_BLOCK.some((n) => val(form, n) !== "")
        ) {
            ["ball_mill_density", "classifier_density"].forEach((n) => {
                if (val(form, n) === "")
                    fail(
                        n,
                        "Required when any density or water value is entered.",
                    );
            });
        }

        // The reading cannot be in the future.
        const d = val(form, "reading_date"),
            t = val(form, "reading_time"),
            now = plantNow();
        if (
            d &&
            t &&
            now &&
            (d > now.date || (d === now.date && t > now.time))
        ) {
            fail(
                "reading_time",
                "The reading date and time cannot be in the future.",
            );
        }

        // Particle size: at least one percentage must be filled in.
        if (
            form.dataset.form === "psize" &&
            ["passing_75um_pct", "passing_106um_pct", "retained_pct"].every(
                (n) => val(form, n) === "",
            )
        ) {
            fail("passing_75um_pct", "Fill in at least one value.");
        }

        if (first) first.focus();
        return !first;
    }

    function collect(form) {
        const payload = {};
        fieldEls(form).forEach((el) => {
            payload[el.name] = el.value.trim();
        });
        return payload;
    }

    function showServerErrors(form, errors) {
        clearErrors(form);
        let first = null;
        Object.entries(errors || {}).forEach(([name, messages]) => {
            const input = showError(form, name, messages[0]);
            first = first || input;
        });
        first?.focus();
    }

    /* ---------- date and time helpers ---------- */
    function guardClock(form) {
        const dEl = form.querySelector('[name="reading_date"]');
        const tEl = form.querySelector('[name="reading_time"]');
        if (!dEl || !tEl) return;

        const fix = () => {
            const now = plantNow();
            if (!now || !dEl.value) return;
            if (dEl.value > now.date) {
                dEl.value = now.date;
                toast(
                    "The reading date cannot be in the future. Set to today.",
                );
            }
            if (dEl.value === now.date && tEl.value && tEl.value > now.time) {
                tEl.value = now.time;
                toast(
                    "The reading time cannot be in the future. Set to the current time.",
                );
            }
        };
        dEl.addEventListener("change", fix);
        tEl.addEventListener("change", fix);
    }

    function bindDerived(form, targetSel) {
        const target = E(targetSel);
        const upd = () => {
            const d = val(form, "reading_date"),
                t = val(form, "reading_time");
            if (target) {
                target.textContent =
                    d && t
                        ? `Operating date: ${fmtDate(millOperatingDate(d, t))} · ${millShift(t)} shift`
                        : "";
            }
        };
        form.addEventListener("input", upd);
        form.addEventListener("change", upd);
        form.addEventListener("reset", () => setTimeout(upd, 0));
        upd();
    }

    /* ---------- preview pop-up ---------- */
    function pvRow(form, name) {
        const el = form.querySelector(`[name="${name}"]`);
        if (!el) return "";
        const v = el.value.trim();
        const text =
            el.tagName === "SELECT" && v
                ? el.options[el.selectedIndex].text
                : v;
        const unit = el.dataset.unit || "";
        return (
            `<div class="pv-row"><span class="pv-label">${esc(el.dataset.label)}</span>` +
            `<span class="pv-value ${v === "" ? "blank" : ""}">${v !== "" ? esc(text) + (unit ? " " + esc(unit) : "") : "No reading"}</span></div>`
        );
    }
    const pvRows = (form, names) => names.map((n) => pvRow(form, n)).join("");

    function readingMeta(p, team = "Production") {
        return (
            `<span><b>Section:</b> Milling</span><span><b>Team:</b> ${esc(team)}</span>` +
            `<span><b>Mill:</b> ${esc(p.mill)}</span>` +
            `<span><b>Reading:</b> ${esc(fmtDate(p.reading_date))} · ${esc(p.reading_time)}</span>` +
            `<span><b>Operating date:</b> ${esc(fmtDate(millOperatingDate(p.reading_date, p.reading_time)))}</span>` +
            `<span><b>Shift:</b> ${esc(millShift(p.reading_time))}</span>`
        );
    }

    /* The calculation comes from the server so the rule lives in one place (MillingTonnage). */
    async function hourlyCalc(form, p) {
        const q = new URLSearchParams({
            mill: p.mill,
            reading_date: p.reading_date,
            reading_time: p.reading_time,
            feed_totalizer_t: p.feed_totalizer_t,
        });
        try {
            const res = await fetch(form.dataset.previewUrl + "?" + q, {
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                credentials: "same-origin",
            });
            return res.ok ? await res.json() : null;
        } catch (e) {
            return null;
        }
    }

    function calcRows(c) {
        if (!c) return "";
        let body = `<div class="preview-group">Calculated from the feed totalizer</div>`;

        if (!c.previous) {
            return (
                body +
                `<div class="pv-row"><span class="pv-label">Hourly tonnage</span><span class="pv-value blank">No earlier reading for this mill</span></div>`
            );
        }

        body += `<div class="pv-row"><span class="pv-label">Previous reading</span><span class="pv-value">${esc(fmtDate(c.previous.date))} · ${esc(c.previous.time)} · ${esc(c.previous.totalizer)} t</span></div>`;

        if (c.flag === "check") {
            return (
                body +
                `<div class="field-warn">The totalizer is lower than the previous reading. Check for a reset or a typing error. This reading will show Check totalizer and be left out of totals.</div>`
            );
        }

        return (
            body +
            `<div class="pv-row"><span class="pv-label">Hourly tonnage</span><span class="pv-value">${esc(fmtNum(c.tonnes))} t in ${esc(c.minutes)} min</span></div>`
        );
    }

    /* ---------- submit ---------- */
    async function submit(form, cfg, payload) {
        const confirmBtn = E("#preview-confirm");
        confirmBtn.disabled = true;
        const res = await api(cfg.method, cfg.url, payload);
        confirmBtn.disabled = false;

        if (res.ok) {
            closeModal();
            flashToast(res.data.message || "Saved");
            const p = new URLSearchParams(window.location.search);
            if (res.data.operating_date) p.set("date", res.data.operating_date);
            p.delete("shift");
            window.location.href =
                window.location.pathname + "?" + p.toString();
            return;
        }

        if (res.status === 422) {
            closeModal();
            showServerErrors(form, res.data.errors);
            toast(res.data.message || "Check the highlighted fields.");
            return;
        }

        if (res.status === 409) {
            closeModal();
            toast(res.data.message || "This reading already exists.");
            return;
        }

        setModalError(res.data.message || "Could not save. Try again.");
    }

    function bind(form, build) {
        form.addEventListener("submit", async (e) => {
            e.preventDefault();
            if (!validate(form)) return;
            const payload = collect(form);
            returnFocus = e.submitter;
            const cfg = await build(form, payload);
            if (!cfg) return;
            openModal(
                cfg.title,
                cfg.meta,
                cfg.body,
                "Confirm and submit",
                () => submit(form, cfg, payload),
                "Go back and edit",
            );
        });
    }

    /* ---------- hourly reading ---------- */
    const hourlyForm = E("#form-hourly");
    if (hourlyForm) {
        bind(hourlyForm, async (form, p) => {
            const calc = await hourlyCalc(form, p);
            const hasDensity = DENSITY_BLOCK.some((n) => p[n] !== "");

            return {
                method: "POST",
                url: form.dataset.url,
                title: "Hourly reading · review",
                meta: readingMeta(p),
                body:
                    `<div class="preview-group">Hourly reading</div>` +
                    pvRows(form, [
                        "feed_rate_tph",
                        "feed_totalizer_t",
                        "belt_speed_ms",
                    ]) +
                    calcRows(calc) +
                    `<div class="preview-group">Densities and water flow</div>` +
                    (hasDensity
                        ? pvRows(form, DENSITY_BLOCK)
                        : `<div class="pv-row"><span class="pv-label">Density block</span><span class="pv-value blank">Not entered. No density row will be saved.</span></div>`) +
                    (p.notes
                        ? `<div class="preview-group">Notes</div>` +
                          pvRows(form, ["notes"])
                        : ""),
            };
        });
        guardClock(hourlyForm);
        bindDerived(hourlyForm, "#derived-hourly");
    }

    /* ---------- density reading ---------- */
    const densityForm = E("#form-density");
    if (densityForm) {
        bind(densityForm, (form, p) => ({
            method: "POST",
            url: form.dataset.url,
            title: "Density reading · review",
            meta: readingMeta(p),
            body:
                pvRows(form, DENSITY_BLOCK) +
                (p.notes ? pvRows(form, ["notes"]) : ""),
        }));
        guardClock(densityForm);
        bindDerived(densityForm, "#derived-density");
    }

    /* ---------- feed analysis (Lab) ---------- */
    const ELEMENT = /_pct$|^extra_\d+$/;
    const feedForm = E("#form-feed");
    if (feedForm) {
        bind(feedForm, (form, p) => {
            const filled = fieldEls(form)
                .map((el) => el.name)
                .filter((n) => ELEMENT.test(n) && p[n] !== "");
            return {
                method: "POST",
                url: form.dataset.url,
                title: "Feed analysis · review",
                meta: readingMeta(p, "Lab"),
                body:
                    pvRow(form, "stream_name") +
                    `<div class="preview-group">Elements analysed</div>` +
                    pvRows(form, filled) +
                    `<p class="micro">Blank elements are saved as not analysed, never as 0.</p>` +
                    (p.notes ? pvRows(form, ["notes"]) : ""),
            };
        });
        guardClock(feedForm);
        bindDerived(feedForm, "#derived-feed");
    }

    /* ---------- particle size (Lab) ---------- */
    const psizeForm = E("#form-psize");
    if (psizeForm) {
        bind(psizeForm, (form, p) => ({
            method: "POST",
            url: form.dataset.url,
            title: "Particle size · review",
            meta: readingMeta(p, "Lab"),
            body:
                pvRows(form, [
                    "stream_name",
                    "passing_75um_pct",
                    "passing_106um_pct",
                    "retained_pct",
                ]) + (p.notes ? pvRows(form, ["notes"]) : ""),
        }));
        guardClock(psizeForm);
        bindDerived(psizeForm, "#derived-psize");
    }

    /* ---------- tabs ---------- */
    document.querySelectorAll("#report-tabs [data-tab]").forEach((btn) => {
        btn.addEventListener("click", () => {
            document
                .querySelectorAll("#report-tabs [data-tab]")
                .forEach((b) => {
                    const on = b === btn;
                    b.classList.toggle("active", on);
                    b.setAttribute("aria-selected", on ? "true" : "false");
                    const panel = E("#panel-" + b.dataset.tab);
                    if (panel) panel.hidden = !on;
                });
        });
    });

    /* ---------- mill filter ---------- */
    E("#mill-filter")?.addEventListener("change", (e) => {
        const p = new URLSearchParams(window.location.search);
        if (e.target.value === "all") p.delete("mill");
        else p.set("mill", e.target.value);
        window.location.search = p.toString();
    });

    /* ---------- View button in Recent readings ---------- */
    function showDetail(d, trigger) {
        returnFocus = trigger;
        const meta = Object.entries(d.meta)
            .map(([k, v]) => `<span><b>${esc(k)}:</b> ${esc(v)}</span>`)
            .join("");

        let body = "";
        d.rows.forEach((r) => {
            body +=
                `<div class="pv-row"><span class="pv-label">${esc(r.label)}</span>` +
                `<span class="pv-value ${r.value === null ? "blank" : ""}">${r.value === null ? "Not reported" : esc(r.value)}</span></div>`;
        });

        body +=
            `<div class="preview-group">Notes</div><div class="pv-row"><span class="pv-label">Notes</span>` +
            `<span class="pv-value ${d.notes ? "" : "blank"}">${d.notes ? esc(d.notes) : "No notes entered"}</span></div>`;

        if (d.review_note) {
            body += `<div class="pv-row"><span class="pv-label">Review note</span><span class="pv-value">${esc(d.review_note)}</span></div>`;
        }

        openModal(d.title, meta, body, null, null, "Close");
    }

    E("#recent-rows")?.addEventListener("click", (e) => {
        const btn = e.target.closest("[data-detail]");
        if (!btn) return;
        try {
            showDetail(JSON.parse(btn.dataset.detail), btn);
        } catch (err) {
            toast("Could not open the details.");
        }
    });
})();
