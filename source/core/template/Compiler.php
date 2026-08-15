<?php
declare(strict_types=1);

namespace AqTide\Core\Template;

use RuntimeException;

/**
 * AqTpl 编译器。
 *
 * AqTpl 源文件后缀使用 .php，但源文件只允许 HTML + AqTpl，
 * 禁止写入 <?php 与 <?= 原生 PHP 标签。
 */
final class Compiler
{
    private int $loopSequence = 0;

    public function __construct(private readonly Loader $loader)
    {
    }

    /**
     * 编译一个逻辑 View。
     *
     * @return array{code:string, dependencies:array<string, int>}
     */
    public function compile(string $logical): array
    {
        $dependency = new Dependency();
        $stack = [];

        $source = $this->readView($logical, $dependency);
        $source = $this->resolveLayout($source, $dependency, $stack);
        $source = $this->expandReusableViews($source, $dependency, $stack);
        $code = $this->compileSyntax($source);

        return [
            'code' => $code,
            'dependencies' => $dependency->all(),
        ];
    }

    private function readView(string $logical, Dependency $dependency): string
    {
        $file = $this->loader->resolve($logical);
        $dependency->add($file);
        $source = (string) file_get_contents($file);
        $this->assertSafeSource($source, $logical);

        // ==================== 开始：兼容 HTML 注释式 AqTpl 指令 ====================
        // 保留普通 HTML 结构，同时允许 Discuz 风格的 <!--{if ...}--> 写法。
        $source = preg_replace_callback(
            '/<!--\s*\{(\/?[A-Za-z][^{}]*?)\}\s*-->/s',
            static fn (array $match): string => '{' . trim($match[1]) . '}',
            $source
        ) ?? $source;
        // ==================== 结束：兼容 HTML 注释式 AqTpl 指令 ====================

        return $source;
    }

    /**
     * 解析 {layout xxx} 与 {section xxx}。
     *
     * @param list<string> $stack
     */
    private function resolveLayout(
        string $source,
        Dependency $dependency,
        array &$stack
    ): string {
        if (preg_match('/\{layout\s+([A-Za-z0-9_\/-]+)\}/', $source, $match) !== 1) {
            return $source;
        }

        $layout = $match[1];
        $source = str_replace($match[0], '', $source);

        // ===== 子 View Section 收集：开始 =====
        $sections = [];
        preg_match_all(
            '/\{section\s+([A-Za-z0-9_.-]+)\}(.*?)\{\/section\}/s',
            $source,
            $sectionMatches,
            PREG_SET_ORDER
        );
        foreach ($sectionMatches as $sectionMatch) {
            $sections[$sectionMatch[1]] = $sectionMatch[2];
        }
        // ===== 子 View Section 收集：结束 =====

        $layoutSource = $this->readView($layout, $dependency);

        // Layout 自身也允许 embedview，但不允许再无限 layout 继承。
        if (preg_match('/\{layout\s+/', $layoutSource) === 1) {
            throw new RuntimeException('AqTpl 0.1.0 不允许 Layout 再继承其他 Layout：' . $layout);
        }

        // ===== Layout Section 替换：开始 =====
        $merged = preg_replace_callback(
            '/\{section\s+([A-Za-z0-9_.-]+)\}(.*?)\{\/section\}/s',
            static function (array $m) use ($sections): string {
                return array_key_exists($m[1], $sections)
                    ? $sections[$m[1]]
                    : $m[2];
            },
            $layoutSource
        );

        return is_string($merged) ? $merged : $layoutSource;
        // ===== Layout Section 替换：结束 =====
    }

    /**
     * 编译期展开 {embedview xxx}。
     *
     * @param list<string> $stack
     */
    private function expandReusableViews(
        string $source,
        Dependency $dependency,
        array &$stack
    ): string {
        $compiler = $this;

        $expanded = preg_replace_callback(
            '/\{(embedview|unit)\s+([A-Za-z0-9_\/-]+)\}/',
            static function (array $match) use ($compiler, $dependency, &$stack): string {
                $logical = $match[1] === 'unit'
                    ? 'units/' . $match[2]
                    : $match[2];

                if (in_array($logical, $stack, true)) {
                    $chain = implode(' → ', [...$stack, $logical]);
                    throw new RuntimeException('AqTpl 可复用 View 循环引用：' . $chain);
                }

                if (count($stack) >= 32) {
                    throw new RuntimeException('AqTpl 可复用 View 嵌套超过 32 层。');
                }

                $stack[] = $logical;
                $child = $compiler->readView($logical, $dependency);

                if (preg_match('/\{layout\s+/', $child) === 1) {
                    throw new RuntimeException('embedview 不能声明 layout：' . $logical);
                }

                $child = $compiler->expandReusableViews($child, $dependency, $stack);
                array_pop($stack);

                return $child;
            },
            $source
        );

        return is_string($expanded) ? $expanded : $source;
    }

