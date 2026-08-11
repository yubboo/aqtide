<?php
declare(strict_types=1);

/**
 * AqTide Installer HTTP 命名空间、setup-config 与重复安装硬锁测试。
 */

$root = dirname(__DIR__);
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
if (!is_string($address) || !str_contains($address, ':')) {
    fwrite(STDERR, "无法读取测试端口。\n");
    exit(1);
}
$port = (int) substr(strrchr($address, ':'), 1);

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

    // ==================== 开始：未安装入口 ====================
    $rootResponse = request("http://127.0.0.1:{$port}/");
    assert_status($rootResponse, 302, '未安装访问 / 必须跳转');
    assert_location($rootResponse, '/install/', '未安装访问 / 必须跳到 /install/');

    $legacyResponse = request("http://127.0.0.1:{$port}/?step=3&locale=zh-CN");
    assert_status($legacyResponse, 302, '旧根目录步骤 URL 必须被纠正');
    assert_location($legacyResponse, '/install/', '旧根目录步骤 URL 不得继续承载 Installer');

    $forumResponse = request("http://127.0.0.1:{$port}/forum/thread/100");
    assert_status($forumResponse, 302, '未安装时业务 URL 必须被阻断');
    assert_location($forumResponse, '/install/', '未安装时论坛等业务 URL 必须统一进入 Installer');

    $slashResponse = request("http://127.0.0.1:{$port}/install");
    assert_status($slashResponse, 302, '/install 必须规范化');
    assert_location($slashResponse, '/install/', '/install 必须规范化为 /install/');

    $indexResponse = request("http://127.0.0.1:{$port}/install/index.php?step=2&locale=zh-CN");
    assert_status($indexResponse, 302, '/install/index.php 必须规范化');
    assert_location($indexResponse, '/install/?step=2&locale=zh-CN', '/install/index.php 必须保留合法查询并收敛到 /install/');

    $setupResponse = request("http://127.0.0.1:{$port}/install/setup?locale=zh-CN");
    assert_status($setupResponse, 302, 'setup-config.php GET 只允许回到配置步骤');
    assert_location($setupResponse, '/install/?step=6&locale=zh-CN', 'setup-config.php GET 必须回到 /install/ 安装信息复核步骤');

    $setupBridgeResponse = request("http://127.0.0.1:{$port}/index.php?__aq_install=setup&locale=zh-CN");
    assert_status($setupBridgeResponse, 302, 'public/index.php Installer setup 桥接必须可访问');
    assert_location($setupBridgeResponse, '/install/?step=6&locale=zh-CN', 'setup 桥接必须进入同一个最终安装入口');

    $progressBridgeNoToken = request("http://127.0.0.1:{$port}/index.php?__aq_install=progress");
    assert_status($progressBridgeNoToken, 403, 'public/index.php progress 桥接缺少事务令牌时必须拒绝');

    $invalidBridgeResponse = request("http://127.0.0.1:{$port}/index.php?__aq_install=../../source/core/Application.php");
    assert_status($invalidBridgeResponse, 302, 'Installer bridge 不能接受白名单外动作');
    assert_location($invalidBridgeResponse, '/install/', '非法 bridge 参数必须按普通未安装入口收敛');

    $installerResponse = request("http://127.0.0.1:{$port}/install/");
    assert_status($installerResponse, 200, 'Installer 入口必须可访问');
    if (!str_contains($installerResponse['body'], 'data-installer-root')) {
        $errors[] = '/install/ 未输出 Installer Root。';
    }
    if (!str_contains($installerResponse['body'], '/install/?step=2&amp;locale=zh-CN')) {
        $errors[] = 'Installer 欢迎页下一步没有使用 /install/ 规范命名空间。';
    }
    if (str_contains($installerResponse['body'], 'complete=')) {
        $errors[] = 'Installer 禁止存在安装完成 Session 令牌 URL。';
    }
    if (str_contains($installerResponse['body'], 'href="?step=')) {
        $errors[] = 'Installer 仍包含相对 ?step URL。';
    }

    $stepFourResponse = request("http://127.0.0.1:{$port}/install/?step=4&locale=zh-CN");
    assert_status($stepFourResponse, 200, 'Installer 配置步骤请求必须由服务器保护并返回 Installer');
    $templateSource = (string) file_get_contents($root . '/install/template/page.php');
    if (!str_contains($templateSource, 'aq_install_setup_config_url($locale)')) {
        $errors[] = '最终配置表单没有提交到独立 /install/setup。';
    }

    $assetResponse = request("http://127.0.0.1:{$port}/install/static/install.css");
    assert_status($assetResponse, 200, 'Installer 静态资源必须通过 /install/static/ 工作');

    $progressNoToken = request("http://127.0.0.1:{$port}/install/progress");
    assert_status($progressNoToken, 403, '进度查询缺少 Session 事务令牌时必须拒绝');
    if (!str_contains($progressNoToken['body'], '事务令牌')) {
        $errors[] = '进度查询拒绝响应没有明确事务令牌错误。';
    }
    // ==================== 结束：未安装入口 ====================

    // ==================== 开始：install.lock 恢复态 ====================
    if (!is_dir(dirname($lock))) {
        mkdir(dirname($lock), 0775, true);
    }
    file_put_contents($lock, "{\"product\":\"AqTide\",\"installation_id\":\"test\"}\n");
    clearstatcache(true, $lock);

    $lockRootResponse = request("http://127.0.0.1:{$port}/");
    assert_status($lockRootResponse, 503, 'install.lock 存在且配置丢失时必须进入恢复态');
    if (!str_contains($lockRootResponse['body'], '防止重复安装')) {
        $errors[] = 'install.lock 恢复态没有明确阻止重复安装。';
    }

    $lockInstallerResponse = request("http://127.0.0.1:{$port}/install/");
    assert_status($lockInstallerResponse, 503, 'install.lock 存在时 /install/ 也必须硬阻断');

    @unlink($lock);
    clearstatcache(true, $lock);
    // ==================== 结束：install.lock 恢复态 ====================

    // ==================== 开始：aq-config.php 已安装硬锁 ====================
    file_put_contents($config, "<?php\nreturn [];\n");
    clearstatcache(true, $config);

    $lockedResponse = request("http://127.0.0.1:{$port}/install/");
    assert_status($lockedResponse, 302, 'aq-config.php 存在后访问 Installer 必须锁定');
    assert_location($lockedResponse, '/', 'aq-config.php 存在后 Installer 必须返回站点首页');

    $setupLockedResponse = request("http://127.0.0.1:{$port}/install/setup");
    assert_status($setupLockedResponse, 302, 'aq-config.php 存在后 setup-config.php 也必须锁定');
    assert_location($setupLockedResponse, '/', 'aq-config.php 存在后 setup-config.php 不得成为例外入口');

    $reservedResponse = request("http://127.0.0.1:{$port}/install/anything");
    assert_status($reservedResponse, 302, '已安装后整个 /install/ 命名空间必须锁定');
    assert_location($reservedResponse, '/', '已安装后 /install/ 子路径不得落入正式 Application');

    $assetLockedResponse = request("http://127.0.0.1:{$port}/install/static/install.css");
    assert_status($assetLockedResponse, 404, '已安装后 Installer 静态资源也不应继续公开');

    // progress.php 是唯一只读例外，但没有当前 Session + 事务令牌仍必须拒绝，不能成为安装后后门。
    $progressLockedResponse = request("http://127.0.0.1:{$port}/install/progress");
    assert_status($progressLockedResponse, 403, '已安装后 progress.php 只允许当前完成事务读取，匿名请求必须拒绝');
    // ==================== 结束：aq-config.php 已安装硬锁 ====================
} catch (Throwable $exception) {
    $errors[] = $exception->getMessage();
} finally {
    @unlink($config);
    @unlink($lock);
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

fwrite(STDOUT, "Installer HTTP 路由检查通过：setup-config、aq-config.php 与 install.lock 双重安装锁均生效。\n");

/**
 * @return array{status:int,headers:list<string>,location:string,body:string}
 */
function request(string $url): array
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 3,
            'header' => "Connection: close\r\n",
        ],
    ]);

    $body = @file_get_contents($url, false, $context);
    $headers = isset($http_response_header) && is_array($http_response_header)
        ? array_values(array_map('strval', $http_response_header))
        : [];
    $status = 0;
    $location = '';

    foreach ($headers as $header) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $header, $match) === 1) {
            $status = (int) $match[1];
        }
        if (stripos($header, 'Location:') === 0) {
            $location = trim(substr($header, strlen('Location:')));
        }
    }

    return [
        'status' => $status,
        'headers' => $headers,
        'location' => $location,
        'body' => is_string($body) ? $body : '',
    ];
}

/** @param array{status:int,location:string} $response */
function assert_status(array $response, int $expected, string $message): void
{
    global $errors;
    if ($response['status'] !== $expected) {
        $errors[] = $message . "：期望 {$expected}，实际 {$response['status']}。";
    }
}

/** @param array{status:int,location:string} $response */
function assert_location(array $response, string $expected, string $message): void
{
    global $errors;
    if ($response['location'] !== $expected) {
        $errors[] = $message . "：期望 {$expected}，实际 {$response['location']}。";
    }
}
