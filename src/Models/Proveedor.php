<?php
declare(strict_types=1);

namespace App\Models;

final class Proveedor
{
    public ?int $idProveedor = null;
    public string $nombre = '';
    public ?string $contacto = null;
    public ?string $vendedor = null;
    public ?string $diaPedido = null;
    public bool $credito = false;
    public ?string $categoria = null;
    public ?string $observaciones = null;

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->idProveedor   = isset($row['id_proveedor']) ? (int)$row['id_proveedor'] : (isset($row['idProveedor']) ? (int)$row['idProveedor'] : null);
        $m->nombre        = (string)($row['nombre'] ?? $row['name'] ?? '');
        $m->contacto      = isset($row['contacto']) ? (string)$row['contacto'] : ($row['email'] ?? null);
        $m->vendedor      = isset($row['vendedor']) ? (string)$row['vendedor'] : ($row['manager'] ?? null);
        $m->diaPedido     = isset($row['dia_pedido']) ? (string)$row['dia_pedido'] : ($row['diaPedido'] ?? null);
        $m->credito       = isset($row['credito']) ? (bool)$row['credito'] : (bool)($row['credit'] ?? false);
        $m->categoria     = isset($row['categoria']) ? (string)$row['categoria'] : ($row['category'] ?? null);
        $m->observaciones = isset($row['observaciones']) ? (string)$row['observaciones'] : ($row['notes'] ?? null);
        return $m;
    }

    public function toArray(): array
    {
        return [
            'id_proveedor' => $this->idProveedor,
            'nombre' => $this->nombre,
            'contacto' => $this->contacto,
            'vendedor' => $this->vendedor,
            'dia_pedido' => $this->diaPedido,
            'credito' => $this->credito ? 1 : 0,
            'categoria' => $this->categoria,
            'observaciones' => $this->observaciones,
        ];
    }
}
