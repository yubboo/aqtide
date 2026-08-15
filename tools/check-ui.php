<?php
declare(strict_types=1);

/**
 * AqTide UI 设计工程基础检查。
 *
 * 规则来自项目 UI 规范与开发工作区 emil-design-eng 适配 Skill，
 * 用于阻止常见的低质量动画与交互写法进入 Installer。
 */

$root = dirname(__DIR__);
$cssFiles = [
    $root . '/install/static/install.css',
];
$errors = [];

// ==================== 开始：CSS 反模式检查 ====================
foreach ($cssFiles as $file) {
    if (!is_file($file)) {
        $errors[] = '缺少 UI 样式文件：' . $file;
        continue;
    }

    $css = (string) file_get_contents($file);
    $relative = str_replace($root . DIRECTORY_SEPARATOR, '', $file);

    if (preg_match('/transition\s*:\s*all\b/i', $css) === 1) {
        $errors[] = $relative . ' 禁止使用 transition: all。';
    }
    if (preg_match('/\bease-in\b(?!-out)/i', $css) === 1) {
        $errors[] = $relative . ' 常规 UI 禁止使用 ease-in。';
    }
    if (preg_match('/scale\(\s*0(?:\.0+)?\s*\)/i', $css) === 1) {
        $errors[] = $relative . ' 禁止从 scale(0) 做 UI 动画。';
    }
    if (!str_contains($css, 'prefers-reduced-motion')) {
        $errors[] = $relative . ' 缺少 prefers-reduced-motion 支持。';
    }
    if (!str_contains($css, '@media (hover: hover) and (pointer: fine)')) {
        $errors[] = $relative . ' Hover 反馈缺少精确指针媒体查询边界。';
    }
    if (!str_contains($css, '.check-gallery') || !str_contains($css, '.check-card')) {
        $errors[] = $relative . ' 缺少环境检测画廊卡片样式。';
    }
    if (!str_contains($css, '.license-document')
        || !str_contains($css, '.license-toolbar')
        || !str_contains($css, '.license-countdown')) {
        $errors[] = $relative . ' 缺少独立许可正文或右上角阅读状态样式。';
    }
    if (!str_contains($css, '.welcome-shell') || !str_contains($css, '.welcome-capability')) {
        $errors[] = $relative . ' 欢迎页缺少产品介绍 Flex 舞台或能力介绍组件。';
    }
    if (str_contains($css, '.steps--horizontal') || str_contains($css, '.step__index')) {
        $errors[] = $relative . ' Installer 已取消重复步骤导航，不应重新引入顶部步骤条。';
    }
    if (!str_contains($css, '.install-progress__track') || !str_contains($css, '.install-progress__particles--near')) {
        $errors[] = $relative . ' 缺少顶部阶段进度轨道。';
    }
    if (!str_contains($css, '--aq-ease-in-out:')) {
        $errors[] = $relative . ' 缺少最终事务轨道与其他受控动效使用的 ease-in-out 设计变量。';
    }
    foreach ([
        'animation: aq-particle-stream-near 2800ms linear infinite',
        'animation: aq-particle-stream-mid 4300ms linear infinite',
        'animation: aq-progress-breathe 3200ms',
        'animation: aq-progress-shine 4200ms',
    ] as $requiredAnimation) {
        if (!str_contains($css, $requiredAnimation)) {
            $errors[] = $relative . ' 顶部阶段轨道已验收动态效果不得被删除：' . $requiredAnimation;
        }
    }
    foreach ([14, 34, 52, 66, 82, 94] as $progressValue) {
        if (!str_contains($css, '.install-progress[data-progress="' . $progressValue . '"]')) {
            $errors[] = $relative . ' 顶部进度缺少 CSP 安全首屏映射：' . $progressValue . '%';
        }
    }
    foreach (['--aq-progress-near-delay', '--aq-progress-mid-delay', '--aq-progress-shine-delay', '--aq-progress-breathe-delay'] as $phaseVar) {
        if (str_contains($css, $phaseVar)) {
            $errors[] = $relative . ' 禁止使用额外动画相位变量覆盖顶部稳定动态基线：' . $phaseVar;
        }
    }
    if (!str_contains($css, '@keyframes aq-transaction-flow') || !str_contains($css, '@keyframes aq-progress-shine')) {
        $errors[] = $relative . ' 最终正式安装事务轨道缺少动态流光关键帧。';
    }
    if (str_contains($css, '.check-scan-progress')) {
        $errors[] = $relative . ' 环境检测页只允许保留顶部统一进度条，禁止再次加入第二条 check-scan-progress。';
    }
    if (!str_contains($css, '--aq-glass-blur-strong:') || !str_contains($css, '--aq-glass-blur-medium:')) {
        $errors[] = $relative . ' 缺少 Installer 统一毛砂玻璃模糊设计变量。';
    }
    if (!str_contains($css, 'backdrop-filter: blur(var(--aq-glass-blur-strong))')) {
        $errors[] = $relative . ' Installer 一级外壳没有使用统一强毛砂 backdrop-filter。';
    }
    if (!str_contains($css, '@supports not ((backdrop-filter: blur(1px))')) {
        $errors[] = $relative . ' 毛砂玻璃缺少不支持 backdrop-filter 浏览器的降级规则。';
    }
    $backdropCount = preg_match_all('/^\s*(?<!-webkit-)backdrop-filter\s*:\s*blur\(/im', $css);
    if (is_int($backdropCount) && $backdropCount > 5) {
        $errors[] = $relative . ' backdrop-filter 使用过多（当前 ' . $backdropCount . ' 处），容易造成 Installer GPU 合成卡顿。';
    }
    if (preg_match('/body::before[\s\S]{0,280}filter\s*:\s*blur/i', $css) === 1) {
        $errors[] = $relative . ' 禁止在整页环境光伪元素上使用大面积 filter: blur。';
    }
    if (!str_contains($css, '.button--primary') || !str_contains($css, 'rgba(255, 255, 255, .90)')) {
        $errors[] = $relative . ' 主操作按钮没有使用玻璃主按钮视觉。';
    }
    if (!str_contains($css, '0.1.9 移动端刷新稳定与响应式修复')) {
        $errors[] = $relative . ' 缺少 0.1.9 移动端刷新稳定规则。';
    }
    if (!preg_match('/@media\s*\(max-width:\s*980px\)[\s\S]*?backdrop-filter:\s*none;/i', $css)) {
        $errors[] = $relative . ' 移动端没有关闭一级实时 backdrop-filter，存在 Android Chromium 合成丢层风险。';
    }
    if (!str_contains($css, 'min-height: 100svh;')) {
        $errors[] = $relative . ' 移动端缺少 svh 视口高度适配。';
    }
    if (!str_contains($css, 'env(safe-area-inset-top')) {
        $errors[] = $relative . ' 移动端缺少浏览器安全区适配。';
    }

    if (!str_contains($css, '.database-choice-grid') || !str_contains($css, '.database-choice-card')) {
        $errors[] = $relative . ' 缺少数据服务画廊卡片。';
    }
    if (!str_contains($css, '.is-touch-device .install-shell') || !str_contains($css, '.is-touch-device .form-section')) {
        $errors[] = $relative . ' 缺少触控设备桌面模式合成稳定规则。';
    }
    if (!str_contains($css, '0.1.14 欢迎页整体舞台布局') || !str_contains($css, 'flex: 0 0 100%;')) {
        $errors[] = $relative . ' 缺少欢迎页 Runtime 内嵌 Footer 布局规则。';
    }
    if (!str_contains($css, '0.1.24 Flex/Grid 响应式统一')
        || preg_match('/\.welcome-shell\s*\{[\s\S]{0,260}?display:\s*flex;/i', $css) !== 1
        || preg_match('/\.is-touch-device\s+\.welcome-shell\s*\{[\s\S]{0,260}?flex-direction:\s*column;/i', $css) !== 1
        || !str_contains($css, 'grid-template-columns: repeat(auto-fit')) {
        $errors[] = $relative . ' 缺少 0.1.24 Flex/Grid 移动响应式统一规则。';
    }
    if (str_contains($css, 'grid-template-columns: minmax(0, 1.08fr) minmax(360px, .92fr)')) {
        $errors[] = $relative . ' 欢迎页禁止恢复旧 Grid 最小列宽，移动端会再次被挤压。';
    }
    if (!str_contains($css, '0.1.15 Installer 全局可读性与字号层级')
        || !str_contains($css, '--aq-type-body: 14px;')
        || !str_contains($css, '.check-item__copy small { font-size: 11px; }')
        || !str_contains($css, '.field input { height: 44px;')) {
        $errors[] = $relative . ' 缺少 0.1.15 Installer 全局字号基线，不能再用 8px～11px 压缩主要信息。';
    }
    if (!str_contains($css, '[data-installer-root].is-navigating') || !str_contains($css, 'opacity: 1 !important;')) {
        $errors[] = $relative . ' 移动端 Root 仍可能参与透明合成，刷新时存在丢层风险。';
    }
    if (!str_contains($css, '0.1.19 许可显式勾选确认') || !str_contains($css, '.license-confirmation__box')) {
        $errors[] = $relative . ' 缺少 0.1.19 许可显式勾选确认视觉与状态样式。';
    }
    if (!str_contains($css, '0.1.21 单一轨道指示与许可区域填充')
        || !str_contains($css, '.install-progress__state')
        || !str_contains($css, '.stage--license .license-document')) {
        $errors[] = $relative . ' 缺少 0.1.21 单一轨道指示或许可区域填充视觉。';
    }
    if (str_contains($css, '.install-progress__milestones')) {
        $errors[] = $relative . ' 进度轨道禁止同时存在里程碑圆点和当前位置手柄。';
    }
    if (str_contains($css, '.license-tip')) {
        $errors[] = $relative . ' 0.1.21 已将许可阅读提示收敛进 LICENSE，禁止重新引入 license-tip 重复卡片。';
    }
    if (!str_contains($css, '0.1.24 分步配置与安全安装体验')
        || !str_contains($css, '.field-list')
        || !str_contains($css, '.field-row')
        || !str_contains($css, '.review-stack')
        || !str_contains($css, '.install-confirm-modal')
        || !str_contains($css, '.transaction-progress')) {
        $errors[] = $relative . ' 缺少 0.1.24 单列数据库/复核/二次确认/正式安装视觉。';
    }
    if (!preg_match('/\.field-list\s*\{[\s\S]{0,180}?flex-direction:\s*column;/i', $css)) {
        $errors[] = $relative . ' 数据库与站点字段必须纵向单列排列。';
    }
    if (!preg_match('/\.install-confirm-modal__backdrop\s*\{[\s\S]{0,260}?backdrop-filter:\s*blur\(/i', $css)
        || !preg_match('/\.install-confirm-modal\s*\{[\s\S]{0,280}?transition:\s*opacity/i', $css)
        || !preg_match('/\.install-confirm-modal__panel\s*\{[\s\S]{0,560}?transform:\s*translateY/i', $css)) {
        $errors[] = $relative . ' 二次确认弹窗必须有单层背景模糊与淡入/位移动画。';
    }
    if (str_contains($css, '.input-action')) {
        $errors[] = $relative . ' 禁止重新加入旧 input-action 文字式密码按钮；当前只允许常驻图标显隐实现。';
    }
}
// ==================== 结束：CSS 反模式检查 ====================

