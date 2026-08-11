<?php
declare(strict_types=1);

/**
 * AqTide 公共轻函数。
 */

// ==================== 开始：值判断函数 ====================
if (!function_exists('aq_blank')) {
    function aq_blank(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }
}

if (!function_exists('aq_filled')) {
    function aq_filled(mixed $value): bool
    {
        return !aq_blank($value);
    }
}
// ==================== 结束：值判断函数 ====================
