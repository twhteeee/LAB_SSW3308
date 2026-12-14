<script setup>
const props = defineProps({
    filters: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    disabled: { type: Boolean, default: false },
});
const emit = defineEmits(["update:filters", "reset"]);

function update(key, value) {
    emit("update:filters", { ...props.filters, [key]: value }); // copy, never mutate the prop
}
</script>

<template>
    <form class="row g-2 mb-3" role="search" @submit.prevent>
        <div class="col-12 col-md-5">
            <label for="ex-search" class="form-label">Search</label>
            <input
                id="ex-search"
                type="search"
                class="form-control"
                :value="filters.search"
                @input="update('search', $event.target.value)"
            />
        </div>
        <div class="col-6 col-md-3">
            <label for="ex-category" class="form-label">Category</label>
            <select
                id="ex-category"
                class="form-select"
                @change="update('category', $event.target.value)"
            >
                <option value="" :selected="filters.category === ''">
                    All categories
                </option>
                <option
                    v-for="c in categories"
                    :key="c"
                    :value="c"
                    :selected="c === filters.category"
                >
                    {{ c }}
                </option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="ex-availability" class="form-label">Availability</label>
            <select
                id="ex-availability"
                class="form-select"
                @change="update('availability', $event.target.value)"
            >
                <option value="" :selected="filters.availability === ''">
                    All
                </option>
                <option
                    value="available"
                    :selected="filters.availability === 'available'"
                >
                    Seats available
                </option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex align-items-end">
            <button
                type="button"
                class="btn btn-outline-secondary w-100"
                :disabled="disabled"
                @click="emit('reset')"
            >
                Clear
            </button>
        </div>
    </form>
</template>
