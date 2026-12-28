
import { getAppLocal } from "@/app/app-locals";
import { showBlocker, hideBlocker } from "@/app/dialog-blocker";
import { showToast } from "@/app/toast";

async function request(endpoint, params = {}, method = "GET") {
    showBlocker();

    try {
        const url = new URL(
            `${getAppLocal("ajax")}/${endpoint}`,
            window.location.origin
        );

        const headers = { ...params.headers };
        let body;

        if (method === "GET") {
            if (params.data) {
                Object.entries(params.data).forEach(([key, value]) => {
                    if (value !== undefined && value !== null) {
                        url.searchParams.append(key, value);
                    }
                });
            }
        } else if (params.data) {
            if (params.data instanceof FormData) {
                body = params.data;
            } else {
                body = JSON.stringify(params.data);

                if (!headers["Content-Type"]) {
                    headers["Content-Type"] = "application/json";
                }
            }
        }

        const response = await fetch(url, {
            ...params,
            method,
            headers,
            body,
        });

        const data = await response.json();

        if (!response.ok) {
            const errors =
                data.error ?? data.errors ?? data.message ?? "Something went wrong.";

            const message = Array.isArray(errors)
                ? errors.join(", ")
                : errors;

            showToast.error(message);
            throw new Error(message);
        }

        if (data.redirect) {
            window.location.href = data.redirect;
            return data;
        }

        return data;

    } catch (error) {
        if (error instanceof TypeError) {
            showToast.error("Unable to connect to the server.");
        }

        throw error;
    } finally {
        hideBlocker();
    }
}

export const SecureAjax = {
    get: (endpoint, data, options = {}) =>
        request(endpoint, { ...options, data }, "GET"),

    post: (endpoint, data, options = {}) =>
        request(endpoint, { ...options, data }, "POST"),

    put: (endpoint, data, options = {}) =>
        request(endpoint, { ...options, data }, "PUT"),

    patch: (endpoint, data, options = {}) =>
        request(endpoint, { ...options, data }, "PATCH"),

    delete: (endpoint, data, options = {}) =>
        request(endpoint, { ...options, data }, "DELETE"),
};
