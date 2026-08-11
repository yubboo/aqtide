<?php
declare(strict_types=1);

/**
 * AqTide URL 轻函数。
 */

// ==================== 开始：路径拼接 ====================
if (!function_exists('aq_url_join')) {
    function aq_url_join(string $base, string $path): string
    {
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
}
// ==================== 结束：路径拼接 ====================
