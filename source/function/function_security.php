<?php
declare(strict_types=1);

/**
 * AqTide 安全轻函数。
 */

// ==================== 开始：HTML 转义 ====================
if (!function_exists('aq_escape')) {
    function aq_escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
// ==================== 结束：HTML 转义 ====================
