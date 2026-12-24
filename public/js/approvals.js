"use strict";

/* Approvals for all configured sections. Depends on app.js. */
(function () {
    const tbody = E("#admin-rows");
    const base = tbody?.dataset.base || "";

    const report = (kind) =>
        (window.APPROVAL_REPORTS || {})[kind] || {
            section: "",
            label: "Record",
        };

    const pairs = (list = []) => list.map((value) => [value, value]);

    const withCurrent = (list = [], current) =>
        current && !list.includes(current) ? [...list, current] : list;

    /* ---------- Filters ---------- */
    E("#filter-form")?.addEventListener("change", (event) => {
        const form = event.currentTarget;

        if (event.target.name === "section") {
            form.elements.type.value = "all";
        }

        form.submit();
    });

    /* ---------- Tabs ---------- */
    function showPane(name) {
        document
            .querySelectorAll("#admin-tabs [data-admin]")
            .forEach((button) => {
                button.classList.toggle(
                    "active",
                    button.dataset.admin === name,
                );
            });

        if (E("#admin-review")) E("#admin-review").hidden = name !== "review";
        if (E("#admin-lists")) E("#admin-lists").hidden = name !== "lists";

        history.replaceState(
            null,
            "",
            name === "lists"
                ? "#lists"
                : window.location.pathname + window.location.search,
        );
    }

    document.querySelectorAll("#admin-tabs [data-admin]").forEach((button) => {
        button.addEventListener("click", () => showPane(button.dataset.admin));
    });

    if (window.location.hash === "#lists") showPane("lists");

    async function send(method, url, payload) {
        try {
            return await api(method, url, payload);
        } catch {
            return {
                ok: false,
                data: { message: "Could not reach the server. Try again." },
            };
        }
    }

    function done(res, fallback) {
        if (!res?.ok) return false;

        flashToast(res.data?.message || fallback);
        window.location.reload();
        return true;
    }

    const recordUrl = (kind, id) =>
        `${base}/${encodeURIComponent(kind)}/${encodeURIComponent(id)}`;

    /* ---------- Reject ---------- */
    function reject(kind, id, trigger) {
        returnFocus = trigger;
        const info = report(kind);

        openModal(
            "Reject this record",
            `<span><b>${esc(info.section)}</b> · ${esc(info.label)}</span>`,
            `<p class="micro">A reason is required and stays in the review log.</p>
             <label for="review-reason" class="pv-label">Reason for rejection</label>
             <textarea id="review-reason" rows="4"
                       class="review-reason" maxlength="255"></textarea>`,
            "Reject record",
            async () => {
                const reason = E("#review-reason").value.trim();

                if (!reason) {
                    setModalError("Enter a reason for rejecting this record.");
                    E("#review-reason").focus();
                    return;
                }

                const res = await send(
                    "POST",
                    recordUrl(kind, id) + "/reject",
                    { review_note: reason },
                );

                if (!done(res, "Record rejected with a reason")) {
                    setModalError(
                        res.data?.message || "Could not reject the record.",
                    );
                }
            },
            "Cancel",
        );
    }

    /* ---------- Edit field definitions ---------- */
    function editFields(kind, d) {
        const L = window.LISTS || {};

        if (kind === "moisture") {
            return [
                ["moisture_reading_date", "Moisture reading date", "date"],
                ["moisture_reading_time", "Moisture reading time", "time"],
                [
                    "crushed_ore_moisture_pct",
                    "Crushed ore moisture (%)",
                    "number",
                ],
                ["moisture_notes", "Moisture notes", "textarea", null, true],
            ];
        }

        if (kind === "shift") {
            const fields = [
                ["crushing_reading_date", "Crushing reading date", "date"],
                ["crushing_reading_time", "Crushing reading time", "time"],
                [
                    "crushing_ore_type",
                    "Crushing ore type",
                    "select",
                    pairs(withCurrent(L.oreTypes, d.values.crushing_ore_type)),
                ],
                ["crushing_ore_name_id", "Crushing ore name / ID", "text"],
                ["crushing_start_time", "Crushing start time", "time"],
            ];

            if (d.stage === "Closed") {
                fields.push(
                    [
                        "crushing_moisture_sample_id",
                        "Crushing moisture sample",
                        "select",
                        (d.moisture_options || []).map((o) => [
                            String(o.id),
                            o.label,
                        ]),
                        true,
                    ],
                    [
                        "crusher_trucks_crushed",
                        "Crusher trucks crushed",
                        "text",
                    ],
                    ["crushing_stop_time", "Crushing stop time", "time"],
                    [
                        "crusher_running_hours",
                        "Crusher running hours (h)",
                        "number",
                    ],
                    [
                        "crusher_downtime_hours",
                        "Crusher downtime (h)",
                        "number",
                    ],
                    [
                        "crusher_downtime_reason",
                        "Crusher downtime reason",
                        "text",
                    ],
                    ["ore_stockpile_pct", "Ore stockpile (%)", "number"],
                    [
                        "crushing_shift_notes",
                        "Crushing report note",
                        "textarea",
                        null,
                        true,
                    ],
                );
            }

            return fields;
        }

        const milling = {
            "milling-hourly": [
                ["feed_rate_tph", "Feed rate (t/h)", "number"],
                ["feed_totalizer_t", "Feed totalizer (t)", "number"],
                ["belt_speed_ms", "Belt speed (m/s)", "number"],
            ],

            "milling-density": [
                ["ball_mill_density", "Ball mill density", "number"],
                ["classifier_density", "Classifier density", "number"],
                ["water_flowrate_m3h", "Water flow rate (m³/h)", "number"],
                ["water_totalizer_m3", "Water totalizer (m³)", "number"],
            ],

            "milling-feed": [
                ["tcu_pct", "Total copper / TCu (%)", "number"],
                ["ascu_pct", "Acid soluble copper / ASCu (%)", "number"],
                ["scu_pct", "Sulphide copper / SCu (%)", "number"],
                ["ca_pct", "Calcium / Ca (%)", "number"],
                ["zn_pct", "Zinc / Zn (%)", "number"],
                ["s_pct", "Sulphur / S (%)", "number"],
                ["fe_pct", "Iron / Fe (%)", "number"],
                ["k_pct", "Potassium / K (%)", "number"],
                ["mg_pct", "Magnesium / Mg (%)", "number"],
                ["sio2_pct", "Silica / SiO₂ (%)", "number"],
                ["co_pct", "Cobalt / Co (%)", "number"],
            ],

            "milling-psize": [
                ["passing_75um_pct", "Passing 75 µm (%)", "number"],
                ["passing_106um_pct", "Passing 106 µm (%)", "number"],
                ["retained_pct", "Retained (%)", "number"],
            ],
        };

        if (!milling[kind]) throw new Error("Unknown editor");

        const fields = [
            ["reading_date", "Reading date", "date"],
            ["reading_time", "Reading time", "time"],
            ["mill", "Mill", "select", pairs(["BM1", "BM2"])],
        ];

        if (kind === "milling-feed" || kind === "milling-psize") {
            fields.push([
                "stream_name",
                "Sample stream",
                "select",
                pairs(withCurrent(L.millingStreams, d.values.stream_name)),
                true,
            ]);
        }

        fields.push(...milling[kind]);

        if (kind === "milling-feed") {
            (L.extraElements || []).forEach((element) => {
                fields.push([
                    `extra_${element.id}`,
                    element.label + (element.unit ? ` (${element.unit})` : ""),
                    "number",
                ]);
            });
        }

        fields.push(["notes", "Notes", "textarea", null, true]);
        return fields;
    }

    /* ---------- Edit modal ---------- */
    function edit(kind, id, trigger) {
        let d, fields;

        try {
            d = JSON.parse(trigger.dataset.edit);
            if (!d.values) throw new Error("Missing values");
            fields = editFields(kind, d);
        } catch {
            toast("Could not open the editor.");
            return;
        }

        returnFocus = trigger;

        const cells = fields
            .map(([name, label, type, options, full]) => {
                const value = d.values[name] ?? "";
                let control;

                if (type === "select") {
                    control =
                        `<select id="edit-${name}" data-edit-field="${name}">
                       <option value="">Select...</option>` +
                        options
                            .map(
                                ([v, text]) =>
                                    `<option value="${esc(v)}"
                            ${String(v) === String(value) ? "selected" : ""}>
                            ${esc(text)}
                         </option>`,
                            )
                            .join("") +
                        "</select>";
                } else if (type === "textarea") {
                    control = `<textarea id="edit-${name}" data-edit-field="${name}"
                               rows="3">${esc(value)}</textarea>`;
                } else {
                    const numeric =
                        type === "number"
                            ? ' step="any" min="0" inputmode="decimal"'
                            : "";

                    const maxDate =
                        type === "date" && window.APPROVAL_TODAY
                            ? ` max="${esc(window.APPROVAL_TODAY)}"`
                            : "";

                    control = `<input id="edit-${name}" data-edit-field="${name}"
                            type="${type}" value="${esc(value)}"
                            ${numeric}${maxDate} autocomplete="off">`;
                }

                return `<div class="${full ? "full" : ""}">
                      <label for="edit-${name}">${esc(label)}</label>
                      ${control}
                    </div>`;
            })
            .join("");

        const info = report(kind);

        openModal(
            "Edit · " + info.label,
            `<span><b>${esc(info.section)}</b> · Status stays the same after editing.</span>`,
            `<div class="edit-grid">${cells}</div>`,
            "Save edit",
            async () => {
                const payload = {};
                const inputs = [
                    ...document.querySelectorAll("[data-edit-field]"),
                ];

                for (const input of inputs) {
                    input.removeAttribute("aria-invalid");
                    if (!input.reportValidity()) return;
                    payload[input.dataset.editField] = input.value.trim();
                }

                const res = await send("PUT", recordUrl(kind, id), payload);

                if (!done(res, "Edit saved; status unchanged")) {
                    setModalError(
                        res.data?.message || "Could not save the edit.",
                    );

                    let first;

                    Object.keys(res.data?.errors || {}).forEach((name) => {
                        const input = E(`#edit-${name}`);

                        if (input) {
                            input.setAttribute("aria-invalid", "true");
                            first ??= input;
                        }
                    });

                    first?.focus();
                }
            },
            "Cancel",
        );
    }

    /* ---------- Row actions ---------- */
    tbody?.addEventListener("click", async (event) => {
        const button = event.target.closest("[data-action]");
        if (!button || !tbody.contains(button)) return;

        const { action, kind, id } = button.dataset;

        if (action === "approve") {
            if (button.disabled) return;
            button.disabled = true;

            const res = await send("POST", recordUrl(kind, id) + "/approve");

            if (!done(res, "Record marked Approved")) {
                button.disabled = false;
                toast(res.data?.message || "Could not approve the record.");
            }
        } else if (action === "reject") {
            reject(kind, id, button);
        } else if (action === "edit") {
            edit(kind, id, button);
        }
    });

    /* ---------- Dropdown lists ---------- */
    E("#admin-lists")?.addEventListener("click", async (event) => {
        const button = event.target.closest("[data-master-toggle]");
        if (!button || button.disabled) return;

        button.disabled = true;

        const res = await send(
            "POST",
            `${base}/masters/${button.dataset.masterToggle}/${button.dataset.id}/toggle`,
        );

        if (!done(res, "Dropdown name status updated")) {
            button.disabled = false;
            toast(res.data?.message || "Could not update the list.");
        }
    });

    document.querySelectorAll("[data-master-add]").forEach((form) => {
        form.addEventListener("submit", async (event) => {
            event.preventDefault();
            if (!form.reportValidity()) return;

            const name = form.elements.name.value.trim();

            if (!name) {
                toast("Enter a name to add.");
                return;
            }

            const payload = { name };

            if (form.elements.section_id) {
                payload.section_id = form.elements.section_id.value;
            }

            const button = form.querySelector('[type="submit"]');
            if (button.disabled) return;

            button.disabled = true;

            const res = await send(
                "POST",
                `${base}/masters/${form.dataset.masterAdd}`,
                payload,
            );

            if (!done(res, "Added to the dropdown list")) {
                button.disabled = false;
                toast(res.data?.message || "Could not add the value.");
            }
        });
    });
})();
