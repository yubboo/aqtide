import { ref } from 'vue';

/**
 * 页面异步任务状态：统一维护加载、错误与成功提示，避免每个页面重复同一套样板代码。
 */
export function useAsyncTask() {
    const loading = ref(false);
    const error = ref('');
    const notice = ref('');

    async function run(task, { success = '' } = {}) {
        loading.value = true;
        error.value = '';
        notice.value = '';
        try {
            const result = await task();
            notice.value = success;
            return result;
        } catch (exception) {
            error.value = exception.message || '请求未能完成。';
            throw exception;
        } finally {
            loading.value = false;
        }
    }

    return { loading, error, notice, run };
}
