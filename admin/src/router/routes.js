import { adminRuntime, settingsPath } from '../config/runtime';
import LoginView from '../views/LoginView.vue';
import DashboardView from '../views/DashboardView.vue';
import SettingsView from '../views/SettingsView.vue';
import NotFoundView from '../views/NotFoundView.vue';

/**
 * 后台唯一 SPA 的路由表。服务端只注册已有业务页面，前端不伪造未实现的管理功能。
 */
export const routes = [
    { path: `${adminRuntime.entryPath}/login`, name: 'login', component: LoginView, meta: { guestOnly: true } },
    { path: adminRuntime.entryPath, name: 'dashboard', component: DashboardView, meta: { requiresAuth: true, permission: 'dashboard.view' } },
    { path: settingsPath, name: 'settings', component: SettingsView, meta: { requiresAuth: true, permission: 'settings.view' } },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: NotFoundView },
];
