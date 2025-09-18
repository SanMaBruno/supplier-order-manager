<?php
declare(strict_types=1);

namespace App\Contracts;

use App\Models\Proveedor;

interface ProveedorRepositoryInterface
{
    /** @return Proveedor[] */
    public function findAll(int $limit = 100, int $offset = 0): array;
    public function findById(int $id): ?Proveedor;
    public function insert(Proveedor $p): int;
    public function update(Proveedor $p): bool;
    public function delete(int $id): bool;
}
