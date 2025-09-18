<?php
declare(strict_types=1);

namespace App\Contracts;

use App\Models\Producto;

interface ProductoRepositoryInterface
{
    /** @return Producto[] */
    public function findAll(int $limit = 100, int $offset = 0): array;
    public function findById(int $id): ?Producto;
    public function insert(Producto $p): int;
    public function update(Producto $p): bool;
    public function delete(int $id): bool;
}
