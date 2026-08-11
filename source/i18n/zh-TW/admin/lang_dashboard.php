<?php
declare(strict_types=1);

/**
 * AqTide 繁體中文 admin 語言：lang_dashboard.php。
 *
 * 語言檔案只回傳純陣列，不執行資料庫、IO 或業務邏輯。
 */
return [
    'title' => '控制台',
    'overview' => '系統概覽',
    'system_ready' => 'AqTide 管理中心',
    'welcome' => '歡迎回來',
    'description' => '這裡顯示目前網站的真實執行狀態。管理能力會隨 AqTide 模組逐步接入，不建立沒有實際功能的空頁面。',
    'users' => '使用者',
    'registered_users' => '目前資料庫使用者總數',
    'runtime' => '目前 PHP Runtime',
    'database' => '資料庫',
    'cache' => '快取',
    'connected' => '連線正常',
    'available' => '讀寫正常',
    'unavailable' => '目前不可用',
    'runtime_capabilities' => '執行能力',
    'opcache_desc' => 'PHP 位元碼快取',
    'redis_desc' => '共享快取與後續佇列能力',
    'swoole_desc' => '可選高效能 Runtime，目前不會自動啟用',
    'imagick_desc' => '高品質圖片處理能力',
    'enabled' => '已啟用',
    'installed' => '已安裝',
    'not_enabled' => '未啟用',
    'not_installed' => '未安裝',
    'security_status' => '安全與儲存',
    'install_directory' => 'Installer 目錄',
    'install_directory_desc' => '正式網站安裝完成後建議實體刪除',
    'should_remove' => '建議刪除',
    'removed' => '已移除',
    'storage_desc' => '執行目錄寫入狀態',
    'writable' => '可寫',
    'not_writable' => '不可寫',
    'disk_free' => '磁碟可用空間',
    'disk_free_desc' => 'AqTide 根目錄所在磁碟',
    'foundation_complete' => '後台基礎能力已接入',
    'foundation_description' => '0.1.30 先完成管理員認證、統一 Session、CSRF、登入限流與真實 Dashboard；下一階段再進入使用者角色與權限。',
];
