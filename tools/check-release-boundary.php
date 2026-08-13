<?php
declare(strict_types=1);

/**
 * AqTide 正式包边界检查。
 */

$target = $argv[1] ?? null;
if (!is_string($target) || !is_dir($target)) {
    fwrite(STDERR, "用法：php tools/check-release-boundary.php <release-dir>\n");
    exit(2);
}

$forbidden = [
    'AGENTS.md',
    'docs',
    'tests',
    'tools',
    'composer.json',
    '.gitignore',
    '.agent-skills',
    'updata-log-dev.md',
    'bug.md',
    'admin',
];

$errors = [];
foreach ($forbidden as $relative) {
    if (file_exists(rtrim($target, '/') . '/' . $relative)) {
        $errors[] = '正式包出现开发内容：' . $relative;
    }
}

if (is_file(rtrim($target, '/') . '/aq-config.php')) {
    $errors[] = '正式包不得携带真实 aq-config.php。';
}

if (!is_file(rtrim($target, '/') . '/updata-log.md')) {
    $errors[] = '正式包缺少 updata-log.md。';
}

if (is_file(rtrim($target, '/') . '/nginx.htaccess')) {
    $errors[] = '正式包不应携带 nginx.htaccess；Nginx / OpenResty 规则必须由站点配置管理。';
}

if (!is_file(rtrim($target, '/') . '/public/.htaccess')) {
    $errors[] = '正式包缺少 public/.htaccess Apache 统一入口规则。';
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "正式包边界检查通过。\n");
