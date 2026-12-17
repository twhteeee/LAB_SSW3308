<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from "vue";
import EventCard from "./components/EventCard.vue";
import FilterPanel from "./components/FilterPanel.vue";
import RegistrationPanel from "./components/RegistrationPanel.vue";
import { ApiError, createEventsApi } from "./services/events-api.js";

const props = defineProps({
    apiBase: { type: String, required: true },
    csrfToken: { type: String, required: true },
    loginUrl: { type: String, default: "/login" },
    user: { type: Object, default: null }, // { name, email, role } or null for guests
});
const api = createEventsApi({
    baseUrl: props.apiBase,
    csrfToken: props.csrfToken,
});

/* ---------- state (this component owns all of it) ---------- */
const filters = reactive({
    search: "",
    category: "",
    availability: "",
    page: 1,
});
const events = ref([]);
const meta = ref(null);
const categories = ref([]);
const attendanceModes = ref({});
const loading = ref(true);
const loadError = ref("");

const selectedId = ref(null);
const registeringId = ref(null);
const submitting = ref(false);
const formErrors = ref({});
const formMessage = ref("");
const successMessage = ref("");

/* ---------- computed values ---------- */
const selectedEvent = computed(
    () => events.value.find((e) => e.id === selectedId.value) ?? null,
);
const registeringEvent = computed(
    () => events.value.find((e) => e.id === registeringId.value) ?? null,
);
// The side column (details / registration) only takes space when it has content
const sidePanelOpen = computed(
    () => selectedEvent.value !== null || registeringEvent.value !== null,
);
const statusText = computed(() => {
    if (loading.value) return "Loading events…";
    if (loadError.value || !meta.value) return "";
    return meta.value.total === 0
        ? "No events found."
        : `Showing ${meta.value.from} to ${meta.value.to} of ${meta.value.total} events.`;
});

/* ---------- URL <-> filters ---------- */
function readUrl() {
    const params = new URLSearchParams(window.location.search);
    filters.search = params.get("search") ?? "";
    filters.category = params.get("category") ?? "";
    filters.availability =
        params.get("availability") === "available" ? "available" : "";
    filters.page = Math.max(
        1,
        Number.parseInt(params.get("page") ?? "1", 10) || 1,
    );
}

function writeUrl(push) {
    const params = new URLSearchParams();
    if (filters.search) params.set("search", filters.search);
    if (filters.category) params.set("category", filters.category);
    if (filters.availability) params.set("availability", filters.availability);
    if (filters.page > 1) params.set("page", String(filters.page));
    const query = params.toString();
    const url = query
        ? `${window.location.pathname}?${query}`
        : window.location.pathname;
    window.history[push ? "pushState" : "replaceState"](null, "", url);
}

/* ---------- loading (cancels obsolete requests) ---------- */
let controller = null;

async function load() {
    if (controller) controller.abort();
    controller = new AbortController();
    const { signal } = controller;

    loading.value = true;
    loadError.value = "";
    try {
        const payload = await api.listEvents(filters, signal);
        events.value = payload.data;
        meta.value = payload.meta;
        categories.value = payload.categories ?? [];
        attendanceModes.value = payload.attendance_modes ?? {};
    } catch (error) {
        if (error.name === "AbortError") return; // a newer request replaced this one
        loadError.value = messageFor(error);
    } finally {
        if (!signal.aborted) loading.value = false;
    }
}

function messageFor(error) {
    if (!(error instanceof ApiError))
        return "Something went wrong. Please try again.";
    if (error.kind === "network")
        return "Cannot reach the server. Check your connection and retry.";
    if (error.kind === "session")
        return "Your session expired. Reload the page and try again.";
    if (error.kind === "parse" || error.kind === "shape")
        return "The server sent an unexpected response.";
    if (error.status === 401) return "Please log in to register.";
    if (error.status === 403) return "Only student accounts can register.";
    if (error.status === 404) return "That event is no longer available.";
    if (error.status >= 500) return "Server error. Please try again later.";
    return "The request failed.";
}

/* ---------- filter handlers (children emit, we change state) ---------- */
let searchTimer = null;

function commit(push) {
    writeUrl(push);
    load();
}

function onFilterChange(next) {
    const searchChanged = next.search !== filters.search;
    Object.assign(filters, next, { page: 1 });
    if (searchChanged) {
        clearTimeout(searchTimer); // wait for a typing pause
        searchTimer = setTimeout(() => commit(false), 300); // replaceState: don't flood history
    } else {
        commit(true);
    }
}

function resetFilters() {
    Object.assign(filters, {
        search: "",
        category: "",
        availability: "",
        page: 1,
    });
    commit(true);
}

function goToPage(page) {
    filters.page = page;
    commit(true);
}

function onPopState() {
    // browser Back/Forward
    clearTimeout(searchTimer); // a pending search must not overwrite the restored URL
    readUrl();
    load();
}

onMounted(() => {
    readUrl(); // restore filters from the URL, so refresh keeps them
    load();
    window.addEventListener("popstate", onPopState);
});

