<?php
declare(strict_types=1);

namespace App\Models;

final class Pedido
{
    public ?int $idPedido = null;
    public string $fecha = '';
    public int $idProveedor = 0;
    public ?string $estado = 'pendiente';
    public ?string $observaciones = null;

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->idPedido      = isset($row['id_pedido']) ? (int)$row['id_pedido'] : (isset($row['idPedido']) ? (int)$row['idPedido'] : null);
        $m->fecha         = (string)($row['fecha'] ?? $row['date'] ?? '');
        $m->idProveedor   = (int)($row['id_proveedor'] ?? $row['provider_id'] ?? 0);
        $m->estado        = isset($row['estado']) ? (string)$row['estado'] : ($row['status'] ?? 'pendiente');
        $m->observaciones = isset($row['observaciones']) ? (string)$row['observaciones'] : ($row['notes'] ?? null);
        return $m;
    }

    public function toArray(): array
    {
        return [
            'id_pedido' => $this->idPedido,
            'fecha' => $this->fecha,
            'id_proveedor' => $this->idProveedor,
            'estado' => $this->estado,
            'observaciones' => $this->observaciones,
        ];
    }
}
