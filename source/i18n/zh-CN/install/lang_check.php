<?php
declare(strict_types=1);

/**
 * AqTide 简体中文 Installer 语言：环境检测。
 *
 * 语言文件只返回纯数组，不执行数据库、IO 或业务逻辑。
 */
return [
    'eyebrow' => 'System readiness',
    'title' => '确认服务器已经准备好',
    'description' => '必须项全部通过后才允许继续。可选能力不会阻止安装，但可能影响缓存、图片处理或国际化体验。',
    'required' => '必须',
    'optional' => '可选',
    'passed' => '通过',
    'failed' => '失败',
    'unavailable' => '未启用',
    'refresh' => '重新检测',
    'columns' => [
        'item' => '检测项',
        'requirement' => '要求',
        'current' => '当前状态',
        'result' => '结果',
    ],
    'summary' => [
        'required' => '必须项',
        'optional' => '可选能力',
        'status' => '安装状态',
        'all_passed' => '全部通过',
        'need_fix' => '需要修复',
        'optional_hint' => '已启用的增强能力',
        'ready' => '可以安装',
        'blocked' => '暂不可安装',
        'status_hint' => '由必须项结果决定',
    ],
    'footer_ready' => '所有必须项已通过，可以进入站点配置。',
    'footer_blocked' => '仍有必须项未通过，修复后请重新检测。',
];
