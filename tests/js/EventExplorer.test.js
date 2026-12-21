import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { flushPromises, mount } from "@vue/test-utils";
import EventExplorer from "../../resources/js/vue/EventExplorer.vue";

/* ---------- fake API data ---------- */
const makeEvent = (overrides = {}) => ({
    id: 1,
    title: "Futsal Night",
    description: "Five-a-side futsal.",
    category: "Sports",
    venue: "Sports Hall",
    starts_at: "2026-12-20T20:00:00+08:00",
    starts_at_label: "20 Dec 2026, 8:00 PM",
    capacity: 10,
    seats_taken: 5,
    seats_left: 5,
    is_full: false,
    ...overrides,
});

const listPayload = (events) => ({
    data: events,
    meta: {
        current_page: 1,
        last_page: 1,
        from: events.length ? 1 : null,
        to: events.length || null,
        total: events.length,
    },
    categories: ["Technology", "Sports"],
    attendance_modes: { in_person: "In person", online: "Online" },
});

const respond = (status, body) =>
    Promise.resolve({
        status,
        ok: status >= 200 && status < 300,
        json: () => Promise.resolve(body),
    });

const twoEvents = () => [
    makeEvent(),
    makeEvent({ id: 2, title: "Robotics Demo", category: "Technology" }),
];

const student = { name: "Aina Sofea", email: "aina@example.com", role: "student" };

function mountExplorer(user = student) {
    return mount(EventExplorer, {
        props: { apiBase: "/api", csrfToken: "test-token", user },
        attachTo: document.body,
    });
}

/* ---------- setup: fail the test on any Vue warning or console error ---------- */
let warnSpy;
let errorSpy;
let wrapper;

beforeEach(() => {
    window.history.replaceState(null, "", "/explorer");
    globalThis.fetch = vi.fn();
    warnSpy = vi.spyOn(console, "warn");
    errorSpy = vi.spyOn(console, "error");
});

afterEach(() => {
    wrapper?.unmount();
    expect(warnSpy).not.toHaveBeenCalled();
    expect(errorSpy).not.toHaveBeenCalled();
    vi.restoreAllMocks();
});

