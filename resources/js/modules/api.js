export class ApiError extends Error {
    constructor(message, { status = null, kind = "http" } = {}) {
        super(message);
        this.name = "ApiError";
        this.status = status; // HTTP status, if any
        this.kind = kind; // 'network' | 'http' | 'parse' | 'shape'
    }
}

export async function fetchAvailability(baseUrl, eventId, signal) {
    let response;
    try {
        response = await fetch(
            `${baseUrl}/${encodeURIComponent(eventId)}/availability`,
            {
                headers: { Accept: "application/json" }, // makes Laravel answer errors in JSON
                signal,
            },
        );
    } catch (error) {
        if (error.name === "AbortError") throw error; // cancelled on purpose, not a failure
        throw new ApiError("Network error", { kind: "network" }); // offline, DNS, blocked...
    }

    if (!response.ok) {
        // fetch does NOT reject on 404/500
        throw new ApiError(`Request failed (${response.status})`, {
            status: response.status,
        });
    }

    let data;
    try {
        data = await response.json();
    } catch {
        throw new ApiError("Invalid JSON", { kind: "parse" });
    }

    if (
        !data ||
        typeof data.seats_left !== "number" ||
        typeof data.capacity !== "number"
    ) {
        throw new ApiError("Unexpected response shape", { kind: "shape" });
    }
    return data;
}
