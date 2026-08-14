<?php
declare(strict_types=1);

/**
 * AqTide 项目架构边界静态检查。
 *
 * 主要职责：
 * - 检查顶级目录与文件白名单。
 * - 检查官方静态资源是否归口到既定目录。
 * - 检查官方模板是否违规使用内联 CSS / JavaScript。
 * - 检查正式开发区域的中文职责与关联文件注释。
 * - 对可疑的小文件爆炸给出审核提醒。
 *
 * 关联文件：
 * - /AGENTS.md
 * - /.agent-skills/aqtide-project/SKILL.md
 * - /docs/rules/development.md
 * - /docs/rules/code.md
 * - /docs/rules/review.md
 * - /tools/audit.php
 */

$root = dirname(__DIR__);
$errors = [];
$warnings = [];

// ==================== 开始：顶级目录白名单 ====================
$allowedRootDirectories = [
    '.agent-skills',
    'admin',
    'build',
    '.git',
    'bin',
    'config',
    'docs',
    'extensions',
    'install',
    'modules',
    'node_modules',
    'public',
    'source',
    'storage',
    'tests',
    'tools',
];

$allowedRootFiles = [
    '.gitignore',
    '.htaccess',
    'AGENTS.md',
    'LICENSE',
    'README.md',
    'app.php',
    'aq-config-sample.php',
    'autoload.php',
    'composer.json',
    'updata-log.md',
    'updata-log-dev.md',
    'bug.md',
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

// ==================== 开始：Vue 后台工程边界 ====================
$adminProjectFiles = [
    'admin/package.json',
    'admin/vite.config.mjs',
    'admin/index.html',
    'admin/src/main.js',
    'admin/src/App.vue',
    'admin/src/api/admin.js',
    'admin/src/router/index.js',
    'admin/src/router/routes.js',
    'admin/src/router/guards.js',
    'admin/src/stores/session.js',
    'admin/src/layouts/AdminLayout.vue',
    'admin/src/views/LoginView.vue',
    'admin/src/views/DashboardView.vue',
    'admin/src/views/SettingsView.vue',
];

foreach ($adminProjectFiles as $relative) {
    if (!is_file($root . '/' . $relative)) {
        $errors[] = '缺少 Vue 后台工程文件：/' . $relative;
    }
}

if (is_dir($root . '/resources/admin')) {
    $errors[] = 'Vue 后台源码不得保留在 /resources/admin；请使用根目录 /admin/src。';
}
// ==================== 结束：Vue 后台工程边界 ====================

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

$requiredStaticDirectories = ['admin', 'css', 'fonts', 'js', 'image', 'font', 'vendor'];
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

// ==================== 开始：官方模板外链资源边界 ====================
$officialTemplateRoots = [
    $root . '/install/template',
    $root . '/source/app',
    $root . '/extensions/themes/default',
];

foreach ($officialTemplateRoots as $templateRoot) {
    if (!is_dir($templateRoot)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($templateRoot, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (!$file->isFile() || !in_array(strtolower($file->getExtension()), ['php', 'html', 'htm'], true)) {
            continue;
        }

        $text = (string) file_get_contents($file->getPathname());
        $relative = '/' . str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));

        if (preg_match('/<style\b/i', $text) === 1) {
            $errors[] = '官方模板禁止内联 <style>，请迁移到外部 CSS：' . $relative;
        }
        if (preg_match('/\sstyle\s*=\s*["\']/i', $text) === 1) {
            $errors[] = '官方模板禁止 style 属性，服务端状态请使用 class/data-* + 外部 CSS：' . $relative;
        }
        if (preg_match('/<script\b(?![^>]*\bsrc\s*=)[^>]*>/i', $text) === 1) {
            $errors[] = '官方模板禁止内联业务 <script>，请迁移到外部 JS：' . $relative;
        }
        if (preg_match('/\son[a-z]+\s*=\s*["\']/i', $text) === 1) {
            $errors[] = '官方模板禁止 onclick/onchange 等内联事件属性，请使用外部 JS 事件绑定：' . $relative;
        }
    }
}
// ==================== 结束：官方模板外链资源边界 ====================

// ==================== 开始：主题新运行结构 ====================
$defaultThemeRoot = $root . '/extensions/themes/default';
$themeDescriptors = glob($defaultThemeRoot . '/default_*.json') ?: [];
if (count($themeDescriptors) !== 1) {
    $errors[] = '默认主题必须且只能有一个 default_*.json 描述文件。';
}
foreach (['images', 'fonts', 'css', 'js'] as $themeStaticDirectory) {
    if (!is_dir($defaultThemeRoot . '/static/' . $themeStaticDirectory)) {
        $errors[] = '默认主题缺少 static/' . $themeStaticDirectory . '/ 资源目录。';
    }
}
foreach (['css', 'js'] as $legacyThemeResourceDirectory) {
    $directory = $defaultThemeRoot . '/' . $legacyThemeResourceDirectory;
    if (!is_dir($directory)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $errors[] = '默认主题资源不得继续放在根目录 /' . $legacyThemeResourceDirectory . '/：/'
                . str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            break;
        }
    }
}
if (is_file($defaultThemeRoot . '/manifest.json')) {
    $errors[] = '主题目录禁止保留 manifest.json；AEC 包 manifest 只存在于安装包根。';
}
foreach (['views', 'fragments'] as $legacyThemeDirectory) {
    $directory = $defaultThemeRoot . '/' . $legacyThemeDirectory;
    if (!is_dir($directory)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $errors[] = '默认主题仍有旧模板运行文件：/' . str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            break;
        }
    }
}
foreach (['common.css', 'blog.css', 'forum.css', 'ai.css', 'editor.css'] as $legacyThemeCss) {
    if (is_file($root . '/public/static/css/' . $legacyThemeCss)) {
        $errors[] = '主题 CSS 不得回到 /public/static/css/：' . $legacyThemeCss;
    }
}
if (is_dir($root . '/source/app/site/templates')) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root . '/source/app/site/templates', FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $errors[] = '默认前台模板不得继续放在 /source/app/site/templates/，请归属活动主题：/'
                . str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            break;
        }
    }
}
// ==================== 结束：主题新运行结构 ====================

// ==================== 开始：Installer i18n 唯一目录 ====================
foreach (['languages', 'lang', 'i18n'] as $forbiddenInstallerLanguageDirectory) {
    if (is_dir($root . '/install/' . $forbiddenInstallerLanguageDirectory)) {
        $errors[] = 'Installer 禁止建立第二套语言目录：/install/' . $forbiddenInstallerLanguageDirectory . '/；请使用 /source/i18n/{locale}/install/。';
    }
}

foreach (['zh-CN', 'zh-TW', 'en-US'] as $installerLocale) {
    if (!is_file($root . '/source/i18n/' . $installerLocale . '/install/lang_install.php')) {
        $errors[] = '缺少 Installer 主语言文件：/source/i18n/' . $installerLocale . '/install/lang_install.php';
    }
}
// ==================== 结束：Installer i18n 唯一目录 ====================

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
