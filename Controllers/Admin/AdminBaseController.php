<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * 后台管理控制器基类
 *
 * 统一的权限校验、分页参数解析、JSON 响应与异常兜底。
 * 系统 AdminUser::hasPermission() 内部已对 super_admin 角色直接放行。
 */
abstract class AdminBaseController extends Controller
{
    /**
     * 校验当前管理员是否拥有指定权限
     */
    protected function hasPermission(string $code): bool
    {
        $user = request()->user('admin');
        if (! $user) {
            return false;
        }

        return $user->hasPermission($code);
    }

    /**
     * 返回权限不足的 JSON 响应
     */
    protected function deny(): JsonResponse
    {
        return response()->json(
            ApiResponse::error(40101, '无访问权限'),
            403
        );
    }

    /**
     * 成功响应
     */
    protected function ok(mixed $data = null, string $message = '操作成功'): JsonResponse
    {
        return response()->json(ApiResponse::success($data, $message));
    }

    /**
     * 失败响应
     */
    protected function error(string $message, int $code = 40001, int $httpStatus = 422): JsonResponse
    {
        return response()->json(ApiResponse::error($code, $message), $httpStatus);
    }

    /**
     * 解析分页参数（page + per_page）
     *
     * 分页条数统一读取 per_page（与前端 table.render 的 limitName: 'per_page' 对齐），
     * 未传时回退应用设置中的「每页条数」。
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
     * Layui table 列表响应
     *
     * @param array{total: int, list: array<int, mixed>} $result
     */
    protected function listJson(array $result): JsonResponse
    {
        return response()->json([
            'code' => 0,
            'msg' => '',
            'message' => '',
            'count' => (int) $result['total'],
            'data' => $result['list'],
        ]);
    }

    /**
     * 统一异常兜底
     */
    protected function failed(\Throwable $e, string $context): JsonResponse
    {
        if ($e instanceof ModelNotFoundException) {
            return $this->error('记录不存在或已被删除', 40004, 404);
        }

        if ($e instanceof \InvalidArgumentException) {
            return $this->error($e->getMessage(), 40001, 422);
        }

        Log::error($context, [
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        return $this->error('服务器内部错误', 50001, 500);
    }

    /**
     * 解析批量删除的 ID 列表
     *
     * @return array<int, int>
     */
    protected function inputIds(Request $request): array
    {
        $ids = $request->input('ids', []);
        if (! is_array($ids)) {
            $ids = explode(',', (string) $ids);
        }

        return array_values(array_filter(array_map('intval', $ids), fn (int $v): bool => $v > 0));
    }
}