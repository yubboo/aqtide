/**
 * AqTide 管理后台基础交互。
 *
 * 主要职责：
 * - 管理移动端后台侧栏开关，不复制后端权限或认证逻辑。
 * - 防止登录表单短时间重复提交，并保持原生表单可降级提交。
 * - 后续后台通用交互优先聚合于此，真实独立大功能再按 admin-* 同前缀拆分。
 *
 * 关联文件：
 * - /source/app/admin/Admin.php
 * - /public/static/css/admin.css
 * - /extensions/themes/default/views/layouts/admin.php
 * - /extensions/themes/default/views/admin/login.php
 */
(() => {
    'use strict';

    // ==================== 开始：移动端侧栏 ====================
    const shell = document.querySelector('[data-admin-shell]');
    const openButton = document.querySelector('[data-admin-sidebar-open]');
    const closeButtons = document.querySelectorAll('[data-admin-sidebar-close]');

    const setSidebar = (open) => {
        if (!shell) return;
        shell.classList.toggle('is-sidebar-open', open);
        document.documentElement.style.overflow = open ? 'hidden' : '';
    };

    openButton?.addEventListener('click', () => setSidebar(true));
    closeButtons.forEach((button) => {
        button.addEventListener('click', () => setSidebar(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setSidebar(false);
    });
    // ==================== 结束：移动端侧栏 ====================

    // ==================== 开始：登录重复提交保护 ====================
    const loginForm = document.querySelector('[data-admin-login-form]');
    const loginSubmit = document.querySelector('[data-admin-login-submit]');

    loginForm?.addEventListener('submit', () => {
        if (!(loginSubmit instanceof HTMLButtonElement)) return;
        loginSubmit.disabled = true;
        loginSubmit.setAttribute('aria-busy', 'true');
    });
    // ==================== 结束：登录重复提交保护 ====================

    document.documentElement.dataset.aqAdminReady = '1';
})();
