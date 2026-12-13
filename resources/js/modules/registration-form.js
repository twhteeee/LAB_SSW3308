import { fetchAvailability, ApiError } from "./api.js";

export function initRegistrationForm(root = document) {
    const form = root.querySelector("[data-registration-form]");
    if (!form) return;

    focusErrorSummary(root);
    setupCounters(form);
    setupAttendanceReveal(form);
    setupHints(form);
    setupAvailability(form);
}

/* ---------- Task 3a: focus the server error summary ---------- */
function focusErrorSummary(root) {
    const summary = root.querySelector("[data-error-summary]");
    if (summary) summary.focus(); // tabindex="-1" makes a div focusable
}

/* ---------- Task 3b: remaining character counts ---------- */
function setupCounters(form) {
    form.querySelectorAll("[data-counter]").forEach((field) => {
        const output = form.querySelector(field.dataset.counter);
        const max = Number(field.getAttribute("maxlength"));
        if (!output || !max) return;

        const update = () => {
            output.textContent = `${max - field.value.length} characters remaining`;
        };
        field.addEventListener("input", update);
        update();
    });
}

/* ---------- Task 3c: reveal details for in-person attendance ---------- */
function setupAttendanceReveal(form) {
    // attendance_mode is a group of radio buttons, so read whichever one is checked
    const radios = form.querySelectorAll('[name="attendance_mode"]');
    const panels = form.querySelectorAll("[data-show-when]");
    if (!radios.length) return;

    const update = () => {
        const checked = form.querySelector('[name="attendance_mode"]:checked');
        const value = checked ? checked.value : "";
        panels.forEach((panel) => {
            panel.hidden = panel.dataset.showWhen !== value;
        });
    };
    radios.forEach((radio) => radio.addEventListener("change", update));
    update(); // also runs on load so old() values show the right panel
}

/* ---------- Task 3d: immediate hints (native validation stays on) ---------- */
const hintRules = {
    name: (field) =>
        field.value.trim().length >= 3
            ? ""
            : "Enter your full name (at least 3 characters).",
    email: (field) =>
        field.validity.valid
            ? ""
            : "Enter a valid email, e.g. ali@student.upm.edu.my",
};

function setupHints(form) {
    form.querySelectorAll("[data-hint-rule]").forEach((field) => {
        const hint = form.querySelector(field.dataset.hintTarget);
        const rule = hintRules[field.dataset.hintRule];
        if (!hint || !rule) return;

        let touched = false; // don't nag before the user has left the field
        const check = () => {
            const message = rule(field);
            hint.textContent = message;
            field.classList.toggle("is-invalid", touched && message !== "");
        };
        field.addEventListener("blur", () => {
            touched = true;
            check();
        });
        field.addEventListener("input", () => {
            if (touched) check();
        });
    });
}

/* ---------- Task 4: availability with loading/success/empty/error ---------- */
function setupAvailability(form) {
    const select = form.querySelector("[data-availability-base]");
    const output = form.querySelector("[data-availability-status]");
    if (!select || !output) return;

    const baseUrl = select.dataset.availabilityBase;
    let controller = null; // lets us cancel the previous request
    let latest = 0; // ticket number: only the newest request may update the UI

    const show = (tone, message) => {
        output.className = `form-text mt-1 text-${tone}`;
        output.textContent = message; // never innerHTML
    };

    async function refresh() {
        if (controller) controller.abort(); // obsolete request: cancel it
        const eventId = select.value;

        if (eventId === "") {
            // EMPTY state
            show("muted", "Select an event to see how many seats are left.");
            return;
        }

        controller = new AbortController();
        const { signal } = controller;
        const ticket = ++latest;

        show("muted", "Checking availability…"); // LOADING state

        try {
            const data = await fetchAvailability(baseUrl, eventId, signal);
            if (ticket !== latest) return; // stale: a newer selection exists

            if (data.seats_left <= 0) {
                show("danger", "This event is full.");
            } else {
                show(
                    "success",
                    `${data.seats_left} of ${data.capacity} seats left.`,
                ); // SUCCESS
            }
        } catch (error) {
            if (error.name === "AbortError" || ticket !== latest) return; // ignore cancelled/stale
            show("danger", errorMessage(error)); // ERROR state
        }
    }

    select.addEventListener("change", refresh);
    refresh(); // handles a pre-selected event after a failed submission
}

function errorMessage(error) {
    if (!(error instanceof ApiError))
        return "Something went wrong. You can still submit the form.";
    if (error.kind === "network")
        return "Cannot reach the server. Check your connection.";
    if (error.kind === "parse" || error.kind === "shape")
        return "Received an unexpected response.";
    if (error.status === 404)
        return "Availability is not available for this event.";
    if (error.status >= 500) return "Server error. Please try again later.";
    return "Could not check availability.";
}
