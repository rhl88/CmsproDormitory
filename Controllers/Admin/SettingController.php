<?php

namespace App\Apps\CmsproDormitory\Controllers\Admin;

use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * 后台 · 应用设置
 *
 * 遵循后台设置页规范：
 * 1. 白名单强制 —— 只处理 ALLOWED_KEYS 中列出的键（与 manifest.json config_groups 一致）
 * 2. group_id 必须解析真实值 —— 补建 ConfigItem 时从 config_groups 表取真实分组 ID
 * 3. switch 字段兜底 —— 未勾选时浏览器不提交，统一归一化为 '1'/'0'
 * 4. 保存后清理应用配置缓存
 */
class SettingController extends AdminBaseController
{
    private const APP_ID = 'cmspro.dormitory';

    private const APP_PATH = 'app/Apps/CmsproDormitory';

    private const CONFIG_PREFIX = 'app_cmspro_dormitory_';

    /**
     * 允许写入的配置键白名单（与 manifest.json 的 config_groups[].items[].name 完全一致）
     */
    private const ALLOWED_KEYS = [
        'per_page',
        'token_expire_hours',
        'auto_room_status',
        'low_stock_warn',
    ];

    /**
     * switch 类型的配置键
     */
    private const SWITCH_KEYS = [
        'auto_room_status',
    ];

    public function index(): View|JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.setting.edit')) {
            return $this->deny();
        }

        return view('cmspro.dormitory::Admin.settings.index');
    }

    public function getSettings(): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.setting.edit')) {
            return $this->deny();
        }

        $settings = [];
        foreach (self::ALLOWED_KEYS as $key) {
            $settings[$key] = (string) cmspro_dormitory_config($key, '');
        }

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $settings]);
    }

    public function update(Request $request): JsonResponse
    {
        if (! $this->hasPermission('cmspro.dormitory.setting.edit')) {
            return $this->deny();
        }

        $validated = $request->validate([
            'per_page' => ['required', 'integer', 'min:1', 'max:100'],
            'token_expire_hours' => ['required', 'integer', 'min:0', 'max:87600'],
            'auto_room_status' => ['nullable'],
            'low_stock_warn' => ['required', 'integer', 'min:0', 'max:999999'],
        ], [
            'per_page.required' => '请填写每页条数',
            'per_page.min' => '每页条数需在 1-100 之间',
            'per_page.max' => '每页条数需在 1-100 之间',
            'token_expire_hours.required' => '请填写令牌有效期',
            'token_expire_hours.min' => '令牌有效期不能为负数',
            'low_stock_warn.required' => '请填写库存预警值',
            'low_stock_warn.min' => '库存预警值不能为负数',
        ]);

        foreach (self::SWITCH_KEYS as $key) {
            $validated[$key] = $this->normalizeSwitch($validated[$key] ?? null);
        }

        $groupMap = $this->resolveConfigGroupMap();

        foreach (self::ALLOWED_KEYS as $key) {
            if (! array_key_exists($key, $validated)) {
                continue;
            }
            $this->saveConfigItem($key, (string) $validated[$key], $groupMap);
        }

        cmspro_dormitory_forget_config_cache(self::ALLOWED_KEYS);

        return response()->json(['code' => 0, 'message' => '设置保存成功']);
    }

    /**
     * 写入单个配置项（存在则更新值，不存在则按 manifest 结构补建）
     *
     * @param array<string,int> $groupMap 键名 → 配置组 ID 映射
     */
    protected function saveConfigItem(string $key, string $value, array $groupMap): void
    {
        $code = self::CONFIG_PREFIX . $key;
        $item = ConfigItem::where('code', $code)->first();

        if ($item !== null) {
            $item->update(['value' => $value]);

            return;
        }

        $groupId = $groupMap[$key] ?? 0;
        if ($groupId <= 0) {
            Log::warning('[cmspro.dormitory][setting] 配置项所属分组未找到，跳过补建：' . $code);

            return;
        }

        ConfigItem::create([
            'group_id' => $groupId,
            'name' => $key,
            'code' => $code,
            'value' => $value,
            'type' => 'text',
            'sort' => 0,
            'status' => 1,
        ]);
    }

    /**
     * 解析「配置键名 → 配置组 ID」映射
     *
     * @return array<string,int>
     */
    protected function resolveConfigGroupMap(): array
    {
        $manifestPath = base_path(self::APP_PATH . '/manifest.json');
        if (! file_exists($manifestPath)) {
            return [];
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (! is_array($manifest)) {
            return [];
        }

        $map = [];
        foreach ($manifest['config_groups'] ?? [] as $group) {
            $groupCode = self::CONFIG_PREFIX . ($group['name'] ?? '');
            $groupId = (int) ConfigGroup::where('code', $groupCode)->value('id');
            if ($groupId <= 0) {
                continue;
            }
            foreach ($group['items'] ?? [] as $item) {
                if (isset($item['name'])) {
                    $map[$item['name']] = $groupId;
                }
            }
        }

        return $map;
    }

    /**
     * switch 值归一化（兼容 'on'、'1'、true 等提交形式）
     */
    protected function normalizeSwitch(mixed $value): string
    {
        return in_array($value, ['on', 'true', true, 1, '1'], true) ? '1' : '0';
    }
}