<?php
declare(strict_types=1);

/**
 * AqTide i18n 三语言结构与 Key 一致性检查。
 */

$root = dirname(__DIR__);
$base = $root . '/source/i18n';
$locales = ['zh-CN', 'zh-TW', 'en-US'];
$errors = [];

/**
 * @return array<string, list<string>>
 */
function collect_locale(string $directory): array
{
    $result = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $relative = str_replace(
            [$directory . DIRECTORY_SEPARATOR, DIRECTORY_SEPARATOR],
            ['', '/'],
            $file->getPathname()
        );

        $data = require $file->getPathname();
        if (!is_array($data)) {
            $result[$relative] = ['__INVALID_ARRAY__'];
            continue;
        }

        $result[$relative] = flatten_keys($data);
        sort($result[$relative]);
    }

    ksort($result);

    return $result;
}

/**
 * @param array<string, mixed> $array
 * @return list<string>
 */
function flatten_keys(array $array, string $prefix = ''): array
{
    $keys = [];

    foreach ($array as $key => $value) {
        $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;
        if (is_array($value)) {
            array_push($keys, ...flatten_keys($value, $path));
        } else {
            $keys[] = $path;
        }
    }

    return $keys;
}

$reference = collect_locale($base . '/zh-CN');

foreach ($locales as $locale) {
    $current = collect_locale($base . '/' . $locale);

    if (array_keys($current) !== array_keys($reference)) {
        $errors[] = $locale . ' 的 i18n 文件结构与 zh-CN 不一致。';
        continue;
    }

    foreach ($reference as $file => $keys) {
        if (($current[$file] ?? []) !== $keys) {
            $errors[] = $locale . ' Key 不一致：' . $file;
        }
    }
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, 'i18n 检查通过：' . count($reference) . " 个语言文件结构一致。\n");
