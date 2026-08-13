<script setup>
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppNotice from '../components/AppNotice.vue';
import { useAdminSession } from '../stores/session';

const router = useRouter();
const session = useAdminSession();
const form = reactive({ login: '', password: '' });
const loading = ref(false);
const error = ref('');

async function submit() {
    loading.value = true;
    error.value = '';
    try {
        await session.login(form.login, form.password);
        form.password = '';
        await router.replace({ name: 'dashboard' });
    } catch (exception) {
        error.value = exception.message;
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <main v-if="session.ready.value" class="aq-admin-login-stage">
        <section class="aq-admin-login-card" aria-labelledby="admin-login-title">
            <div class="aq-admin-login-brand"><span aria-hidden="true">A</span><strong>AqTide</strong></div>
            <div class="aq-admin-login-heading"><p>管理后台</p><h1 id="admin-login-title">登录管理中心</h1><span>使用管理员账号继续。</span></div>
            <AppNotice :message="error" />
            <form class="aq-admin-login-form" @submit.prevent="submit">
                <label><span>管理员账号或邮箱</span><input v-model="form.login" type="text" autocomplete="username" maxlength="191" required autofocus></label>
                <label><span>密码</span><input v-model="form.password" type="password" autocomplete="current-password" maxlength="128" required></label>
                <button class="aq-admin-primary-button" type="submit" :disabled="loading"><span v-if="loading">正在验证…</span><span v-else>进入管理中心</span></button>
            </form>
            <div class="aq-admin-login-footer"><span>会话、CSRF、限流与超时策略已启用</span><a href="/">返回站点</a></div>
        </section>
    </main>
    <div v-else class="aq-admin-loading" role="status">正在恢复安全会话…</div>
</template>
