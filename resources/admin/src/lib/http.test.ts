// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createHttp, setUnauthenticatedHandler } from './http';
import { fakeApi, header } from '../test/fakeApi';

function setCookie(value: string | null) {
    document.cookie = `XSRF-TOKEN=${value ?? ''}; path=/${value === null ? '; max-age=0' : ''}`;
}

describe('admin http client', () => {
    beforeEach(() => setCookie('abc%3D%3D'));
    afterEach(() => {
        setCookie(null);
        setUnauthenticatedHandler(() => {});
    });

    it('sends the decoded XSRF cookie as X-XSRF-TOKEN', async () => {
        const http = createHttp();
        const seen: (string | undefined)[] = [];
        fakeApi(http, (config) => {
            seen.push(header(config, 'X-XSRF-TOKEN'));
            return { status: 200, data: {} };
        });

        await http.get('/api/admin/v1/me');

        expect(seen).toEqual(['abc==']);
    });

    it('sends no token header when there is no cookie yet', async () => {
        setCookie(null);
        const http = createHttp();
        const seen: (string | undefined)[] = [];
        fakeApi(http, (config) => {
            seen.push(header(config, 'X-XSRF-TOKEN'));
            return { status: 200 };
        });

        await http.get('/x');

        expect(seen).toEqual([undefined]);
    });

    it('on 419 refreshes the CSRF cookie and retries once', async () => {
        const http = createHttp();
        const calls: string[] = [];
        let posts = 0;
        fakeApi(http, (config) => {
            calls.push(`${config.method} ${config.url}`);
            if (config.url === '/sanctum/csrf-cookie') {
                setCookie('fresh');
                return { status: 204 };
            }
            posts += 1;
            return posts === 1
                ? { status: 419, data: { code: 'csrf_token_mismatch' } }
                : { status: 200, data: { ok: true } };
        });

        const response = await http.post('/admin/login', {});

        expect(response.data).toEqual({ ok: true });
        expect(calls).toEqual([
            'post /admin/login',
            'get /sanctum/csrf-cookie',
            'post /admin/login',
        ]);
    });

    it('retries a 419 only once', async () => {
        const http = createHttp();
        let posts = 0;
        fakeApi(http, (config) => {
            if (config.url === '/sanctum/csrf-cookie') {
                return { status: 204 };
            }
            posts += 1;
            return { status: 419 };
        });

        await expect(http.post('/admin/login', {})).rejects.toMatchObject({
            response: { status: 419 },
        });
        expect(posts).toBe(2);
    });

    it('on 401 calls the signed-out handler and still rejects', async () => {
        const handler = vi.fn();
        setUnauthenticatedHandler(handler);
        const http = createHttp();
        fakeApi(http, () => ({ status: 401, data: { code: 'unauthenticated' } }));

        await expect(http.get('/api/admin/v1/users')).rejects.toMatchObject({
            response: { status: 401 },
        });
        expect(handler).toHaveBeenCalledOnce();
    });

    it('does not call the handler when a request opts out (the guard asks /me itself)', async () => {
        const handler = vi.fn();
        setUnauthenticatedHandler(handler);
        const http = createHttp();
        fakeApi(http, () => ({ status: 401 }));

        await expect(
            http.get('/api/admin/v1/me', { skipAuthRedirect: true }),
        ).rejects.toBeDefined();
        expect(handler).not.toHaveBeenCalled();
    });

    it('passes other errors through untouched', async () => {
        const handler = vi.fn();
        setUnauthenticatedHandler(handler);
        const http = createHttp();
        fakeApi(http, () => ({ status: 403, data: { code: 'forbidden' } }));

        await expect(http.get('/x')).rejects.toMatchObject({ response: { status: 403 } });
        expect(handler).not.toHaveBeenCalled();
    });
});
