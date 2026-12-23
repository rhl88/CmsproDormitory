<?php

namespace App\Apps\CmsproDormitory\Services;

use App\Apps\CmsproDormitory\Models\Checkin;
use App\Apps\CmsproDormitory\Models\FeeRecord;
use App\Apps\CmsproDormitory\Models\Resident;
use App\Apps\CmsproDormitory\Models\Room;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * 费用记录服务（押金 / 租金 / 水电 / 其他）
 */
class FeeService
{
    public function __construct(
        private readonly LogService $logService
    ) {
    }

    /**
     * 分页查询费用记录
     *
     * @param array<string,mixed> $filters keyword/type/status/resident_id/room_id
     * @return array{total: int, list: array<int, array<string,mixed>>}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $query = FeeRecord::query()->with(['resident', 'room.floor']);

        if (! empty($filters['keyword'])) {
            $kw = '%' . $filters['keyword'] . '%';
            $query->where(function ($q) use ($kw): void {
                $q->whereHas('resident', function ($rq) use ($kw): void {
                    $rq->where('name', 'like', $kw)->orWhere('phone', 'like', $kw);
                })->orWhere('period', 'like', $kw)->orWhere('remark', 'like', $kw);
            });
        }

        if (! empty($filters['type'])) {
            $query->where('type', (int) $filters['type']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', (int) $filters['status']);
        }

        if (! empty($filters['resident_id'])) {
            $query->where('resident_id', (int) $filters['resident_id']);
        }

        if (! empty($filters['room_id'])) {
            $query->where('room_id', (int) $filters['room_id']);
        }

        $total = (int) (clone $query)->count();

        $list = $query->orderBy('id', 'desc')
            ->forPage($page, $perPage)
            ->get()
            ->toArray();

        return ['total' => $total, 'list' => $list];
    }

    /**
     * @throws ModelNotFoundException
     */
    public function find(int $id): FeeRecord
    {
        return FeeRecord::with(['resident', 'room.floor', 'checkin'])->findOrFail($id);
    }

    /**
     * 新增费用记录
     *
     * 关联入住记录时自动补全人员与房间；未关联时须能定位人员/房间。
     *
     * @param array<string,mixed> $data
     */
    public function create(array $data): FeeRecord
    {
        $checkinId = (int) ($data['checkin_id'] ?? 0);
        $residentId = (int) ($data['resident_id'] ?? 0);
        $roomId = (int) ($data['room_id'] ?? 0);

        if ($checkinId > 0) {
            $checkin = Checkin::find($checkinId);
            if ($checkin === null) {
                throw new \InvalidArgumentException('关联的入住记录不存在');
            }
            $residentId = (int) $checkin->resident_id;
            $roomId = (int) $checkin->room_id;
        }

        if ($residentId <= 0 || ! Resident::where('id', $residentId)->exists()) {
            throw new \InvalidArgumentException('请选择入住人员或关联入住记录');
        }

        if ($roomId > 0 && ! Room::where('id', $roomId)->exists()) {
            throw new \InvalidArgumentException('关联的房间不存在');
        }

        $amount = (float) ($data['amount'] ?? 0);
        if ($amount < 0) {
            throw new \InvalidArgumentException('金额不能为负数');
        }

        $fee = FeeRecord::create([
            'checkin_id' => $checkinId,
            'resident_id' => $residentId,
            'room_id' => $roomId,
            'type' => (int) ($data['type'] ?? FeeRecord::TYPE_RENT),
            'amount' => $amount,
            'period' => $data['period'] ?? null,
            'due_date' => ! empty($data['due_date']) ? $data['due_date'] : null,
            'paid_date' => ! empty($data['paid_date']) ? $data['paid_date'] : null,
            'status' => (int) ($data['status'] ?? FeeRecord::STATUS_UNPAID),
            'remark' => $data['remark'] ?? null,
            'create_by' => $this->logService->currentAdminId(),
        ]);

        $this->logService->record('fee', 'create', (int) $fee->id, '新增费用记录：' . $fee->typeName() . ' ' . $fee->amount . ' 元');

        return $this->find((int) $fee->id);
    }

    /**
     * 编辑费用记录
     *
     * @param array<string,mixed> $data
     * @throws ModelNotFoundException
     */
    public function update(int $id, array $data): FeeRecord
    {
        $fee = FeeRecord::findOrFail($id);

        $checkinId = array_key_exists('checkin_id', $data) ? (int) $data['checkin_id'] : (int) $fee->checkin_id;
        $residentId = (int) $fee->resident_id;
        $roomId = array_key_exists('room_id', $data) ? (int) $data['room_id'] : (int) $fee->room_id;

        if ($checkinId > 0) {
            $checkin = Checkin::find($checkinId);
            if ($checkin === null) {
                throw new \InvalidArgumentException('关联的入住记录不存在');
            }
            $residentId = (int) $checkin->resident_id;
            $roomId = (int) $checkin->room_id;
        }

        $amount = isset($data['amount']) ? (float) $data['amount'] : (float) $fee->amount;
        if ($amount < 0) {
            throw new \InvalidArgumentException('金额不能为负数');
        }

        $fee->fill([
            'checkin_id' => $checkinId,
            'resident_id' => $residentId,
            'room_id' => $roomId,
            'type' => isset($data['type']) ? (int) $data['type'] : $fee->type,
            'amount' => $amount,
            'period' => array_key_exists('period', $data) ? $data['period'] : $fee->period,
            'due_date' => array_key_exists('due_date', $data) ? ($data['due_date'] ?: null) : $fee->due_date,
            'paid_date' => array_key_exists('paid_date', $data) ? ($data['paid_date'] ?: null) : $fee->paid_date,
            'status' => isset($data['status']) ? (int) $data['status'] : $fee->status,
            'remark' => array_key_exists('remark', $data) ? $data['remark'] : $fee->remark,
            'update_by' => $this->logService->currentAdminId(),
        ]);
        $fee->save();

        $this->logService->record('fee', 'update', (int) $fee->id, '编辑费用记录 #' . $fee->id . '（' . $fee->typeName() . ' ' . $fee->amount . ' 元）');

        return $this->find((int) $fee->id);
    }

    /**
     * 删除费用记录
     *
     * @throws ModelNotFoundException
     */
    public function delete(int $id): void
    {
        $fee = FeeRecord::findOrFail($id);
        $summary = '删除费用记录 #' . $fee->id . '（' . $fee->typeName() . ' ' . $fee->amount . ' 元）';
        $fee->delete();

        $this->logService->record('fee', 'delete', $id, $summary);
    }
}