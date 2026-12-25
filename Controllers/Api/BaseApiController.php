<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * 开放 API 控制器基类
 *
 * 统一分页参数解析、JSON 响应与异常兜底。
 * 认证由 dormitory.auth 中间件完成，模块级权限由 dormitory.can 路由中间件校验，
 * 控制器不重复校验权限。
 */
abstract class BaseApiController extends Controller
{
    /**
     * 解析分页参数（page + per_page）
     *
     * @return array{0: int, 1: int} [page, perPage]
     */
    protected function pageParams(Request $request): array
    {
        $page = max(1, (int) $request->input('page', 1));
        $perPage = (int) $request->input('per_page', 0);
        if ($perPage <= 0) {
            $perPage = cmspro_dormitory_per_page();
        }

        return [$page, min(max($perPage, 1), 100)];
    }

    /**
     * 成功响应
     */
    protected function ok(mixed $data = null, string $message = 'success'): JsonResponse
    {
        return response()->json(ApiResponse::success($data, $message));
    }

    /**
     * 业务失败响应
     */
    protected function fail(int $code, string $message, int $httpStatus = 200): JsonResponse
    {
        return response()->json(ApiResponse::error($code, $message), $httpStatus);
    }

    /**
     * 统一异常兜底
     */
    protected function handle(\Closure $callback, string $context): JsonResponse
    {
        try {
            return $callback();
        } catch (ModelNotFoundException $e) {
            return $this->fail(40401, '记录不存在或已被删除', 404);
        } catch (\InvalidArgumentException $e) {
            return $this->fail(40001, $e->getMessage(), 422);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error($context, [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->fail(50001, '服务器内部错误', 500);
        }
    }

    /**
     * 当前令牌对应的管理员 ID（由 dormitory.auth 中间件注入）
     */
    protected function adminId(Request $request): int
    {
        return (int) $request->attributes->get('dormitory_admin_id', 0);
    }
}