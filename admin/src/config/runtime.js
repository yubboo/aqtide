const root = document.querySelector('#aq-admin-app');
const developmentEntry = import.meta.env.VITE_ADMIN_ENTRY || 'aq-admin';
const fallbackEntry = `/${developmentEntry.replace(/^\/+|\/+$/g, '')}`;

/**
 * 从核心后台壳读取运行配置，确保 Vue 路由和 PHP 可配置入口一致。
 */
export const adminRuntime = {
    entryPath: root?.dataset.adminEntry || fallbackEntry,
    apiBase: root?.dataset.adminApiBase || `${root?.dataset.adminEntry || fallbackEntry}/api`,
    securityPath: root?.dataset.adminSecurityPath || `${root?.dataset.adminEntry || fallbackEntry}/security`,
    version: root?.dataset.adminVersion || 'dev',
};

export const settingsPath = `${adminRuntime.entryPath}/settings`;
