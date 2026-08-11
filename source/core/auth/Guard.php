<?php
declare(strict_types=1);

namespace AqTide\Core\Auth;

/**
 * AqTide 认证 Guard 基线。
 */
final class Guard
{
    public function guest(): Auth
    {
        return new Auth(null);
    }
}
