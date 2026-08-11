<?php
declare(strict_types=1);

namespace AqTide\Core\Extension;

/**
 * AqTide 扩展系统统一入口。
 */
final class ExtensionManager
{
    public function __construct(
        public readonly ModuleManager $modules,
        public readonly PluginManager $plugins,
        public readonly ThemeManager $themes
    ) {
    }
}
