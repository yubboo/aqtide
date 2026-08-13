<?php
declare(strict_types=1);

/**
 * AqTide Installer 许可显式确认 HTTP 测试。
 *
 * 验证真实 HTTP 流程中：
 * 1. 阅读完成不等于许可接受；
 * 2. 缺少 agreement_confirm 时服务器拒绝进入下一阶段；
 * 3. 明确提交 agreement_confirm=1 后才允许 303 到环境检测。
 */

$root = isset($argv[1]) ? rtrim((string) $argv[1], '/\\') : dirname(__DIR__);
$config = $root . '/aq-config.php';
$lock = $root . '/storage/private/install.lock';

if (is_file($config) || is_file($lock)) {
    fwrite(STDERR, "测试目录已有 aq-config.php 或 install.lock，拒绝修改真实安装状态。\n");
    exit(2);
}

$socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if ($socket === false) {
    fwrite(STDERR, "无法申请测试端口：{$errstr}\n");
    exit(1);
}
$address = stream_socket_get_name($socket, false);
fclose($socket);
$port = is_string($address) && str_contains($address, ':')
    ? (int) substr(strrchr($address, ':'), 1)
    : 0;
if ($port <= 0) {
    fwrite(STDERR, "无法读取测试端口。\n");
    exit(1);
}

$command = sprintf(
    '%s -S 127.0.0.1:%d -t %s %s',
    escapeshellarg(PHP_BINARY),
    $port,
    escapeshellarg($root . '/public'),
    escapeshellarg($root . '/public/index.php')
);
$process = proc_open($command, [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
], $pipes, $root);
if (!is_resource($process)) {
    fwrite(STDERR, "无法启动 PHP HTTP 测试服务器。\n");
    exit(1);
}

$errors = [];
$template = (string) file_get_contents($root . '/install/template/page.php');
$css = (string) file_get_contents($root . '/install/static/install.css');
$javascript = (string) file_get_contents($root . '/install/static/install.js');
$installHelper = (string) file_get_contents($root . '/install/include/install.php');
$language = require $root . '/source/i18n/zh-CN/install/lang_install.php';
$licenseLanguage = is_array($language) ? $language : [];
$expectedConfirmationError = (string) ($licenseLanguage['license_error_confirm'] ?? '');

// ==================== 开始：许可页展示与 i18n 架构回归 ====================
foreach ([
    'license-toolbar',
    'license-countdown',
    'license-countdown-text',
    'header_wizard_badge',
    'license_document',
] as $required) {
    if (!str_contains($template, $required)) {
        $errors[] = '许可页缺少既定结构或 i18n Key：' . $required;
    }
}
if (str_contains($template, 'class="license-status')
    || str_contains($css, '.license-status')
    || str_contains($javascript, '#license-status')) {
    $errors[] = '许可页旧版整行阅读状态盒必须彻底删除，禁止隐藏后保留第二套实现。';
}
if (str_contains($template, "file_get_contents($root . '/LICENSE')")
    || !is_array($licenseLanguage)
    || !isset($licenseLanguage['license_document'], $licenseLanguage['license_countdown'], $licenseLanguage['license_read_complete'])) {
    $errors[] = '许可正文、倒计时与完成状态必须统一来自 source/i18n/{locale}/install/lang_install.php。';
}
if (!str_contains($css, '.brand__wizard')
    || !str_contains($css, '.license-countdown.is-ready')
    || !str_contains($javascript, "runtime.licenseCountdown")
    || !str_contains($javascript, "replace('{seconds}'")) {
    $errors[] = '安装向导标识或右上角本地化倒计时缺少对应 CSS/JS 单一实现。';
}
if (!preg_match('/\.stage--license\s*\{[\s\S]{0,220}?position:\s*relative;/i', $css)
    || !preg_match('/\.license-toolbar\s*\{[\s\S]{0,320}?position:\s*absolute;[\s\S]{0,260}?right:\s*-56px;/i', $css)
    || !preg_match('/\.license-countdown\s*\{[\s\S]{0,420}?width:\s*40px;[\s\S]{0,140}?height:\s*40px;[\s\S]{0,420}?border-radius:\s*50%;/i', $css)
    || !str_contains($css, '.license-countdown__number')
    || !str_contains($css, '.license-countdown.is-ready .license-countdown__icon--ready')) {
    $errors[] = '许可倒计时必须绝对定位在正文右侧，不得占用正文列宽；倒计时结束后只显示勾选状态。';
}
$indexSource = file_get_contents($root . '/install/index.php') ?: '';
$langInstallSource = file_get_contents($root . '/source/i18n/zh-CN/install/lang_install.php') ?: '';
$langCheckSource = file_get_contents($root . '/source/i18n/zh-CN/install/lang_check.php') ?: '';
$langDatabaseSource = file_get_contents($root . '/source/i18n/zh-CN/install/lang_database.php') ?: '';
if (!str_contains($indexSource, "require \$installLanguageDirectory . '/lang_install.php';")
    || !str_contains($indexSource, "require \$installLanguageDirectory . '/lang_check.php';")
    || !str_contains($indexSource, "require \$installLanguageDirectory . '/lang_database.php';")
    || !str_contains($langInstallSource, '$clang = [')
    || !str_contains($langCheckSource, '$checklang = [')
    || !str_contains($langDatabaseSource, '$dblang = [')
    || str_contains($template, 'aq_install_language(')
    || str_contains($template, 'aq_install_escape(aq_install_text(')
    || str_contains($installHelper, 'function aq_install_language(')
    || str_contains($installHelper, 'function aq_install_text(')) {
    $errors[] = 'Installer 语言包必须参考 Discuz：语言文件显式定义 $clang/$checklang/$dblang，入口一次 require，模板与后端直接索引。';
}

