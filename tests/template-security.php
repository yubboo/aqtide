<?php
declare(strict_types=1);

/**
 * AqTpl 安全输出测试。
 */

use AqTide\Core\Template\SafeHtml;

$root = dirname(__DIR__);
$app = require $root . '/app.php';
$app->boot();

$errors = [];

// ==================== 开始：普通字符串 XSS 转义验证 ====================
$context = $app->publicContext([
    'area' => 'site',
    'title' => 'Security',
]);
$context['site']['name'] = '<script>alert("x")</script>';

$html = $app->template()->render('site/index', $context);

if (str_contains($html, '<script>alert("x")</script>')) {
    $errors[] = 'AqTpl 普通变量发生未转义 XSS 输出。';
}

if (!str_contains($html, '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;')) {
    $errors[] = 'AqTpl 普通变量没有按预期转义。';
}
// ==================== 结束：普通字符串 XSS 转义验证 ====================

// ==================== 开始：SafeHtml 正文验证 ====================
$forum = $app->publicContext([
    'area' => 'forum',
    'title' => 'Security',
]);
$forum['thread'] = [
    'title' => '安全测试',
    'content' => new SafeHtml('<strong>安全正文</strong>'),
    'author' => ['name' => 'AqTide'],
    'created_at' => '2026-08-10',
];
$forum['posts'] = [];

$forumHtml = $app->template()->render('forum/thread', $forum);

if (!str_contains($forumHtml, '<strong>安全正文</strong>')) {
    $errors[] = 'SafeHtml 没有按可信 HTML 输出。';
}

$forum['posts'] = [[
    'author' => ['name' => '列表用户'],
    'content' => new SafeHtml('<em>loop 正文</em>'),
]];
$forumListHtml = $app->template()->render('forum/thread', $forum);
if (!str_contains($forumListHtml, '列表用户') || !str_contains($forumListHtml, 'loop 正文')) {
    $errors[] = 'Discuz 风格 loop 模板没有渲染非空组件列表。';
}
// ==================== 结束：SafeHtml 正文验证 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "AqTpl 安全测试通过。\n");
