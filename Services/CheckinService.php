<?php

namespace App\Apps\CmsproDormitory\Services;

use App\Apps\CmsproDormitory\Models\Checkin;
use App\Apps\CmsproDormitory\Models\Resident;
use App\Apps\CmsproDormitory\Models\Room;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * 入住登记服务（办理入住 / 退宿 / 换房统计联动）
 */
class CheckinService
{
    public function __construct(
        private readonly RoomService $roomService,
        private readonly LogService $logService
    ) {
    }

    /**
     * 分页查询入住记录
     *
     * @param array<string,mixed> $filters keyword/room_id/floor_id/status/deposit_status
     * @return array{total: int, list: array<int, array<string,mixed>>}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $query = Checkin::query()->with(['resident', 'room.floor', 'room.roomType']);

        if (! empty($filters['keyword'])) {
            $kw = '%' . $filters['keyword'] . '%';
            $query->where(function ($q) use ($kw): void {
                $q->whereHas('resident', function ($rq) use ($kw): void {
                    $rq->where('name', 'like', $kw)->orWhere('phone', 'like', $kw);
                })->orWhereHas('room', function ($rq) use ($kw): void {
                    $rq->where('room_no', 'like', $kw);
                });
            });
        }

        if (! empty($filters['room_id'])) {
            $query->where('room_id', (int) $filters['room_id']);
        }

        if (! empty($filters['floor_id'])) {
            $query->whereHas('room', function ($rq) use ($filters): void {
                $rq->where('floor_id', (int) $filters['floor_id']);
            });
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', (int) $filters['status']);
        }

        if (isset($filters['deposit_status']) && $filters['deposit_status'] !== '') {
            $query->where('deposit_status', (int) $filters['deposit_status']);
        }

        $total = (int) (clone $query)->count();

        $list = $query->orderBy('status', 'asc')
            ->orderBy('id', 'desc')
            ->forPage($page, $perPage)
            ->get()
            ->toArray();

        return ['total' => $total, 'list' => $list];
    }

    /**
     * 入住记录下拉选项（默认仅返回在住记录，供费用记录关联）
     *
     * @return array<int, array<string,mixed>>
     */
    public function options(bool $livingOnly = true): array
    {
        $query = Checkin::with(['resident', 'room'])->orderBy('id', 'desc');

        if ($livingOnly) {
            $query->where('status', Checkin::STATUS_LIVING);
        }

        return $query->limit(300)->get()->map(function (Checkin $c): array {
            $name = $c->resident ? $c->resident->name : ('人员#' . $c->resident_id);
            $roomNo = $c->room ? $c->room->room_no : ('房间#' . $c->room_id);

            return [
                'id' => $c->id,
                'label' => $name . '（' . $roomNo . '）' . ($c->isLiving() ? '' : ' 已退宿'),
                'resident_id' => $c->resident_id,
                'room_id' => $c->room_id,
                'rent' => (string) $c->rent,
                'deposit' => (string) $c->deposit,
                'status' => $c->status,
            ];
        })->all();
    }

    /**
     * @throws ModelNotFoundException
     */
    public function find(int $id): Checkin
    {
        return Checkin::with(['resident', 'room.floor', 'room.roomType'])->findOrFail($id);
    }

    /**
     * 办理入住
     *
     * 校验：人员存在且正常、无在住记录；房间存在、非维修/停用、未满员、性别限制匹配。
     *
     * @param array<string,mixed> $data
     */
    public function create(array $data): Checkin
    {
        $resident = Resident::find((int) ($data['resident_id'] ?? 0));
        if ($resident === null) {
            throw new \InvalidArgumentException('入住人员不存在');
        }

        if ((int) $resident->status !== Resident::STATUS_NORMAL) {
            throw new \InvalidArgumentException('该人员状态为停用，无法办理入住');
        }

        $alreadyLiving = Checkin::where('resident_id', $resident->id)
            ->where('status', Checkin::STATUS_LIVING)
            ->exists();
        if ($alreadyLiving) {
            throw new \InvalidArgumentException($resident->name . ' 已有在住记录，请先办理退宿');
        }

        $room = Room::find((int) ($data['room_id'] ?? 0));
        if ($room === null) {
            throw new \InvalidArgumentException('入住房间不存在');
        }

        if (in_array((int) $room->status, [Room::STATUS_REPAIR, Room::STATUS_DISABLED], true)) {
            throw new \InvalidArgumentException('房间 ' . $room->room_no . ' 当前为' . $room->statusName() . '状态，不可办理入住');
        }

        $occupied = Checkin::where('room_id', $room->id)
            ->where('status', Checkin::STATUS_LIVING)
            ->count();
        if ($occupied >= (int) $room->capacity) {
            throw new \InvalidArgumentException('房间 ' . $room->room_no . ' 已住满（' . $room->capacity . ' 人）');
        }

        if ((int) $room->gender !== Room::GENDER_ANY
            && (int) $resident->gender !== Resident::GENDER_UNKNOWN
            && (int) $resident->gender !== (int) $room->gender) {
            throw new \InvalidArgumentException('人员性别与房间性别限制（' . $room->genderName() . '）不符');
        }

        $checkinDate = (string) ($data['checkin_date'] ?? date('Y-m-d'));

        $checkin = DB::transaction(function () use ($data, $room, $resident, $checkinDate): Checkin {
            $checkin = Checkin::create([
                'resident_id' => $resident->id,
                'room_id' => $room->id,
                'bed_no' => $data['bed_no'] ?? null,
                'checkin_date' => $checkinDate,
                'expected_checkout_date' => ! empty($data['expected_checkout_date']) ? $data['expected_checkout_date'] : null,
                'checkout_date' => null,
                'status' => Checkin::STATUS_LIVING,
                'rent' => (float) ($data['rent'] ?? $room->rent),
                'deposit' => (float) ($data['deposit'] ?? $room->deposit),
                'deposit_status' => (int) ($data['deposit_status'] ?? Checkin::DEPOSIT_UNPAID),
                'remark' => $data['remark'] ?? null,
                'create_by' => $this->logService->currentAdminId(),
            ]);

            $this->roomService->refreshOccupancy((int) $room->id);

            $this->logService->record(
                'checkin',
                'checkin',
                (int) $checkin->id,
                $resident->name . ' 入住 ' . $room->room_no . ' 房间（' . $checkinDate . '）'
            );

            return $checkin;
        });

        return $this->find((int) $checkin->id);
    }

