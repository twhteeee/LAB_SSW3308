export function initEventFilter(root = document) {
    const form = root.querySelector("[data-event-filter-form]");
    const cards = [...root.querySelectorAll("[data-event-card]")];
    if (!form) return; // not on this page

    const search = form.querySelector('[data-filter="search"]');
    const category = form.querySelector('[data-filter="category"]');
    const availability = form.querySelector('[data-filter="availability"]');
    const countEl = root.querySelector("[data-result-count]");
    const statusEl = root.querySelector("[data-filter-status]");
    const emptyEl = root.querySelector("[data-empty-message]");

    function apply() {
        const term = search.value.trim().toLowerCase();
        const onlyAvailable = availability.value === "available";
        let visible = 0;

        for (const card of cards) {
            const { title, category: cardCategory, available } = card.dataset;
            const matches =
                (term === "" || title.includes(term)) &&
                (category.value === "" || cardCategory === category.value) &&
                (!onlyAvailable || available === "true");

            card.hidden = !matches;
            if (matches) visible += 1;
        }

        const message = `Showing ${visible} of ${cards.length} ${cards.length === 1 ? "event" : "events"}`;
        countEl.textContent = message;
        statusEl.textContent = message; // read out politely by screen readers
        emptyEl.hidden = visible !== 0;
    }

    let timer;
    search.addEventListener("input", () => {
        // debounce: wait for a typing pause
        clearTimeout(timer);
        timer = setTimeout(apply, 200);
    });
    category.addEventListener("change", apply);
    availability.addEventListener("change", apply);
    form.addEventListener("submit", (event) => {
        event.preventDefault(); // JS is running, so filter in place
        apply();
    });

    apply(); // honour values restored from the URL
}
