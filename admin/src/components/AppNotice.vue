<script setup>
defineProps({ message: { type: String, default: '' }, type: { type: String, default: 'error' } });
</script>

<template>
    <p v-if="message" class="aq-admin-notice" :class="`aq-admin-notice--${type}`" :role="type === 'error' ? 'alert' : 'status'">
        {{ message }}
    </p>
</template>
