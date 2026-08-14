/*
 * AqTide Vue 后台构建配置。
 *
 * 开发代理只在本机使用；生产只输出已编译的静态资源到 public/static/admin。
 */

import { defineConfig, loadEnv } from 'vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), 'VITE_');
    const entry = String(env.VITE_ADMIN_ENTRY || 'aq-admin').replace(/^\/+|\/+$/g, '');
    const apiPath = `/${entry}/api`;

    return {
        publicDir: false,
        base: '/static/admin/',
        plugins: [vue()],
        server: env.VITE_API_PROXY_TARGET ? {
            proxy: {
                [apiPath]: {
                    target: env.VITE_API_PROXY_TARGET,
                    changeOrigin: true,
                    secure: false,
                },
            },
        } : undefined,
        build: {
            outDir: '../public/static/admin',
            emptyOutDir: true,
            cssCodeSplit: false,
            rollupOptions: {
                input: {
                    admin: 'src/main.js',
                    entry: 'src/security-entry.js',
                },
                output: {
                    entryFileNames: (chunk) => chunk.name === 'entry' ? 'entry.js' : 'admin.js',
                    assetFileNames: (asset) => asset.name?.endsWith('.css') ? 'admin.css' : 'assets/[name]-[hash][extname]',
                },
            },
        },
    };
});
