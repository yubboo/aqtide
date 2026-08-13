<script setup>
import { onMounted } from 'vue';
import { useAdminSession } from './stores/session';

const { restore } = useAdminSession();

/** 应用启动时只恢复 Cookie 会话，不在浏览器持久化管理员凭据或令牌。 */
onMounted(() => {
    restore();
});
</script>

<template>
    <RouterView />
</template>
