import { initEventFilter } from "./modules/event-filter.js";
import { initRegistrationForm } from "./modules/registration-form.js";

// Each init function looks for its own data-* hooks and does nothing if they're absent
initEventFilter();
initRegistrationForm();
