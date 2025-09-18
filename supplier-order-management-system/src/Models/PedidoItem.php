<?php
declare(strict_types=1);

namespace App\Models;

final class PedidoItem
{
    public ?int $idItem = null;
    public int $idPedido = 0;
    public int $idProducto = 0;
    public float $cantidad = 0.0;
    public ?float $precioUnitario = null;
    public ?float $total = null; // generado por DB

    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->idItem         = isset($row['id_item']) ? (int)$row['id_item'] : (isset($row['idItem']) ? (int)$row['idItem'] : null);
        $m->idPedido       = (int)($row['id_pedido'] ?? $row['pedido_id'] ?? $row['idPedido'] ?? 0);
        $m->idProducto     = (int)($row['id_producto'] ?? $row['producto_id'] ?? $row['idProducto'] ?? 0);
        $m->cantidad       = isset($row['cantidad']) ? (float)$row['cantidad'] : (float)($row['qty'] ?? 0);
        $m->precioUnitario = isset($row['precio_unitario']) ? (float)$row['precio_unitario'] : (isset($row['precioUnitario']) ? (float)$row['precioUnitario'] : null);
        $m->total          = isset($row['total']) ? (float)$row['total'] : null;
        return $m;
    }

    public function toArray(): array
    {
        $arr = [
            'id_item' => $this->idItem,
            'id_pedido' => $this->idPedido,
            'id_producto' => $this->idProducto,
            'cantidad' => $this->cantidad,
            'precio_unitario' => $this->precioUnitario,
        ];
        // No forzar 'total' ya que es columna generada; incluir solo si se tiene valor (lectura)
        if ($this->total !== null) { $arr['total'] = $this->total; }
        return $arr;
    }
}
