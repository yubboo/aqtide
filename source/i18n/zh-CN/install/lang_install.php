<?php
declare(strict_types=1);

/**
 * AqTide 简体中文 Installer 语言：基础安装流程。
 *
 * 语言文件只返回纯数组，不执行数据库、IO 或业务逻辑。
 */
return [
    'title' => '安装 AqTide',
    'step_navigation' => '安装步骤',
    'step_label' => '步骤',
    'language' => '安装语言',
    'previous' => '上一步',
    'next' => '下一步',
    'error_title' => '无法继续',
    'success_title' => '操作完成',
    'progress' => [
        'label' => '安装进度',
        'hint' => '安装流程推进时会同步更新进度与状态。',
        'stage' => '阶段',
        'license_reading' => '阅读许可',
        'license_confirm' => '等待确认',
        'environment_checking' => '正在核验',
        'environment_ready' => '环境已就绪',
        'database_select' => '选择数据服务',
        'database_fill' => '填写数据库连接',
        'site_fill' => '填写站点与管理员',
        'review' => '核对安装信息',
        'installing' => '正在安全安装',
    ],
    'sidebar_note' => 'Installer 只负责首次安装。站点运行正常后，建议直接删除根目录 install/。',
    'steps' => [
        'welcome' => [
            'title' => '欢迎',
            'description' => '启动 AqTide 安装向导',
        ],
        'license' => [
            'title' => '许可协议',
            'description' => '阅读并确认安装许可',
        ],
        'check' => [
            'title' => '环境检测',
            'description' => '检查运行环境与文件完整性',
        ],
        'database' => [
            'title' => '数据库',
            'description' => '选择并验证数据服务',
        ],
        'site' => [
            'title' => '站点与管理员',
            'description' => '填写站点和管理员信息',
        ],
        'review' => [
            'title' => '配置确认',
            'description' => '核对最终安装信息',
        ],
        'install' => [
            'title' => '正式安装',
            'description' => '执行安全安装事务',
        ],
        'finish' => [
            'title' => '安装完成',
            'description' => '完成站点初始化与安全收尾',
        ],
    ],
    'welcome' => [
        'eyebrow' => 'AqTide Installer',
        'title' => '让内容、社区与 AI 从这里开始',
        'description' => 'AqTide 是面向现代内容站点与社区的一体化 PHP 平台，将 CMS、BBS、AI、主题与插件能力放在同一套清晰架构中。安装器会先检查服务器，再安全完成数据库和管理员初始化。',
        'start' => '开始安装',
        'duration' => '通常只需几分钟',
        'safety_title' => '安全地开始',
        'safety_description' => '正式写入前先完成环境、文件与权限检测；检测到已有站点配置或同前缀数据表时会主动阻止覆盖。',
        'overview_label' => 'AqTide 能力',
        'overview_title' => '一套底座，连接内容、社区与智能',
        'capabilities' => [
            'content_title' => '内容管理',
            'content_description' => '博客、分类、标签与媒体能力，共用统一的数据与主题体系。',
            'community_title' => '社区论坛',
            'community_description' => '面向版块、主题、回复、权限与审核场景设计的强论坛基础。',
            'ai_title' => 'AI 原生能力',
            'ai_description' => '为模型、助手、内容处理与后续智能扩展预留清晰模块边界。',
        ],
        'overview_hint' => 'Installer 只负责首次安装。站点确认运行正常后，可直接物理删除 install/。',
        'meta_label' => '当前安装环境',
        'footer_hint' => '开始安装前不会写入数据库，也不会修改现有站点文件。',
    ],
    'license' => [
        'reader_label' => 'AqTide 安装许可正文',
        'reading' => '正在阅读许可说明',
        'ready' => '许可说明已阅读',
        'scroll_hint' => '向下滚动到末尾可立即开放“同意并继续”。',
        'ready_hint' => '阅读门槛已完成，请勾选“我已同意并遵守协议”后继续。',
        'read_complete' => '已阅读',
        'confirm' => '我已同意并遵守协议',
        'accept' => '同意并继续',
        'reject' => '不同意，返回',
        'footer_wait' => '请阅读许可说明，或等待倒计时结束。',
        'footer_ready' => '许可阅读完成，请勾选“我已同意并遵守协议”。',
        'footer_confirmed' => '协议确认完成，可以进入环境检测。',
    ],
    'finish' => [
        'eyebrow' => 'Installation complete',
        'title' => 'AqTide 已经可以运行',
        'description' => '数据库、管理员与站点实例配置均已完成初始化。建议先进入首页确认运行正常，然后立即删除 Installer。',
        'config_label' => '站点实例配置',
        'config_hint' => '升级程序永不覆盖',
        'webroot_label' => '推荐 Web Root',
        'webroot_hint' => '只暴露 public/',
        'security_label' => '一次性安装程序',
        'security_hint' => '确认后物理删除',
        'delete_title' => '最后一步：删除 install/',
        'delete_description' => 'Installer 完成使命后不参与正常运行。确认首页可访问后，请从服务器直接删除根目录 install/，减少重新安装攻击面。',
        'footer_hint' => '站点已经安装，Installer 不会再次覆盖 aq-config.php。',
        'enter' => '进入 AqTide',
        'enter_home' => '进入首页',
        'enter_admin' => '进入后台',
        'delete_installer' => '删除 install/',
        'cleanup_success' => 'install/ 已安全删除。',
        'cleanup_failed' => '自动删除失败，请在服务器上手动删除 install/。',
    ],
];
