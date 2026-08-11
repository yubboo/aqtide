/**
 * AqTide AJAX 基础封装。
 */
(() => {
    'use strict';

    // ==================== 开始：安全请求封装 ====================
    window.AqTide = window.AqTide || {};
    window.AqTide.request = async (url, options = {}) => {
        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options
        });

        if (!response.ok) {
            throw new Error(`AqTide HTTP ${response.status}`);
        }

        return response;
    };
    // ==================== 结束：安全请求封装 ====================
})();
