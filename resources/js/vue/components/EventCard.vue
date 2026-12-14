<script setup>
/**
 * One event, as returned by App\Http\Resources\EventResource.
 * @typedef {Object} EventItem
 * @property {number} id            database ID, used as the :key
 * @property {string} title
 * @property {string} category
 * @property {string} venue
 * @property {string} starts_at_label
 * @property {number} capacity
 * @property {number} seats_left
 * @property {boolean} is_full
 */
defineProps({
    /** @type {import('vue').PropType<EventItem>} */
    event: {
        type: Object,
        required: true,
        validator: (value) =>
            typeof value.id === "number" &&
            typeof value.title === "string" &&
            typeof value.seats_left === "number" &&
            typeof value.is_full === "boolean",
    },
    selected: { type: Boolean, default: false },
});
const emit = defineEmits(["select", "register"]);
</script>

<template>
    <article
        class="card h-100 shadow-sm"
        :class="{ 'border-danger border-2': selected }"
    >
        <div class="card-body d-flex flex-column">
            <span class="badge text-bg-secondary align-self-start mb-2">{{
                event.category
            }}</span>
            <h3 class="h5 card-title">{{ event.title }}</h3>
            <p class="card-text mb-2">
                {{ event.starts_at_label }} · {{ event.venue }}
            </p>
            <span
                class="badge align-self-start mb-3"
                :class="event.is_full ? 'text-bg-danger' : 'text-bg-success'"
            >
                {{ event.is_full ? "Full" : `${event.seats_left} seats left` }}
            </span>
            <div class="mt-auto d-flex gap-2">
                <button
                    type="button"
                    class="btn btn-outline-secondary btn-sm"
                    :aria-pressed="selected"
                    @click="emit('select', event.id)"
                >
                    Details
                </button>
                <button
                    type="button"
                    class="btn btn-brand btn-sm"
                    :disabled="event.is_full"
                    @click="emit('register', event.id)"
                >
                    Register
                </button>
            </div>
        </div>
    </article>
</template>
