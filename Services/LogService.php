<?php

namespace App\Apps\CmsproDormitory\Services;

use App\Apps\CmsproDormitory\Models\ChangeLog;
use App\Models\AdminUser;

/**
 * 变动日志服务
 *
 * 统一记录关键业务动作（入住、退宿、房态、物品出入库等）的摘要，
 * 操作人同时兼容后台会话（auth:admin）与开放 API（dormitory.auth）。
 */
class LogService
{
    /**
     * 分页查询变动日志
     *
     * @param array<string,mixed> $filters module/action/keyword/date_range（开始 ~ 结束）
     * @return array{total: int, list: array<int, array<string,mixed>>}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $query = ChangeLog::query();

        if (! empty($filters['module'])) {
            $query->where('module', (string) $filters['module']);
        }

        if (! empty($filters['action'])) {
            $query->where('action', (string) $filters['action']);
        }

        if (! empty($filters['keyword'])) {
            $kw = '%' . $filters['keyword'] . '%';
            $query->where(function ($q) use ($kw): void {
                $q->where('summary', 'like', $kw)->orWhere('operator_name', 'like', $kw);
            });
        }

        $range = $this->parseDateRange((string) ($filters['date_range'] ?? ''));
        if ($range !== null) {
            $query->where('create_time', '>=', $range[0] . ' 00:00:00')
                ->where('create_time', '<=', $range[1] . ' 23:59:59');
        }

        $total = (int) (clone $query)->count();

        $list = $query->orderBy('id', 'desc')
            ->forPage($page, $perPage)
            ->get()
            ->toArray();

        return ['total' => $total, 'list' => $list];
    }

    /**
     * 解析日期区间字符串（开始 ~ 结束）
     *
     * @return array{0: string, 1: string}|null 格式合法的 YYYY-MM-DD 区间，非法返回 null
     */
    protected function parseDateRange(string $raw): ?array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        $parts = preg_split('/\s*[~至]\s*/u', $raw);
        if (! is_array($parts) || count($parts) !== 2) {
            return null;
        }

        $start = trim($parts[0]);
        $end = trim($parts[1]);

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            return null;
        }

        return $start <= $end ? [$start, $end] : [$end, $start];
    }

    /**
     * 写入一条变动日志
     *
     * @param string $module   模块标识（见 ChangeLog::moduleOptions()）
     * @param string $action   动作标识（create/update/delete/checkin/checkout/stock_in 等）
     * @param int    $targetId 目标记录 ID
     * @param string $summary  变动摘要
     */
    public function record(string $module, string $action, int $targetId, string $summary): void
    {
        try {
            ChangeLog::create([
                'module' => $module,
                'action' => $action,
                'target_id' => $targetId,
                'summary' => mb_substr($summary, 0, 255),
                'operator_id' => $this->currentAdminId(),
                'operator_name' => $this->currentAdminName(),
            ]);
        } catch (\Throwable $e) {
            // 日志写入失败不影响主业务
        }
    }

    /**
     * 当前操作人管理员 ID
     */
    public function currentAdminId(): int
    {
        $admin = $this->currentAdmin();

        return $admin ? (int) $admin->id : 0;
    }

    /**
     * 当前操作人名称
     */
    public function currentAdminName(): string
    {
        $admin = $this->currentAdmin();

        if ($admin === null) {
            return '';
        }

        return (string) ($admin->name ?: $admin->username ?: '');
    }

    /**
     * 解析当前操作人（后台会话优先，其次开放 API 注入的管理员 ID）
     */
    protected function currentAdmin(): ?AdminUser
    {
        try {
            $admin = auth('admin')->user();
            if ($admin instanceof AdminUser) {
                return $admin;
            }
        } catch (\Throwable $e) {
            // 忽略认证守卫异常
        }

        $apiAdminId = (int) request()->attributes->get('dormitory_admin_id', 0);
        if ($apiAdminId > 0) {
            return AdminUser::find($apiAdminId);
        }

        return null;
    }
}