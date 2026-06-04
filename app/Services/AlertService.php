<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\AlertRepositoryInterface;
use App\Events\NewBoardAlertCreated;
use App\Models\Alert;
use Illuminate\Pagination\LengthAwarePaginator;

class AlertService
{
    public function __construct(
        private readonly AlertRepositoryInterface $alertRepository,
    ) {}

    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return $this->alertRepository->paginate($filters, $perPage);
    }

    public function create(array $data): Alert
    {
        $alert = $this->alertRepository->create($data);

        NewBoardAlertCreated::dispatch($alert->load('user'));

        return $alert->load('user');
    }

    public function update(Alert $alert, array $data): Alert
    {
        return $this->alertRepository->update($alert, $data);
    }

    public function delete(Alert $alert): bool
    {
        return $this->alertRepository->delete($alert);
    }
}
