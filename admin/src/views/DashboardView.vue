<script setup>
import { onMounted, ref } from 'vue';
import { adminRuntime } from '../config/runtime';
import { adminApi } from '../api/admin';
import AppNotice from '../components/AppNotice.vue';
import AdminLayout from '../layouts/AdminLayout.vue';

const dashboard = ref(null);
const error = ref('');

onMounted(async () => {
    try {
        dashboard.value = (await adminApi.dashboard()).dashboard;
    } catch (exception) {
        error.value = exception.message;
    }
});
</script>

<template>
    <AdminLayout title="控制台">
        <AppNotice :message="error" />
        <section v-if="dashboard" class="aq-admin-dashboard">
            <div class="aq-admin-page-heading"><div><span>系统概览</span><h1>运行状态一目了然</h1><p>这里展示当前站点的真实运行状态与基础服务可用性。</p></div><div class="aq-admin-version"><span>AqTide</span><strong>{{ adminRuntime.version }}</strong></div></div>
            <div class="aq-admin-metric-grid">
                <article><span>注册用户</span><strong>{{ dashboard.user_count }}</strong><small>当前数据库用户总数</small></article>
                <article><span>PHP</span><strong>{{ dashboard.php_version }}</strong><small>当前运行环境</small></article>
                <article><span>数据库</span><strong>{{ dashboard.database_driver }}</strong><small :class="dashboard.database_ok ? 'is-good' : 'is-bad'">{{ dashboard.database_ok ? '连接正常' : '当前不可用' }}</small></article>
                <article><span>缓存</span><strong>{{ dashboard.cache_driver }}</strong><small :class="dashboard.cache_ok ? 'is-good' : 'is-bad'">{{ dashboard.cache_ok ? '读写正常' : '当前不可用' }}</small></article>
            </div>
            <div class="aq-admin-panel-grid">
                <section class="aq-admin-panel"><h2>运行能力</h2><dl><div><dt>OPcache</dt><dd :class="dashboard.opcache ? 'is-good' : ''">{{ dashboard.opcache ? '已启用' : '未启用' }}</dd></div><div><dt>Redis</dt><dd :class="dashboard.redis ? 'is-good' : ''">{{ dashboard.redis ? '已安装' : '未安装' }}</dd></div><div><dt>Swoole</dt><dd>{{ dashboard.swoole || '未安装' }}</dd></div><div><dt>Imagick</dt><dd :class="dashboard.imagick ? 'is-good' : ''">{{ dashboard.imagick ? '已安装' : '未安装' }}</dd></div></dl></section>
                <section class="aq-admin-panel"><h2>安全与存储</h2><dl><div><dt>安装目录</dt><dd :class="dashboard.install_present ? 'is-bad' : 'is-good'">{{ dashboard.install_present ? '建议删除' : '已移除' }}</dd></div><div><dt>存储目录</dt><dd :class="dashboard.storage_writable ? 'is-good' : 'is-bad'">{{ dashboard.storage_writable ? '可写' : '不可写' }}</dd></div><div><dt>可用磁盘空间</dt><dd>{{ dashboard.disk_free }}</dd></div></dl></section>
            </div>
        </section>
        <div v-else-if="!error" class="aq-admin-content-loading" role="status">正在读取 Dashboard…</div>
    </AdminLayout>
</template>
