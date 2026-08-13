<?php
declare(strict_types=1);

/**
 * AqTide zh-TW Installer 语言：lang_check.php。
 *
 * 参考 Discuz Installer：语言 Key 使用单层扁平数组，模板一次加载后直接通过变量索引读取。
 * 文件仍遵守 AqTide 既定 source/i18n/{locale}/install/ 骨架，文件直接定义 $checklang，并 return 同一数组供 Core i18n / 审核器兼容读取。
 */
$checklang = [
    'eyebrow' => 'System readiness',
    'title' => '確認伺服器已經準備好',
    'description' => '所有必須項目通過後才允許繼續。可選能力不會阻止安裝，但可能影響快取、圖片處理或國際化體驗。',
    'required' => '必須',
    'optional' => '可選',
    'passed' => '通過',
    'failed' => '失敗',
    'unavailable' => '未啟用',
    'refresh' => '重新檢測',
    'refresh_checking' => '檢測中…',
    'refresh_done' => '檢測完成',
    'refresh_failed' => '檢測失敗，請重試',
    'refresh_duration' => '耗時 {seconds} 秒',
    'columns_item' => '檢測項',
    'columns_requirement' => '要求',
    'columns_current' => '目前狀態',
    'columns_result' => '結果',
    'summary_required' => '必須項',
    'summary_optional' => '可選能力',
    'summary_status' => '安裝狀態',
    'summary_all_passed' => '全部通過',
    'summary_need_fix' => '需要修復',
    'summary_optional_hint' => '已啟用的增強能力',
    'summary_ready' => '可以安裝',
    'summary_blocked' => '暫不可安裝',
    'summary_status_hint' => '由必須項結果決定',
    'footer_ready' => '所有必須項已通過，可以進入網站設定。',
    'footer_blocked' => '仍有必須項未通過，修復後請重新檢測。',
];

return $checklang;
