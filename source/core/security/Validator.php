<?php
declare(strict_types=1);

namespace AqTide\Core\Security;

/**
 * AqTide 基础输入验证器。
 */
final class Validator
{
    public function email(mixed $value): bool
    {
        return is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function databasePrefix(mixed $value): bool
    {
        return is_string($value)
            && preg_match('/^[A-Za-z][A-Za-z0-9_]{0,31}$/', $value) === 1;
    }
}
