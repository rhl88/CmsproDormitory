<?php

namespace App\Apps\CmsproDormitory\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 开放 API 强制 JSON 响应中间件（别名 dormitory.json）
 *
 * 开放 API 调用方可能未带 Accept: application/json 请求头，
 * 统一设置 Accept 为 application/json，确保参数校验失败等异常
 * 返回 422 JSON 而不是 302 重定向。
 */
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}