// ==================== 开始：Installer JavaScript 语法检查 ====================
$script = $root . '/install/static/install.js';
if (!is_file($script)) {
    $errors[] = '缺少 Installer JavaScript。';
} else {
    $node = trim((string) shell_exec('command -v node 2>/dev/null'));
    if ($node !== '') {
        $output = [];
        $status = 0;
        exec(escapeshellarg($node) . ' --check ' . escapeshellarg($script) . ' 2>&1', $output, $status);
        if ($status !== 0) {
            $errors[] = 'Installer JavaScript 语法错误：' . implode(' ', $output);
        }
    }

    $javascript = (string) file_get_contents($script);
    if (!str_contains($javascript, 'mark_license_read') || !str_contains($javascript, 'licenseRemaining')) {
        $errors[] = 'Installer JavaScript 缺少许可滚动完成或 10 秒倒计时逻辑。';
    }
    if (!str_contains($javascript, 'licenseCheckbox.checked') || !str_contains($javascript, 'syncLicenseConfirmation')) {
        $errors[] = 'Installer JavaScript 缺少许可阅读后的显式勾选第二道确认。';
    }
    if (!str_contains($javascript, 'data-install-progress') && !str_contains($javascript, '[data-install-progress]')) {
        $errors[] = 'Installer JavaScript 缺少安装进度动态推进逻辑。';
    }
    if (!str_contains($javascript, 'animateProgress = false')
        || !str_contains($javascript, 'initPage(oldProgress, true)')
        || !str_contains($javascript, 'computeInstallProgress')
        || !str_contains($javascript, 'refreshInstallProgress')) {
        $errors[] = 'Installer 缺少 0.1.21 刷新静态落位与真实状态进度计算。';
    }
    if (!str_contains($javascript, 'navigateInstaller') || !str_contains($javascript, 'DOMParser') || !str_contains($javascript, 'pushState')) {
        $errors[] = 'Installer JavaScript 缺少无感步骤导航、HTML 局部替换或 History API。';
    }
    if (!str_contains($javascript, '[data-installer-root]') || !str_contains($javascript, '[data-installer-runtime]')) {
        $errors[] = 'Installer JavaScript 缺少无感刷新所需的稳定 Root / Runtime 边界。';
    }
    if (!str_contains($javascript, 'initDatabaseConfigurator') || !str_contains($javascript, 'db_driver')) {
        $errors[] = 'Installer JavaScript 缺少数据库类型选择与配置切换逻辑。';
    }
    if (!str_contains($javascript, 'navigator.maxTouchPoints') || !str_contains($javascript, 'is-touch-device')) {
        $errors[] = 'Installer JavaScript 缺少触控设备桌面模式稳定标记。';
    }
    if (!str_contains($javascript, 'data-check-refresh') || !str_contains($javascript, 'setEnvironmentRefreshState')) {
        $errors[] = 'Installer JavaScript 缺少底部数据库操作按钮状态同步。';
    }
    if (!str_contains($javascript, "form.getAttribute('action')") || str_contains($javascript, 'new URL(form.action')) {
        $errors[] = 'Installer 表单导航必须显式读取 action HTML 属性，禁止被 name="action" 控件覆盖成 HTMLInputElement。';
    }
    if (!str_contains($javascript, "'/install/'") || !str_contains($javascript, 'runtime.baseUrl') || !str_contains($javascript, 'installerUrl(')) {
        $errors[] = 'Installer JavaScript 必须固定使用 /install/ 命名空间，禁止依据当前站点根路径拼步骤 URL。';
    }
    if (str_contains($javascript, '`${window.location.pathname}?step=')) {
        $errors[] = 'Installer JavaScript 禁止继续用 window.location.pathname 拼接步骤 URL。';
    }
    if (str_contains($javascript, 'completionToken') || str_contains($javascript, 'complete=')) {
        $errors[] = 'Installer 禁止重新引入安装完成 Session/Query 例外通道。';
    }
    if (!str_contains($javascript, "document.querySelector('#final-install-form')")
        || !str_contains($javascript, "form.getAttribute('action') || '/install/setup'")
        || !str_contains($javascript, "'X-Requested-With': 'AqTideInstaller'")) {
        $errors[] = '正式安装事务必须只从 final-install-form 安全提交到独立 setup-config.php，并通过同源 Fetch 获取结果。';
    }
    $handleFormBlock = preg_match('/function\s+shouldHandleForm\(form\)[\s\S]{0,420}?\}/', $javascript, $formMatch) === 1
        ? (string) ($formMatch[0] ?? '')
        : '';
    if ($handleFormBlock === ''
        || !str_contains($handleFormBlock, "database-form")
        || !str_contains($handleFormBlock, "site-form")
        || !str_contains($handleFormBlock, "review-confirm-form")
        || str_contains($handleFormBlock, "final-install-form")) {
        $errors[] = '无感导航应接管许可/数据库/站点/复核表单，但最终安装事务不能被通用导航层接管。';
    }
    foreach (['initReviewModal', 'initFinalInstall', '#delete-installer', '[data-transaction-progress]'] as $required) {
        if (!str_contains($javascript, $required)) {
            $errors[] = 'Installer JavaScript 缺少分步安装/完成交互：' . $required;
        }
    }
    if (!str_contains($javascript, "closest('[data-password-toggle]')")
        || !str_contains($javascript, "input.type = reveal ? 'text' : 'password'")) {
        $errors[] = 'Installer JavaScript 缺少 唯一常驻密码小眼睛逻辑。';
    }
    if (str_contains($javascript, 'showPassword')
        || str_contains($javascript, 'hidePassword')
        || str_contains($javascript, 'data-toggle-password')) {
        $errors[] = 'Installer JavaScript 禁止恢复旧版密码显隐实现，只允许 data-password-toggle 事件委托。';
    }
}
// ==================== 结束：Installer JavaScript 语法检查 ====================

