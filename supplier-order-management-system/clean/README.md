# Clean package (standalone)

Este paquete "clean" es una versión autocontenida del sistema usando SQLite por defecto.

Incluye:
- `index.php`: Aplicación lista para usar.
- `config/database.php`: Conexión PDO que usa SQLite por defecto y crea el esquema si no existe.
- `data/app.sqlite`: Se crea automáticamente la primera vez que entras.
- `public/` no es necesario; todo es un solo archivo PHP con Bootstrap desde CDN.
- Semillas/demo mínimas automáticas si la BD está vacía.

## Cómo correr (macOS)

- Opción 1: usando PHP embebido

```
php -S localhost:8110 -t clean
```

Luego abre http://localhost:8110 en el navegador.

- Opción 2: doble clic en `start_server.sh` (si tiene permisos de ejecución): levanta en el puerto 8110.

## Cambiar a MySQL (opcional)

Edita `clean/.env` y cambia `DB_DRIVER=mysql` y completa credenciales. Asegúrate de tener el esquema creado (puedes usar `database/schema.sql` del proyecto original si quieres migrar a MySQL).
