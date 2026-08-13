<script setup>
import { onMounted, reactive, ref } from 'vue';
import { adminApi } from '../api/admin';
import AppNotice from '../components/AppNotice.vue';
import AdminLayout from '../layouts/AdminLayout.vue';
import { useAdminSession } from '../stores/session';

const session = useAdminSession();
const settings = reactive({ title: '', description: '', fields: [], values: {} });
const loading = ref(true);
const saving = ref(false);
const error = ref('');
const notice = ref('');

function apply(payload) {
    settings.title = payload.title || '系统设置';
    settings.description = payload.description || '';
    settings.fields = Array.isArray(payload.fields) ? payload.fields : [];
    settings.values = { ...(payload.values || {}) };
}

onMounted(async () => {
    try {
        apply((await adminApi.settings()).settings);
    } catch (exception) {
        error.value = exception.message;
    } finally {
        loading.value = false;
    }
});

async function save() {
    saving.value = true;
    error.value = '';
    notice.value = '';
    try {
        const payload = await adminApi.saveSettings(settings.values, session.state.csrf);
        apply(payload.settings);
        notice.value = payload.message || '设置已保存。';
    } catch (exception) {
        error.value = exception.message;
    } finally {
        saving.value = false;
    }
}
</script>

<template>
    <AdminLayout title="系统设置">
        <AppNotice :message="error" /><AppNotice :message="notice" type="success" />
        <section class="aq-admin-settings"><div class="aq-admin-page-heading"><div><span>系统</span><h1>{{ settings.title }}</h1><p>{{ settings.description }}</p></div></div>
            <form v-if="settings.fields.length" class="aq-admin-settings-form" @submit.prevent="save">
                <label v-for="field in settings.fields" :key="field.key" class="aq-admin-setting-field"><span>{{ field.label }}</span><small>{{ field.description }}</small><select v-if="field.type === 'select'" v-model="settings.values[field.key]" :required="field.required"><option v-for="option in field.options" :key="option" :value="option">{{ option }}</option></select><input v-else v-model="settings.values[field.key]" :type="field.type" :maxlength="field.max_length" :required="field.required" :placeholder="field.type === 'url' ? 'https://example.com' : ''"></label>
                <div class="aq-admin-form-actions"><button class="aq-admin-primary-button" type="submit" :disabled="saving || !session.can('settings.update')"><span v-if="saving">正在保存…</span><span v-else>保存设置</span></button><span v-if="!session.can('settings.update')">当前账号只有查看权限。</span></div>
            </form>
            <div v-else-if="loading" class="aq-admin-content-loading" role="status">正在读取设置…</div>
        </section>
    </AdminLayout>
</template>
