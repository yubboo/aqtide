import { computed, reactive, readonly } from 'vue';
import { adminApi } from '../api/admin';

const state = reactive({
    ready: false,
    authenticated: false,
    user: null,
    permissions: [],
    menu: [],
    csrf: '',
});
let restorePromise = null;

function apply(payload) {
    state.authenticated = payload.authenticated === true;
    state.csrf = typeof payload.csrf === 'string' ? payload.csrf : state.csrf;
    state.user = state.authenticated ? payload.user ?? null : null;
    state.permissions = state.authenticated && Array.isArray(payload.permissions) ? payload.permissions : [];
    state.menu = state.authenticated && Array.isArray(payload.menu) ? payload.menu : [];
}

async function restore() {
    if (restorePromise !== null) return restorePromise;

    restorePromise = adminApi.session()
        .then(apply)
        .finally(() => {
            state.ready = true;
            restorePromise = null;
        });

    return restorePromise;
}

async function login(loginName, password) {
    apply(await adminApi.login(loginName, password, state.csrf));
}

async function logout() {
    // Account logout ends the admin session, not this tab's short-lived entry trust.
    apply(await adminApi.logout(state.csrf));
}

/**
 * 后台会话单例。客户端只用于展示与导航；PHP API 每次请求都会重新校验权限。
 */
export function useAdminSession() {
    return {
        state: readonly(state),
        ready: computed(() => state.ready),
        authenticated: computed(() => state.authenticated),
        can: (permission) => state.permissions.includes(permission),
        restore,
        login,
        logout,
    };
}
