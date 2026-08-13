import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import './assets/styles/admin.css';

/** 唯一 Vue 后台应用入口；生产环境由核心 PHP 壳加载同一份编译结果。 */
createApp(App).use(router).mount('#aq-admin-app');
