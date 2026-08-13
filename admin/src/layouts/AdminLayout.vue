<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { adminRuntime } from '../config/runtime';
import { useAdminSession } from '../stores/session';

const props = defineProps({ title: { type: String, required: true } });
const router = useRouter();
const session = useAdminSession();
const sidebarOpen = ref(false);
const activePath = computed(() => router.currentRoute.value.path);

async function go(path) {
    sidebarOpen.value = false;
    await router.push(path);
}

async function exit() {
    await session.logout();
    await router.replace({ name: 'login' });
}
</script>

<template>
    <div class="aq-admin-shell" :class="{ 'is-sidebar-open': sidebarOpen }">
        <aside class="aq-admin-sidebar" aria-label="管理后台导航">
            <div class="aq-admin-brand">
                <button class="aq-admin-brand-link" type="button" @click="go(adminRuntime.entryPath)">
                    <span class="aq-admin-brand-mark" aria-hidden="true">A</span>
                    <span><strong>AqTide</strong><small>管理中心</small></span>
                </button>
                <button class="aq-admin-sidebar-close" type="button" aria-label="关闭菜单" @click="sidebarOpen = false">×</button>
            </div>
            <nav class="aq-admin-nav">
                <span class="aq-admin-nav-label">管理</span>
                <button v-for="item in session.state.menu" :key="item.id" class="aq-admin-nav-item"
                        :class="{ 'is-active': activePath === item.path }" type="button" @click="go(item.path)">
                    <span class="aq-admin-nav-dot" aria-hidden="true"></span>{{ item.label }}
                </button>
            </nav>
            <div class="aq-admin-sidebar-footer"><a href="/">查看站点</a><span>AqTide {{ adminRuntime.version }}</span></div>
        </aside>
        <button class="aq-admin-sidebar-backdrop" type="button" aria-label="关闭菜单" @click="sidebarOpen = false"></button>
        <section class="aq-admin-workspace">
            <header class="aq-admin-topbar">
                <div class="aq-admin-topbar-title">
                    <button class="aq-admin-menu-button" type="button" aria-label="打开菜单" @click="sidebarOpen = true"><i></i><i></i><i></i></button>
                    <div><span>管理中心</span><strong>{{ props.title }}</strong></div>
                </div>
                <div class="aq-admin-account">
                    <div><strong>{{ session.state.user?.username }}</strong><small>{{ session.state.user?.email }}</small></div>
                    <button type="button" @click="exit">安全退出</button>
                </div>
            </header>
            <main class="aq-admin-main"><slot /></main>
        </section>
    </div>
</template>
