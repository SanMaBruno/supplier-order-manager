<?php
declare(strict_types=1);

namespace App\Services;

use App\Contracts\ProductoRepositoryInterface;
use App\Models\Producto;

final class ProductoService
{
    public function __construct(private ProductoRepositoryInterface $repo) {}
    /** @return Producto[] */
    public function listar(int $limit = 100, int $offset = 0): array { return $this->repo->findAll($limit, $offset); }
    public function obtener(int $id): ?Producto { return $this->repo->findById($id); }
    public function crear(array $data): Producto {
        $m = Producto::fromArray($data);
        if (trim($m->nombre) === '') { throw new \InvalidArgumentException('nombre es requerido'); }
        $id = $this->repo->insert($m); $m->idProducto = $id; return $m;
    }
    public function actualizar(int $id, array $data): bool {
        $m = Producto::fromArray($data); $m->idProducto = $id;
        if (trim($m->nombre) === '') { throw new \InvalidArgumentException('nombre es requerido'); }
        return $this->repo->update($m);
    }
    public function eliminar(int $id): bool { return $this->repo->delete($id); }
}
