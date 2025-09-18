<?php
declare(strict_types=1);

namespace App\Models;

final class Compra
{
    public ?int $idCompra = null;
    public int $idProveedor = 0;
    public string $fecha = '';
    public ?float $montoTotal = null;
    public ?string $medioPago = null;
    public ?string $observaciones = null;

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->idCompra       = isset($row['id_compra']) ? (int)$row['id_compra'] : (isset($row['idCompra']) ? (int)$row['idCompra'] : null);
        $m->idProveedor    = (int)($row['id_proveedor'] ?? $row['provider_id'] ?? 0);
        $m->fecha          = (string)($row['fecha'] ?? $row['date'] ?? '');
        $m->montoTotal     = isset($row['monto_total']) ? (float)$row['monto_total'] : (isset($row['montoTotal']) ? (float)$row['montoTotal'] : null);
        $m->medioPago      = isset($row['medio_pago']) ? (string)$row['medio_pago'] : ($row['medioPago'] ?? $row['payment_method'] ?? null);
        $m->observaciones  = isset($row['observaciones']) ? (string)$row['observaciones'] : ($row['notes'] ?? null);
        return $m;
    }

    public function toArray(): array
    {
        return [
            'id_compra' => $this->idCompra,
            'id_proveedor' => $this->idProveedor,
            'fecha' => $this->fecha,
            'monto_total' => $this->montoTotal,
            'medio_pago' => $this->medioPago,
            'observaciones' => $this->observaciones,
        ];
    }
}