foreach (['zh-CN', 'zh-TW', 'en-US'] as $languageLocale) {
    foreach (['install', 'check', 'database'] as $languageFile) {
        $languagePath = $root . '/source/i18n/' . $languageLocale . '/install/lang_' . $languageFile . '.php';
        $languageRows = require $languagePath;
        if (!is_array($languageRows) || array_filter($languageRows, 'is_array') !== []) {
            $errors[] = 'Installer 语言包必须保持 Discuz 风格的单层扁平 Key：' . $languagePath;
        }
    }
}
// ==================== 结束：许可页展示与 i18n 架构回归 ====================

try {
    $ready = false;
    for ($attempt = 0; $attempt < 30; $attempt++) {
        $probe = @stream_socket_client("tcp://127.0.0.1:{$port}", $probeErrno, $probeErrstr, 0.1);
        if (is_resource($probe)) {
            fclose($probe);
            $ready = true;
            break;
        }
        usleep(100000);
    }
    if (!$ready) {
        throw new RuntimeException('PHP HTTP 测试服务器启动超时。');
    }

    // ==================== 开始：建立许可 Session ====================
    $page = request("http://127.0.0.1:{$port}/install/?step=2&locale=zh-CN");
    if ($page['status'] !== 200) {
        throw new RuntimeException('许可页没有返回 200。');
    }
    if (!str_contains($page['body'], 'name="agreement_confirm"')) {
        $errors[] = '许可页没有输出 agreement_confirm Checkbox。';
    }

    $cookie = cookie_from_headers($page['headers']);
    if ($cookie === '') {
        throw new RuntimeException('许可页没有建立 Installer Session Cookie。');
    }
    if (preg_match('/name="_token" value="([a-f0-9]{64})"/', $page['body'], $match) !== 1) {
        throw new RuntimeException('无法读取许可页 CSRF Token。');
    }
    $token = (string) $match[1];
    // ==================== 结束：建立许可 Session ====================

    // ==================== 开始：模拟正文已阅读 ====================
    $marked = request(
        "http://127.0.0.1:{$port}/install/?step=2&locale=zh-CN",
        'POST',
        http_build_query([
            'action' => 'mark_license_read',
            '_token' => $token,
            'locale' => 'zh-CN',
        ]),
        $cookie,
        "Accept: application/json\r\nX-Requested-With: XMLHttpRequest\r\n"
    );
    if ($marked['status'] !== 200 || !str_contains($marked['body'], '"ok":true')) {
        throw new RuntimeException('无法通过真实 HTTP 标记许可正文已阅读。');
    }
    // ==================== 结束：模拟正文已阅读 ====================

    // ==================== 开始：缺少显式确认必须拒绝 ====================
    $withoutConfirmation = request(
        "http://127.0.0.1:{$port}/install/?step=2&locale=zh-CN",
        'POST',
        http_build_query([
            'action' => 'accept_license',
            '_token' => $token,
            'locale' => 'zh-CN',
        ]),
        $cookie
    );
    if ($withoutConfirmation['status'] !== 200) {
        $errors[] = '缺少 agreement_confirm 时应留在许可页，不应跳转。';
    }
    if ($expectedConfirmationError === '' || !str_contains($withoutConfirmation['body'], $expectedConfirmationError)) {
        $errors[] = '服务器没有使用当前 zh-CN Installer 语言包明确拒绝缺少显式协议确认的许可提交。';
    }
    if (!str_contains($withoutConfirmation['body'], 'class="license-action-alert"') || str_contains($withoutConfirmation['body'], 'notice notice--error')) {
        $errors[] = '许可确认失败提示应显示在底部操作区右侧，而不是正文上方的通用错误卡片。';
    }
    // ==================== 结束：缺少显式确认必须拒绝 ====================

    // ==================== 开始：显式确认后才允许进入环境检测 ====================
    $confirmed = request(
        "http://127.0.0.1:{$port}/install/?step=2&locale=zh-CN",
        'POST',
        http_build_query([
            'action' => 'accept_license',
            'agreement_confirm' => '1',
            '_token' => $token,
            'locale' => 'zh-CN',
        ]),
        $cookie
    );
    if ($confirmed['status'] !== 303) {
        $errors[] = '显式协议确认完成后许可提交没有返回 303。';
    }
    if ($confirmed['location'] !== '/install/?step=3&locale=zh-CN') {
        $errors[] = '显式协议确认完成后没有进入环境检测步骤。';
    }
    // ==================== 结束：显式确认后才允许进入环境检测 ====================
} catch (Throwable $exception) {
    $errors[] = $exception->getMessage();
} finally {
    proc_terminate($process);
    foreach ($pipes as $pipe) {
        if (is_resource($pipe)) {
            fclose($pipe);
        }
    }
    proc_close($process);
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "Installer 许可显式确认 HTTP 检查通过：阅读完成后仍必须服务器端验证 agreement_confirm=1。\n");

