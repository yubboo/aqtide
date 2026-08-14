import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import './assets/styles/admin.css';
import { adminRuntime } from './config/runtime';
import { ENTRY_HEADER, clearEntryToken, getEntryToken } from './security/entry';

const bridgeToken = new URLSearchParams(window.location.search).get('entry');
const shouldCleanBridge = bridgeToken !== null && bridgeToken === getEntryToken();

async function hasEntryAccess() {
    const token = getEntryToken();
    if (token === '') return false;

    try {
        const response = await fetch(`${adminRuntime.securityPath}/session`, {
            credentials: 'same-origin',
            headers: { Accept: 'application/json', [ENTRY_HEADER]: token },
        });
        return response.ok;
    } catch {
        return false;
    }
}

function redirectToSecurity() {
    clearEntryToken();
    if (window.location.pathname !== adminRuntime.securityPath) {
        const securityUrl = new URL(adminRuntime.securityPath, window.location.origin);
        const isEntryPath = window.location.pathname === adminRuntime.entryPath
            || window.location.pathname.startsWith(`${adminRuntime.entryPath}/`);
        const returnPath = isEntryPath
            ? window.location.pathname
            : adminRuntime.entryPath;
        if (returnPath !== adminRuntime.entryPath) securityUrl.searchParams.set('return', returnPath);
        window.location.replace(`${securityUrl.pathname}${securityUrl.search}`);
    }
}

async function boot() {
    // 后台壳先保持稳定加载态；安全页是独立路由，绝不在后台 SPA 内切换出来。
    if (!(await hasEntryAccess())) {
        redirectToSecurity();
        return;
    }

    /** 唯一 Vue 后台应用入口；生产环境由核心 PHP 壳加载同一份编译结果。 */
    createApp(App).use(router).mount('#aq-admin-app');
    if (shouldCleanBridge) {
        router.replace({ path: window.location.pathname, hash: window.location.hash });
    }
}

boot();