    private function compileSyntax(string $source): string
    {
        // ===== 注释与剩余 Section 清理：开始 =====
        $source = preg_replace('/\{\*.*?\*\}/s', '', $source) ?? $source;
        $source = preg_replace(
            '/\{section\s+[A-Za-z0-9_.-]+\}(.*?)\{\/section\}/s',
            '$1',
            $source
        ) ?? $source;
        // ===== 注释与剩余 Section 清理：结束 =====

        // ===== 独立 View 与系统标签：开始 =====
        $source = preg_replace_callback(
            '/\{(view|template)\s+([A-Za-z0-9_\/-]+)\}/',
            static fn (array $m): string =>
                '<?= $runtime->view(' . var_export($m[2], true) . ', $context) ?>',
            $source
        ) ?? $source;

        $source = preg_replace_callback(
            '/\{(text|lang)\s+([A-Za-z0-9_.-]+)\}/',
            static fn (array $m): string =>
                '<?= $runtime->output($runtime->text(' . var_export($m[2], true) . ')) ?>',
            $source
        ) ?? $source;

        $source = preg_replace_callback(
            '/\{asset\s+([A-Za-z0-9_.\/-]+)\}/',
            static fn (array $m): string =>
                '<?= $runtime->output($runtime->asset(' . var_export($m[1], true) . ')) ?>',
            $source
        ) ?? $source;

        $source = preg_replace_callback(
            '/\{theme-css\s+([A-Za-z0-9_-]+)\}/',
            static fn (array $m): string =>
                '<?= $runtime->output($runtime->themeCss(' . var_export($m[1], true) . ')) ?>',
            $source
        ) ?? $source;

        $source = preg_replace_callback(
            '/\{theme-js\s+([A-Za-z0-9_-]+)\}/',
            static fn (array $m): string =>
                '<?= $runtime->output($runtime->themeJs(' . var_export($m[1], true) . ')) ?>',
            $source
        ) ?? $source;

        $source = preg_replace_callback(
            '/\{theme-static\s+((?:images|fonts)\/[A-Za-z0-9_.\/-]+)\}/',
            static fn (array $m): string =>
                '<?= $runtime->output($runtime->themeStatic(' . var_export($m[1], true) . ')) ?>',
            $source
        ) ?? $source;

        $source = preg_replace_callback(
            '/\{route\s+([A-Za-z0-9_.-]+)\}/',
            static fn (array $m): string =>
                '<?= $runtime->output($runtime->route(' . var_export($m[1], true) . ')) ?>',
            $source
        ) ?? $source;

        $source = preg_replace_callback(
            '/\{hook\s+([A-Za-z0-9_.-]+)\}/',
            static fn (array $m): string =>
                '<?= $runtime->hook(' . var_export($m[1], true) . ') ?>',
            $source
        ) ?? $source;

        $source = preg_replace_callback(
            '/\{hook\/([A-Za-z0-9_.-]+)\}/',
            static fn (array $m): string =>
                '<?= $runtime->hook(' . var_export($m[1], true) . ') ?>',
            $source
        ) ?? $source;

        $source = preg_replace_callback(
            '/\{area\s+([A-Za-z0-9_.-]+)\}/',
            static fn (array $m): string =>
                '<?= $runtime->area(' . var_export($m[1], true) . ') ?>',
            $source
        ) ?? $source;

        $source = str_replace('{csrf}', '<?= $runtime->csrf() ?>', $source);
        // ===== 独立 View 与系统标签：结束 =====

        // ===== 条件语法：开始 =====
        $source = preg_replace_callback(
            '/\{if\s+(.+?)\}/',
            fn (array $m): string => '<?php if (' . $this->compileExpression($m[1]) . '): ?>',
            $source
        ) ?? $source;

        $source = preg_replace_callback(
            '/\{elseif\s+(.+?)\}/',
            fn (array $m): string => '<?php elseif (' . $this->compileExpression($m[1]) . '): ?>',
            $source
        ) ?? $source;

        $source = str_replace(
            ['{else}', '{/if}'],
            ['<?php else: ?>', '<?php endif; ?>'],
            $source
        );
        // ===== 条件语法：结束 =====

        // ==================== 开始：loop 循环语法 ====================
        // loop 是主题开发者的正式循环语法；each 仅作为早期 AqTpl 模板兼容别名。
        $loopStack = [];
        $source = preg_replace(
            '/\{loop\s+(\$[A-Za-z_][A-Za-z0-9_.]*)\s+(\$[A-Za-z_][A-Za-z0-9_]*)\s+(\$[A-Za-z_][A-Za-z0-9_]*)\}/',
            '{loop $1 as $2 => $3}',
            $source
        ) ?? $source;
        $source = preg_replace_callback(
            '/\{(?:loop|each)\s+(\$[A-Za-z_][A-Za-z0-9_.]*)\s+(?:as\s+)?(?:(\$[A-Za-z_][A-Za-z0-9_]*)\s*=>\s*)?(\$[A-Za-z_][A-Za-z0-9_]*)\}|\{empty\}|\{\/(?:loop|each)\}/',
            function (array $m) use (&$loopStack): string {
                if ($m[0] === '{empty}') {
                    if ($loopStack === []) {
                        throw new RuntimeException('{empty} 必须位于 {loop} 内部。');
                    }

                    $topIndex = array_key_last($loopStack);
                    $loopStack[$topIndex]['empty'] = true;
                    $id = $loopStack[$topIndex]['id'];

                    return '<?php $__aq_i' . $id . '++; endforeach; else: ?>';
                }

                if ($m[0] === '{/each}' || $m[0] === '{/loop}') {
                    if ($loopStack === []) {
                        throw new RuntimeException('{/loop} 缺少对应的 {loop}。');
                    }

                    $loop = array_pop($loopStack);
                    $id = $loop['id'];
                    $item = $loop['item'];
                    $key = $loop['key'];
                    $close = $loop['empty']
                        ? '<?php endif; '
                        : '<?php $__aq_i' . $id . '++; endforeach; endif; ';

                    $close .= 'if ($__aq_had_item' . $id . ') { '
                        . '$context[' . var_export($item, true) . '] = $__aq_prev_item' . $id . '; '
                        . '} else { unset($context[' . var_export($item, true) . ']); } ';

                    if ($key !== null) {
                        $close .= 'if ($__aq_had_key' . $id . ') { '
                            . '$context[' . var_export($key, true) . '] = $__aq_prev_key' . $id . '; '
                            . '} else { unset($context[' . var_export($key, true) . ']); } ';
                    }

                    $close .= 'if ($__aq_had_loop' . $id . ') { '
                        . '$context["loop"] = $__aq_prev_loop' . $id . '; '
                        . '} else { unset($context["loop"]); } ?>';

                    return $close;
                }

                $id = ++$this->loopSequence;
                $collectionPath = ltrim($m[1], '$');
                $keyName = isset($m[2]) && $m[2] !== '' ? ltrim($m[2], '$') : null;
                $itemName = ltrim($m[3], '$');

                $loopStack[] = [
                    'id' => $id,
                    'item' => $itemName,
                    'key' => $keyName,
                    'empty' => false,
                ];

                $code = '<?php '
                    . '$__aq_list' . $id . ' = $runtime->iterable($runtime->value($context, '
                    . var_export($collectionPath, true) . ')); '
                    . '$__aq_had_item' . $id . ' = array_key_exists(' . var_export($itemName, true) . ', $context); '
                    . '$__aq_prev_item' . $id . ' = $context[' . var_export($itemName, true) . '] ?? null; '
                    . '$__aq_had_loop' . $id . ' = array_key_exists("loop", $context); '
                    . '$__aq_prev_loop' . $id . ' = $context["loop"] ?? null; ';

                if ($keyName !== null) {
                    $code .= '$__aq_had_key' . $id . ' = array_key_exists(' . var_export($keyName, true) . ', $context); '
                        . '$__aq_prev_key' . $id . ' = $context[' . var_export($keyName, true) . '] ?? null; ';
                }

                $code .= 'if ($__aq_list' . $id . ' !== []): '
                    . '$__aq_i' . $id . ' = 0; '
                    . '$__aq_len' . $id . ' = count($__aq_list' . $id . '); '
                    . 'foreach ($__aq_list' . $id . ' as $__aq_key' . $id . ' => $__aq_value' . $id . '): '
                    . '$context[' . var_export($itemName, true) . '] = $__aq_value' . $id . '; ';

                if ($keyName !== null) {
                    $code .= '$context[' . var_export($keyName, true) . '] = $__aq_key' . $id . '; ';
                }

                $code .= '$context["loop"] = ['
                    . '"index" => $__aq_i' . $id . ' + 1, '
                    . '"index0" => $__aq_i' . $id . ', '
                    . '"first" => $__aq_i' . $id . ' === 0, '
                    . '"last" => $__aq_i' . $id . ' === $__aq_len' . $id . ' - 1, '
                    . '"length" => $__aq_len' . $id
                    . ']; ?>';

                return $code;
            },
            $source
        ) ?? $source;

        if ($loopStack !== []) {
            throw new RuntimeException('存在未闭合的 {loop}。');
        }
        // ==================== 结束：loop 循环语法 ====================

        // ===== 变量输出：开始 =====
        $source = preg_replace_callback(
            '/\{\$([A-Za-z_][A-Za-z0-9_.]*(?:\[(?:[A-Za-z_][A-Za-z0-9_]*|[0-9]+|\'[^\']*\'|"[^"]*")\])*)(\|safe)?\}/',
            static function (array $m): string {
                $safe = isset($m[2]) && $m[2] === '|safe' ? 'true' : 'false';

                return '<?= $runtime->output($runtime->value($context, '
                    . var_export($m[1], true)
                    . '), '
                    . $safe
                    . ') ?>';
            },
            $source
        ) ?? $source;
        // ===== 变量输出：结束 =====

        // 剩余未知 AqTpl 指令视为编译错误，防止拼写错误静默进入页面。
        if (preg_match('/\{\/?[A-Za-z][^{}]*\}/', $source, $unknown) === 1) {
            throw new RuntimeException('未知或未编译的 AqTpl 指令：' . $unknown[0]);
        }

        return $source;
    }

