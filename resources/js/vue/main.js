import { createApp } from "vue";
import EventExplorer from "./EventExplorer.vue";

const mountPoint = document.getElementById("event-explorer");

if (mountPoint) {
    createApp(EventExplorer, {
        apiBase: mountPoint.dataset.apiBase,
        csrfToken: mountPoint.dataset.csrfToken,
        loginUrl: mountPoint.dataset.loginUrl,
        user: JSON.parse(mountPoint.dataset.user), // null for guests
    }).mount(mountPoint);
}
