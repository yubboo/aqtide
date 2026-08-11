<?php
declare(strict_types=1);

/**
 * AqTide 项目架构边界静态检查。
 *
 * 主要职责：
 * - 检查顶级目录与文件白名单。
 * - 检查官方静态资源是否归口到既定目录。
 * - 检查正式开发区域的中文职责与关联文件注释。
 * - 对可疑的小文件爆炸给出审核提醒。
 *
 * 关联文件：
 * - /docs/DEVELOPMENT-RULES.md
 * - /docs/CODE-STANDARD.md
 * - /docs/CODE-REVIEW.md
 * - /tools/audit.php
 */

$root = dirname(__DIR__);
$errors = [];
$warnings = [];

// ==================== 开始：顶级目录白名单 ====================
$allowedRootDirectories = [
    '.agent-skills',
    'bin',
    'config',
    'docs',
    'extensions',
    'install',
    'modules',
    'public',
    'source',
    'storage',
    'tests',
    'tools',
];

$allowedRootFiles = [
    '.gitignore',
    '.htaccess',
    'LICENSE',
    'README.md',
    'app.php',
    'aq-config-sample.php',
    'autoload.php',
    'composer.json',
    'updata-log.md',
];

foreach (new DirectoryIterator($root) as $item) {
    if ($item->isDot()) {
        continue;
    }

    $name = $item->getFilename();
    if ($item->isDir() && !in_array($name, $allowedRootDirectories, true)) {
        $errors[] = '发现未经过架构规则批准的顶级目录：/' . $name;
    }

    if ($item->isFile() && !in_array($name, $allowedRootFiles, true) && $name !== 'aq-config.php') {
        $errors[] = '发现未经过架构规则批准的顶级文件：/' . $name;
    }
}
// ==================== 结束：顶级目录白名单 ====================

// ==================== 开始：静态资源归口 ====================
$forbiddenAssetDirectoryNames = ['static', 'assets', 'css', 'js', 'img', 'image', 'images'];
$restrictedRoots = [
    $root . '/source/app',
    $root . '/source/core',
    $root . '/modules',
];

foreach ($restrictedRoots as $restrictedRoot) {
    if (!is_dir($restrictedRoot)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($restrictedRoot, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($iterator as $item) {
        if (!$item->isDir()) {
            continue;
        }

        if (in_array(strtolower($item->getFilename()), $forbiddenAssetDirectoryNames, true)) {
            $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($root)));
            $errors[] = '官方运行代码禁止私建静态资源目录：' . $relative . '；请使用 /public/static/。';
        }
    }
}

$requiredStaticDirectories = ['css', 'js', 'image', 'font', 'vendor'];
$publicStatic = $root . '/public/static';
if (!is_dir($publicStatic)) {
    $errors[] = '缺少官方公共静态资源根：/public/static/';
} else {
    foreach (new DirectoryIterator($publicStatic) as $item) {
        if ($item->isDot() || !$item->isDir()) {
            continue;
        }
        if (!in_array($item->getFilename(), $requiredStaticDirectories, true)) {
            $errors[] = 'public/static 出现未批准的一级目录：/public/static/' . $item->getFilename();
        }
    }
}
// ==================== 结束：静态资源归口 ====================

// ==================== 开始：正式开发区域文件头 ====================
$strictFiles = [];
$adminDirectory = $root . '/source/app/admin';
if (is_dir($adminDirectory)) {
    foreach (new DirectoryIterator($adminDirectory) as $item) {
        if ($item->isFile() && strtolower($item->getExtension()) === 'php') {
            $strictFiles[] = $item->getPathname();
        }
    }
}

foreach (glob($root . '/public/static/css/admin*.css') ?: [] as $path) {
    $strictFiles[] = $path;
}
foreach (glob($root . '/public/static/js/admin*.js') ?: [] as $path) {
    $strictFiles[] = $path;
}

foreach (array_unique($strictFiles) as $path) {
    $text = (string) file_get_contents($path);
    $relative = '/' . str_replace('\\', '/', substr($path, strlen($root) + 1));

    if (!str_contains($text, '主要职责')) {
        $errors[] = '正式开发文件缺少“主要职责”文件头：' . $relative;
    }
    if (!str_contains($text, '关联文件')) {
        $errors[] = '正式开发文件缺少“关联文件”文件头：' . $relative;
    }

    preg_match_all('#^\s*\*?\s*-\s+(/[^\s`]+)#mu', $text, $matches);
    foreach ($matches[1] ?? [] as $association) {
        // 只校验看起来像项目文件路径的关联项；职责列表中的自然语言不会匹配。
        if (!preg_match('#\.[A-Za-z0-9]+$#', $association)) {
            continue;
        }
        $target = $root . '/' . ltrim($association, '/');
        if (!is_file($target)) {
            $errors[] = '关联文件注释指向不存在路径：' . $relative . ' -> ' . $association;
        }
    }
}
// ==================== 结束：正式开发区域文件头 ====================

// ==================== 开始：小文件爆炸提醒 ====================
$watchDirectories = [
    $root . '/source/app/admin',
];

foreach ($watchDirectories as $directory) {
    if (!is_dir($directory)) {
        continue;
    }

    $files = [];
    foreach (new DirectoryIterator($directory) as $item) {
        if ($item->isFile() && in_array(strtolower($item->getExtension()), ['php', 'js', 'css'], true)) {
            $files[] = $item;
        }
    }

    if (count($files) >= 12) {
        $small = array_filter($files, static fn (SplFileInfo $file): bool => $file->getSize() < 1200);
        if (count($small) / count($files) >= 0.6) {
            $relative = str_replace('\\', '/', substr($directory, strlen($root)));
            $warnings[] = '目录存在“小文件爆炸”迹象，请人工复核是否过度拆分：' . $relative;
        }
    }
}
// ==================== 结束：小文件爆炸提醒 ====================

if ($warnings !== []) {
    foreach ($warnings as $warning) {
        fwrite(STDOUT, '[提醒] ' . $warning . PHP_EOL);
    }
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "架构边界检查通过。\n");
