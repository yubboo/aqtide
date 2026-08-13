<?php
declare(strict_types=1);

/**
 * AqTide zh-CN Installer 语言：lang_check.php。
 *
 * 参考 Discuz Installer：语言 Key 使用单层扁平数组，模板一次加载后直接通过变量索引读取。
 * 文件仍遵守 AqTide 既定 source/i18n/{locale}/install/ 骨架，文件直接定义 $checklang，并 return 同一数组供 Core i18n / 审核器兼容读取。
 */
$checklang = [
    'eyebrow' => 'System readiness',
    'title' => '确认服务器已经准备好',
    'description' => '必须项全部通过后才允许继续。可选能力不会阻止安装，但可能影响缓存、图片处理或国际化体验。',
    'required' => '必须',
    'optional' => '可选',
    'passed' => '通过',
    'failed' => '失败',
    'unavailable' => '未启用',
    'refresh' => '重新检测',
    'refresh_checking' => '检测中…',
    'refresh_done' => '检测完成',
    'refresh_failed' => '检测失败，请重试',
    'refresh_duration' => '耗时 {seconds} 秒',
    'columns_item' => '检测项',
    'columns_requirement' => '要求',
    'columns_current' => '当前状态',
    'columns_result' => '结果',
    'summary_required' => '必须项',
    'summary_optional' => '可选能力',
    'summary_status' => '安装状态',
    'summary_all_passed' => '全部通过',
    'summary_need_fix' => '需要修复',
    'summary_optional_hint' => '已启用的增强能力',
    'summary_ready' => '可以安装',
    'summary_blocked' => '暂不可安装',
    'summary_status_hint' => '由必须项结果决定',
    'footer_ready' => '所有必须项已通过，可以进入站点配置。',
    'footer_blocked' => '仍有必须项未通过，修复后请重新检测。',
];

return $checklang;
