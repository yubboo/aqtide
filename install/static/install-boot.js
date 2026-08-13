/**
 * AqTide Installer 首屏渲染标记。
 * 在 CSS 解析前识别 JS / 真实触控设备，避免移动端先套桌面高成本合成再回退。
 */
(() => {
    'use strict';
    const root = document.documentElement;
    root.classList.remove('no-js');
    root.classList.add('js');

    const touchDevice = navigator.maxTouchPoints > 0
        || window.matchMedia('(pointer: coarse)').matches
        || window.matchMedia('(hover: none)').matches;
    root.classList.toggle('is-touch-device', touchDevice);

    // 数据库填写页的草稿需要在样式表生效前恢复标记，避免首屏先显示卡片页再切到表单页。
    const step = new URLSearchParams(window.location.search).get('step');
    if (step === '4') {
        try {
            const draft = JSON.parse(window.sessionStorage.getItem('aqtide.database-draft.v1') || 'null');
            if (draft && draft.configuring === true && typeof draft.driver === 'string' && draft.driver !== '') {
                root.classList.add('has-database-draft');
            }
        } catch (_error) {
            // sessionStorage 不可用时交由主脚本继续使用正常降级流程。
        }
    }
})();
