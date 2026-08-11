<?php
declare(strict_types=1);

/**
 * AqTide 日期时间轻函数。
 */

// ==================== 开始：ISO 时间 ====================
if (!function_exists('aq_now_iso')) {
    function aq_now_iso(): string
    {
        return date(DATE_ATOM);
    }
}
// ==================== 结束：ISO 时间 ====================
