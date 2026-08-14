import { adminRuntime } from '../config/runtime';
import { ENTRY_HEADER, clearEntryToken, getEntryToken } from '../security/entry';

/**
 * 管理后台同源 API 客户端：凭 Cookie 会话认证，统一处理 JSON、CSRF 和业务错误。
 */
export async function request(path, { method = 'GET', body, csrf = '' } = {}) {
    const options = {
        method,
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
    };
    const entryToken = getEntryToken();
    if (entryToken !== '') options.headers[ENTRY_HEADER] = entryToken;

    if (body !== undefined) {
        const parameters = new URLSearchParams();
        if (csrf !== '') parameters.set('_token', csrf);

        Object.entries(body).forEach(([key, value]) => {
            if (key === 'settings' && value && typeof value === 'object') {
                Object.entries(value).forEach(([settingKey, settingValue]) => {
                    parameters.set(`settings[${settingKey}]`, String(settingValue ?? ''));
                });
                return;
            }
            parameters.set(key, String(value ?? ''));
        });

        options.body = parameters;
        options.headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
    }

    let response;
    let payload;
    try {
        response = await fetch(`${adminRuntime.apiBase}${path}`, options);
        payload = await response.json();
    } catch {
        throw new Error('网络连接异常，请检查后重试。');
    }

    if (!response.ok) {
        if (payload.error === 'security_required') {
            clearEntryToken();
            window.location.replace(adminRuntime.securityPath);
        }
        const error = new Error(payload.message || '请求未能完成。');
        error.status = response.status;
        error.payload = payload;
        throw error;
    }

    return payload;
}
