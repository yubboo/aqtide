<?php
declare(strict_types=1);

/**
 * AqTide 数组轻函数。
 */

// ==================== 开始：点分路径读取 ====================
if (!function_exists('aq_array_get')) {
    function aq_array_get(array $array, string $path, mixed $default = null): mixed
    {
        $value = $array;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}
// ==================== 结束：点分路径读取 ====================
