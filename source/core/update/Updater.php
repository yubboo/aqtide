<?php
declare(strict_types=1);

namespace AqTide\Core\Update;

/**
 * AqTide 常驻升级器。
 *
 * Installer 负责从无到有；Updater 只负责已安装站点升级，两者永久分离。
 */
final class Updater
{
    public function __construct(private readonly Integrity $integrity)
    {
    }

    public function verifyPackage(Package $package): bool
    {
        return Version::valid($package->version)
            && is_file($package->file)
            && $this->integrity->verify($package->file, $package->sha256);
    }
}
