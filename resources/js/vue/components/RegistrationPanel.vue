<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from "vue";

const props = defineProps({
    event: { type: Object, required: true },
    attendanceModes: { type: Object, default: () => ({}) },
    errors: { type: Object, default: () => ({}) },
    message: { type: String, default: "" },
    successMessage: { type: String, default: "" },
    submitting: { type: Boolean, default: false },
});
const emit = defineEmits(["submit", "close"]);

const form = reactive({
    name: "",
    email: "",
    attendance_mode: "",
    terms: false,
});
const touched = reactive({ name: false, email: false });
const heading = ref(null);
const summary = ref(null);

/* client hints only: the server's 422 stays the authority */
const hints = computed(() => ({
    name:
        form.name.trim().length >= 3
            ? ""
            : "Enter your full name (at least 3 characters).",
    email: /^\S+@\S+\.\S+$/.test(form.email.trim())
        ? ""
        : "Enter a valid email, e.g. ali@student.upm.edu.my",
}));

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
            Object.assign(form, {
                name: "",
                email: "",
                attendance_mode: "",
                terms: false,
            });
            Object.assign(touched, { name: false, email: false });
        }
    },
);

function onSubmit() {
    emit("submit", {
        name: form.name.trim(),
        email: form.email.trim(),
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

            <form novalidate @submit.prevent="onSubmit">
                <div class="mb-3">
                    <label for="rp-name" class="form-label">Name</label>
                    <input
                        id="rp-name"
                        v-model="form.name"
                        type="text"
                        class="form-control"
                        :class="{ 'is-invalid': fieldError('name') }"
                        :aria-invalid="fieldError('name') !== ''"
                        aria-describedby="rp-name-msg"
                        @blur="touched.name = true"
                    />
                    <div
                        id="rp-name-msg"
                        class="form-text"
                        :class="{
                            'invalid-feedback d-block': fieldError('name'),
                        }"
                    >
                        {{
                            fieldError("name") ||
                            (touched.name ? hints.name : "")
                        }}
                    </div>
                </div>

                <div class="mb-3">
                    <label for="rp-email" class="form-label">Email</label>
                    <input
                        id="rp-email"
                        v-model="form.email"
                        type="email"
                        class="form-control"
                        :class="{ 'is-invalid': fieldError('email') }"
                        :aria-invalid="fieldError('email') !== ''"
                        aria-describedby="rp-email-msg"
                        @blur="touched.email = true"
                    />
                    <div
                        id="rp-email-msg"
                        class="form-text"
                        :class="{
                            'invalid-feedback d-block': fieldError('email'),
                        }"
                    >
                        {{
                            fieldError("email") ||
                            (touched.email ? hints.email : "")
                        }}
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
