<?php

namespace App\Apps\CmsproDormitory\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * 宿舍管理开放 API 令牌模型
 *
 * 绑定后台管理员账号：管理员通过 /api/dormitory/auth/login 用后台账号密码换取明文令牌，
 * 服务端只保存 SHA256 哈希；请求时通过 Authorization: Bearer {token} 校验。
 */
class ApiToken extends BaseModel
{
    protected $table = 'app_cmspro_dormitory_api_tokens';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    /** 状态：有效 */
    public const STATUS_ACTIVE = 1;
    /** 状态：禁用 */
    public const STATUS_DISABLED = 0;

    protected $fillable = [
        'admin_id', 'name', 'token_hash', 'expires_at', 'last_used_at', 'status',
    ];

    protected $casts = [
        'admin_id' => 'integer',
        'status' => 'integer',
        'expires_at' => 'datetime:Y-m-d H:i:s',
        'last_used_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    protected $hidden = [
        'token_hash',
    ];

    /**
     * 绑定的管理员
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(\App\Models\AdminUser::class, 'admin_id');
    }

    /**
     * 生成新令牌并落库
     *
     * @return array{0: self, 1: string} [ApiToken 实例, 明文 Token]
     */
    public static function generateToken(int $adminId, string $name = '开放接口', int $expiresHours = 168): array
    {
        $plainToken = Str::random(60);

        $token = self::create([
            'admin_id' => $adminId,
            'name' => $name !== '' ? mb_substr($name, 0, 50) : '开放接口',
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => $expiresHours > 0 ? now()->addHours($expiresHours) : null,
            'status' => self::STATUS_ACTIVE,
        ]);

        return [$token, $plainToken];
    }

    /**
     * 通过明文令牌查找有效记录
     *
     * 同时检查状态、过期时间与绑定管理员状态。
     */
    public static function findValidToken(string $plainToken): ?self
    {
        $token = self::where('token_hash', hash('sha256', $plainToken))->first();

        if ($token === null) {
            return null;
        }

        if ((int) $token->status !== self::STATUS_ACTIVE) {
            return null;
        }

        if ($token->expires_at !== null && $token->expires_at->isPast()) {
            return null;
        }

        $admin = $token->admin;
        if ($admin === null) {
            return null;
        }

        // 管理员状态兼容 Status 枚举与整型
        $adminStatus = $admin->status instanceof \BackedEnum ? (int) $admin->status->value : (int) $admin->status;
        if ($adminStatus !== 1) {
            return null;
        }

        return $token;
    }
}