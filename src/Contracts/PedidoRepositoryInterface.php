<?php
declare(strict_types=1);

namespace App\Contracts;

use App\Models\Pedido;

interface PedidoRepositoryInterface
{
    /** @return Pedido[] */
    public function findAll(int $limit = 100, int $offset = 0): array;
    /** @return Pedido[] */
    public function findByProviderId(int $providerId, int $limit = 100, int $offset = 0): array;
    public function findById(int $id): ?Pedido;
    public function insert(Pedido $p): int;
    public function update(Pedido $p): bool;
    public function delete(int $id): bool;
}
