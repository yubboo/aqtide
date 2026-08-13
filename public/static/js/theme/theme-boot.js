/**
 * AqTide 主题首屏引导脚本。
 *
 * 主要职责：
 * - 在 CSS 加载前同步恢复主题，避免硬刷新时出现亮色首帧闪烁。
 *
 * 关联文件：
 * - /public/static/css/theme/theme.css
 * - /public/static/js/theme/theme-mode.js
 */
(() => {
    'use strict';

    const root = document.documentElement;
    const storageKey = 'aqtide.theme-mode';
    const validModes = new Set(['light', 'dark', 'system']);

    const readMode = () => {
        try {
            const saved = window.localStorage.getItem(storageKey);
            return validModes.has(saved) ? saved : 'system';
        } catch (_error) {
            return 'system';
        }
    };

    const resolveTheme = (mode) => {
        if (mode === 'light' || mode === 'dark') {
            return mode;
        }
        return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    };

    const mode = readMode();
    root.dataset.themeMode = mode;
    root.dataset.theme = resolveTheme(mode);
})();
