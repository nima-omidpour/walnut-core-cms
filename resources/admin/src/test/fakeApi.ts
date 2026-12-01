import { AxiosError, type AxiosInstance, type InternalAxiosRequestConfig } from 'axios';

export type FakeReply = { status: number; data?: unknown };
export type FakeHandler = (config: InternalAxiosRequestConfig) => FakeReply | Promise<FakeReply>;

/** Replaces the network of an Axios instance, so interceptors still run but nothing is sent. */
export function fakeApi(instance: AxiosInstance, handler: FakeHandler): void {
    instance.defaults.adapter = async (config) => {
        const { status, data } = await handler(config);
        const response = { data: data ?? null, status, statusText: '', headers: {}, config };
        if (status >= 200 && status < 300) {
            return response;
        }
        throw new AxiosError(
            `Request failed with status ${status}`,
            'ERR_BAD_REQUEST',
            config,
            {},
            response,
        );
    };
}

export function header(config: InternalAxiosRequestConfig, name: string): string | undefined {
    const value = config.headers.get(name);
    return typeof value === 'string' ? value : undefined;
}
