<?php
declare(strict_types=1);

namespace AqTide\Core\Auth;

/**
 * AqTide 认证底层状态对象。
 *
 * 用户资料与注册等业务归 modules/user，本类不承载用户业务。
 */
final class Auth
{
    /** @param array<string, mixed>|null $user */
    public function __construct(private ?array $user = null)
    {
    }

    public function check(): bool
    {
        return $this->user !== null;
    }

    /** @return array<string, mixed>|null */
    public function user(): ?array
    {
        return $this->user;
    }
}
