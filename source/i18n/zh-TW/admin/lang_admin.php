<?php
declare(strict_types=1);

/**
 * AqTide 繁體中文 admin 語言：lang_admin.php。
 *
 * 語言檔案只回傳純陣列，不執行資料庫、IO 或業務邏輯。
 */
return [
    'title' => '管理中心',
    'logout' => '安全登出',
    'back_site' => '返回網站',
    'login_title' => '登入管理中心',
    'login_description' => '使用安裝 AqTide 時建立的管理員帳號繼續。',
    'login_account' => '管理員帳號或電子郵件',
    'login_password' => '密碼',
    'login_submit' => '進入管理中心',
    'login_security_hint' => '後台工作階段受 CSRF、限流與逾時策略保護',
    'login_invalid' => '帳號、密碼或管理員權限不正確。',
    'login_limited' => '登入嘗試過於頻繁，請稍後再試。',
    'login_csrf' => '請求驗證已失效，請重新整理頁面後再操作。',
    'security_title' => '安全驗證',
    'security_description' => '繼續管理員登入',
    'security_message' => '安全入口已準備，點擊後繼續管理員登入',
    'security_submit' => '進入登入',
    'security_transition_message' => '正在驗證...',
    'security_transition_status' => '正在準備管理員登入...',
    'security_required' => '請先完成安全驗證。',
    'security_limited' => '安全入口請求過於頻繁，請稍後再試。',
];
