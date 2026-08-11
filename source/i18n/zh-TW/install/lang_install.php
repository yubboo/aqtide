<?php
declare(strict_types=1);

/**
 * AqTide 繁體中文 Installer 語言：基礎安裝流程。
 *
 * 語言檔只回傳純陣列，不執行資料庫、IO 或業務邏輯。
 */
return [
    'title' => '安裝 AqTide',
    'step_navigation' => '安裝步驟',
    'step_label' => '步驟',
    'language' => '安裝語言',
    'previous' => '上一步',
    'next' => '下一步',
    'error_title' => '無法繼續',
    'success_title' => '操作完成',
    'progress' => [
        'label' => '安裝進度',
        'hint' => '安裝流程推進時會同步更新進度與狀態。',
        'stage' => '階段',
        'license_reading' => '閱讀授權',
        'license_confirm' => '等待確認',
        'environment_checking' => '正在核驗',
        'environment_ready' => '環境已就緒',
        'database_select' => '選擇資料服務',
        'database_fill' => '填寫資料庫連線',
        'site_fill' => '填寫網站與管理員',
        'review' => '核對安裝資訊',
        'installing' => '正在安全安裝',
    ],
    'sidebar_note' => 'Installer 只負責首次安裝。網站正常運行後，建議直接刪除根目錄 install/。',
    'steps' => [
        'welcome' => [
            'title' => '歡迎',
            'description' => '啟動 AqTide 安裝精靈',
        ],
        'license' => [
            'title' => '授權協議',
            'description' => '閱讀並確認安裝授權',
        ],
        'check' => [
            'title' => '環境檢測',
            'description' => '檢查運行環境與檔案完整性',
        ],
        'database' => [
            'title' => '資料庫',
            'description' => '選擇並驗證資料服務',
        ],
        'site' => [
            'title' => '網站與管理員',
            'description' => '填寫網站和管理員資訊',
        ],
        'review' => [
            'title' => '設定確認',
            'description' => '核對最終安裝資訊',
        ],
        'install' => [
            'title' => '正式安裝',
            'description' => '執行安全安裝程序',
        ],
        'finish' => [
            'title' => '安裝完成',
            'description' => '完成網站初始化與安全收尾',
        ],
    ],
    'welcome' => [
        'eyebrow' => 'AqTide Installer',
        'title' => '讓內容、社群與 AI 從這裡開始',
        'description' => 'AqTide 是面向現代內容網站與社群的一體化 PHP 平台，將 CMS、BBS、AI、主題與外掛能力放在同一套清晰架構中。安裝器會先檢查伺服器，再安全完成資料庫與管理員初始化。',
        'start' => '開始安裝',
        'duration' => '通常只需幾分鐘',
        'safety_title' => '安全地開始',
        'safety_description' => '正式寫入前先完成環境、檔案與權限檢測；偵測到既有網站設定或相同前綴資料表時會主動阻止覆蓋。',
        'overview_label' => 'AqTide 能力',
        'overview_title' => '一套底座，連接內容、社群與智能',
        'capabilities' => [
            'content_title' => '內容管理',
            'content_description' => '部落格、分類、標籤與媒體能力，共用統一的資料與主題體系。',
            'community_title' => '社群論壇',
            'community_description' => '面向版塊、主題、回覆、權限與審核場景設計的強論壇基礎。',
            'ai_title' => 'AI 原生能力',
            'ai_description' => '為模型、助手、內容處理與後續智能擴充預留清晰模組邊界。',
        ],
        'overview_hint' => 'Installer 只負責首次安裝。網站確認運行正常後，可直接物理刪除 install/。',
        'meta_label' => '目前安裝環境',
        'footer_hint' => '開始安裝前不會寫入資料庫，也不會修改既有網站檔案。',
    ],
    'license' => [
        'reader_label' => 'AqTide 安裝授權正文',
        'reading' => '正在閱讀授權說明',
        'ready' => '授權說明已閱讀',
        'scroll_hint' => '向下捲動到末尾可立即開放「同意並繼續」。',
        'ready_hint' => '閱讀門檻已完成，請勾選「我已同意並遵守協議」後繼續。',
        'read_complete' => '已閱讀',
        'confirm' => '我已同意並遵守協議',
        'accept' => '同意並繼續',
        'reject' => '不同意，返回',
        'footer_wait' => '請閱讀授權說明，或等待倒數結束。',
        'footer_ready' => '授權閱讀完成，請勾選「我已同意並遵守協議」。',
        'footer_confirmed' => '協議確認完成，可以進入環境檢測。',
    ],
    'finish' => [
        'eyebrow' => 'Installation complete',
        'title' => 'AqTide 已經可以運行',
        'description' => '資料庫、管理員與網站實例設定均已完成初始化。建議先進入首頁確認運行正常，然後立即刪除 Installer。',
        'config_label' => '網站實例設定',
        'config_hint' => '升級程式永不覆蓋',
        'webroot_label' => '建議 Web Root',
        'webroot_hint' => '只暴露 public/',
        'security_label' => '一次性安裝程式',
        'security_hint' => '確認後物理刪除',
        'delete_title' => '最後一步：刪除 install/',
        'delete_description' => 'Installer 完成任務後不參與正常運行。確認首頁可存取後，請從伺服器直接刪除根目錄 install/，降低重新安裝攻擊面。',
        'footer_hint' => '網站已經安裝，Installer 不會再次覆蓋 aq-config.php。',
        'enter' => '進入 AqTide',
        'enter_home' => '進入首頁',
        'enter_admin' => '進入後台',
        'delete_installer' => '刪除 install/',
        'cleanup_success' => 'install/ 已安全刪除。',
        'cleanup_failed' => '自動刪除失敗，請在伺服器上手動刪除 install/。',
    ],
];
