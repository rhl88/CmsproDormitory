<?php

namespace App\Apps\CmsproDormitory\Services;

use App\Apps\CmsproDormitory\Models\ApiToken;
use App\Models\AdminUser;
use Illuminate\Support\Facades\Hash;

/**
 * 开放 API 认证服务
 *
 * 管理员使用后台账号密码登录换取 Bearer Token（绑定管理员身份），
 * 后续请求通过 dormitory.auth 中间件校验令牌。
 */
class AuthService
{
    /**
     * 账号密码登录，签发令牌
     *
     * @return array<string,mixed> 含明文 token、令牌信息与管理员资料
     * @throws \InvalidArgumentException
     */
    public function login(string $username, string $password, string $name = '开放接口'): array
    {
        $admin = AdminUser::where('username', $username)->first();

        if ($admin === null || ! Hash::check($password, (string) $admin->password)) {
            throw new \InvalidArgumentException('账号或密码错误');
        }

        if ($this->adminStatus($admin) !== 1) {
            throw new \InvalidArgumentException('账号已被禁用，无法登录');
        }

        $expiresHours = (int) cmspro_dormitory_config('token_expire_hours', 168);

        [$token, $plainToken] = ApiToken::generateToken((int) $admin->id, $name, $expiresHours);

        $data = $token->toArray();
        $data['token'] = $plainToken;
        $data['admin'] = [
            'id' => (int) $admin->id,
            'username' => (string) $admin->username,
            'name' => (string) ($admin->name ?: $admin->username),
        ];

        return $data;
    }

    /**
     * 获取当前令牌对应的管理员资料
     *
     * @return array<string,mixed>|null
     */
    public function adminProfile(int $adminId): ?array
    {
        $admin = AdminUser::find($adminId);

        if ($admin === null) {
            return null;
        }

        return [
            'id' => (int) $admin->id,
            'username' => (string) $admin->username,
            'name' => (string) ($admin->name ?: $admin->username),
            'status' => $this->adminStatus($admin),
        ];
    }

    /**
     * 管理员状态归一化为整数（兼容 Status 枚举与整型）
     */
    private function adminStatus(AdminUser $admin): int
    {
        $status = $admin->status;

        if ($status instanceof \BackedEnum) {
            return (int) $status->value;
        }

        return (int) $status;
    }

    /**
     * 注销当前令牌
     */
    public function revoke(string $plainToken): void
    {
        $token = ApiToken::findValidToken($plainToken);
        if ($token !== null) {
            $token->delete();
        }
    }
}