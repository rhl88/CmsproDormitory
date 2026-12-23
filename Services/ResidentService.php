<?php

namespace App\Apps\CmsproDormitory\Services;

use App\Apps\CmsproDormitory\Models\Checkin;
use App\Apps\CmsproDormitory\Models\Resident;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * 入住人员资料服务
 */
class ResidentService
{
    public function __construct(
        private readonly LogService $logService
    ) {
    }

    /**
     * 分页查询人员列表（附带当前在住房间信息）
     *
     * @param array<string,mixed> $filters keyword/status/in_room
     * @return array{total: int, list: array<int, array<string,mixed>>}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $query = Resident::query()->with(['activeCheckin.room.floor']);

        if (! empty($filters['keyword'])) {
            $kw = '%' . $filters['keyword'] . '%';
            $query->where(function ($q) use ($kw): void {
                $q->where('name', 'like', $kw)
                    ->orWhere('phone', 'like', $kw)
                    ->orWhere('id_card', 'like', $kw)
                    ->orWhere('org', 'like', $kw);
            });
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', (int) $filters['status']);
        }

        if (isset($filters['in_room']) && $filters['in_room'] !== '') {
            if ((int) $filters['in_room'] === 1) {
                $query->whereHas('activeCheckin');
            } else {
                $query->whereDoesntHave('activeCheckin');
            }
        }

        $total = (int) (clone $query)->count();

        $list = $query->orderBy('id', 'desc')
            ->forPage($page, $perPage)
            ->get()
            ->map(function (Resident $resident): array {
                $data = $resident->toArray();
                $data['in_room'] = $resident->activeCheckin !== null ? 1 : 0;
                $data['room_name'] = '';
                if ($resident->activeCheckin && $resident->activeCheckin->room) {
                    $room = $resident->activeCheckin->room;
                    $floorName = $room->floor ? $room->floor->fullName() . ' ' : '';
                    $data['room_name'] = $floorName . $room->room_no;
                }

                return $data;
            })
            ->all();

        return ['total' => $total, 'list' => $list];
    }

    /**
     * 人员下拉选项（仅返回状态正常的人员）
     *
     * @return array<int, array<string,mixed>>
     */
    public function options(): array
    {
        return Resident::where('status', Resident::STATUS_NORMAL)
            ->orderBy('id', 'desc')
            ->get()
            ->map(fn (Resident $r): array => [
                'id' => $r->id,
                'label' => $r->name . ($r->phone ? '（' . $r->phone . '）' : ''),
                'name' => $r->name,
                'gender' => $r->gender,
                'gender_name' => $r->genderName(),
                'phone' => $r->phone,
            ])
            ->all();
    }

    /**
     * @throws ModelNotFoundException
     */
    public function find(int $id): Resident
    {
        return Resident::with(['activeCheckin.room.floor'])->findOrFail($id);
    }

    /**
     * 新增人员
     *
     * @param array<string,mixed> $data
     */
    public function create(array $data): Resident
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('姓名不能为空');
        }

        $resident = Resident::create([
            'name' => $name,
            'gender' => (int) ($data['gender'] ?? Resident::GENDER_UNKNOWN),
            'phone' => $data['phone'] ?? null,
            'id_card' => $data['id_card'] ?? null,
            'org' => $data['org'] ?? null,
            'emergency_contact' => $data['emergency_contact'] ?? null,
            'emergency_phone' => $data['emergency_phone'] ?? null,
            'remark' => $data['remark'] ?? null,
            'status' => (int) ($data['status'] ?? Resident::STATUS_NORMAL) ? Resident::STATUS_NORMAL : Resident::STATUS_DISABLED,
            'create_by' => $this->logService->currentAdminId(),
        ]);

        $this->logService->record('resident', 'create', (int) $resident->id, '新增人员资料：' . $resident->name);

        return $resident;
    }

    /**
     * 编辑人员
     *
     * @param array<string,mixed> $data
     * @throws ModelNotFoundException
     */
    public function update(int $id, array $data): Resident
    {
        $resident = Resident::findOrFail($id);

        if (isset($data['name'])) {
            $name = trim((string) $data['name']);
            if ($name === '') {
                throw new \InvalidArgumentException('姓名不能为空');
            }
            $resident->name = $name;
        }

        $resident->fill([
            'gender' => isset($data['gender']) ? (int) $data['gender'] : $resident->gender,
            'phone' => array_key_exists('phone', $data) ? $data['phone'] : $resident->phone,
            'id_card' => array_key_exists('id_card', $data) ? $data['id_card'] : $resident->id_card,
            'org' => array_key_exists('org', $data) ? $data['org'] : $resident->org,
            'emergency_contact' => array_key_exists('emergency_contact', $data) ? $data['emergency_contact'] : $resident->emergency_contact,
            'emergency_phone' => array_key_exists('emergency_phone', $data) ? $data['emergency_phone'] : $resident->emergency_phone,
            'remark' => array_key_exists('remark', $data) ? $data['remark'] : $resident->remark,
            'status' => isset($data['status']) ? ((int) $data['status'] ? Resident::STATUS_NORMAL : Resident::STATUS_DISABLED) : $resident->status,
            'update_by' => $this->logService->currentAdminId(),
        ]);
        $resident->save();

        $this->logService->record('resident', 'update', (int) $resident->id, '编辑人员资料：' . $resident->name);

        return $resident;
    }

    /**
     * 删除人员（存在入住记录时拒绝）
     *
     * @throws ModelNotFoundException
     * @throws \InvalidArgumentException
     */
    public function delete(int $id): void
    {
        $resident = Resident::withCount(['checkins'])->findOrFail($id);

        if ((int) $resident->checkins_count > 0) {
            throw new \InvalidArgumentException('该人员存在入住记录，无法删除；可将其状态改为停用');
        }

        $name = $resident->name;
        $resident->delete();

        $this->logService->record('resident', 'delete', $id, '删除人员资料：' . $name);
    }

    /**
     * 是否当前在住
     */
    public function isLiving(int $residentId): bool
    {
        return Checkin::where('resident_id', $residentId)
            ->where('status', Checkin::STATUS_LIVING)
            ->exists();
    }
}