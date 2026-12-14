export class ApiError extends Error {
    constructor(message, { status = null, kind = "http", errors = {} } = {}) {
        super(message);
        this.name = "ApiError";
        this.status = status; // HTTP status
        this.kind = kind; // 'network' | 'validation' | 'session' | 'parse' | 'shape' | 'http'
        this.errors = errors; // Laravel's 422 errors: { field: [messages] }
    }
}

export function createEventsApi({ baseUrl, csrfToken }) {
    async function request(path, { method = "GET", body, signal } = {}) {
        const headers = { Accept: "application/json" };
        if (body !== undefined) headers["Content-Type"] = "application/json";
        if (method !== "GET") headers["X-CSRF-TOKEN"] = csrfToken;

        let response;
        try {
            response = await fetch(`${baseUrl}${path}`, {
                method,
                headers,
                signal,
                credentials: "same-origin",
                body: body !== undefined ? JSON.stringify(body) : undefined,
            });
        } catch (error) {
            if (error.name === "AbortError") throw error;
            throw new ApiError("Network error", { kind: "network" });
        }

        let data = null;
        try {
            data = await response.json();
        } catch {
            data = null;
        }

        if (response.status === 422) {
            throw new ApiError(data?.message ?? "Validation failed", {
                status: 422,
                kind: "validation",
                errors: data?.errors ?? {},
            });
        }
        if (response.status === 419) {
            throw new ApiError("Session expired", {
                status: 419,
                kind: "session",
            });
        }
        if (!response.ok) {
            throw new ApiError(`Request failed (${response.status})`, {
                status: response.status,
            });
        }
        if (data === null) {
            throw new ApiError("Invalid JSON", { kind: "parse" });
        }
        return data;
    }

    return {
        async listEvents(filters, signal) {
            const params = new URLSearchParams();
            if (filters.search) params.set("search", filters.search);
            if (filters.category) params.set("category", filters.category);
            if (filters.availability)
                params.set("availability", filters.availability);
            if (filters.page > 1) params.set("page", String(filters.page));
            const query = params.toString();

            const data = await request(`/events${query ? `?${query}` : ""}`, {
                signal,
            });
            if (!Array.isArray(data.data) || !data.meta) {
                throw new ApiError("Unexpected response shape", {
                    kind: "shape",
                });
            }
            return data;
        },

        async register(eventId, payload) {
            const data = await request(
                `/events/${encodeURIComponent(eventId)}/registrations`,
                {
                    method: "POST",
                    body: payload,
                },
            );
            if (!data.event || typeof data.event.seats_left !== "number") {
                throw new ApiError("Unexpected response shape", {
                    kind: "shape",
                });
            }
            return data;
        },
    };
}
