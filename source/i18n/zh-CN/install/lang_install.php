<?php
declare(strict_types=1);

/**
 * AqTide zh-CN Installer 语言：lang_install.php。
 *
 * 参考 Discuz Installer：语言 Key 使用单层扁平数组，模板一次加载后直接通过变量索引读取。
 * 文件仍遵守 AqTide 既定 source/i18n/{locale}/install/ 骨架，文件直接定义 $clang，并 return 同一数组供 Core i18n / 审核器兼容读取。
 */
$clang = [
    'title' => '安装 AqTide',
    'step_navigation' => '安装步骤',
    'step_label' => '步骤',
    'language' => '安装语言',
    'previous' => '上一步',
    'next' => '下一步',
    'error_title' => '无法继续',
    'success_title' => '操作完成',
    'header_wizard_badge' => '安装向导',
    'header_version' => 'Installer {version}',
    'header_shell_label' => 'AqTide 安装向导',
    'progress_label' => '安装进度',
    'progress_hint' => '安装流程推进时会同步更新进度与状态。',
    'progress_stage' => '阶段',
    'progress_license_reading' => '阅读许可',
    'progress_license_confirm' => '等待确认',
    'progress_environment_checking' => '正在核验',
    'progress_environment_ready' => '环境已就绪',
    'progress_database_select' => '选择数据服务',
    'progress_database_fill' => '填写数据库连接',
    'progress_site_fill' => '填写站点与管理员',
    'progress_review' => '核对安装信息',
    'progress_installing' => '正在安全安装',
    'sidebar_note' => 'Installer 只负责首次安装。站点运行正常后，建议直接删除根目录 install/。',
    'steps_welcome_title' => '欢迎',
    'steps_welcome_description' => '启动 AqTide 安装向导',
    'steps_license_title' => '许可协议',
    'steps_license_description' => '阅读并确认安装许可',
    'steps_check_title' => '环境检测',
    'steps_check_description' => '检查运行环境与文件完整性',
    'steps_database_title' => '数据库',
    'steps_database_description' => '选择并验证数据服务',
    'steps_site_title' => '站点与管理员',
    'steps_site_description' => '填写站点和管理员信息',
    'steps_review_title' => '配置确认',
    'steps_review_description' => '核对最终安装信息',
    'steps_install_title' => '正式安装',
    'steps_install_description' => '执行安全安装事务',
    'steps_finish_title' => '安装完成',
    'steps_finish_description' => '完成站点初始化与安全收尾',
    'welcome_eyebrow' => 'AqTide Installer',
    'welcome_title' => '从这里，开始你的站点',
    'welcome_description' => 'AqTide 是面向现代内容站点与社区的一体化 PHP 平台，将 CMS、BBS、AI、主题与插件能力放在同一套清晰架构中。安装器会先检查服务器，再安全完成数据库和管理员初始化。',
    'welcome_start' => '开始安装',
    'welcome_duration' => '通常只需几分钟',
    'welcome_safety_title' => '安全地开始',
    'welcome_safety_description' => '正式写入前先完成环境、文件与权限检测；检测到已有站点配置或同前缀数据表时会主动阻止覆盖。',
    'welcome_clock_label' => '当前时间',
    'theme_toggle_to_dark' => '切换到夜间模式',
    'theme_toggle_to_light' => '切换到日间模式',
    'welcome_overview_label' => 'AqTide 能力',
    'welcome_overview_title' => '一套底座，连接内容、社区与智能',
    'welcome_capabilities_content_title' => '内容管理',
    'welcome_capabilities_content_description' => '博客、分类、标签与媒体能力，共用统一的数据与主题体系。',
    'welcome_capabilities_community_title' => '社区论坛',
    'welcome_capabilities_community_description' => '面向版块、主题、回复、权限与审核场景设计的强论坛基础。',
    'welcome_capabilities_ai_title' => 'AI 原生能力',
    'welcome_capabilities_ai_description' => '为模型、助手、内容处理与后续智能扩展预留清晰模块边界。',
    'welcome_overview_hint' => 'Installer 只负责首次安装。站点确认运行正常后，可直接物理删除 install/。',
    'welcome_meta_label' => '当前安装环境',
    'welcome_footer_hint' => '开始安装前不会写入数据库，也不会修改现有站点文件。',
    'license_reader_label' => 'AqTide 安装许可正文',
    'license_countdown' => '{seconds} 秒后可确认',
    'license_read_complete' => '已阅读，可确认',
    'license_error_reading' => '请完整阅读许可说明，或等待倒计时结束后再继续。',
    'license_error_confirm' => '请勾选“我已同意并遵守协议”后再继续。',
    'license_confirm' => '我已同意并遵守协议',
    'license_accept' => '同意并继续',
    'license_reject' => '不同意，返回',
    'license_footer_wait' => '请阅读许可说明，或等待倒计时结束。',
    'license_footer_ready' => '许可阅读完成，请勾选“我已同意并遵守协议”。',
    'license_footer_confirmed' => '协议确认完成，可以进入环境检测。',
    'license_document' => <<<'AQTIDE_LANG_TEXT'
AqTide 安装许可与使用说明
版本：{version}（开发验证阶段）

感谢您选择 AqTide。

用户须知

Installer 阅读与确认流程

1. 本页显示的安装许可正文由当前 Installer 语言包提供；切换语言后会使用对应语言版本的协议内容。
2. 向下滚动到本文末尾，可以立即完成阅读门槛；如果不滚动，在许可页面连续停留满 10 秒后，也会开放协议确认区域。
3. “阅读完成”仅代表可以进行下一步确认，不代表自动接受本协议。您仍必须主动勾选“我已同意并遵守协议”，再点击“同意并继续”。
4. 未完成阅读门槛、未主动勾选确认，或服务端未收到有效确认值时，Installer 不会进入环境检测阶段。
5. 如果您不同意本说明，请点击“不同意，返回”并停止安装。

请在安装、部署、测试、修改或以其他方式使用 AqTide 前完整阅读本说明。在完成阅读门槛后勾选“我已同意并遵守协议”并点击 Installer 中的“同意并继续”，表示您已经阅读、理解并明确接受当前版本随附的许可与使用边界；如果您不同意本说明，请停止安装并退出 Installer。

重要说明：AqTide 0.1.x 仍处于产品开发与验证阶段。本文件用于明确当前开发阶段源码包、正式测试包与安装行为的基本边界，不代表最终商业授权方案。后续正式商业授权、再发布、品牌使用、付费扩展、技术服务及其他许可条款，由项目方在对应正式版本中另行确定；届时应以该版本随附的 LICENSE、授权文件或书面协议为准。

一、当前阶段允许的使用范围

1. 您可以在 AqTide 项目开发、测试、部署验证和兼容性验证范围内安装、运行并评估本产品。
2. 在项目开发与验证范围内，可以修改源码、主题、样式、配置及接口实现，以验证业务需求、性能、安全性和兼容性。
3. 当前版本不额外授予将 AqTide 以官方产品、商业授权产品、再许可产品或第三方发行版名义对外销售、出租、转授权或重新分发的权利。
4. 如项目方另行提供书面授权、商业授权或特定版本许可，其约定可以补充或替代本文件中对应内容。

二、站点数据、内容与运营责任

1. AqTide 用于承载站点会员、文章、主题、回复、媒体、配置以及扩展产生的数据。站点运营者应自行管理其业务数据、内容审核、访问权限与数据合规事项。
2. 站点运营者应确保上传、发布、存储和处理的内容具备相应权利或合法依据，并遵守部署所在地适用的法律法规及服务提供商规则。
3. AqTide 不会因为安装或升级而取得站点业务数据的所有权。第三方内容、第三方素材、第三方软件及扩展仍受其各自权利人的许可条款约束。
4. 在删除用户、迁移数据库、导入外部系统数据或执行批量转换前，站点运营者应先完成可恢复备份，并确认相关操作范围。

三、源码修改、品牌与衍生版本

1. 当前开发阶段允许为项目开发与验证目的修改 AqTide 源码和界面，但修改后的代码应自行承担兼容性、安全性和升级风险。
2. 未经项目方明确授权，不得将修改版、打包版或衍生版冒充为 AqTide 官方发行版、官方更新包、官方扩展中心制品或官方安全补丁。
3. 不得伪造 AqTide、AqTideEC、AEC 或相关官方标识、签名、版本信息、更新来源与授权状态，用于误导用户或绕过供应链验证。
4. 若修改 Core、Installer、Updater、Package Installer、签名验证、权限或安全边界，应进行独立审核和回归测试；由修改产生的问题不应归因于未经修改的官方源码。

四、安装器、升级与安全边界

1. Installer 仅用于首次安装。AqTide 会通过 aq-config.php、私有 install.lock、数据库安装标记与已有表检查共同阻止重复安装和覆盖已有实例。
2. 不得通过删除、伪造、绕过或修改安装锁、安全检查、CSRF、签名验证、权限校验等方式，将存在数据的站点强行当作新站重新安装。
3. 安装完成并确认站点运行正常后，建议从服务器物理删除根目录 install/，并将 Web Root 指向 public/，减少不必要的公开攻击面。
4. aq-config.php 包含站点实例连接和安全配置，应放置在公开 Web Root 之外并限制读取权限。升级程序不得覆盖现有 aq-config.php。
5. 在升级、数据库转换、主题/插件更新或批量数据操作前，应创建数据库与 storage 中持久数据的可恢复备份。
6. 服务器、PHP、数据库、Redis、反向代理、文件权限、TLS 证书和系统安全加固属于部署环境责任，安装器检测不能替代持续运维。

五、数据库与数据迁移

1. AqTide 可以根据已实现的 Adapter 使用受支持的数据库驱动。选择何种数据库，应以当前版本实际支持范围与服务器能力为准。
2. 跨数据库迁移、导入和转换属于高风险数据操作。即使程序提供行数、摘要或结构校验，也不能替代完整备份、迁移演练和业务验证。
3. 不得将测试环境的迁移结果直接视为生产环境成功保证。生产迁移应在维护窗口内执行，并保留原数据库和原配置的回退路径。
4. 第三方插件自行创建的数据表、字段或存储格式可能不具备跨数据库可移植性，应由相应扩展提供者负责兼容说明或迁移逻辑。

六、插件、主题、AqTideEC 与第三方组件

1. AqTide Core、官方模块、主题、插件、AqUnit、Preset、语言包、Connector 以及从 AqTideEC 获取的扩展属于不同的软件边界。
2. 第三方扩展可能采用独立许可协议、收费规则、隐私政策或服务条款。安装第三方扩展前，应单独阅读其说明并评估所需权限。
3. 来自 AqTideEC 或其他扩展源的 Package，即使经过中心审核，本地 AqTide 仍应执行哈希、签名、路径、类型及兼容性验证；任何单一来源均不应成为跳过本地安全校验的理由。
4. 非官方扩展、私有扩展或自行修改的扩展，其功能、安全、数据处理和兼容性由相应开发者或部署者负责。
5. 第三方 PHP 库、JavaScript 库、字体、图片、协议实现及其他组件的版权和许可归各自权利人所有，并受其原始许可约束。

七、隐私、外部服务与网络连接

1. AqTide 本体应能够在不依赖 AqTideEC 在线状态的情况下运行基本站点功能。扩展中心、更新检查、外部 AI、邮件、对象存储等在线能力属于可选外部服务。
2. 启用外部服务前，应确认服务提供者的数据处理方式、传输区域、凭据权限、费用和隐私规则。
3. API Key、数据库密码、Redis 密码、签名私钥、Cookie Secret 等敏感信息不得写入公开页面、日志、主题模板、客户端 JavaScript 或可公开下载的扩展包。
4. 因站点运营者自行接入第三方 API、模型、支付、统计、广告或其他服务产生的数据与费用责任，由相应服务关系确定。

八、禁止的安全与供应链行为

1. 不得故意植入后门、恶意代码、隐藏管理员、凭据窃取、远程控制、任意文件写入或其他未经站点所有者明确授权的能力。
2. 不得伪造官方 Package 签名、哈希、Key ID、更新源或版本元数据，不得通过篡改验证逻辑将未验证制品冒充为已验证制品。
3. 不得利用 AqTide、AqTideEC 或扩展生态从事侵犯他人合法权益、破坏其他系统、未授权访问或其他违法活动。
4. 发现可能影响 AqTide Core、Installer、Updater、身份、权限、数据库迁移或扩展供应链的安全问题时，应优先停止传播可利用细节，并通过项目方认可的安全反馈渠道处理。

九、有限担保与风险说明

1. 0.1.x 为持续开发与验证版本，功能、接口、数据库结构、扩展协议和兼容范围仍可能调整，不承诺适用于所有生产环境或所有第三方组件。
2. 在适用法律允许的范围内，本开发阶段软件按当前状态提供，不对特定用途适用性、连续可用性、无缺陷性或第三方兼容性作额外保证。
3. 因错误配置、未备份操作、服务器故障、第三方扩展、外部服务、未经审核的源码修改或绕过安全边界造成的风险，应由实施相关操作的一方承担相应责任。
4. 对于重要业务，应在独立测试环境完成升级、迁移和扩展兼容验证后，再进入正式环境。

十、版本、升级与协议变更

1. 每个 AqTide 版本应以该发行包随附的 LICENSE、updata-log.md 与版本信息为准，不应使用其他版本的协议文件替代当前包内文件。
2. 后续版本可能调整功能、接口、依赖、安全策略和许可说明。升级前应先阅读版本记录和迁移说明。
3. 如果未来正式商业授权协议与本开发阶段说明存在差异，应以对应正式授权版本明确生效的协议为准；不会仅通过隐藏参数或未展示文本改变当前安装确认内容。

十一、安装确认

1. Installer 要求用户先完成协议阅读状态；倒计时或滚动行为只用于开放确认区域，不等同于自动接受协议。
2. 阅读完成后，用户必须主动勾选“我已同意并遵守协议”。未提交该显式确认值时，服务器端不得记录许可接受状态，也不得进入后续环境检测。
3. 在勾选确认后点击“同意并继续”，表示您确认已经阅读、理解并接受当前版本的安装许可与使用说明，并愿意在上述边界内继续安装和验证 AqTide。
4. 如果您不同意本说明，应点击“不同意，返回”并停止安装。

—— AqTide {version} 开发验证阶段许可说明完 ——
AQTIDE_LANG_TEXT,
    'finish_eyebrow' => 'Installation complete',
    'finish_title' => 'AqTide 已经可以运行',
    'finish_description' => '数据库、管理员与站点实例配置均已完成初始化。建议先进入首页确认运行正常，然后立即删除 Installer。',
    'finish_config_label' => '站点实例配置',
    'finish_config_hint' => '升级程序永不覆盖',
    'finish_webroot_label' => '推荐 Web Root',
    'finish_webroot_hint' => '只暴露 public/',
    'finish_security_label' => '一次性安装程序',
    'finish_security_hint' => '确认后物理删除',
    'finish_delete_title' => '最后一步：删除 install/',
    'finish_delete_description' => 'Installer 完成使命后不参与正常运行。确认首页可访问后，请从服务器直接删除根目录 install/，减少重新安装攻击面。',
    'finish_footer_hint' => '站点已经安装，Installer 不会再次覆盖 aq-config.php。',
    'finish_enter' => '进入 AqTide',
    'finish_enter_home' => '进入首页',
    'finish_enter_admin' => '进入后台',
    'finish_delete_installer' => '删除 install/',
    'finish_delete_cancel' => '暂不删除',
    'finish_delete_confirm' => '确认删除 install/',
    'finish_cleanup_success' => 'install/ 已安全删除。',
    'finish_cleanup_failed' => '自动删除失败，请在服务器上手动删除 install/。',
];

return $clang;
