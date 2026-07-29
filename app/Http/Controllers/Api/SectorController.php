<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Repositories\SectorRepositoryInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sectors\StoreSectorRequest;
use App\Http\Requests\Sectors\UpdateSectorRequest;
use App\Http\Resources\SectorResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SectorController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly SectorRepositoryInterface $sectorRepository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->sectorRepository->paginate(
            $request->only(['is_active', 'search']),
            (int) $request->get('per_page', 50),
        );

        return $this->paginatedSuccess(SectorResource::collection($paginator), $paginator);
    }

    public function store(StoreSectorRequest $request): JsonResponse
    {
        $sector = $this->sectorRepository->create($request->validated());

        return $this->created(new SectorResource($sector), 'Sector created successfully');
    }

    public function update(UpdateSectorRequest $request, string $id): JsonResponse
    {
        $sector = $this->sectorRepository->findById($id);

        if (! $sector) {
            return $this->error('Sector not found', 404);
        }

        $sector = $this->sectorRepository->update($sector, $request->validated());

        return $this->success(new SectorResource($sector), 'Sector updated successfully');
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);

        $sector = $this->sectorRepository->findById($id);

        if (! $sector) {
            return $this->error('Sector not found', 404);
        }

        $sector = $this->sectorRepository->update($sector, ['is_active' => $request->boolean('is_active')]);

        return $this->success(new SectorResource($sector), 'Sector status updated');
    }
}
