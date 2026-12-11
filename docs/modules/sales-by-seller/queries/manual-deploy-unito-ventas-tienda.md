# Manual · Desplegar objetos Unito en schema `unito_ventas` (tienda)

Objetivo: dejar en el SQL Server de tienda (Infosap) el SP que usa Pág. 01  
`reports:sync` → `TiendaSalesRepository`.

**No lo crea el contenedor Docker.** Se ejecuta a mano (DataGrip / SSMS) por tienda.

---

## Prerrequisitos

| Ítem | Valor típico |
|---|---|
| Servidor | `172.16.0.131` (o el de esa tienda) |
| Base de datos | `DBINFOSAP_LANO1` (ajusta si tu tienda usa otro nombre) |
| Schema Unito | `unito_ventas` (`AUTHORIZATION dbo`) |
| Usuario app | `unito_ventas_app` |
| Objetos Infosap (ya deben existir en `dbo`) | `mvm_movimiento_det`, `mvm_movimiento_cab`, `tge_articulos`, `tge_tipmovimiento`, `vw_usuarios`, `vw_estilos_bolsas` |

Conéctate con un **admin** (no con el usuario app) para crear schema/SP.

---

## Paso 1 — Schema (si aún no existe)

```sql
USE DBINFOSAP_LANO1;
GO

IF NOT EXISTS (SELECT 1 FROM sys.schemas WHERE name = N'unito_ventas')
    EXEC(N'CREATE SCHEMA unito_ventas AUTHORIZATION dbo');
GO

SELECT name FROM sys.schemas WHERE name = N'unito_ventas';
```

---

## Paso 2 — Usuario y permisos (si aún no existen)

```sql
USE DBINFOSAP_LANO1;
GO

-- Login (servidor) — cambia la contraseña
IF NOT EXISTS (SELECT 1 FROM sys.server_principals WHERE name = N'unito_ventas_app')
BEGIN
    CREATE LOGIN unito_ventas_app
        WITH PASSWORD = N'CambiaEstaClaveSegura!',
             CHECK_POLICY = ON,
             CHECK_EXPIRATION = OFF;
END
GO

IF NOT EXISTS (SELECT 1 FROM sys.database_principals WHERE name = N'unito_ventas_app')
BEGIN
    CREATE USER unito_ventas_app FOR LOGIN unito_ventas_app
        WITH DEFAULT_SCHEMA = unito_ventas;
END
GO

-- Amplio solo en unito_ventas
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, REFERENCES, VIEW DEFINITION, ALTER
    ON SCHEMA::unito_ventas TO unito_ventas_app;
GO

-- Lectura de Infosap (dbo)
GRANT SELECT ON SCHEMA::dbo TO unito_ventas_app;
GO
```

---

## Paso 3 — SP obligatorio (Pág. 01)

Ejecuta el archivo completo:

`docs/modules/sales-by-seller/queries/usp_unito_ventas_venta_diaria_usuario.sql`

Crea:

`unito_ventas.usp_unito_ventas_venta_diaria_usuario`

---

## Paso 4 — Vista opcional

Solo para pruebas / ad hoc. La app **no** la usa.

`docs/modules/sales-by-seller/queries/uvw_unito_ventas_venta_diaria_usuario.sql`

---

## Paso 5 — Probar el SP

```sql
EXEC unito_ventas.usp_unito_ventas_venta_diaria_usuario
     @from = '2026-03-03',
     @to   = '2026-03-09';
```

Debes ver columnas: `fecha`, `usuario_infosap`, `monto`.

Prueba también conectado como `unito_ventas_app`.

---

## Paso 6 — Laravel `.env`

Alinea la conexión (ajusta password):

```env
DB_TIENDA_HOST=172.16.0.131
DB_TIENDA_PORT=1433
DB_TIENDA_DATABASE=DBINFOSAP_LANO1
DB_TIENDA_USERNAME=unito_ventas_app
DB_TIENDA_PASSWORD=...
```

El código debe hacer `EXEC unito_ventas.usp_unito_ventas_venta_diaria_usuario`  
(no `dbo.`). Si el repo aún apunta a `dbo`, hay que actualizar `TiendaSalesRepository`.

Tras cambiar `.env` en Docker: recrear el contenedor  
(`docker compose up -d --force-recreate …`).

Luego:

```sh
php artisan reports:sync
```

Eso **llena SQLite**; no crea objetos en SQL Server.

---

## Checklist por tienda

- [ ] Schema `unito_ventas` en la BD Infosap correcta  
- [ ] Usuario `unito_ventas_app` + permisos schema `unito_ventas` + `SELECT` en `dbo`  
- [ ] SP `unito_ventas.usp_unito_ventas_venta_diaria_usuario`  
- [ ] `EXEC` de prueba con filas  
- [ ] `.env` apunta a esa BD/usuario  
- [ ] App ejecuta el SP con schema `unito_ventas`  
- [ ] `reports:sync` OK → datos en SQLite  

---

## Qué no desplegar aquí

| Objeto | Motivo |
|---|---|
| `PPTOXBASE_2019` / ppto | Vive en **central** (`172.16.0.132` / `DBMSTR`) |
| Queries Pág. 02 (`uvw_ranking_hoy_vendedores`, etc.) | Otro reporte; no hace falta para Últimos 7 días |
| Tablas SQLite | Las crea `php artisan migrate` en el contenedor |
