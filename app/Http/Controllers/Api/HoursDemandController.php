<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\HoursDemand\StoreHoursDemandRequest;
use App\Http\Resources\HoursDemandResource;
use App\Models\HoursDemandItem;
use App\Services\HoursDemandService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HoursDemandController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly HoursDemandService $hoursDemandService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->hoursDemandService->paginate((int) $request->get('per_page', 20));

        return $this->paginatedSuccess(HoursDemandResource::collection($paginator), $paginator);
    }

    public function store(StoreHoursDemandRequest $request): JsonResponse
    {
        $item = $this->hoursDemandService->create($request->validated());

        return $this->created(new HoursDemandResource($item), 'Hours demand item created');
    }

    public function update(StoreHoursDemandRequest $request, string $id): JsonResponse
    {
        $item = HoursDemandItem::find($id);

        if (! $item) {
            return $this->error('Hours demand item not found', 404);
        }

        $item = $this->hoursDemandService->update($item, $request->validated());

        return $this->success(new HoursDemandResource($item), 'Hours demand item updated');
    }

    public function destroy(string $id): JsonResponse
    {
        $item = HoursDemandItem::find($id);

        if (! $item) {
            return $this->error('Hours demand item not found', 404);
        }

        $this->hoursDemandService->delete($item);

        return $this->success(null, 'Hours demand item deleted');
    }

    public function calculate(): JsonResponse
    {
        $result = $this->hoursDemandService->calculate();

        return $this->success([
            'items'               => HoursDemandResource::collection($result['items']),
            'total_monthly_hours' => $result['total_monthly_hours'],
            'total_weekly_hours'  => $result['total_weekly_hours'],
        ]);
    }
}
