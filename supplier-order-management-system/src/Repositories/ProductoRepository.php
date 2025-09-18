<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Producto;
use App\Contracts\ProductoRepositoryInterface;
use PDO; use InvalidArgumentException; use RuntimeException;

final class ProductoRepository implements ProductoRepositoryInterface
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function fromDefaultConnection(): self
    {
        $config = dirname(__DIR__, 2) . '/config/database.php';
        if (!file_exists($config)) {
            throw new RuntimeException('config/database.php no encontrado');
        }
        require_once $config;
        if (!function_exists('db_pdo')) {
            throw new RuntimeException('Función db_pdo() no disponible');
        }
        return new self(\db_pdo());
    }

    public function findAll(int $limit = 100, int $offset = 0): array
    {
        $limit = max(1, min(1000, $limit));
        $offset = max(0, $offset);
        $sql = "SELECT id_producto, nombre, unidad, categoria FROM productos ORDER BY nombre ASC LIMIT $limit OFFSET $offset";
        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(fn(array $r) => Producto::fromArray($r), $rows);
    }

    public function findById(int $id): ?Producto
    {
        $stmt = $this->pdo->prepare('SELECT id_producto, nombre, unidad, categoria FROM productos WHERE id_producto = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Producto::fromArray($row) : null;
    }

    public function insert(Producto $p): int
    {
        $data = $p->toArray();
        unset($data['id_producto']);
        if (($data['nombre'] ?? '') === '') {
            throw new InvalidArgumentException('nombre es requerido');
        }
        $stmt = $this->pdo->prepare('INSERT INTO productos (nombre, unidad, categoria) VALUES (:nombre, :unidad, :categoria)');
        $stmt->bindValue(':nombre', $data['nombre']);
        $stmt->bindValue(':unidad', $data['unidad']);
        $stmt->bindValue(':categoria', $data['categoria']);
        $stmt->execute();
        return (int)$this->pdo->lastInsertId();
    }

    public function update(Producto $p): bool
    {
        if ($p->idProducto === null) {
            throw new InvalidArgumentException('idProducto requerido para update');
        }
        $data = $p->toArray();
        $stmt = $this->pdo->prepare('UPDATE productos SET nombre = :nombre, unidad = :unidad, categoria = :categoria WHERE id_producto = :id');
        $stmt->bindValue(':nombre', $data['nombre']);
        $stmt->bindValue(':unidad', $data['unidad']);
        $stmt->bindValue(':categoria', $data['categoria']);
        $stmt->bindValue(':id', (int)$p->idProducto, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM productos WHERE id_producto = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}
