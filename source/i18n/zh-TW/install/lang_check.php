<?php
declare(strict_types=1);

/**
 * AqTide 繁體中文 Installer 語言：環境檢測。
 *
 * 語言檔只回傳純陣列，不執行資料庫、IO 或業務邏輯。
 */
return [
    'eyebrow' => 'System readiness',
    'title' => '確認伺服器已經準備好',
    'description' => '所有必須項目通過後才允許繼續。可選能力不會阻止安裝，但可能影響快取、圖片處理或國際化體驗。',
    'required' => '必須',
    'optional' => '可選',
    'passed' => '通過',
    'failed' => '失敗',
    'unavailable' => '未啟用',
    'refresh' => '重新檢測',
    'columns' => ['item' => '檢測項', 'requirement' => '要求', 'current' => '目前狀態', 'result' => '結果'],
    'summary' => [
        'required' => '必須項',
        'optional' => '可選能力',
        'status' => '安裝狀態',
        'all_passed' => '全部通過',
        'need_fix' => '需要修復',
        'optional_hint' => '已啟用的增強能力',
        'ready' => '可以安裝',
        'blocked' => '暫不可安裝',
        'status_hint' => '由必須項結果決定',
    ],
    'footer_ready' => '所有必須項已通過，可以進入網站設定。',
    'footer_blocked' => '仍有必須項未通過，修復後請重新檢測。',
];
