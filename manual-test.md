# Manual Test Matrix: Lab 5

Browser: Microsoft Edge version 159.0.4402.55, Windows 11. App: http://127.0.0.1:8000/. DevTools open on the Console tab.

| ID  | Scenario                  | Steps                                                                                                                                                                                 | Expected                                                                                    | Actual | Pass |
| --- | ------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------- | ------ | ---- |
| M1  | Normal availability       | Open `/`, choose "Gemini No Code Hackathon 2026"                                                                                                                                      | "Checking availability…", then "N of M seats left." in green                                |        |      |
| M2  | Empty state               | Choose the blank "Select an event" option                                                                                                                                             | Message asking to select an event                                                           |        |      |
| M3  | Slow network              | DevTools > Network > Throttling: Slow 4G (or custom 3 s). Choose an event                                                                                                             | Loading text stays visible until the response arrives; no console error                     |        |      |
| M4  | Rapid selection           | Keep throttling on. Switch event 1, 2, 3 quickly                                                                                                                                      | Only event 3's result is shown; earlier requests show "(canceled)" in Network               |        |      |
| M5  | 404                       | In MySQL: `UPDATE events SET status='draft' WHERE id=3;` choose that event                                                                                                            | Red message "Availability is not available for this event."; form still submits             |        |      |
| M6  | 422 / validation          | In the Console, run `fetch('/registrations',{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('input[name=_token]').value}}).then(r=>r.status)` | `422` is logged                                                                             |        |      |
| M7  | Server-side error summary | In DevTools remove `required` from Name and submit empty                                                                                                                              | Page reloads, red summary lists errors, focus is on the summary                             |        |      |
| M8  | 500                       | Temporarily add `throw new \RuntimeException('test');` to the top of `EventAvailabilityController`, choose an event, then remove it                                                   | "Server error. Please try again later."; no uncaught console error                          |        |      |
| M9  | Network failure           | Network > Offline, choose an event                                                                                                                                                    | "Cannot reach the server…" message                                                          |        |      |
| M10 | JS disabled               | DevTools command menu (Ctrl+Shift+P) > "Disable JavaScript", reload `/events/browse`                                                                                                  | All events show; Filter button filters server-side; registration form submits and validates |        |      |
| M11 | Boundary: counter         | Type 200 characters in the details textarea                                                                                                                                           | "0 characters remaining"; cannot type more                                                  |        |      |
| M12 | XSS attempt               | Search `<img src=x onerror=alert(1)>` on Browse                                                                                                                                       | No alert; text treated as plain text                                                        |        |      |


# Manual Test Matrix: Lab 6 (Vue Event Explorer)

App: http://127.0.0.1:8000/explorer. DevTools open on the Console tab; `php artisan serve` terminal visible for server log errors.

| ID  | Scenario | Steps | Expected | Actual | Pass |
| --- | -------- | ----- | -------- | ------ | ---- |
| V1  | Mount | Open `/explorer` | Filters and event cards appear; no Vue warnings or errors in the Console | | |
| V2  | Loading | Network throttling Slow 4G, reload | "Loading events…" with spinner until cards appear | | |
| V3  | Error + Retry | Network > Offline, reload; then go Online and press **Retry** | "Cannot reach the server…" with Retry; Retry loads the cards | | |
| V4  | Filters + URL | Choose category Sports, availability "Seats available", type in Search | Results change; address bar shows `?category=Sports&availability=available&search=…` | | |
| V5  | Reload / Back | Reload the page, then press browser Back | Reload keeps the same filters; Back restores the previous filters and results | | |
| V6  | Empty | Search `zzzz` | "No events match your filters." with **Clear filters** | | |
| V7  | Select | Press **Details** on a card | Card is outlined; side panel shows the title and description | | |
| V8  | 422 | Press **Register**, submit the empty form | Summary "Please fix the errors below." gets focus and is read out; each field shows its own error | | |
| V9  | Success | Fill valid data, submit | "Registration successful."; seats on the card and panel drop by 1; page does not reload | | |
| V10 | Duplicate | Submit the same email again | Email field shows "has already been taken" | | |
| V11 | Unauthorized (CSRF) | Send a POST without the CSRF token. In the Console, run `fetch('/api/events/1/registrations',{method:'POST',headers:{Accept:'application/json'}}).then(r=>r.status)` | `419` | | |
| V12 | Keyboard | Using only Tab / Shift+Tab / Enter / Space / Esc: filter, open Details, Register, fill and submit, close with Esc | Every control is reachable in a logical order with a visible focus ring; focus moves to the panel heading when it opens | | |
| V13 | 200% zoom | Ctrl + `+` to 200% and repeat V4, V8, V9 | Single-column layout; no horizontal scrolling; no text cut off or overlapping | | |