// ==================== 开始：Installer 操作区结构检查 ====================
$template = $root . '/install/template/page.php';
if (!is_file($template)) {
    $errors[] = '缺少 Installer 页面模板。';
} else {
    $page = (string) file_get_contents($template);
    foreach ([
        'install-actions__left',
        'install-actions__right',
        'id="database-change"',
        'id="database-test"',
        'id="database-next"',
        'id="environment-refresh"',
        'id="database-form"',
        'id="site-form"',
        'id="review-confirm-form"',
        'id="install-confirm-modal"',
        'id="final-install-form"',
        'data-transaction-progress',
        'id="delete-installer"',
    ] as $required) {
        if (!str_contains($page, $required)) {
            $errors[] = 'Installer 分步向导缺少结构：' . $required;
        }
    }
    if (!str_contains($page, 'data-password-toggle') || !str_contains($page, 'class="password-visibility-toggle"')) {
        $errors[] = 'Installer 模板缺少 常驻密码小眼睛。';
    }
    if (str_contains($page, 'data-toggle-password') || str_contains($page, 'class="input-action"')) {
        $errors[] = 'Installer 模板禁止恢复旧版文字式密码显隐按钮。';
    }

    if (!str_contains($page, 'id="license-agreement-confirm"')
        || !str_contains($page, 'name="agreement_confirm"')
        || !str_contains($page, 'form="license-accept-form"')
        || !str_contains($page, 'required')) {
        $errors[] = '许可页必须在“同意并继续”前提供与接受表单绑定的显式必选 Checkbox。';
    }

    if (str_contains($page, '$installProgressMap')
        || str_contains($page, "'license.eyebrow'")
        || str_contains($page, "'license.title'")
        || str_contains($page, "'license.description'")
        || str_contains($page, 'class="license-tip"')) {
        $errors[] = '0.1.21 禁止固定百分比进度或在 LICENSE 正文外重复许可说明块。';
    }
    if (!str_contains($page, 'data-progress-status') || !str_contains($page, 'install-progress__thumb')) {
        $errors[] = 'Installer 模板缺少 0.1.21 阶段状态与单一当前位置手柄。';
    }
    if (str_contains($page, 'install-progress__milestones')) {
        $errors[] = 'Installer 模板禁止重新加入阶段圆点，避免与当前位置手柄重复表达进度。';
    }

    if (preg_match('/<section class="welcome-shell"[\s\S]*?<footer class="welcome-runtime"[\s\S]*?<\/section>/', $page) !== 1) {
        $errors[] = '欢迎页运行环境信息必须位于 welcome-shell 内部，禁止重新固定到浏览器视口底部。';
    }

    if (str_contains($page, 'href="?step=') || str_contains($page, 'action="?step=')) {
        $errors[] = 'Installer 模板禁止使用相对 ?step URL，所有步骤必须位于 /install/。';
    }
    if (!str_contains($page, 'aq_install_url(2, $locale)') || !str_contains($page, "aq_install_web_base()")) {
        $errors[] = 'Installer 模板缺少规范 URL Helper，步骤链接或表单可能退回站点根目录。';
    }
    if (!str_contains($page, 'aq_install_setup_config_url($locale)')) {
        $errors[] = '最终安装表单必须明确提交到 /install/setup。';
    }
    if (str_contains($page, 'completionToken') || str_contains($page, '?complete=') || str_contains($page, '&complete=')) {
        $errors[] = 'Installer 模板禁止重新引入安装完成令牌或 complete 查询参数。';
    }

    // 数据库页只放数据库/Redis；站点与管理员独立下一步；复核页禁止回显密码。
    $databaseBlock = preg_match('/<form id="database-form"[\s\S]*?<\/form>/', $page, $blockMatch) === 1
        ? (string) ($blockMatch[0] ?? '')
        : '';
    if ($databaseBlock === ''
        || !str_contains($databaseBlock, 'field-list field-list--single')
        || str_contains($databaseBlock, 'name="site_name"')
        || str_contains($databaseBlock, 'name="admin_user"')) {
        $errors[] = '数据库步骤必须使用单列字段列表，且不得混入站点/管理员信息。';
    }
    $siteBlock = preg_match('/<form id="site-form"[\s\S]*?<\/form>/', $page, $blockMatch) === 1
        ? (string) ($blockMatch[0] ?? '')
        : '';
    foreach (['name="site_name"', 'name="site_url"', 'name="admin_user"', 'name="admin_email"', 'name="admin_password"', 'name="admin_password_confirm"'] as $required) {
        if ($siteBlock === '' || !str_contains($siteBlock, $required)) {
            $errors[] = '站点与管理员步骤缺少字段：' . $required;
        }
    }
    $reviewBlock = preg_match('/<!-- ==================== 开始：安装信息复核 ==================== -->([\s\S]*?)<!-- ==================== 结束：安装信息复核 ==================== -->/', $page, $blockMatch) === 1
        ? (string) ($blockMatch[1] ?? '')
        : '';
    if ($reviewBlock === '') {
        $errors[] = '缺少安装信息复核页。';
    } else {
        foreach (["['db_password']", "['redis_password']", "['admin_password']", 'name="db_password"', 'name="redis_password"', 'name="admin_password"'] as $forbidden) {
            if (str_contains($reviewBlock, $forbidden)) {
                $errors[] = '复核页禁止把密码值输出到 DOM：' . $forbidden;
            }
        }
    }

    $finalForm = preg_match('/<form id="final-install-form"[\s\S]*?<\/form>/', $page, $blockMatch) === 1
        ? (string) ($blockMatch[0] ?? '')
        : '';
    if ($finalForm === ''
        || !str_contains($finalForm, 'aq_install_setup_config_url($locale)')
        || str_contains($finalForm, 'db_password')
        || str_contains($finalForm, 'admin_password')) {
        $errors[] = '最终安装表单只能携带 CSRF/locale/action，禁止把敏感配置回传到浏览器。';
    }

    if (!str_contains($page, 'id="database-change"') || !str_contains($page, 'id="database-test"')) {
        $errors[] = '数据库配置底部按钮顺序必须为：更换数据库 → 测试连接 → 下一步。';
    }
}
// ==================== 结束：Installer 操作区结构检查 ====================

