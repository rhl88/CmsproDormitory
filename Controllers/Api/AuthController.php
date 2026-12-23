<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 开放 API · 认证
 *
 * POST /api/dormitory/login 管理员账号密码换取 Bearer Token
 * GET  /api/dormitory/me    当前令牌对应的管理员资料
 * POST /api/dormitory/logout 注销当前令牌
 */
class AuthController extends BaseApiController
{
    public function __construct(
        private readonly AuthService $authService
    ) {
    }

    /**
     * 账号密码登录，签发令牌
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:100'],
            'name' => ['nullable', 'string', 'max:50'],
        ], [
            'username.required' => '请填写账号',
            'password.required' => '请填写密码',
        ]);

        try {
            $data = $this->authService->login(
                (string) $validated['username'],
                (string) $validated['password'],
                (string) ($validated['name'] ?? '开放接口')
            );

            return $this->ok($data, '登录成功');
        } catch (\InvalidArgumentException $e) {
            return $this->fail(40001, $e->getMessage(), 401);
        } catch (\Throwable $e) {
            return $this->handle(function () use ($e): JsonResponse {
                throw $e;
            }, '开放 API 登录异常');
        }
    }

    /**
     * 当前令牌对应的管理员资料
     */
    public function me(Request $request): JsonResponse
    {
        $profile = $this->authService->adminProfile($this->adminId($request));

        if ($profile === null) {
            return $this->fail(40100, '令牌对应的管理员不存在', 401);
        }

        return $this->ok($profile);
    }

    /**
     * 注销当前令牌
     */
    public function logout(Request $request): JsonResponse
    {
        $authHeader = (string) $request->headers->get('Authorization', '');
        $plainToken = str_starts_with($authHeader, 'Bearer ') ? trim(substr($authHeader, 7)) : '';

        if ($plainToken !== '') {
            $this->authService->revoke($plainToken);
        }

        return $this->ok(null, '已注销');
    }
}