    /**
     * 编辑入住记录（不修改入住人员与房间，换房请退宿后重新登记）
     *
     * @param array<string,mixed> $data
     * @throws ModelNotFoundException
     */
    public function update(int $id, array $data): Checkin
    {
        $checkin = Checkin::findOrFail($id);

        $checkin->fill([
            'bed_no' => array_key_exists('bed_no', $data) ? $data['bed_no'] : $checkin->bed_no,
            'checkin_date' => ! empty($data['checkin_date']) ? $data['checkin_date'] : $checkin->checkin_date,
            'expected_checkout_date' => array_key_exists('expected_checkout_date', $data)
                ? ($data['expected_checkout_date'] ?: null)
                : $checkin->expected_checkout_date,
            'rent' => isset($data['rent']) ? (float) $data['rent'] : $checkin->rent,
            'deposit' => isset($data['deposit']) ? (float) $data['deposit'] : $checkin->deposit,
            'deposit_status' => isset($data['deposit_status']) ? (int) $data['deposit_status'] : $checkin->deposit_status,
            'remark' => array_key_exists('remark', $data) ? $data['remark'] : $checkin->remark,
            'update_by' => $this->logService->currentAdminId(),
        ]);
        $checkin->save();

        $this->logService->record('checkin', 'update', (int) $checkin->id, '编辑入住记录 #' . $checkin->id);

        return $this->find((int) $checkin->id);
    }

    /**
     * 办理退宿
     *
     * @param array<string,mixed> $data checkout_date/deposit_status/remark
     * @throws ModelNotFoundException
     * @throws \InvalidArgumentException
     */
    public function checkout(int $id, array $data = []): Checkin
    {
        $checkin = Checkin::with(['resident', 'room'])->find($id);
        if ($checkin === null) {
            throw new ModelNotFoundException('入住记录不存在');
        }

        if (! $checkin->isLiving()) {
            throw new \InvalidArgumentException('该记录已办理退宿');
        }

        $checkoutDate = (string) (! empty($data['checkout_date']) ? $data['checkout_date'] : date('Y-m-d'));

        DB::transaction(function () use ($checkin, $data, $checkoutDate): void {
            $checkin->status = Checkin::STATUS_CHECKED_OUT;
            $checkin->checkout_date = $checkoutDate;
            if (isset($data['deposit_status']) && $data['deposit_status'] !== '') {
                $checkin->deposit_status = (int) $data['deposit_status'];
            }
            if (array_key_exists('remark', $data)) {
                $checkin->remark = $data['remark'];
            }
            $checkin->update_by = $this->logService->currentAdminId();
            $checkin->save();

            $this->roomService->refreshOccupancy((int) $checkin->room_id);

            $name = $checkin->resident ? $checkin->resident->name : ('人员#' . $checkin->resident_id);
            $roomNo = $checkin->room ? $checkin->room->room_no : ('房间#' . $checkin->room_id);
            $this->logService->record(
                'checkin',
                'checkout',
                (int) $checkin->id,
                $name . ' 从 ' . $roomNo . ' 房间退宿（' . $checkoutDate . '）'
            );
        });

        return $this->find($id);
    }

    /**
     * 删除入住记录（若为在住记录同步刷新房间人数）
     *
     * @throws ModelNotFoundException
     */
    public function delete(int $id): void
    {
        $checkin = Checkin::findOrFail($id);
        $roomId = (int) $checkin->room_id;

        DB::transaction(function () use ($checkin, $roomId): void {
            $checkin->delete();
            $this->roomService->refreshOccupancy($roomId);
            $this->logService->record('checkin', 'delete', (int) $checkin->id, '删除入住记录 #' . $checkin->id);
        });
    }

    /**
     * 房间当前在住记录（含人员信息）
     *
     * @return array<int, array<string,mixed>>
     */
    public function livingByRoom(int $roomId): array
    {
        return Checkin::with(['resident'])
            ->where('room_id', $roomId)
            ->where('status', Checkin::STATUS_LIVING)
            ->orderBy('id', 'asc')
            ->get()
            ->toArray();
    }
}