    private function compileExpression(string $expression): string
    {
        $expression = trim($expression);

        // ===== 表达式白名单：开始 =====
        if (
            $expression === ''
            || preg_match('/[;`\\\\{}]/', $expression) === 1
            || str_contains($expression, '->')
            || str_contains($expression, '::')
        ) {
            throw new RuntimeException('AqTpl 条件表达式包含禁止语法。');
        }

        if (preg_match('/^[\s\$A-Za-z0-9_.\[\]\'"\-\+\*\/%<>=!&|()?:]+$/', $expression) !== 1) {
            throw new RuntimeException('AqTpl 条件表达式包含非法字符。');
        }
        // ===== 表达式白名单：结束 =====

        $compiled = preg_replace_callback(
            '/\$([A-Za-z_][A-Za-z0-9_.]*(?:\[(?:[A-Za-z_][A-Za-z0-9_]*|[0-9]+|\'[^\']*\'|"[^"]*")\])*)/',
            static fn (array $m): string =>
                '$runtime->value($context, ' . var_export($m[1], true) . ')',
            $expression
        );

        $compiled = preg_replace(
            ['/\band\b/i', '/\bor\b/i', '/\bnot\b/i'],
            ['&&', '||', '!'],
            (string) $compiled
        );

        // 除 true/false/null 外，不允许裸函数或裸标识符。
        // 先移除编译器自己生成的 Runtime 取值表达式，再剥离普通字符串；
        // 否则先删字符串会把路径变成空串，导致合法变量被误判成裸 runtime 标识符。
        $withoutRuntime = preg_replace(
            '/\$runtime->value\(\$context,\s*\'(?:\\\\.|[^\'])*\'\)/',
            '',
            (string) $compiled
        ) ?? (string) $compiled;
        $withoutStrings = preg_replace('/(["\']).*?\1/', '', $withoutRuntime) ?? $withoutRuntime;
        $words = [];
        preg_match_all('/\b[A-Za-z_][A-Za-z0-9_]*\b/', $withoutStrings, $words);
        foreach ($words[0] ?? [] as $word) {
            if (!in_array(strtolower($word), ['true', 'false', 'null'], true)) {
                throw new RuntimeException('AqTpl 条件表达式不允许裸标识符：' . $word);
            }
        }

        return (string) $compiled;
    }

    private function assertSafeSource(string $source, string $logical): void
    {
        if (
            stripos($source, '<?php') !== false
            || str_contains($source, '<?=')
        ) {
            throw new RuntimeException(
                'AqTpl 源 View 禁止原生 PHP 标签：' . $logical
            );
        }
    }
}
