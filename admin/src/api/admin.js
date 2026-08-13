import { request } from './http';

/** 后台领域 API：路由、认证与权限仍以 PHP 服务端为唯一准则。 */
export const adminApi = {
    session: () => request('/session'),
    login: (login, password, csrf) => request('/login', {
        method: 'POST', body: { login, password }, csrf,
    }),
    logout: (csrf) => request('/logout', { method: 'POST', body: {}, csrf }),
    dashboard: () => request('/dashboard'),
    settings: () => request('/settings'),
    saveSettings: (settings, csrf) => request('/settings', {
        method: 'POST', body: { settings }, csrf,
    }),
};
