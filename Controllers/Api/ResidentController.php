<?php

namespace App\Apps\CmsproDormitory\Controllers\Api;

use App\Apps\CmsproDormitory\Services\ResidentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 开放 API · 入住人员资料查询
 */
class ResidentController extends BaseApiController
{
    public function __construct(
        private readonly ResidentService $residentService
    ) {
    }

    /**
     * GET /api/dormitory/residents
     */
    public function index(Request $request): JsonResponse
    {
        [$page, $perPage] = $this->pageParams($request);

        $result = $this->residentService->paginate([
            'keyword' => trim((string) $request->input('keyword', '')),
            'status' => $request->input('status', ''),
            'in_room' => $request->input('in_room', ''),
        ], $page, $perPage);

        return $this->ok([
            'items' => $result['list'],
            'total' => (int) $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }

    /**
     * POST /api/dormitory/residents 快速新增人员（供 H5 办理入住时现场登记）
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'gender' => ['nullable', 'integer', 'in:0,1,2'],
            'phone' => ['nullable', 'string', 'max:30'],
            'id_card' => ['nullable', 'string', 'max:30'],
            'org' => ['nullable', 'string', 'max:100'],
            'emergency_contact' => ['nullable', 'string', 'max:50'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
            'remark' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => '请填写姓名',
            'name.max' => '姓名不能超过 50 个字符',
            'gender.in' => '性别取值不合法',
        ]);

        return $this->handle(function () use ($validated): JsonResponse {
            $resident = $this->residentService->create($validated);

            return $this->ok($resident->toArray(), '人员资料已保存');
        }, '开放 API 新增人员异常');
    }

    /**
     * GET /api/dormitory/residents/{id}
     */
    public function show($id): JsonResponse
    {
        $id = (int) $id;
        return $this->handle(function () use ($id): JsonResponse {
            return $this->ok($this->residentService->find($id)->toArray());
        }, '开放 API 人员详情异常');
    }
}