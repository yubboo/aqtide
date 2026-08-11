<?php
declare(strict_types=1);

namespace AqTide\Core\Http;

use AqTide\Core\Routing\Router;
use Throwable;

/**
 * AqTide HTTP Kernel。
 */
final class Kernel
{
    public function __construct(private readonly Router $router)
    {
    }

    public function handle(Request $request): Response
    {
        // ===== 请求调度：开始 =====
        try {
            return $this->router->dispatch($request);
        } catch (Throwable $exception) {
            return Response::html(
                '<h1>500</h1><p>AqTide 处理请求时发生错误。</p>',
                500
            );
        }
        // ===== 请求调度：结束 =====
    }
}