/**
 * @return array{status:int,headers:list<string>,location:string,body:string}
 */
function request(string $url, string $method = 'GET', string $body = '', string $cookie = '', string $extraHeaders = ''): array
{
    $headers = "Connection: close\r\n";
    if ($cookie !== '') {
        $headers .= 'Cookie: ' . $cookie . "\r\n";
    }
    if ($method === 'POST') {
        $headers .= "Content-Type: application/x-www-form-urlencoded\r\n";
        $headers .= 'Content-Length: ' . strlen($body) . "\r\n";
    }
    $headers .= $extraHeaders;

    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'content' => $method === 'POST' ? $body : '',
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 3,
            'header' => $headers,
        ],
    ]);

    $content = @file_get_contents($url, false, $context);
    $responseHeaders = isset($http_response_header) && is_array($http_response_header)
        ? array_values(array_map('strval', $http_response_header))
        : [];
    $status = 0;
    $location = '';
    foreach ($responseHeaders as $header) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $header, $match) === 1) {
            $status = (int) $match[1];
        }
        if (stripos($header, 'Location:') === 0) {
            $location = trim(substr($header, strlen('Location:')));
        }
    }

    return [
        'status' => $status,
        'headers' => $responseHeaders,
        'location' => $location,
        'body' => is_string($content) ? $content : '',
    ];
}

/** @param list<string> $headers */
function cookie_from_headers(array $headers): string
{
    foreach ($headers as $header) {
        if (stripos($header, 'Set-Cookie:') !== 0) {
            continue;
        }
        $value = trim(substr($header, strlen('Set-Cookie:')));
        $pair = explode(';', $value, 2)[0] ?? '';
        if ($pair !== '') {
            return $pair;
        }
    }

    return '';
}
