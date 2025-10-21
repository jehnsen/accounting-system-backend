<?php

namespace App\Repositories\Contracts;

use App\Models\Business;
use Illuminate\Database\Eloquent\Collection;

interface BusinessRepositoryInterface
{
    public function getAllForUser(int $userId): Collection;

    public function findById(int $id): ?Business;

    public function create(array $data): Business;

    public function update(int $id, array $data): Business;

    public function delete(int $id): bool;

    public function attachUser(int $businessId, int $userId, string $role): void;

    public function isUserMember(int $businessId, int $userId): bool;
}
