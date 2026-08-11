<?php
declare(strict_types=1);

/**
 * AqTide 字符串轻函数。
 */

// ==================== 开始：字符串截断 ====================
if (!function_exists('aq_str_limit')) {
    function aq_str_limit(string $value, int $length, string $suffix = '…'): string
    {
        if ($length <= 0) {
            return '';
        }

        if (function_exists('mb_strlen') && mb_strlen($value, 'UTF-8') > $length) {
            return mb_substr($value, 0, $length, 'UTF-8') . $suffix;
        }

        return strlen($value) > $length
            ? substr($value, 0, $length) . $suffix
            : $value;
    }
}
// ==================== 结束：字符串截断 ====================
