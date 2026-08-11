<?php
declare(strict_types=1);

/**
 * AqTide 文件轻函数。
 */

// ==================== 开始：安全文件名 ====================
if (!function_exists('aq_safe_filename')) {
    function aq_safe_filename(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));

        return preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) ?: 'file';
    }
}
// ==================== 结束：安全文件名 ====================
