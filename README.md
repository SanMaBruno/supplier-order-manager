# Supplier Order Manager

Sistema completo para la gestión de proveedores, productos y pedidos. Incluye interfaz web interactiva (Bootstrap 5), endpoints API REST, exportaciones CSV y versión portable autocontenida con SQLite en `clean/` para ejecución inmediata sin dependencias externas.

---
## 🚀 Características Clave
- Gestión CRUD de proveedores, productos y pedidos
- Asociación proveedor ↔ productos con precios por proveedor
- Múltiples flujos de creación de pedidos (desde proveedor y vista general)
- Modales ricos: detalle de pedido, detalle de proveedor, armado rápido de pedidos, resumen por día/semana/mes
- Exportaciones CSV (pedidos individuales, rangos, consolidado)
- Filtros y agrupaciones por proveedor y fecha
- Seed automático (en modo SQLite) para pruebas instantáneas
- Arquitectura portable (SQLite) + opción de despliegue MySQL
- Scripts de arranque y empaquetado

---
## 🧱 Arquitectura
| Capa | Descripción |
| ---- | ----------- |
| `clean/` | Versión autocontenida: single-file app + DB SQLite + seed.
| `public/` | UI y endpoints simples (modo original MySQL / estructura inicial).
| `src/` | Estructura base para una futura modularización (Controllers, Models, Repositories).
| `config/` | Configuración de conexión (MySQL en modo original / SQLite en modo clean).
| `database/` | Esquema SQL y definición de tablas.
| `scripts/` | Migraciones, empaquetado, seeds, utilidades.

En la versión `clean/` se gestiona todo en un único `index.php` para máxima portabilidad. En la versión extendida (MySQL) se puede evolucionar hacia controladores separados.

---
## 📂 Estructura de Directorios (resumen)
```
.
├─ clean/                # Versión portable (SQLite + seed + UI completa)
├─ public/               # Archivos públicos originales
├─ src/                  # Base para lógica modular futura
├─ config/               # Config DB
├─ database/             # schema.sql y dumps
├─ scripts/              # migrate, seed, empaquetado
├─ tests/                # (placeholder para pruebas)
└─ vendor/               # Dependencias Composer (si se usa MySQL)
```

---
## ⚡ Quick Start (Opción A: Portable SQLite – Recomendado para probar)
```
cd clean
php -S localhost:8110
```
Abrir: http://localhost:8110

No necesitas instalar nada más. Al primer arranque se crea `data/app.sqlite` con datos demo.

### Quick Start (Opción B: Modo MySQL / API clásica)
```
composer install
cp .env.example .env
# Editar .env con credenciales MySQL
./scripts/migrate.sh
./start_server.sh
```
Abrir UI: http://localhost:8091

---
## 🔧 Variables de Entorno
| Variable | Descripción | Ejemplo |
|----------|-------------|---------|
| DB_DRIVER | `mysql` o `sqlite` | sqlite |
| DB_HOST | Host MySQL | 127.0.0.1 |
| DB_PORT | Puerto MySQL | 3306 |
| DB_NAME | Nombre BD | som_db |
| DB_USER | Usuario | root |
| DB_PASS | Password | secret |
| SQLITE_PATH | Ruta archivo SQLite | data/app.sqlite |

En modo `clean/` se infiere automáticamente `sqlite` si no hay `.env`.

---
## 🗄️ Modelo de Datos (tablas principales)
| Tabla | Rol | Campos clave |
|-------|-----|--------------|
| proveedores | Catálogo de proveedores | id, nombre, vendedor, dia_pedido, credito |
| productos | Catálogo global de productos | id, nombre, normalized_name |
| proveedor_productos | Relación y precios | id_proveedor, id_producto, precio_unitario |
| pedidos | Encabezado de pedidos | id, id_proveedor, fecha |
| pedido_items | Ítems de cada pedido | id_pedido, id_producto, cantidad, precio_unitario |
| compras (opcional) | Extensiones futuras | ... |

