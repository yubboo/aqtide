<script setup>
import { adminRuntime } from '../config/runtime';
</script>

<template>
    <main class="aq-admin-login-stage"><section class="aq-admin-login-card"><h1>页面不存在</h1><p>该后台页面尚未提供，或入口地址不正确。</p><a class="aq-admin-primary-button aq-admin-link-button" :href="adminRuntime.entryPath">返回控制台</a></section></main>
</template>
