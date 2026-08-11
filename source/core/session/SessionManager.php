<?php
declare(strict_types=1);

namespace AqTide\Core\Session;

use AqTide\Core\Config;

/**
 * AqTide Session 管理入口。
 */
final class SessionManager
{
    public function __construct(private readonly Config $config)
    {
    }

    public function create(): Session
    {
        return new Session($this->config);
    }
}
