<?php
declare(strict_types=1);

namespace AqTide\Core;

/**
 * AqTide 应用生命周期常量。
 */
final class Lifecycle
{
    public const BOOTSTRAP = 'bootstrap';
    public const CONFIG = 'config';
    public const CORE_READY = 'core_ready';
    public const MODULES = 'modules';
    public const EXTENSIONS = 'extensions';
    public const THEME = 'theme';
    public const ROUTES = 'routes';
    public const REQUEST = 'request';
    public const RESPONSE = 'response';
    public const TERMINATE = 'terminate';

    private function __construct()
    {
    }
}