---
## 🌱 Seed / Datos Demo
SQLite (modo `clean/`) crea algunos proveedores y productos automáticamente si las tablas están vacías.
Para MySQL puedes ejecutar insert manual:
```sql
INSERT INTO proveedores (nombre, contacto, vendedor, dia_pedido, credito, categoria)
VALUES ('Acme', 'acme@example.com', 'Juan', 'Lunes', 1, 'Alimentos');
```

---
## 📡 Endpoints REST (modo MySQL / `public/`)
Base: `http://localhost:8091`

### Proveedores
```
GET    /providers
GET    /providers?id={id}
POST   /providers
PUT    /providers?id={id}
DELETE /providers?id={id}
```
### Pedidos
```
GET    /orders
GET    /orders?id={id}
GET    /orders?provider_id={id}
POST   /orders
PUT    /orders?id={id}
DELETE /orders?id={id}
```
Healthcheck: `GET /ping.php`

### Ejemplos cURL
```bash
# Crear proveedor
curl -X POST -d 'nombre=Acme&vendedor=Laura' http://localhost:8091/providers

# Listar pedidos de proveedor 2
curl http://localhost:8091/orders?provider_id=2
```

---
## 🖥️ UI (modo clean)
Funciones clave en un solo archivo: `clean/index.php`:
- Tabs para pedidos y proveedores
- Modales: pedido, proveedor, detalle pedido, resumen por rango
- Exportaciones CSV: pedidos, rangos, pedido individual
- Edición inline de nombres y precios

---
## 📤 Exportaciones CSV
Tipos soportados (según parámetros GET):
- `?export=all`
- `?export=range&start=YYYY-MM-DD&end=YYYY-MM-DD`
- `?export=order&id={pedido}`
- `?export=provider_range&prov_id=ID&mode=day|week|month&ref=YYYY-MM-DD`

---
## 🛠️ Scripts Útiles
| Script | Uso |
|--------|-----|
| `scripts/migrate.sh` | Crea/migra tablas MySQL según `database/schema.sql` |
| `clean/start_server.sh` | Levanta servidor en modo portable |
| `clean/stop_server.sh` | Detiene servidor portable |
| `scripts/seed_data.sql` | Semillas adicionales (ajustar según BD) |
| `scripts/package_portable.sh` | Empaquetar distribución portable (Unix) |

---
## 🔄 Flujo Desarrollo Recomendado
1. Probar funcionalidad rápida en `clean/`
2. Ajustar modelo / endpoints en modo MySQL si necesitas escala mayor
3. Extraer lógica del monolito (`clean/index.php`) a `src/` gradualmente
4. Añadir pruebas automáticas en `tests/`

---
## 🧪 Pruebas
Pendiente de ampliación. Sugerencias:
- Tests de repositorios (DB)
- Tests de endpoints (cURL / PHPUnit)
- Tests de normalización de nombres de productos

---
## 🐞 Troubleshooting
| Problema | Causa común | Solución |
|----------|-------------|----------|
| Error conexión DB | Credenciales inválidas | Revisar `.env` |
| No crea SQLite | Permisos carpeta | Verificar permisos de `clean/data/` |
| Export CSV vacío | Rango sin datos | Confirmar fechas válidas |
| Precios no guardan | Producto sin relación | Revisar asociación proveedor-producto |

---
## 🗺️ Roadmap (ideas)
- Autenticación básica / roles
- Reportes avanzados (márgenes, top productos)
- API tokenizada
- UI modular con framework JS ligero
- Soporte multi-moneda
- Tests automáticos completos

---
## 📄 Licencia
MIT. Libre para uso y modificación con atribución.

---
## 🤝 Contribuir
1. Fork & branch (`feature/nombre`)
2. Cambios + pruebas
3. Pull Request con descripción clara

---
## 📬 Contacto
Abre un issue o envía un mensaje si necesitas soporte o nuevas funcionalidades.