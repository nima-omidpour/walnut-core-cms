import axios, { AxiosError, type AxiosInstance, type InternalAxiosRequestConfig } from 'axios';

declare module 'axios' {
    interface AxiosRequestConfig {
        /** Do not run the "signed out" handler on a 401 (used by the auth guard's own /me call). */
        skipAuthRedirect?: boolean;
        /** Set after the one retry that follows a 419, so it never loops. */
        csrfRetried?: boolean;
    }
}

export const API_BASE = '/api/admin/v1';
export const CSRF_COOKIE_URL = '/sanctum/csrf-cookie';

const XSRF_COOKIE = 'XSRF-TOKEN';
const XSRF_HEADER = 'X-XSRF-TOKEN';

function readCookie(name: string): string | null {
    for (const part of document.cookie.split('; ')) {
        const separator = part.indexOf('=');
        if (separator > 0 && part.slice(0, separator) === name) {
            return decodeURIComponent(part.slice(separator + 1));
        }
    }
    return null;
}

type UnauthenticatedHandler = () => void;

let onUnauthenticated: UnauthenticatedHandler = () => {};

/** The app registers what happens when the session ends (send the user to the login screen). */
export function setUnauthenticatedHandler(handler: UnauthenticatedHandler): void {
    onUnauthenticated = handler;
}

/**
 * Same-origin client for the admin: cookies on, `X-XSRF-TOKEN` from the cookie on every request.
 * On 419 it refreshes the CSRF cookie and retries once; on 401 it calls the signed-out handler.
 */
export function createHttp(): AxiosInstance {
    const instance = axios.create({
        withCredentials: true,
        // Our interceptor sets the header so it also works with a custom adapter (tests).
        withXSRFToken: false,
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });

    instance.interceptors.request.use((config: InternalAxiosRequestConfig) => {
        const token = readCookie(XSRF_COOKIE);
        if (token !== null) {
            config.headers.set(XSRF_HEADER, token);
        }
        return config;
    });

    instance.interceptors.response.use(undefined, async (error: unknown) => {
        if (!(error instanceof AxiosError) || error.config === undefined) {
            throw error;
        }

        const status = error.response?.status;
        const config = error.config;

        if (status === 419 && config.csrfRetried !== true) {
            await instance.get(CSRF_COOKIE_URL, { csrfRetried: true });
            return instance.request({ ...config, csrfRetried: true });
        }

        if (status === 401 && config.skipAuthRedirect !== true) {
            onUnauthenticated();
        }

        throw error;
    });

    return instance;
}

export const http = createHttp();

/** Ask Laravel for a fresh CSRF cookie; call before the login request. */
export async function ensureCsrfCookie(): Promise<void> {
    await http.get(CSRF_COOKIE_URL);
}
