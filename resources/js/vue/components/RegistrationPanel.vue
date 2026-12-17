<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from "vue";

const props = defineProps({
    event: { type: Object, required: true },
    user: { type: Object, default: null },
    loginUrl: { type: String, default: "/login" },
    attendanceModes: { type: Object, default: () => ({}) },
    errors: { type: Object, default: () => ({}) },
    message: { type: String, default: "" },
    successMessage: { type: String, default: "" },
    submitting: { type: Boolean, default: false },
});
const emit = defineEmits(["submit", "close"]);

const form = reactive({
    attendance_mode: "",
    terms: false,
});
const heading = ref(null);
const summary = ref(null);

// Display only: the server checks the role again and takes the identity from the session
const isStudent = computed(() => props.user?.role === "student");

const errorList = computed(() => Object.values(props.errors).flat());
const fieldError = (key) => props.errors[key]?.[0] ?? "";

onMounted(() => heading.value?.focus()); // keyboard users land on the panel

watch(
    () => props.errors,
    async (value) => {
        // announce the summary
        if (Object.keys(value).length > 0) {
            await nextTick();
            summary.value?.focus();
        }
    },
);

watch(
    () => props.successMessage,
    (value) => {
        // clear the form after success
        if (value) {
            Object.assign(form, { attendance_mode: "", terms: false });
        }
    },
);

function onSubmit() {
    emit("submit", {
        attendance_mode: form.attendance_mode,
        terms: form.terms,
    });
}
</script>

<template>
    <aside
        class="card"
        aria-labelledby="reg-title"
        @keydown.esc="emit('close')"
    >
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
                <h2 id="reg-title" ref="heading" tabindex="-1" class="h5">
                    Register: {{ event.title }}
                </h2>
                <button
                    type="button"
                    class="btn-close"
                    aria-label="Close registration"
                    @click="emit('close')"
                ></button>
            </div>
            <p class="text-muted">
                {{
                    event.is_full
                        ? "This event is full."
                        : `${event.seats_left} of ${event.capacity} seats left`
                }}
            </p>

            <div
                v-if="successMessage"
                class="alert alert-success"
                role="status"
            >
                {{ successMessage }}
            </div>

            <div
                v-if="message || errorList.length"
                ref="summary"
                tabindex="-1"
                role="alert"
                class="alert alert-danger"
            >
                <p class="mb-1">{{ message }}</p>
                <ul class="mb-0">
                    <li v-for="(text, index) in errorList" :key="index">
                        {{ text }}
                    </li>
                </ul>
            </div>

            <p v-if="!user" class="mb-0">
                <a :href="loginUrl">Log in</a> as a student to register.
            </p>
            <p v-else-if="!isStudent" class="mb-0">
                Only student accounts can register.
            </p>
            <form v-else novalidate @submit.prevent="onSubmit">
                <div class="mb-3">
                    <label for="rp-name" class="form-label">Name</label>
                    <input
                        id="rp-name"
                        :value="user.name"
                        readonly
                        type="text"
                        class="form-control"
                        :class="{ 'is-invalid': fieldError('name') }"
                        :aria-invalid="fieldError('name') !== ''"
                        aria-describedby="rp-name-msg"
                    />
                    <div
                        id="rp-name-msg"
                        class="form-text"
                        :class="{
                            'invalid-feedback d-block': fieldError('name'),
                        }"
                    >
                        {{ fieldError("name") }}
                    </div>
                </div>

                <div class="mb-3">
                    <label for="rp-email" class="form-label">Email</label>
                    <input
                        id="rp-email"
                        :value="user.email"
                        readonly
                        type="email"
                        class="form-control"
                        :class="{ 'is-invalid': fieldError('email') }"
                        :aria-invalid="fieldError('email') !== ''"
                        aria-describedby="rp-email-msg"
                    />
                    <div
                        id="rp-email-msg"
                        class="form-text"
                        :class="{
                            'invalid-feedback d-block': fieldError('email'),
                        }"
                    >
                        {{ fieldError("email") }}
                    </div>
                </div>

                <fieldset class="mb-3">
                    <legend class="form-label fs-6">Attendance mode</legend>
                    <div
                        v-for="(label, value) in attendanceModes"
                        :key="value"
                        class="form-check form-check-inline"
                    >
                        <input
                            :id="`rp-mode-${value}`"
                            v-model="form.attendance_mode"
                            class="form-check-input"
                            type="radio"
                            name="attendance_mode"
                            :value="value"
                            :class="{
                                'is-invalid': fieldError('attendance_mode'),
                            }"
                        />
                        <label
                            class="form-check-label"
                            :for="`rp-mode-${value}`"
                            >{{ label }}</label
                        >
                    </div>
                    <div
                        v-if="fieldError('attendance_mode')"
                        class="invalid-feedback d-block"
                    >
                        {{ fieldError("attendance_mode") }}
                    </div>
                </fieldset>

                <div class="form-check mb-3">
                    <input
                        id="rp-terms"
                        v-model="form.terms"
                        class="form-check-input"
                        type="checkbox"
                        :class="{ 'is-invalid': fieldError('terms') }"
                    />
                    <label class="form-check-label" for="rp-terms"
                        >I accept the terms and conditions</label
                    >
                    <div
                        v-if="fieldError('terms')"
                        class="invalid-feedback d-block"
                    >
                        {{ fieldError("terms") }}
                    </div>
                </div>

                <button
                    type="submit"
                    class="btn btn-brand"
                    :disabled="submitting"
                >
                    {{ submitting ? "Submitting…" : "Submit" }}
                </button>
            </form>
        </div>
    </aside>
</template>
