<?php
declare(strict_types=1);

namespace App\Models;

final class Producto
{
    public ?int $idProducto = null;
    public string $nombre = '';
    public ?string $unidad = null;
    public ?string $categoria = null;

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->idProducto = isset($row['id_producto']) ? (int)$row['id_producto'] : (isset($row['idProducto']) ? (int)$row['idProducto'] : null);
        $m->nombre     = (string)($row['nombre'] ?? $row['name'] ?? '');
        $m->unidad     = isset($row['unidad']) ? (string)$row['unidad'] : ($row['unit'] ?? null);
        $m->categoria  = isset($row['categoria']) ? (string)$row['categoria'] : ($row['category'] ?? null);
        return $m;
    }

    public function toArray(): array
    {
        return [
            'id_producto' => $this->idProducto,
            'nombre' => $this->nombre,
            'unidad' => $this->unidad,
            'categoria' => $this->categoria,
        ];
    }
}
