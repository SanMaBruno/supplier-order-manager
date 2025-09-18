<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\PedidoService;
use Throwable;

final class OrderController
{
    public function __construct(private PedidoService $service) {}

    private function json($data, int $code = 200): void
    {
        http_response_code($code);
        echo json_encode($data);
    }

    private function readJsonBody(): array
    {
        $raw = file_get_contents('php://input') ?: '';
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    public function index(): void
    {
        $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 100;
        $offset = isset($_GET['offset']) ? max(0, (int)$_GET['offset']) : 0;
        $rows = $this->service->listar($limit, $offset, isset($_GET['provider_id']) ? (int)$_GET['provider_id'] : null);
        $this->json(array_map(fn($m) => $m->toArray(), $rows));
    }

    public function show(int $id): void
    {
    $m = $this->service->obtener($id);
        if (!$m) { $this->json(['error' => 'Not Found'], 404); return; }
        $this->json($m->toArray());
    }

    public function store(): void
    {
        $input = $this->readJsonBody();
        try {
            $model = $this->service->crear($input);
            $out = $model->toArray();
            $this->json($out, 201);
        } catch (Throwable $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function update(int $id): void
    {
        $input = $this->readJsonBody();
        try {
            $ok = $this->service->actualizar($id, $input);
            if (!$ok) { $this->json(['error' => 'Not Modified'], 304); return; }
            $this->json(['updated' => true]);
        } catch (Throwable $e) {
            $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function destroy(int $id): void
    {
        $ok = $this->service->eliminar($id);
        $this->json(['deleted' => $ok]);
    }
}