describe("EventExplorer", () => {
    it("shows a loading state, then renders one card per event", async () => {
        fetch.mockReturnValueOnce(respond(200, listPayload(twoEvents())));

        wrapper = mountExplorer();
        await wrapper.vm.$nextTick();
        expect(wrapper.text()).toContain("Loading events…");

        await flushPromises();
        expect(wrapper.findAll("article")).toHaveLength(2);
        expect(wrapper.text()).toContain("Showing 1 to 2 of 2 events.");
        expect(fetch.mock.calls[0][0]).toBe("/api/events");
    });

    it("shows an empty state when no events match", async () => {
        fetch.mockReturnValueOnce(respond(200, listPayload([])));

        wrapper = mountExplorer();
        await flushPromises();
        expect(wrapper.text()).toContain("No events match your filters.");
    });

    it("shows an error with Retry after an API failure, and Retry recovers", async () => {
        fetch
            .mockReturnValueOnce(respond(500, { message: "Server Error" }))
            .mockReturnValueOnce(respond(200, listPayload(twoEvents())));

        wrapper = mountExplorer();
        await flushPromises();
        const alert = wrapper.find('[role="alert"]');
        expect(alert.text()).toContain("Server error. Please try again later.");

        await alert.find("button").trigger("click");
        await flushPromises();
        expect(fetch).toHaveBeenCalledTimes(2);
        expect(wrapper.find('[role="alert"]').exists()).toBe(false);
        expect(wrapper.findAll("article")).toHaveLength(2);
    });

    it("shows a network error when the server cannot be reached", async () => {
        fetch.mockRejectedValueOnce(new TypeError("Failed to fetch"));

        wrapper = mountExplorer();
        await flushPromises();
        expect(wrapper.text()).toContain("Cannot reach the server");
    });

    it("sends the chosen category to the API and writes it to the URL", async () => {
        fetch
            .mockReturnValueOnce(respond(200, listPayload(twoEvents())))
            .mockReturnValueOnce(respond(200, listPayload([makeEvent()])));

        wrapper = mountExplorer();
        await flushPromises();
        await wrapper.find("#ex-category").setValue("Sports");
        await flushPromises();

        expect(fetch.mock.calls[1][0]).toBe("/api/events?category=Sports");
        expect(window.location.search).toBe("?category=Sports");
        expect(wrapper.findAll("article")).toHaveLength(1);
    });

    it("debounces search text before requesting", async () => {
        vi.useFakeTimers();
        fetch.mockReturnValue(respond(200, listPayload(twoEvents())));

        wrapper = mountExplorer();
        await flushPromises();
        await wrapper.find("#ex-search").setValue("Fut");
        expect(fetch).toHaveBeenCalledTimes(1); // still waiting

        vi.advanceTimersByTime(300);
        await flushPromises();
        expect(fetch).toHaveBeenCalledTimes(2);
        expect(fetch.mock.calls[1][0]).toBe("/api/events?search=Fut");
        vi.useRealTimers();
    });

    it("restores filters from the URL on load (reload keeps filters)", async () => {
        window.history.replaceState(
            null,
            "",
            "/explorer?category=Technology&availability=available",
        );
        fetch.mockReturnValueOnce(respond(200, listPayload(twoEvents())));

        wrapper = mountExplorer();
        await flushPromises();
        expect(fetch.mock.calls[0][0]).toBe(
            "/api/events?category=Technology&availability=available",
        );
        expect(wrapper.find("#ex-category").element.value).toBe("Technology");
    });

    it("reloads with the URL filters when the browser goes Back", async () => {
        fetch.mockReturnValue(respond(200, listPayload(twoEvents())));

        wrapper = mountExplorer();
        await flushPromises();
        window.history.pushState(null, "", "/explorer?category=Sports");
        window.dispatchEvent(new PopStateEvent("popstate"));
        await flushPromises();

        expect(fetch.mock.calls.at(-1)[0]).toBe("/api/events?category=Sports");
    });

    it("selects an event and shows its details", async () => {
        fetch.mockReturnValueOnce(respond(200, listPayload(twoEvents())));

        wrapper = mountExplorer();
        await flushPromises();
        const details = wrapper.findAll("article")[1].find("button");
        await details.trigger("click");

        expect(details.attributes("aria-pressed")).toBe("true");
        expect(wrapper.find("#selected-title").text()).toBe("Robotics Demo");
    });

    it("maps 422 errors to their fields and shows the summary", async () => {
        fetch
            .mockReturnValueOnce(respond(200, listPayload(twoEvents())))
            .mockReturnValueOnce(
                respond(422, {
                    message: "The email has already been taken.",
                    errors: { email: ["The email has already been taken."] },
                }),
            );

        wrapper = mountExplorer();
        await flushPromises();
        await wrapper.findAll("article")[0].findAll("button")[1].trigger("click");
        await wrapper.find("#rp-mode-in_person").setValue(true);
        await wrapper.find("#rp-terms").setValue(true);
        await wrapper.find("aside form").trigger("submit");
        await flushPromises();

        const [url, options] = fetch.mock.calls[1];
        expect(url).toBe("/api/events/1/registrations");
        expect(options.method).toBe("POST");
        expect(options.headers["X-CSRF-TOKEN"]).toBe("test-token");

        const email = wrapper.find("#rp-email");
        expect(email.classes()).toContain("is-invalid");
        expect(email.attributes("aria-invalid")).toBe("true");
        expect(wrapper.find("#rp-email-msg").text()).toBe(
            "The email has already been taken.",
        );
        expect(wrapper.find("#rp-name").classes()).not.toContain("is-invalid");

        const summary = wrapper.find('aside [role="alert"]');
        expect(summary.text()).toContain("Please fix the errors below.");
        expect(document.activeElement).toBe(summary.element);
    });

    it("updates seats on the card without a reload after a successful registration", async () => {
        fetch
            .mockReturnValueOnce(respond(200, listPayload(twoEvents())))
            .mockReturnValueOnce(
                respond(201, {
                    message: "Registration successful.",
                    event: makeEvent({ seats_taken: 6, seats_left: 4 }),
                }),
            );

        wrapper = mountExplorer();
        await flushPromises();
        const card = () => wrapper.findAll("article")[0];
        expect(card().text()).toContain("5 seats left");

        await card().findAll("button")[1].trigger("click");
        await wrapper.find("#rp-mode-online").setValue(true);
        await wrapper.find("#rp-terms").setValue(true);
        await wrapper.find("aside form").trigger("submit");
        await flushPromises();

        expect(JSON.parse(fetch.mock.calls[1][1].body)).toEqual({
            attendance_mode: "online",
            terms: true,
        });
        expect(card().text()).toContain("4 seats left");
        expect(wrapper.find("aside").text()).toContain("Registration successful.");
        expect(wrapper.find("#rp-terms").element.checked).toBe(false); // form cleared
        expect(fetch).toHaveBeenCalledTimes(2); // no list reload
    });

    it.each([
        ["a guest", null, "Log in as a student to register."],
        ["an organizer", { ...student, role: "organizer" }, "Only student accounts can register."],
    ])("shows a notice instead of the form to %s", async (_, user, text) => {
        fetch.mockReturnValueOnce(respond(200, listPayload(twoEvents())));

        wrapper = mountExplorer(user);
        await flushPromises();
        await wrapper.findAll("article")[0].findAll("button")[1].trigger("click");

        expect(wrapper.find("aside form").exists()).toBe(false);
        expect(wrapper.find("aside").text()).toContain(text);
    });

    it("disables Register on a full event", async () => {
        fetch.mockReturnValueOnce(
            respond(200, listPayload([makeEvent({ seats_left: 0, is_full: true })])),
        );

        wrapper = mountExplorer();
        await flushPromises();
        const register = wrapper.find("article").findAll("button")[1];
        expect(register.attributes("disabled")).toBeDefined();
        expect(wrapper.find("article").text()).toContain("Full");
    });

    it("shows HTML in an event title as plain text (XSS)", async () => {
        const title = '<img src="x" onerror="alert(1)">';
        fetch.mockReturnValueOnce(respond(200, listPayload([makeEvent({ title, description: title })])));

        wrapper = mountExplorer();
        await flushPromises();
        await wrapper.find("article").findAll("button")[0].trigger("click"); // open Details too

        // card title, details title and details description
        expect(wrapper.text().split(title)).toHaveLength(4);
        expect(wrapper.find("img").exists()).toBe(false);
    });
});
