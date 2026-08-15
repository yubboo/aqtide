/*
 * AqTide 默认主题首页交互。
 *
 * 主要职责：
 * - 让首屏“向下查看更多”始终把内容区顶边对齐到视口顶部。
 * - 只处理首页锚点滚动，不承载博客、论坛或权限逻辑。
 *
 * 关联文件：
 * - /extensions/themes/default/site/index.php
 * - /extensions/themes/default/static/css/site/index.css
 */

(() => {
    'use strict';

    // ==================== 开始：首页内容锚点滚动 ====================
    const target = document.getElementById('aq-home-content');
    const links = document.querySelectorAll('a[href="#aq-home-content"]');

    if (!target || links.length === 0) {
        return;
    }

    const alignContentTop = (behavior) => {
        const top = target.getBoundingClientRect().top + window.scrollY;
        window.scrollTo({ top, behavior });
    };

    links.forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            window.history.replaceState(null, '', '#aq-home-content');
            const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
            alignContentTop(behavior);
        });
    });

    if (window.location.hash === '#aq-home-content') {
        window.setTimeout(() => alignContentTop('auto'), 0);
    }
    // ==================== 结束：首页内容锚点滚动 ====================
})();
