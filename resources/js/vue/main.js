import { createApp } from "vue";
import EventExplorer from "./EventExplorer.vue";

const mountPoint = document.getElementById("event-explorer");

if (mountPoint) {
    createApp(EventExplorer, {
        apiBase: mountPoint.dataset.apiBase,
        csrfToken: mountPoint.dataset.csrfToken,
    }).mount(mountPoint);
}
