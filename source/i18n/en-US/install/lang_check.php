<?php
declare(strict_types=1);

/**
 * AqTide en-US Installer 语言：lang_check.php。
 *
 * 参考 Discuz Installer：语言 Key 使用单层扁平数组，模板一次加载后直接通过变量索引读取。
 * 文件仍遵守 AqTide 既定 source/i18n/{locale}/install/ 骨架，文件直接定义 $checklang，并 return 同一数组供 Core i18n / 审核器兼容读取。
 */
$checklang = [
    'eyebrow' => 'System readiness',
    'title' => 'Make sure the server is ready',
    'description' => 'All required checks must pass. Optional capabilities do not block installation, but may affect caching, image processing, or internationalization.',
    'required' => 'Required',
    'optional' => 'Optional',
    'passed' => 'Passed',
    'failed' => 'Failed',
    'unavailable' => 'Unavailable',
    'refresh' => 'Run again',
    'refresh_checking' => 'Checking…',
    'refresh_done' => 'Check complete',
    'refresh_failed' => 'Check failed, try again',
    'refresh_duration' => 'Took {seconds}s',
    'columns_item' => 'Check',
    'columns_requirement' => 'Requirement',
    'columns_current' => 'Current',
    'columns_result' => 'Result',
    'summary_required' => 'Required',
    'summary_optional' => 'Optional',
    'summary_status' => 'Install status',
    'summary_all_passed' => 'All passed',
    'summary_need_fix' => 'Needs attention',
    'summary_optional_hint' => 'Enhanced capabilities enabled',
    'summary_ready' => 'Ready',
    'summary_blocked' => 'Blocked',
    'summary_status_hint' => 'Determined by required checks',
    'footer_ready' => 'All required checks passed. You can continue to site setup.',
    'footer_blocked' => 'Some required checks failed. Fix them and run the checks again.',
];

return $checklang;
