<?php
declare(strict_types=1);

/**
 * AqTide 项目规则、Skill、文档结构与版本治理静态检查。
 *
 * 主要职责：
 * - 防止 AGENTS / AqTide Skill / 四大原则 / 三份日志被误删或规则漂移。
 * - 保证 docs 分类、双包命名、Vue Admin 资源边界继续符合当前项目规范。
 *
 * 关联文件：
 * - /AGENTS.md
 * - /.agent-skills/aqtide-project/SKILL.md
 * - /docs/rules/development.md
 * - /docs/rules/principles.md
 * - /tools/audit.php
 */

$root = dirname(__DIR__);
$errors = [];

// ==================== 开始：治理文件存在性 ====================
$requiredFiles = [
    'AGENTS.md',
    '.agent-skills/aqtide-project/SKILL.md',
    'updata-log.md',
    'updata-log-dev.md',
    'bug.md',
    'docs/README.md',
    'docs/rules/development.md',
    'docs/rules/principles.md',
    'docs/rules/ai.md',
    'docs/rules/code.md',
    'docs/rules/review.md',
    'docs/rules/version.md',
    'docs/rules/package.md',
    'docs/rules/theme-system.md',
];
foreach ($requiredFiles as $relative) {
    if (!is_file($root . '/' . $relative)) {
        $errors[] = '缺少项目治理文件：/' . $relative;
    }
}
// ==================== 结束：治理文件存在性 ====================

// ==================== 开始：docs 分类结构 ====================
$requiredDocDirs = ['rules', 'arch', 'guide', 'installer', 'history'];
foreach ($requiredDocDirs as $name) {
    if (!is_dir($root . '/docs/' . $name)) {
        $errors[] = 'docs 缺少分类目录：/docs/' . $name . '/';
    }
}
if (is_dir($root . '/docs')) {
    foreach (new DirectoryIterator($root . '/docs') as $item) {
        if ($item->isDot() || !$item->isFile()) {
            continue;
        }
        if ($item->getFilename() !== 'README.md') {
            $errors[] = 'docs 根目录禁止继续平铺文档：/docs/' . $item->getFilename();
        }
    }
}
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/docs', FilesystemIterator::SKIP_DOTS)) as $file) {
    if (!$file->isFile() || strtolower($file->getExtension()) !== 'md') {
        continue;
    }
    $text = (string) file_get_contents($file->getPathname());
    if (!str_starts_with($text, '<!-- 文件说明：')) {
        $errors[] = '开发 Markdown 第一行缺少文件说明：/' . str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    }
}
// ==================== 结束：docs 分类结构 ====================

$agents = is_file($root . '/AGENTS.md') ? (string) file_get_contents($root . '/AGENTS.md') : '';
$skill = is_file($root . '/.agent-skills/aqtide-project/SKILL.md') ? (string) file_get_contents($root . '/.agent-skills/aqtide-project/SKILL.md') : '';
$principles = is_file($root . '/docs/rules/principles.md') ? (string) file_get_contents($root . '/docs/rules/principles.md') : '';
$version = is_file($root . '/docs/rules/version.md') ? (string) file_get_contents($root . '/docs/rules/version.md') : '';
$package = is_file($root . '/docs/rules/package.md') ? (string) file_get_contents($root . '/docs/rules/package.md') : '';
$development = is_file($root . '/docs/rules/development.md') ? (string) file_get_contents($root . '/docs/rules/development.md') : '';
$themeSystem = is_file($root . '/docs/rules/theme-system.md') ? (string) file_get_contents($root . '/docs/rules/theme-system.md') : '';

