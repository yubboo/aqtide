/**
 * AqTide 主题模式运行时。
 *
 * 主要职责：
 * - 提供统一的主题状态、切换、持久化和变更事件 API。
 * - 让 Installer、前台主题与后台共享同一套调用方式。
 *
 * 关联文件：
 * - /public/static/css/theme/theme.css
 * - /public/static/js/theme/theme-boot.js
 */
(() => {
    'use strict';

    const root = document.documentElement;
    const storageKey = 'aqtide.theme-mode';
    const validModes = new Set(['light', 'dark', 'system']);

    const readMode = () => {
        const bootMode = root.dataset.themeMode;
        if (validModes.has(bootMode)) {
            return bootMode;
        }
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

    const persistMode = (mode) => {
        try {
            window.localStorage.setItem(storageKey, mode);
        } catch (_error) {
            // 隐私模式或禁用存储时仍保留当前页主题。
        }
    };

    const updateToggle = (theme) => {
        document.querySelectorAll('[data-theme-toggle]').forEach((toggle) => {
            const nextTheme = theme === 'dark' ? 'light' : 'dark';
            const label = toggle.dataset[`label${nextTheme === 'dark' ? 'Dark' : 'Light'}`] || nextTheme;
            toggle.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
            toggle.setAttribute('aria-label', label);
            toggle.setAttribute('title', label);
            toggle.dataset.themeState = theme;
        });
    };

    const applyMode = (mode, persist = true, interactive = true) => {
        const nextMode = validModes.has(mode) ? mode : 'system';
        const theme = resolveTheme(nextMode);
        root.dataset.themeMode = nextMode;
        root.dataset.theme = theme;
        if (persist) {
            persistMode(nextMode);
        }
        updateToggle(theme);
        if (interactive) {
            window.dispatchEvent(new CustomEvent('aqtide:themechange', {
                detail: { mode: nextMode, theme },
            }));
        }
        return theme;
    };

    const getMode = () => root.dataset.themeMode || 'system';
    const getTheme = () => root.dataset.theme || resolveTheme(getMode());
    const setMode = (mode) => applyMode(mode);
    const toggle = () => applyMode(getTheme() === 'dark' ? 'light' : 'dark');

    window.AqTideTheme = Object.freeze({ getMode, getTheme, setMode, toggle, apply: applyMode });
    document.addEventListener('click', (event) => {
        const toggleButton = event.target.closest?.('[data-theme-toggle]');
        if (toggleButton) {
            event.preventDefault();
            toggle();
        }
    });

    const media = window.matchMedia?.('(prefers-color-scheme: dark)');
    media?.addEventListener?.('change', () => {
        if (getMode() === 'system') {
            applyMode('system', false);
        }
    });

    // 首屏初始化只同步状态，不广播事件，避免刷新时触发二次绘制。
    applyMode(getMode(), false, false);
})();
