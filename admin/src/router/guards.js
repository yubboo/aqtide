import { useAdminSession } from '../stores/session';

/**
 * 路由守卫只控制客户端展示；所有实际认证和授权仍由 PHP 后台 API 二次执行。
 */
export function installGuards(router) {
    router.beforeEach(async (to) => {
        const session = useAdminSession();
        if (!session.ready.value) await session.restore();

        if (to.meta.guestOnly && session.authenticated.value) return { name: 'dashboard' };
        if (!to.meta.requiresAuth) return true;
        if (!session.authenticated.value) return { name: 'login' };
        if (to.meta.permission && !session.can(to.meta.permission)) return { name: 'dashboard' };
        return true;
    });
}
