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

## Configuración rápida

```bash
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run build
```

Configura en `.env` el identificador de tienda (`STORE_BASE_CODE`, `STORE_NAME`) y las credenciales de las conexiones `DB_TIENDA_*`, `DB_CENTRAL_SQLSRV_*` y `DB_CENTRAL_MYSQL_*`.

## Comandos útiles

| Acción | Comando |
| :--- | :--- |
| Servidor dev backend | `php artisan serve` |
| Servidor dev Vite | `npm run dev` |
| Build producción offline | `npm run build` |
| Type-check Vue/TS | `npm run type-check` |
| Análisis estático PHP | `composer analyse` |
| Tests backend | `php artisan test` |

## Documentación de módulos

| Módulo | Documentación |
| :--- | :--- |
| `SalesBySeller` (Ventas por Vendedor) | [`docs/modules/sales-by-seller/`](docs/modules/sales-by-seller/README.md) — fuentes de datos, mapeo del reporte, reglas de negocio y queries de referencia |
