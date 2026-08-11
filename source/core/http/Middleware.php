<?php
declare(strict_types=1);

namespace AqTide\Core\Http;

/**
 * AqTide Middleware 统一契约。
 */
interface Middleware
{
    public function handle(Request $request, callable $next): Response;
}
