<script setup>
import { onMounted } from 'vue';
import { useAdminSession } from './stores/session';

const { restore } = useAdminSession();

/** 应用启动时只恢复 Cookie 会话；安全入口只在加载后台前执行，不在后台运行中轮询弹出。 */
onMounted(() => {
    document.querySelector('#aq-admin-app')?.classList.remove('aq-admin-loading');
    restore();
});
</script>

<template>
    <RouterView />
</template>
