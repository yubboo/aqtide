<?php
declare(strict_types=1);

/**
 * AqTide 验证轻函数。
 */

// ==================== 开始：邮箱验证 ====================
if (!function_exists('aq_is_email')) {
    function aq_is_email(string $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }
}
// ==================== 结束：邮箱验证 ====================
