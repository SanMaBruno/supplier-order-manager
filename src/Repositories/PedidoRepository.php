<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Pedido;
use App\Contracts\PedidoRepositoryInterface;
use PDO; use InvalidArgumentException; use RuntimeException;

final class PedidoRepository implements PedidoRepositoryInterface
{
    private PDO $pdo;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    public static function fromDefaultConnection(): self
    {
        $config = dirname(__DIR__, 2) . '/config/database.php';
        if (!file_exists($config)) throw new RuntimeException('config/database.php no encontrado');
        require_once $config; // db_pdo()
        if (!function_exists('db_pdo')) throw new RuntimeException('Función db_pdo() no disponible');
        return new self(\db_pdo());
    }

    public function findAll(int $limit = 100, int $offset = 0): array
    {
        $limit = max(1, min(1000, $limit));
        $offset = max(0, $offset);
        $sql = "SELECT id_pedido, fecha, id_proveedor, estado, observaciones FROM pedidos ORDER BY id_pedido DESC LIMIT $limit OFFSET $offset";
        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(fn(array $r) => Pedido::fromArray($r), $rows);
    }

    public function findByProviderId(int $providerId, int $limit = 100, int $offset = 0): array
    {
        $limit = max(1, min(1000, $limit));
        $offset = max(0, $offset);
        $stmt = $this->pdo->prepare('SELECT id_pedido, fecha, id_proveedor, estado, observaciones FROM pedidos WHERE id_proveedor = :pid ORDER BY id_pedido DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':pid', $providerId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(fn(array $r) => Pedido::fromArray($r), $rows);
    }

    public function findById(int $id): ?Pedido
    {
        $stmt = $this->pdo->prepare('SELECT id_pedido, fecha, id_proveedor, estado, observaciones FROM pedidos WHERE id_pedido = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Pedido::fromArray($row) : null;
    }

    public function insert(Pedido $p): int
    {
        $data = $p->toArray();
        unset($data['id_pedido']);
        if (($data['fecha'] ?? '') === '' || !isset($data['id_proveedor'])) {
            throw new InvalidArgumentException('fecha e id_proveedor son requeridos');
        }
        $stmt = $this->pdo->prepare('INSERT INTO pedidos (fecha, id_proveedor, estado, observaciones) VALUES (:fecha, :id_proveedor, :estado, :observaciones)');
        $stmt->bindValue(':fecha', $data['fecha']);
        $stmt->bindValue(':id_proveedor', (int)$data['id_proveedor'], PDO::PARAM_INT);
        $stmt->bindValue(':estado', $data['estado']);
        $stmt->bindValue(':observaciones', $data['observaciones']);
        $stmt->execute();
        return (int)$this->pdo->lastInsertId();
    }

    public function update(Pedido $p): bool
    {
        if ($p->idPedido === null) throw new InvalidArgumentException('idPedido requerido');
        $data = $p->toArray();
        $stmt = $this->pdo->prepare('UPDATE pedidos SET fecha = :fecha, id_proveedor = :id_proveedor, estado = :estado, observaciones = :observaciones WHERE id_pedido = :id');
        $stmt->bindValue(':fecha', $data['fecha']);
        $stmt->bindValue(':id_proveedor', (int)$data['id_proveedor'], PDO::PARAM_INT);
        $stmt->bindValue(':estado', $data['estado']);
        $stmt->bindValue(':observaciones', $data['observaciones']);
        $stmt->bindValue(':id', (int)$p->idPedido, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM pedidos WHERE id_pedido = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}