// ==================== 开始：高频规则防漂移 ====================
foreach (['避免重复', '单一职责', '高内聚', '低耦合', '开闭原则'] as $rule) {
    if ($principles !== '' && !str_contains($principles, $rule)) {
        $errors[] = '四大编程原则缺少关键词：' . $rule;
    }
}
foreach (['开始：', '结束：', 'updata-log-dev.md', 'bug.md', 'AqTide-{version}-dev.zip', 'AqTide-{version}-release.zip', '0.1.100', '0.2.0'] as $rule) {
    if ($agents !== '' && !str_contains($agents, $rule)) {
        $errors[] = 'AGENTS.md 缺少长期规则：' . $rule;
    }
    if ($skill !== '' && !str_contains($skill, $rule)) {
        $errors[] = 'AqTide Skill 缺少执行规则：' . $rule;
    }
}
foreach (['0.1.100', '0.2.0', 'AqTide-{version}-dev.zip', 'AqTide-{version}-release.zip'] as $rule) {
    if ($version !== '' && !str_contains($version, $rule)) {
        $errors[] = '版本规则缺少：' . $rule;
    }
}
foreach (['updata-log-dev.md', 'bug.md'] as $forbiddenReleaseDevFile) {
    if ($package !== '' && !str_contains($package, $forbiddenReleaseDevFile)) {
        $errors[] = '正式包边界未声明开发专用文件：' . $forbiddenReleaseDevFile;
    }
}
if ($development !== '' && !str_contains($development, 'public/static/admin/')) {
    $errors[] = '开发规则未声明 Vue Admin 构建目录 public/static/admin/。';
}
if ($agents !== '' && !str_contains($agents, 'PHP SSR Theme')) {
    $errors[] = 'AGENTS.md 缺少前台 PHP SSR Theme 固定边界。';
}
if ($agents !== '' && !str_contains($agents, '不建立 App Theme')) {
    $errors[] = 'AGENTS.md 缺少 APP 不建立 App Theme 固定边界。';
}
if ($agents !== '') {
    $agentsRulePosition = strpos($agents, '1. 读 `/AGENTS.md`。');
    $skillsRulePosition = strpos($agents, '2. 紧接着完整读取 `/.agent-skills/` 下**全部** `SKILL.md`');
    if ($agentsRulePosition === false || $skillsRulePosition === false || $agentsRulePosition > $skillsRulePosition) {
        $errors[] = 'AGENTS.md 必须规定先读自身，再完整读取 .agent-skills 下全部 SKILL.md。';
    }
}
if ($skill !== '') {
    $agentsRulePosition = strpos($skill, '1. `/AGENTS.md`');
    $skillsRulePosition = strpos($skill, '2. 紧接着读取 `/.agent-skills/` 下全部 `SKILL.md`');
    if ($agentsRulePosition === false || $skillsRulePosition === false || $agentsRulePosition > $skillsRulePosition) {
        $errors[] = 'AqTide Skill 必须规定先读 AGENTS.md，再读全部项目 Skill。';
    }
}
foreach (['/public/static/', '字体公共引用入口固定为 `css/fonts/fonts.css`', '字体包是例外'] as $rule) {
    if ($agents !== '' && !str_contains($agents, $rule)) {
        $errors[] = 'AGENTS.md 缺少公共静态资源规则：' . $rule;
    }
}
foreach (['`/public/static/` 顶层禁止文件平铺', '完整字体包是唯一例外', '字体公共入口固定为 `css/fonts/fonts.css`'] as $rule) {
    if ($development !== '' && !str_contains($development, $rule)) {
        $errors[] = '开发规则缺少公共静态资源分类规则：' . $rule;
    }
}
foreach (['default_*.json', 'default_aqtide.json', 'extensions/themes/{id}/', 'extensions/themes/{id}/static/', 'static/images/', 'static/fonts/', 'static/css/', 'static/js/', 'storage/cache/theme/css/', 'data/cache/', 'static/css/common/', '替换旧方案', '旧方案只允许保留在 Git 历史', '禁止新旧两套主题格式同时读取'] as $rule) {
    if ($themeSystem !== '' && !str_contains($themeSystem, $rule)) {
        $errors[] = '主题系统规则缺少关键边界：' . $rule;
    }
}
// ==================== 结束：高频规则防漂移 ====================

// ==================== 开始：公共静态资源目录边界 ====================
$staticRoot = $root . '/public/static';
$allowedStaticDirectories = ['admin', 'css', 'fonts', 'image', 'js', 'vendor'];
if (!is_dir($staticRoot)) {
    $errors[] = '缺少公共静态资源根目录：/public/static/';
} else {
    foreach (new DirectoryIterator($staticRoot) as $item) {
        if ($item->isDot()) {
            continue;
        }
        if (!$item->isDir()) {
            $errors[] = 'public/static 根目录禁止文件平铺：/public/static/' . $item->getFilename();
            continue;
        }
        if (!in_array($item->getFilename(), $allowedStaticDirectories, true)) {
            $errors[] = 'public/static 顶层目录职责未登记：/public/static/' . $item->getFilename();
        }
    }
}

$fontsRoot = $staticRoot . '/fonts';
$allowedFontExtensions = ['css', 'eot', 'md', 'otf', 'svg', 'ttf', 'woff', 'woff2'];
if (!is_dir($fontsRoot)) {
    $errors[] = '缺少公共字体资源目录：/public/static/fonts/';
} else {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fontsRoot, FilesystemIterator::SKIP_DOTS)) as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $extension = strtolower($file->getExtension());
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        if ($extension === 'js') {
            $errors[] = '字体目录不得混放 JavaScript：/' . $relative;
        } elseif (!in_array($extension, $allowedFontExtensions, true)) {
            $errors[] = '字体目录只允许字体二进制或 README：/' . $relative;
        }
    }
}
// ==================== 结束：公共静态资源目录边界 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "项目规则、Skill 与文档治理检查通过。\n");
