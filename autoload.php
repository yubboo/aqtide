<?php

declare(strict_types=1);

/**
 * AqTide 自动加载入口。
 *
 * AqTide 自研代码由 source/core/Autoloader.php 负责定位；第三方 PHP 包若存在
 * vendor/autoload.php，则仅作为第三方依赖加载器使用。
 */

// ==================== 开始：加载 AqTide 自动加载器 ====================
require __DIR__ . '/source/core/Autoloader.php';
AqTide\Core\Autoloader::register(__DIR__);
// ==================== 结束：加载 AqTide 自动加载器 ====================

// ==================== 开始：加载第三方依赖 ====================
$vendorAutoload = __DIR__ . '/vendor/autoload.php';
if (is_file($vendorAutoload)) {
    require $vendorAutoload;
}
// ==================== 结束：加载第三方依赖 ====================
