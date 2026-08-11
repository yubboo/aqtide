<?php

declare(strict_types=1);

/**
 * AqTide 0.1.24 AEC 客户端协议静态测试。
 */

$root = dirname(__DIR__);

use AqTide\Core\Config;
use AqTide\Core\Extension\PackageInstaller;
use AqTide\Core\Extension\StoreClient;

$errors = [];
$app = require $root . '/app.php';
$config = $app->config();
$store = new StoreClient($config);
if ($store->configured()) {
    $errors[] = '默认正式源码不应硬编码 AEC 地址。';
}

if (!extension_loaded('sodium')) {
    fwrite(STDOUT, "Sodium 不可用，AEC Ed25519 客户端测试跳过。\n");
} else {
    $pair = sodium_crypto_sign_keypair();
    $secret = sodium_crypto_sign_secretkey($pair);
    $public = sodium_crypto_sign_publickey($pair);
    $sha = hash('sha256', 'aqtide-aec-test');
    $signature = sodium_crypto_sign_detached((string) hex2bin($sha), $secret);
    if (!PackageInstaller::verifySignature($sha, base64_encode($signature), base64_encode($public))) {
        $errors[] = 'AEC Ed25519 客户端验签失败。';
    }
    $bad = str_repeat('A', strlen($signature));
    if (PackageInstaller::verifySignature($sha, base64_encode($bad), base64_encode($public))) {
        $errors[] = 'AEC 错误签名未被拒绝。';
    }
}

if (!$app->extensionStore() instanceof StoreClient) {
    $errors[] = 'Application 未注册 AEC StoreClient。';
}
if (!$app->packageInstaller() instanceof PackageInstaller) {
    $errors[] = 'Application 未注册 AEC PackageInstaller。';
}

foreach ($errors as $error) {
    fwrite(STDERR, '[AEC 客户端失败] ' . $error . PHP_EOL);
}
if ($errors !== []) {
    exit(1);
}
fwrite(STDOUT, "AqTide AEC 客户端、配置边界与 Ed25519 验签检查通过。\n");
