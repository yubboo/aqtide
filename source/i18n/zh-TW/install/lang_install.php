<?php
declare(strict_types=1);

/**
 * AqTide zh-TW Installer 语言：lang_install.php。
 *
 * 参考 Discuz Installer：语言 Key 使用单层扁平数组，模板一次加载后直接通过变量索引读取。
 * 文件仍遵守 AqTide 既定 source/i18n/{locale}/install/ 骨架，文件直接定义 $clang，并 return 同一数组供 Core i18n / 审核器兼容读取。
 */
$clang = [
    'title' => '安裝 AqTide',
    'step_navigation' => '安裝步驟',
    'step_label' => '步驟',
    'language' => '安裝語言',
    'previous' => '上一步',
    'next' => '下一步',
    'error_title' => '無法繼續',
    'success_title' => '操作完成',
    'header_wizard_badge' => '安裝精靈',
    'header_version' => 'Installer {version}',
    'header_shell_label' => 'AqTide 安裝精靈',
    'progress_label' => '安裝進度',
    'progress_hint' => '安裝流程推進時會同步更新進度與狀態。',
    'progress_stage' => '階段',
    'progress_license_reading' => '閱讀授權',
    'progress_license_confirm' => '等待確認',
    'progress_environment_checking' => '正在核驗',
    'progress_environment_ready' => '環境已就緒',
    'progress_database_select' => '選擇資料服務',
    'progress_database_fill' => '填寫資料庫連線',
    'progress_site_fill' => '填寫網站與管理員',
    'progress_review' => '核對安裝資訊',
    'progress_installing' => '正在安全安裝',
    'sidebar_note' => 'Installer 只負責首次安裝。網站正常運行後，建議直接刪除根目錄 install/。',
    'steps_welcome_title' => '歡迎',
    'steps_welcome_description' => '啟動 AqTide 安裝精靈',
    'steps_license_title' => '授權協議',
    'steps_license_description' => '閱讀並確認安裝授權',
    'steps_check_title' => '環境檢測',
    'steps_check_description' => '檢查運行環境與檔案完整性',
    'steps_database_title' => '資料庫',
    'steps_database_description' => '選擇並驗證資料服務',
    'steps_site_title' => '網站與管理員',
    'steps_site_description' => '填寫網站和管理員資訊',
    'steps_review_title' => '設定確認',
    'steps_review_description' => '核對最終安裝資訊',
    'steps_install_title' => '正式安裝',
    'steps_install_description' => '執行安全安裝程序',
    'steps_finish_title' => '安裝完成',
    'steps_finish_description' => '完成網站初始化與安全收尾',
    'welcome_eyebrow' => 'AqTide Installer',
    'welcome_title' => '從這裡，開始你的網站',
    'welcome_description' => 'AqTide 是面向現代內容網站與社群的一體化 PHP 平台，將 CMS、BBS、AI、主題與外掛能力放在同一套清晰架構中。安裝器會先檢查伺服器，再安全完成資料庫與管理員初始化。',
    'welcome_start' => '開始安裝',
    'welcome_duration' => '通常只需幾分鐘',
    'welcome_safety_title' => '安全地開始',
    'welcome_safety_description' => '正式寫入前先完成環境、檔案與權限檢測；偵測到既有網站設定或相同前綴資料表時會主動阻止覆蓋。',
    'welcome_clock_label' => '目前時間',
    'theme_toggle_to_dark' => '切換到夜間模式',
    'theme_toggle_to_light' => '切換到日間模式',
    'welcome_overview_label' => 'AqTide 能力',
    'welcome_overview_title' => '一套底座，連接內容、社群與智能',
    'welcome_capabilities_content_title' => '內容管理',
    'welcome_capabilities_content_description' => '部落格、分類、標籤與媒體能力，共用統一的資料與主題體系。',
    'welcome_capabilities_community_title' => '社群論壇',
    'welcome_capabilities_community_description' => '面向版塊、主題、回覆、權限與審核場景設計的強論壇基礎。',
    'welcome_capabilities_ai_title' => 'AI 原生能力',
    'welcome_capabilities_ai_description' => '為模型、助手、內容處理與後續智能擴充預留清晰模組邊界。',
    'welcome_overview_hint' => 'Installer 只負責首次安裝。網站確認運行正常後，可直接物理刪除 install/。',
    'welcome_meta_label' => '目前安裝環境',
    'welcome_footer_hint' => '開始安裝前不會寫入資料庫，也不會修改既有網站檔案。',
    'license_reader_label' => 'AqTide 安裝授權正文',
    'license_countdown' => '{seconds} 秒後可確認',
    'license_read_complete' => '已閱讀，可確認',
    'license_error_reading' => '請完整閱讀授權說明，或等待倒數結束後再繼續。',
    'license_error_confirm' => '請勾選「我已同意並遵守協議」後再繼續。',
    'license_confirm' => '我已同意並遵守協議',
    'license_accept' => '同意並繼續',
    'license_reject' => '不同意，返回',
    'license_footer_wait' => '請閱讀授權說明，或等待倒數結束。',
    'license_footer_ready' => '授權閱讀完成，請勾選「我已同意並遵守協議」。',
    'license_footer_confirmed' => '協議確認完成，可以進入環境檢測。',
    'license_document' => <<<'AQTIDE_LANG_TEXT'
AqTide 安裝授權與使用說明
版本：{version}（開發驗證階段）

感謝您選擇 AqTide。

使用者須知

Installer 閱讀與確認流程

1. 本頁顯示的安裝授權正文由目前 Installer 語言包提供；切換語言後會使用對應語言版本的協議內容。
2. 向下捲動到本文末尾，可以立即完成閱讀門檻；若不捲動，在授權頁面連續停留滿 10 秒後，也會開放協議確認區域。
3. 「閱讀完成」只代表可以進行下一步確認，不代表自動接受本協議。您仍必須主動勾選「我已同意並遵守協議」，再點擊「同意並繼續」。
4. 未完成閱讀門檻、未主動勾選確認，或伺服器端未收到有效確認值時，Installer 不會進入環境檢測階段。
5. 若您不同意本說明，請點擊「不同意，返回」並停止安裝。

請在安裝、部署、測試、修改或以其他方式使用 AqTide 前完整閱讀本說明。完成閱讀門檻後勾選「我已同意並遵守協議」並點擊 Installer 中的「同意並繼續」，表示您已閱讀、理解並明確接受目前版本隨附的授權與使用邊界；若不同意，請停止安裝並退出 Installer。

重要說明：AqTide 0.1.x 仍處於產品開發與驗證階段。本說明用於明確目前開發階段原始碼包、正式測試包與安裝行為的基本邊界，不代表最終商業授權方案。後續正式商業授權、再發布、品牌使用、付費擴充、技術服務及其他授權條款，由專案方在對應正式版本中另行確定；屆時應以該版本隨附的 LICENSE、授權文件或書面協議為準。

一、目前階段允許的使用範圍

1. 您可以在 AqTide 專案開發、測試、部署驗證與相容性驗證範圍內安裝、執行並評估本產品。
2. 在專案開發與驗證範圍內，可以修改原始碼、主題、樣式、設定與介面實作，以驗證業務需求、效能、安全性與相容性。
3. 目前版本不額外授予將 AqTide 以官方產品、商業授權產品、再授權產品或第三方發行版名義對外銷售、出租、轉授權或重新散布的權利。
4. 如專案方另行提供書面授權、商業授權或特定版本許可，其約定可以補充或替代本說明中的對應內容。

二、網站資料、內容與營運責任

1. AqTide 用於承載網站會員、文章、主題、回覆、媒體、設定以及擴充產生的資料。網站營運者應自行管理業務資料、內容審核、存取權限與資料合規事項。
2. 網站營運者應確保上傳、發布、儲存和處理的內容具備相應權利或合法依據，並遵守部署所在地適用的法律法規及服務提供商規則。
3. AqTide 不會因為安裝或升級而取得網站業務資料的所有權。第三方內容、素材、軟體與擴充仍受各自權利人的授權條款約束。
4. 在刪除使用者、遷移資料庫、匯入外部系統資料或執行批次轉換前，網站營運者應先完成可恢復備份，並確認相關操作範圍。

三、原始碼修改、品牌與衍生版本

1. 目前開發階段允許為專案開發與驗證目的修改 AqTide 原始碼和介面，但修改後的程式碼應自行承擔相容性、安全性與升級風險。
2. 未經專案方明確授權，不得將修改版、打包版或衍生版冒充為 AqTide 官方發行版、官方更新包、官方擴充中心製品或官方安全修補。
3. 不得偽造 AqTide、AqTideEC、AEC 或相關官方標識、簽名、版本資訊、更新來源與授權狀態，用於誤導使用者或繞過供應鏈驗證。
4. 若修改 Core、Installer、Updater、Package Installer、簽名驗證、權限或安全邊界，應進行獨立審核和回歸測試；由修改產生的問題不應歸因於未修改的官方原始碼。

四、安裝器、升級與安全邊界

1. Installer 僅用於首次安裝。AqTide 會透過 aq-config.php、私有 install.lock、資料庫安裝標記與既有資料表檢查共同阻止重複安裝和覆蓋既有實例。
2. 不得透過刪除、偽造、繞過或修改安裝鎖、安全檢查、CSRF、簽名驗證、權限校驗等方式，將存在資料的網站強行當作新站重新安裝。
3. 安裝完成並確認網站運行正常後，建議從伺服器物理刪除根目錄 install/，並將 Web Root 指向 public/，減少不必要的公開攻擊面。
4. aq-config.php 包含網站實例連線和安全設定，應放置在公開 Web Root 之外並限制讀取權限。升級程式不得覆蓋既有 aq-config.php。
5. 在升級、資料庫轉換、主題/外掛更新或批次資料操作前，應建立資料庫與 storage 中持久資料的可恢復備份。
6. 伺服器、PHP、資料庫、Redis、反向代理、檔案權限、TLS 憑證和系統安全加固屬於部署環境責任，安裝器檢測不能替代持續維運。

五、資料庫與資料遷移

1. AqTide 可以依照已實作的 Adapter 使用受支援的資料庫驅動。選擇何種資料庫，應以目前版本實際支援範圍與伺服器能力為準。
2. 跨資料庫遷移、匯入與轉換屬於高風險資料操作。即使程式提供行數、摘要或結構校驗，也不能替代完整備份、遷移演練與業務驗證。
3. 不得將測試環境的遷移結果直接視為正式環境成功保證。正式遷移應在維護時段內執行，並保留原資料庫和原設定的回退路徑。
4. 第三方外掛自行建立的資料表、欄位或儲存格式可能不具備跨資料庫可移植性，應由相應擴充提供者負責相容說明或遷移邏輯。

六、外掛、主題、AqTideEC 與第三方元件

1. AqTide Core、官方模組、主題、外掛、AqUnit、Preset、語言包、Connector 以及從 AqTideEC 取得的擴充屬於不同的軟體邊界。
2. 第三方擴充可能採用獨立授權協議、收費規則、隱私政策或服務條款。安裝第三方擴充前，應單獨閱讀其說明並評估所需權限。
3. 來自 AqTideEC 或其他擴充來源的 Package，即使經過中心審核，本地 AqTide 仍應執行雜湊、簽名、路徑、類型與相容性驗證；任何單一來源都不應成為跳過本地安全校驗的理由。
4. 非官方擴充、私有擴充或自行修改的擴充，其功能、安全、資料處理與相容性由相應開發者或部署者負責。
5. 第三方 PHP 函式庫、JavaScript 函式庫、字型、圖片、協議實作及其他元件的版權與授權歸各自權利人所有，並受其原始許可約束。

七、隱私、外部服務與網路連線

1. AqTide 本體應能在不依賴 AqTideEC 線上狀態的情況下運行基本網站功能。擴充中心、更新檢查、外部 AI、郵件、物件儲存等線上能力屬於可選外部服務。
2. 啟用外部服務前，應確認服務提供者的資料處理方式、傳輸區域、憑據權限、費用與隱私規則。
3. API Key、資料庫密碼、Redis 密碼、簽名私鑰、Cookie Secret 等敏感資訊不得寫入公開頁面、日誌、主題模板、客戶端 JavaScript 或可公開下載的擴充包。
4. 因網站營運者自行接入第三方 API、模型、支付、統計、廣告或其他服務所產生的資料與費用責任，由相應服務關係確定。

八、禁止的安全與供應鏈行為

1. 不得故意植入後門、惡意程式碼、隱藏管理員、憑據竊取、遠端控制、任意檔案寫入或其他未經網站所有者明確授權的能力。
2. 不得偽造官方 Package 簽名、雜湊、Key ID、更新來源或版本中繼資料，不得透過篡改驗證邏輯將未驗證製品冒充為已驗證製品。
3. 不得利用 AqTide、AqTideEC 或擴充生態從事侵犯他人合法權益、破壞其他系統、未授權存取或其他違法活動。
4. 發現可能影響 AqTide Core、Installer、Updater、身分、權限、資料庫遷移或擴充供應鏈的安全問題時，應優先停止傳播可利用細節，並透過專案方認可的安全回報管道處理。

九、有限擔保與風險說明

1. 0.1.x 為持續開發與驗證版本，功能、介面、資料庫結構、擴充協議與相容範圍仍可能調整，不承諾適用於所有正式環境或所有第三方元件。
2. 在適用法律允許的範圍內，本開發階段軟體按目前狀態提供，不對特定用途適用性、持續可用性、無缺陷性或第三方相容性作額外保證。
3. 因錯誤設定、未備份操作、伺服器故障、第三方擴充、外部服務、未經審核的原始碼修改或繞過安全邊界造成的風險，應由實施相關操作的一方承擔相應責任。
4. 對於重要業務，應在獨立測試環境完成升級、遷移與擴充相容驗證後，再進入正式環境。

十、版本、升級與協議變更

1. 每個 AqTide 版本應以該發行包隨附的 LICENSE、updata-log.md 與版本資訊為準，不應使用其他版本的協議文件替代目前包內文件。
2. 後續版本可能調整功能、介面、依賴、安全策略和授權說明。升級前應先閱讀版本記錄和遷移說明。
3. 如果未來正式商業授權協議與本開發階段說明存在差異，應以對應正式授權版本明確生效的協議為準；不會僅透過隱藏參數或未展示文字改變目前安裝確認內容。

十一、安裝確認

1. Installer 要求使用者先完成協議閱讀狀態；倒數或捲動行為只用於開放確認區域，不等同於自動接受協議。
2. 閱讀完成後，使用者必須主動勾選「我已同意並遵守協議」。未提交該明確確認值時，伺服器端不得記錄授權接受狀態，也不得進入後續環境檢測。
3. 在勾選確認後點擊「同意並繼續」，表示您確認已閱讀、理解並接受目前版本的安裝授權與使用說明，並願意在上述邊界內繼續安裝和驗證 AqTide。
4. 如果您不同意本說明，應點擊「不同意，返回」並停止安裝。

—— AqTide {version} 開發驗證階段授權說明完 ——
AQTIDE_LANG_TEXT,
    'finish_eyebrow' => 'Installation complete',
    'finish_title' => 'AqTide 已經可以運行',
    'finish_description' => '資料庫、管理員與網站實例設定均已完成初始化。建議先進入首頁確認運行正常，然後立即刪除 Installer。',
    'finish_config_label' => '網站實例設定',
    'finish_config_hint' => '升級程式永不覆蓋',
    'finish_webroot_label' => '建議 Web Root',
    'finish_webroot_hint' => '只暴露 public/',
    'finish_security_label' => '一次性安裝程式',
    'finish_security_hint' => '確認後物理刪除',
    'finish_delete_title' => '最後一步：刪除 install/',
    'finish_delete_description' => 'Installer 完成任務後不參與正常運行。確認首頁可存取後，請從伺服器直接刪除根目錄 install/，降低重新安裝攻擊面。',
    'finish_footer_hint' => '網站已經安裝，Installer 不會再次覆蓋 aq-config.php。',
    'finish_enter' => '進入 AqTide',
    'finish_enter_home' => '進入首頁',
    'finish_enter_admin' => '進入後台',
    'finish_delete_installer' => '刪除 install/',
    'finish_delete_cancel' => '暫不刪除',
    'finish_delete_confirm' => '確認刪除 install/',
    'finish_cleanup_success' => 'install/ 已安全刪除。',
    'finish_cleanup_failed' => '自動刪除失敗，請在伺服器上手動刪除 install/。',
];

return $clang;
