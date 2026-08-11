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
})();
