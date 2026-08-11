<?php
declare(strict_types=1);

namespace AqTide\Core\Security;

/**
 * AqTide 通用安全输出工具。
 */
final class Security
{
    public function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
