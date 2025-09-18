<?php
declare(strict_types=1);

namespace App\Services;

use App\Contracts\ProveedorRepositoryInterface;
use App\Models\Proveedor;

final class ProveedorService
{
    public function __construct(private ProveedorRepositoryInterface $repo) {}

    /** @return Proveedor[] */
    public function listar(int $limit = 100, int $offset = 0): array { return $this->repo->findAll($limit, $offset); }
    public function obtener(int $id): ?Proveedor { return $this->repo->findById($id); }
    public function crear(array $data): Proveedor {
        $m = Proveedor::fromArray($data);
        if (trim($m->nombre) === '') { throw new \InvalidArgumentException('nombre es requerido'); }
        $id = $this->repo->insert($m); $m->idProveedor = $id; return $m;
    }
    public function actualizar(int $id, array $data): bool {
        $m = Proveedor::fromArray($data); $m->idProveedor = $id;
        if (trim($m->nombre) === '') { throw new \InvalidArgumentException('nombre es requerido'); }
        return $this->repo->update($m);
    }
    public function eliminar(int $id): bool { return $this->repo->delete($id); }
}