// ==================== 开始：后台 UI 工程检查 ====================
$legacyAdminCssFile = $root . '/public/static/css/admin.css';
$legacyAdminJsFile = $root . '/public/static/js/admin.js';
$vueAdminCssFile = $root . '/public/static/admin/admin.css';
$vueAdminJsFile = $root . '/public/static/admin/admin.js';
$adminCssFile = is_file($vueAdminCssFile) ? $vueAdminCssFile : $legacyAdminCssFile;
$adminJsFile = is_file($vueAdminJsFile) ? $vueAdminJsFile : $legacyAdminJsFile;
$vueAdminBuild = $adminCssFile === $vueAdminCssFile;

if (!is_file($adminCssFile) || !is_file($adminJsFile)) {
    $errors[] = '后台缺少可部署的 admin.css 或 admin.js。';
} else {
    $adminCss = (string) file_get_contents($adminCssFile);
    $adminJs = (string) file_get_contents($adminJsFile);

    if (preg_match('/transition\s*:\s*all\b/i', $adminCss) === 1) {
        $errors[] = '后台 admin.css 禁止使用 transition: all。';
    }
    if (!$vueAdminBuild && !str_contains($adminCss, '@media (hover: hover) and (pointer: fine)')) {
        $errors[] = '传统后台 Hover 反馈缺少精确指针媒体查询边界。';
    }
    if (!str_contains($adminCss, 'prefers-reduced-motion')) {
        $errors[] = '后台样式缺少 prefers-reduced-motion。';
    }

    $requiredAdminStructures = $vueAdminBuild
        ? ['.aq-admin-shell', '.aq-admin-body', '.aq-admin-sidebar', '.aq-admin-main', '.aq-admin-rail', '.aq-admin-footer', '.aq-admin-topbar', '.aq-admin-login-card', '.aq-admin-metric-grid']
        : ['.aq-admin-shell', '.aq-admin-sidebar', '.aq-admin-topbar', '.aq-admin-login-card', '.aq-admin-dashboard-grid'];
    foreach ($requiredAdminStructures as $required) {
        if (!str_contains($adminCss, $required)) {
            $errors[] = '后台统一视觉缺少结构：' . $required;
        }
    }

    if ($vueAdminBuild) {
        $adminLayoutFile = $root . '/admin/src/layouts/AdminLayout.vue';
        if (!is_file($adminLayoutFile)) {
            $errors[] = 'Vue 后台缺少主布局源码。';
        } else {
            $adminLayout = (string) file_get_contents($adminLayoutFile);
            foreach (['aq-admin-topbar', 'aq-admin-body', 'aq-admin-sidebar', 'aq-admin-main', 'aq-admin-rail', 'aq-admin-footer'] as $required) {
                if (!str_contains($adminLayout, $required)) {
                    $errors[] = 'Vue 后台主布局缺少结构：' . $required;
                }
            }
        }
    }

    $requiredAdminScripts = $vueAdminBuild
        ? ['#aq-admin-app', 'credentials:"same-origin"', '/session', '/login']
        : ['data-admin-sidebar-open', 'data-admin-login-form'];
    foreach ($requiredAdminScripts as $required) {
        if (!str_contains($adminJs, $required)) {
            $errors[] = '后台公共交互缺少：' . $required;
        }
    }

    $node = trim((string) shell_exec('command -v node 2>/dev/null'));
    if ($node !== '') {
        $output = [];
        $status = 0;
        exec(escapeshellarg($node) . ' --check ' . escapeshellarg($adminJsFile) . ' 2>&1', $output, $status);
        if ($status !== 0) {
            $errors[] = '后台 JavaScript 语法错误：' . implode(' ', $output);
        }
    }
}
// ==================== 结束：后台 UI 工程检查 ====================

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "UI 设计工程检查通过。\n");
