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
    if (!str_contains($withoutConfirmation['body'], '请勾选“我已同意并遵守协议”后再继续。')) {
        $errors[] = '服务器没有明确拒绝缺少显式协议确认的许可提交。';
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
