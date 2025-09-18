<?php
declare(strict_types=1);

namespace App\Services;

use App\Contracts\PedidoRepositoryInterface;
use App\Models\Pedido;

final class PedidoService
{
    public function __construct(private PedidoRepositoryInterface $repo) {}
    /** @return Pedido[] */
    public function listar(int $limit = 100, int $offset = 0, ?int $providerId = null): array {
        if ($providerId !== null) { return $this->repo->findByProviderId($providerId, $limit, $offset); }
        return $this->repo->findAll($limit, $offset);
    }
    public function obtener(int $id): ?Pedido { return $this->repo->findById($id); }
    public function crear(array $data): Pedido {
        $m = Pedido::fromArray($data);
        if ($m->fecha === '' || $m->idProveedor <= 0) { throw new \InvalidArgumentException('fecha e id_proveedor son requeridos'); }
        $id = $this->repo->insert($m); $m->idPedido = $id; return $m;
    }
    public function actualizar(int $id, array $data): bool {
        $m = Pedido::fromArray($data); $m->idPedido = $id;
        if ($m->fecha === '' || $m->idProveedor <= 0) { throw new \InvalidArgumentException('fecha e id_proveedor son requeridos'); }
        return $this->repo->update($m);
    }
    public function eliminar(int $id): bool { return $this->repo->delete($id); }
}
