<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Proveedor;
use App\Contracts\ProveedorRepositoryInterface;
use PDO; use InvalidArgumentException; use RuntimeException;

final class ProveedorRepository implements ProveedorRepositoryInterface
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Crea el repositorio usando la conexión por defecto (config/database.php) */
    public static function fromDefaultConnection(): self
    {
        $config = dirname(__DIR__, 2) . '/config/database.php';
        if (!file_exists($config)) {
            throw new RuntimeException('config/database.php no encontrado');
        }
        require_once $config; // expone db_pdo()
        if (!function_exists('db_pdo')) {
            throw new RuntimeException('Función db_pdo() no disponible');
        }
        return new self(\db_pdo());
    }

    /** Lista proveedores con paginación simple */
    public function findAll(int $limit = 100, int $offset = 0): array
    {
        $limit = max(1, min(1000, $limit));
        $offset = max(0, $offset);
        $sql = "SELECT id_proveedor, nombre, contacto, vendedor, dia_pedido, credito, categoria, observaciones FROM proveedores ORDER BY id_proveedor DESC LIMIT $limit OFFSET $offset";
        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(fn(array $r) => Proveedor::fromArray($r), $rows);
    }

    /** Obtiene un proveedor por ID */
    public function findById(int $id): ?Proveedor
    {
        $stmt = $this->pdo->prepare('SELECT id_proveedor, nombre, contacto, vendedor, dia_pedido, credito, categoria, observaciones FROM proveedores WHERE id_proveedor = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Proveedor::fromArray($row) : null;
    }

    /** Inserta un proveedor y devuelve el nuevo ID */
    public function insert(Proveedor $p): int
    {
        $data = $p->toArray();
        unset($data['id_proveedor']);
        $sql = 'INSERT INTO proveedores (nombre, contacto, vendedor, dia_pedido, credito, categoria, observaciones)
                VALUES (:nombre, :contacto, :vendedor, :dia_pedido, :credito, :categoria, :observaciones)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':nombre', $data['nombre']);
        $stmt->bindValue(':contacto', $data['contacto']);
        $stmt->bindValue(':vendedor', $data['vendedor']);
        $stmt->bindValue(':dia_pedido', $data['dia_pedido']);
        $stmt->bindValue(':credito', (int)$data['credito'], PDO::PARAM_INT);
        $stmt->bindValue(':categoria', $data['categoria']);
        $stmt->bindValue(':observaciones', $data['observaciones']);
        $stmt->execute();
        return (int)$this->pdo->lastInsertId();
    }

    /** Actualiza un proveedor existente */
    public function update(Proveedor $p): bool
    {
        if ($p->idProveedor === null) {
            throw new InvalidArgumentException('idProveedor requerido para update');
        }
        $data = $p->toArray();
        $sql = 'UPDATE proveedores
                   SET nombre = :nombre,
                       contacto = :contacto,
                       vendedor = :vendedor,
                       dia_pedido = :dia_pedido,
                       credito = :credito,
                       categoria = :categoria,
                       observaciones = :observaciones
                 WHERE id_proveedor = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':nombre', $data['nombre']);
        $stmt->bindValue(':contacto', $data['contacto']);
        $stmt->bindValue(':vendedor', $data['vendedor']);
        $stmt->bindValue(':dia_pedido', $data['dia_pedido']);
        $stmt->bindValue(':credito', (int)$data['credito'], PDO::PARAM_INT);
        $stmt->bindValue(':categoria', $data['categoria']);
        $stmt->bindValue(':observaciones', $data['observaciones']);
        $stmt->bindValue(':id', (int)$p->idProveedor, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /** Elimina un proveedor por ID */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM proveedores WHERE id_proveedor = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }
}
