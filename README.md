# Unito Ventas

Plataforma modular de reportes BI en tienda (**100% LAN / sin conexión a Internet**), construida como monolito todo-en-uno con **Laravel 13 + Inertia.js + Vue 3 + TypeScript + Tailwind CSS + Apache ECharts**.

## Stack técnico

- **Backend:** PHP 8.3+ · Laravel 13 · Inertia Laravel · Ziggy · Larastan
- **Frontend:** Vue 3.5 (Composition API) · TypeScript · Pinia · Tailwind CSS · Vite
- **Visualización offline:** Apache ECharts (`echarts` + `vue-echarts`) · `lucide-vue-next` · `@fontsource/inter` · `html-to-image`
- **Conexiones de datos LAN:**
  - `sqlite`: caché local y catálogo `Información_Manual_Usuario`
  - `sqlsrv_tienda`: SQL Server local de tienda (`DBINFOSAP_LANO1`)
  - `sqlsrv_central`: SQL Server central (`172.16.0.132` / `DBMSTR`)
  - `mysql_central`: MySQL central (`172.16.0.134` / `lanumerouno`)

## Requisitos

- PHP `8.3+` (con extensiones `pdo_sqlite`, `pdo_mysql`, `pdo_sqlsrv` / `sqlsrv`)
- Composer `2.x`
- Node.js `20+` y npm (solo para compilar assets en desarrollo/CI; en servidores de tienda solo se despliega `public/build`)

## Configuración rápida (local sin Docker)

```bash
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan reports:sync
npm run build
```

Configura en `.env` el identificador de tienda (`STORE_BASE_CODE`, `STORE_NAME`) y las credenciales de las conexiones `DB_TIENDA_*`, `DB_CENTRAL_SQLSRV_*` y `DB_CENTRAL_MYSQL_*`.

## Docker

Al levantar el contenedor, el entrypoint hace automáticamente:

1. Crear SQLite si no existe (`touch` del archivo de `DB_DATABASE`)
2. `php artisan migrate --force`
3. `php artisan db:seed --force` (admin / coordinador, roles, catálogo)
4. `php artisan reports:sync` (venta LAN + ppto central → SQLite; si falla alguno, el contenedor **sigue** y conserva snapshots previos)
5. Servicio `unito_ventas_scheduler` con `schedule:work`: venta **diario 06:00**; ppto **días 1–3 06:00** (PPTOXBASE se carga a fin de mes)

```bash
# Desarrollo (código montado + Xdebug)
echo 'COMPOSE_FILE=compose.yml:compose.dev.yml' >> .env
# Asegura APP_KEY y credenciales LAN en .env
docker compose up -d --build
# App: http://127.0.0.1:8088  (UNITO_VENTAS_HTTP_PORT)

# Solo producción/tienda (imagen baked)
# COMPOSE_FILE=compose.yml
docker compose up -d --build
```

Desactivar pasos del bootstrap (opcionales):

| Variable | Default | Efecto |
| :--- | :--- | :--- |
| `BOOTSTRAP_MIGRATE` | `true` | Migraciones al arranque |
| `BOOTSTRAP_SEED` | `true` | Seeders al arranque |
| `BOOTSTRAP_SYNC` | `true` | `reports:sync` al arranque |

## Comandos útiles

| Acción | Comando |
| :--- | :--- |
| Docker (dev) | `docker compose up -d --build` |
| Servidor dev backend | `php artisan serve` |
| Servidor dev Vite | `npm run dev` |
| Sync venta + presupuesto → SQLite | `php artisan reports:sync` (`--only=venta\|presupuesto`) |
| Schedule venta | Diario 06:00 |
| Schedule ppto | Días 1–3 de cada mes 06:00 (origen PPTOXBASE fin de mes) |
| Build producción offline | `npm run build` |
| Type-check Vue/TS | `npm run type-check` |
| Análisis estático PHP | `composer analyse` |
| Tests backend | `php artisan test` |

## Documentación de módulos

| Módulo | Documentación |
| :--- | :--- |
| `SalesBySeller` (Ventas por Vendedor) | [`docs/modules/sales-by-seller/`](docs/modules/sales-by-seller/README.md) — fuentes de datos, mapeo del reporte, reglas de negocio y queries de referencia |
