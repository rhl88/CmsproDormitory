<?php

namespace App\Apps\CmsproDormitory;

use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 宿舍管理应用 · 安装 / 卸载 / 升级脚本
 *
 * 三大动作：
 * - install()   安装：迁移兜底 → 配置三向同步
 * - upgrade()   升级：迁移兜底（增量迁移自动补执行）→ 配置三向同步 → 清缓存
 * - uninstall() 卸载：清理配置 → 回滚迁移（通过 down() 删表）→ 清缓存
 *
 * 关键规范：
 * - 迁移兜底：glob 迁移文件后 require + up()，并在 migrations 表写记录去重
 * - 配置三向同步：以 manifest.json 为唯一基准，保留用户已保存的 value
 * - 卸载可逆：统一通过迁移的 down() 删除表，不在 uninstall() 中直接 drop
 */
class Install
{
    /**
     * 应用 ID
     */
    public const APP_ID = 'cmspro.dormitory';

    /**
     * 日志标签
     */
    protected const LOG_TAG = '[CmsproDormitory] ';

    /**
     * 应用配置键（清理缓存用）
     */
    protected const CONFIG_KEYS = [
        'per_page',
        'token_expire_hours',
        'auto_room_status',
        'low_stock_warn',
        'access_mode',
        'access_path',
        'access_domain',
    ];

    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
        $this->clearAppCache();

