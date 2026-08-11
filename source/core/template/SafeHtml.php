<?php
declare(strict_types=1);

namespace AqTide\Core\Template;

/**
 * 明确标记已经通过 AqTide 安全流程处理的可信 HTML。
 *
 * 普通字符串即使写了 |safe 也不会绕过转义。
 */
final class SafeHtml
{
    public function __construct(private readonly string $html)
    {
    }

    public function value(): string
    {
        return $this->html;
    }

    public function __toString(): string
    {
        return $this->html;
    }
}