onUnmounted(() => {
    window.removeEventListener("popstate", onPopState);
    clearTimeout(searchTimer);
    if (controller) controller.abort();
});

/* ---------- selection ---------- */
function toggleSelect(id) {
    // Details is a toggle button (aria-pressed): pressing it again closes the panel
    selectedId.value = selectedId.value === id ? null : id;
}

/* ---------- Task 4: registration ---------- */
function openRegister(id) {
    selectedId.value = id;
    registeringId.value = id;
    formErrors.value = {};
    formMessage.value = "";
    successMessage.value = "";
}

function closeRegister() {
    registeringId.value = null;
    formErrors.value = {};
    formMessage.value = "";
    successMessage.value = "";
}

async function submitRegistration(payload) {
    if (submitting.value || registeringId.value === null) return;
    submitting.value = true;
    formErrors.value = {};
    formMessage.value = "";
    successMessage.value = "";

    try {
        const result = await api.register(registeringId.value, payload);
        // Replace the event in our own state: cards update without a page reload
        events.value = events.value.map((e) =>
            e.id === result.event.id ? result.event : e,
        );
        successMessage.value = result.message;
    } catch (error) {
        if (error instanceof ApiError && error.kind === "validation") {
            formErrors.value = error.errors; // keys match the form fields
            formMessage.value = "Please fix the errors below.";
        } else {
            formMessage.value = messageFor(error);
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <div>
        <FilterPanel
            :filters="filters"
            :categories="categories"
            :disabled="loading"
            @update:filters="onFilterChange"
            @reset="resetFilters"
        />

        <p class="text-muted" role="status" aria-live="polite">
            {{ statusText }}
        </p>

        <div class="row g-4">
            <div :class="sidePanelOpen ? 'col-12 col-lg-8' : 'col-12'">
                <!-- LOADING -->
                <div
                    v-if="loading"
                    class="d-flex align-items-center gap-2 my-4"
                >
                    <div
                        class="spinner-border spinner-border-sm"
                        aria-hidden="true"
                    ></div>
                    <span>Loading events…</span>
                </div>

                <!-- ERROR + RETRY -->
                <div
                    v-else-if="loadError"
                    class="alert alert-danger"
                    role="alert"
                >
                    <p class="mb-2">{{ loadError }}</p>
                    <button
                        type="button"
                        class="btn btn-sm btn-outline-danger"
                        @click="load"
                    >
                        Retry
                    </button>
                </div>

                <!-- EMPTY -->
                <div v-else-if="events.length === 0" class="alert alert-info">
                    No events match your filters.
                    <button
                        type="button"
                        class="btn btn-sm btn-link"
                        @click="resetFilters"
                    >
                        Clear filters
                    </button>
                </div>

                <!-- LIST -->
                <div v-else class="row g-3">
                    <div
                        v-for="event in events"
                        :key="event.id"
                        class="col-12 col-md-6"
                        :class="{ 'col-lg-4': !sidePanelOpen }"
                    >
                        <EventCard
                            :event="event"
                            :selected="event.id === selectedId"
                            @select="toggleSelect"
                            @register="openRegister"
                        />
                    </div>
                </div>

                <nav
                    v-if="meta && meta.last_page > 1"
                    aria-label="Event pages"
                    class="mt-3"
                >
                    <ul class="pagination">
                        <li
                            class="page-item"
                            :class="{ disabled: meta.current_page <= 1 }"
                        >
                            <button
                                type="button"
                                class="page-link"
                                :disabled="meta.current_page <= 1"
                                @click="goToPage(meta.current_page - 1)"
                            >
                                Previous
                            </button>
                        </li>
                        <li class="page-item disabled">
                            <span class="page-link"
                                >Page {{ meta.current_page }} of
                                {{ meta.last_page }}</span
                            >
                        </li>
                        <li
                            class="page-item"
                            :class="{
                                disabled: meta.current_page >= meta.last_page,
                            }"
                        >
                            <button
                                type="button"
                                class="page-link"
                                :disabled="meta.current_page >= meta.last_page"
                                @click="goToPage(meta.current_page + 1)"
                            >
                                Next
                            </button>
                        </li>
                    </ul>
                </nav>
            </div>

            <div v-if="sidePanelOpen" class="col-12 col-lg-4">
                <section
                    v-if="selectedEvent"
                    class="card mb-3"
                    aria-labelledby="selected-title"
                >
                    <div class="card-body">
                        <h2 id="selected-title" class="h5">
                            {{ selectedEvent.title }}
                        </h2>
                        <p class="mb-0">{{ selectedEvent.description }}</p>
                    </div>
                </section>

                <RegistrationPanel
                    v-if="registeringEvent"
                    :key="registeringEvent.id"
                    :event="registeringEvent"
                    :user="user"
                    :login-url="loginUrl"
                    :attendance-modes="attendanceModes"
                    :errors="formErrors"
                    :message="formMessage"
                    :success-message="successMessage"
                    :submitting="submitting"
                    @submit="submitRegistration"
                    @close="closeRegister"
                />
            </div>
        </div>
    </div>
</template>
