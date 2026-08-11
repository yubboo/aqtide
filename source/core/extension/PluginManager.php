<?php
declare(strict_types=1);

namespace AqTide\Core\Extension;

/**
 * AqTide 第三方插件管理器。
 *
 * 0.1.0 仅建立安全发现边界，不主动执行未知第三方插件。
 */
final class PluginManager
{
    public function __construct(private readonly string $root)
    {
    }

    /**
     * @return list<string>
     */
    public function discover(): array
    {
        $plugins = [];

        foreach (glob($this->root . '/extensions/plugins/*/plugin.php') ?: [] as $file) {
            $plugins[] = basename(dirname($file));
        }

        sort($plugins);

        return $plugins;
    }
}
