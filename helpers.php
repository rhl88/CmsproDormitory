<?php

/**
 * 宿舍管理应用 · 应用级辅助函数
 *
 * 由 ServiceProvider::register() 通过 require_once 加载。
 * 所有函数均用 function_exists 包裹，保证重复加载幂等，
 * 且函数名带 cmspro_dormitory_ 前缀，避免与系统或其他应用冲突。
 */

use App\Models\ConfigItem;
use Illuminate\Support\Facades\Cache;

if (! function_exists('cmspro_dormitory_config')) {
    /**
     * 读取本应用配置值（优先数据库 config_items，回退 Config/dormitory.php）
     *
     * 应用配置项统一以 app_cmspro_dormitory_ 为 code 前缀，
     * 后台设置页写库后即时生效；数据库无记录时回退到应用默认配置文件。
     *
     * @param string $key     配置键名（不含前缀），如 per_page
     * @param mixed  $default 兜底默认值
     * @return mixed 配置值
     */
    function cmspro_dormitory_config(string $key, mixed $default = null): mixed
    {
        $cacheKey = 'cmspro_dormitory:config:' . $key;

        return Cache::remember($cacheKey, 3600, function () use ($key, $default) {
            try {
                $value = ConfigItem::where('code', 'app_cmspro_dormitory_' . $key)->value('value');
                if ($value !== null && $value !== '') {
                    return $value;
                }
            } catch (\Throwable $e) {
                // 数据库不可用（如安装前、迁移中）时静默降级到配置文件
            }

            return config('apps.cmspro.dormitory.' . $key, $default);
        });
    }
}

if (! function_exists('cmspro_dormitory_forget_config_cache')) {
    /**
     * 清除本应用配置缓存
     *
     * 后台设置页保存配置后调用，确保 cmspro_dormitory_config() 立即读到新值。
     *
     * @param array<int,string> $keys 需要清理的配置键名列表（不含前缀）
     */
    function cmspro_dormitory_forget_config_cache(array $keys): void
    {
        foreach ($keys as $key) {
            Cache::forget('cmspro_dormitory:config:' . $key);
        }
    }
}

if (! function_exists('cmspro_dormitory_per_page')) {
    /**
     * 读取后台列表每页条数
     *
     * 统一取值并限制在 1-100 之间，非法值回退 20。
     */
    function cmspro_dormitory_per_page(): int
    {
        $value = (int) cmspro_dormitory_config('per_page', 20);

        if ($value < 1) {
            return 20;
        }

        return min($value, 100);
    }
}