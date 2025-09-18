# Simple Local Supplier Orders (no APIs)

This is a minimal, single-file PHP app to manage providers and orders locally using your existing MySQL database.

- No REST endpoints. Everything is standard PHP forms and server-side rendering.
- Reuses the project DB connection from `config/database.php`.
- Features:
  - Select/search a provider and see its products.
  - Set quantities and save an order (pedido + items).
  - Create a provider and optionally set its encargado.
  - Add products to a provider (paste lines like "Nombre | Cantidad"); can also create an order in one step.
  - Export the current order list as plain text.

## How to run

- Ensure your DB is up and the schema is created. If tables are missing, this app will attempt to create the `proveedor_productos` relation automatically. Use the existing `database/schema.sql` in the project to initialize.
- If needed, set environment variables or a `.env` in project root as used by `config/database.php`:
  - DB_DRIVER=mysql
  - DB_HOST=127.0.0.1
  - DB_PORT=3306
  - DB_DATABASE=abasto360
  - DB_USERNAME=root
  - DB_PASSWORD=yourpass

Quick run (built-in dev server):

```bash
php -S localhost:8093 -t local-simple
```

Then open http://localhost:8093 in your browser.

## Notes
- Uses Bootstrap via CDN.
- Keeps things simple: one page, a few forms, small amount of JS for filtering.
- Shares data with the main app since it uses the same database.