        Log::info(self::LOG_TAG . '安装完成');
    }

    public function uninstall(): void
    {
        $this->removeConfigs();
        $this->rollbackMigrations();
        $this->clearAppCache();

        Log::info(self::LOG_TAG . '卸载完成');
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
        $this->clearAppCache();

        Log::info(self::LOG_TAG . "升级完成：{$fromVersion} → {$toVersion}");
    }

    // ══════════════════════════════════════════════════════════════
    // 一、数据库迁移（兜底机制）
    // ══════════════════════════════════════════════════════════════

    /**
     * 执行应用迁移文件
     *
     * 遍历 Migrations 目录下所有 .php 文件，逐个执行 up() 方法，
     * 并在 migrations 表中记录已执行的迁移名称，实现幂等安装。
     */
    protected function runMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php') ?: [];
        sort($migrationFiles);

        foreach ($migrationFiles as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'up')) {
                try {
                    $migration->up();

                    DB::table('migrations')->insert([
                        'migration' => $migrationName,
                        'batch' => (DB::table('migrations')->max('batch') ?? 0) + 1,
                    ]);
                } catch (\Throwable $e) {
                    Log::error(self::LOG_TAG . '迁移执行失败', [
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                    throw new \RuntimeException('应用迁移执行失败：' . basename($file) . '（' . $e->getMessage() . '）', 0, $e);
                }
            }
        }
    }

    /**
     * 回滚应用迁移文件
     *
     * 逆序遍历 Migrations 目录下所有已执行的迁移文件，
     * 逐个执行 down() 方法并从 migrations 表删除记录。
     */
    protected function rollbackMigrations(): void
    {
        $migrationsPath = __DIR__ . '/Migrations';
        $migrationFiles = glob($migrationsPath . '/*.php') ?: [];

        foreach (array_reverse($migrationFiles) as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (! DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (method_exists($migration, 'down')) {
                try {
                    $migration->down();

                    DB::table('migrations')->where('migration', $migrationName)->delete();
                } catch (\Throwable $e) {
                    Log::error(self::LOG_TAG . '迁移回滚失败', [
                        'file' => basename($file),
                        'error' => $e->getMessage(),
                    ]);
                    throw new \RuntimeException('应用迁移回滚失败：' . basename($file) . '（' . $e->getMessage() . '）', 0, $e);
                }
            }
        }
    }

    // ══════════════════════════════════════════════════════════════
    // 二、配置项三向同步
    // ══════════════════════════════════════════════════════════════

    /**
     * 以 manifest.json 为基准同步配置组与配置项
     *
     * 三向同步语义：
     * - manifest 有 + DB 无 → 新增（写入 manifest 中的 value 默认值）
     * - manifest 有 + DB 有 → 更新结构（group_id/name/type/tips/sort/status），保留 value
     * - manifest 无 + DB 有 → 删除（防止历史配置残留）
     */
    protected function seedDefaultConfigs(): void
    {
        $manifest = $this->readManifest();
        if ($manifest === null) {
            return;
        }

        $manifestCodes = [];

        foreach (($manifest['config_groups'] ?? []) as $groupIndex => $groupDef) {
            $group = ConfigGroup::updateOrCreate(
                ['code' => $this->buildGroupCode((string) $groupDef['name'])],
                [
                    'name' => (string) $groupDef['title'],
                    'app_id' => self::APP_ID,
                    'sort' => (int) $groupIndex,
                    'status' => 1,
                ]
            );

            foreach (($groupDef['items'] ?? []) as $index => $item) {
                $code = $this->buildItemCode((string) $item['name']);
                $manifestCodes[] = $code;

                $this->upsertConfigItem((int) $group->id, $item, $code, (int) $index);
            }
        }

        $this->cleanupOrphanItems($manifestCodes);
        $this->cleanupOrphanGroups();
    }

    /**
     * 创建或更新单个配置项
     *
     * @param int                 $groupId 所属配置组 ID（必须是真实 ID，写 0 会触发唯一索引冲突）
     * @param array<string,mixed> $item    manifest 中的配置项定义
     * @param string              $code    带应用前缀的完整 code
     * @param int                 $sort    排序值（取 manifest 中的数组下标）
     */
    protected function upsertConfigItem(int $groupId, array $item, string $code, int $sort): void
    {
        $existing = ConfigItem::where('code', $code)->first();

        if ($existing !== null) {
            // 已存在：只同步结构，绝不覆盖用户在后台设置页保存的 value
            $existing->update([
                'group_id' => $groupId,
                'name' => (string) $item['title'],
                'type' => (string) ($item['type'] ?? 'text'),
                'tips' => (string) ($item['tips'] ?? ''),
                'sort' => $sort,
                'status' => 1,
            ]);

            return;
        }

        ConfigItem::create([
            'code' => $code,
            'group_id' => $groupId,
            'name' => (string) $item['title'],
            'type' => (string) ($item['type'] ?? 'text'),
            'value' => (string) ($item['value'] ?? ''),
            'tips' => (string) ($item['tips'] ?? ''),
            'sort' => $sort,
            'status' => 1,
        ]);
    }

    /**
     * 清理 manifest 中已移除的配置项
     *
     * @param array<int,string> $manifestCodes manifest 中当前保留的全部配置项 code
     */
    protected function cleanupOrphanItems(array $manifestCodes): void
    {
        ConfigItem::where('code', 'like', 'app_' . $this->normalizedAppId() . '_%')
            ->whereNotIn('code', $manifestCodes)
            ->delete();
    }

    /**
     * 清理无配置项的空配置组
     */
    protected function cleanupOrphanGroups(): void
    {
        ConfigGroup::where('app_id', self::APP_ID)
            ->whereDoesntHave('items')
            ->delete();
    }

    /**
     * 卸载时全量清理本应用配置
     */
    protected function removeConfigs(): void
    {
        $groupIds = ConfigGroup::where('app_id', self::APP_ID)->pluck('id')->all();

        if (! empty($groupIds)) {
            ConfigItem::whereIn('group_id', $groupIds)->delete();
        }

        // 兜底：按 code 前缀再清一次，防止历史数据 group_id 丢失
        ConfigItem::where('code', 'like', 'app_' . $this->normalizedAppId() . '_%')->delete();

        ConfigGroup::where('app_id', self::APP_ID)->delete();
    }

    // ══════════════════════════════════════════════════════════════
    // 三、辅助方法
    // ══════════════════════════════════════════════════════════════

    /**
     * 读取 manifest.json
     */
    protected function readManifest(): ?array
    {
        $path = __DIR__ . '/manifest.json';

        if (! file_exists($path)) {
            Log::error(self::LOG_TAG . 'manifest.json 不存在', ['path' => $path]);

            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        if (! is_array($decoded)) {
            Log::error(self::LOG_TAG . 'manifest.json 解析失败', ['path' => $path]);

            return null;
        }

        return $decoded;
    }

    /**
     * 应用 ID 的下划线形式（点号替换为下划线）
     *
     * @return string 如 cmspro_dormitory
     */
    protected function normalizedAppId(): string
    {
        return str_replace('.', '_', self::APP_ID);
    }

    /**
     * 构建配置组 code
     */
    protected function buildGroupCode(string $groupName): string
    {
        return 'app_' . $this->normalizedAppId() . '_' . $groupName;
    }

    /**
     * 构建配置项 code
     */
    protected function buildItemCode(string $itemName): string
    {
        return 'app_' . $this->normalizedAppId() . '_' . $itemName;
    }

    /**
     * 清理本应用的运行时配置缓存
     */
    protected function clearAppCache(): void
    {
        foreach (self::CONFIG_KEYS as $key) {
            try {
                Cache::forget('cmspro_dormitory:config:' . $key);
            } catch (\Throwable $e) {
                Log::warning(self::LOG_TAG . '清理运行时缓存失败', ['key' => $key, 'error' => $e->getMessage()]);
            }
        }
    }
}