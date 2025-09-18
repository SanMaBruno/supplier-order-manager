# Local Simple - Portable

Contenido:
- index.php (app)
- database.php (config DB mediante .env)
- .env.example (plantilla)
- database/schema.sql y database/dump.sql (si se pudo generar)
- Start Server.command / Stop Server.command (doble click en macOS)
- Import DB.command (importar dump.sql con MySQL CLI)
- macos/com.local-simple.phpserver.plist + Install as LaunchAgent.command (auto-arranque en login)

Uso rápido (macOS):
1) Edita .env (copia de .env.example) con tus credenciales MySQL.
2) Doble click a "Start Server.command" y abre http://localhost:8091/index.php
3) (Opcional) Doble click a "Import DB.command" para importar database/dump.sql en tu MySQL.

Mantener siempre levantado:
- Doble click a "Install as LaunchAgent.command" para instalar un servicio de usuario que inicia el servidor al iniciar sesión y lo mantiene activo (launchd).
