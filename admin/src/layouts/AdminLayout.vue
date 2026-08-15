<!-- 文件说明：AqTide 后台主布局；负责顶部栏、三栏工作区、移动端菜单和底栏。 -->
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
        <!-- ==================== 开始：后台顶部栏 ==================== -->
        <header class="aq-admin-topbar">
            <div class="aq-admin-topbar-left">
                <button class="aq-admin-brand-link aq-admin-topbar-brand" type="button" @click="go(adminRuntime.entryPath)">
                    <span class="aq-admin-brand-mark" aria-hidden="true">A</span>
                    <span><strong>AqTide</strong><small>管理中心</small></span>
                </button>
                <button class="aq-admin-menu-button" type="button" aria-label="打开菜单" @click="sidebarOpen = true"><i></i><i></i><i></i></button>
                <div class="aq-admin-topbar-title"><span>管理中心</span><strong>{{ props.title }}</strong></div>
            </div>
            <div class="aq-admin-account">
                <div><strong>{{ session.state.user?.username }}</strong><small>{{ session.state.user?.email }}</small></div>
                <button type="button" @click="exit">安全退出</button>
            </div>
        </header>
        <!-- ==================== 结束：后台顶部栏 ==================== -->

        <div class="aq-admin-body">
            <aside class="aq-admin-sidebar" aria-label="管理后台导航">
                <div class="aq-admin-sidebar-heading">
                    <span>工作区</span>
                    <button class="aq-admin-sidebar-close" type="button" aria-label="关闭菜单" @click="sidebarOpen = false">×</button>
                </div>
                <nav class="aq-admin-nav">
                    <span class="aq-admin-nav-label">管理</span>
                    <button v-for="item in session.state.menu" :key="item.id" class="aq-admin-nav-item"
                            :class="{ 'is-active': activePath === item.path }" type="button" @click="go(item.path)">
                        <span class="aq-admin-nav-dot" aria-hidden="true"></span>{{ item.label }}
                    </button>
                </nav>
            </aside>
            <button class="aq-admin-sidebar-backdrop" type="button" aria-label="关闭菜单" @click="sidebarOpen = false"></button>

            <main class="aq-admin-main"><slot /></main>

            <aside class="aq-admin-rail" aria-label="后台辅助信息">
                <section class="aq-admin-rail-card">
                    <span class="aq-admin-rail-kicker">当前页面</span>
                    <h2>{{ props.title }}</h2>
                    <p>这里集中展示本页内容；左侧菜单用于切换后台功能。</p>
                </section>
                <section class="aq-admin-rail-card">
                    <span class="aq-admin-rail-kicker">当前账号</span>
                    <strong>{{ session.state.user?.username || '管理员' }}</strong>
                    <small>{{ session.state.user?.email }}</small>
                    <div class="aq-admin-rail-status"><i aria-hidden="true"></i><span>会话已验证</span></div>
                </section>
            </aside>
        </div>

        <footer class="aq-admin-footer">
            <span>AqTide 管理中心</span>
            <span>版本 {{ adminRuntime.version }}</span>
            <a href="/">查看站点</a>
        </footer>
    </div>
</template>
