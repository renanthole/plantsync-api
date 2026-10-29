<?php

namespace App\Http\Controllers\Api;

use App\Actions\CheckRecords\ProcessCheckInAction;
use App\Actions\CheckRecords\ProcessCheckOutAction;
use App\Actions\CheckRecords\ProcessManualAttendanceAction;
use App\Actions\CheckRecords\ProcessRetroactiveAttendanceAction;
use App\Contracts\Repositories\CheckRecordRepositoryInterface;
use App\Contracts\Repositories\ShiftRepositoryInterface;
use App\Enums\CheckType;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckRecords\StoreCheckRecordRequest;
use App\Http\Requests\CheckRecords\StoreManualAttendanceRequest;
use App\Http\Requests\CheckRecords\StoreRetroactiveAttendanceRequest;
use App\Http\Resources\CheckRecordResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckRecordController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CheckRecordRepositoryInterface $checkRecordRepository,
        private readonly ShiftRepositoryInterface $shiftRepository,
        private readonly ProcessCheckInAction $processCheckInAction,
        private readonly ProcessCheckOutAction $processCheckOutAction,
        private readonly ProcessManualAttendanceAction $processManualAttendanceAction,
        private readonly ProcessRetroactiveAttendanceAction $processRetroactiveAttendanceAction,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->checkRecordRepository->paginate(
            $request->only(['collaborator_id', 'shift_id', 'type']),
            (int) $request->get('per_page', 20),
        );

        return $this->paginatedSuccess(CheckRecordResource::collection($paginator), $paginator);
    }

    public function store(StoreCheckRecordRequest $request): JsonResponse
    {
        // O horário do ponto ao vivo é sempre o do servidor: aceitar o do
        // aparelho permitiria lançar pontos em qualquer horário. Lançamentos
        // fora de hora seguem pelo fluxo retroativo, que tem regras próprias.
        $validated = $request->safe()->except(['face_image', 'checked_at']);

        $shift = $this->shiftRepository->findById($validated['shift_id']);

        if (! $shift || $shift->collaborator_id !== $request->user()->id) {
            return $this->error('Forbidden.', 403);
        }

        $data = array_merge($validated, [
            'collaborator_id' => $request->user()->id,
        ]);

        if ($request->hasFile('face_image')) {
            $userId = $request->user()->id;
            $data['face_image_path'] = $request->file('face_image')->store("faces/{$userId}", 'local');
        }

        $type = CheckType::from($data['type']);

        $record = match ($type) {
            CheckType::CheckIn => $this->processCheckInAction->execute($data),
            CheckType::CheckOut => $this->processCheckOutAction->execute($data),
        };

        return $this->created(new CheckRecordResource($record), 'Check record processed successfully');
    }

    public function byShift(Request $request, string $shiftId): JsonResponse
    {
        $shift = $this->shiftRepository->findById($shiftId);

        if (! $shift) {
            return $this->error('Shift not found', 404);
        }

        if (! $request->user()->isAdmin() && $shift->collaborator_id !== $request->user()->id) {
            return $this->error('Forbidden.', 403);
        }

        $records = $this->checkRecordRepository->forShift($shiftId);

        return $this->success(CheckRecordResource::collection($records));
    }

    /**
     * Registra presença manualmente (sem biometria) num plantão retroativo,
     * criando check-in e check-out de uma vez com uma justificativa obrigatória.
     */
    public function manualAttendance(string $id, StoreManualAttendanceRequest $request): JsonResponse
    {
        $shift = $this->shiftRepository->findById($id);

        if (! $shift) {
            return $this->error('Shift not found', 404);
        }

        [$checkIn, $checkOut] = $this->processManualAttendanceAction->execute(
            $shift,
            $request->validated(),
            $request->user()->id,
        );

        return $this->created([
            'check_in' => new CheckRecordResource($checkIn),
            'check_out' => new CheckRecordResource($checkOut),
        ], 'Manual attendance registered successfully');
    }

    /**
     * O próprio colaborador lança o ponto (check-in e/ou check-out) de um
     * plantão encerrado em que esqueceu de registrar, com justificativa —
     * a qualquer momento do mês vigente, sem passar da virada do mês em que o plantão termina.
     */
    public function retroactiveAttendance(string $id, StoreRetroactiveAttendanceRequest $request): JsonResponse
    {
        $shift = $this->shiftRepository->findById($id);

        if (! $shift) {
            return $this->error('Shift not found', 404);
        }

        if ($shift->collaborator_id !== $request->user()->id) {
            return $this->error('Forbidden.', 403);
        }

        [$checkIn, $checkOut] = $this->processRetroactiveAttendanceAction->execute(
            $shift,
            $request->validated(),
            $request->user(),
        );

        return $this->created([
            'check_in' => new CheckRecordResource($checkIn),
            'check_out' => new CheckRecordResource($checkOut),
        ], 'Retroactive attendance registered successfully');
    }
}
