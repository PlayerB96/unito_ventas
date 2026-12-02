# Fuentes de datos — `SalesBySeller`

Inventario de los 10 ítems de la hoja `Tablas` de `Inventario de tablas (1).xlsx`, asignados a la conexión Laravel definida en `config/database.php`.

**Leyenda de estado:** *Confirmado* = textual en Excel/PPT · *Inferido* = deducido de queries/ejemplos (validar) · *Falta* = dato no entregado aún.

## Mapa de conexiones

| Conexión (`config/database.php`) | Variables `.env` | Servidor | BD | Naturaleza |
|---|---|---|---|---|
| `sqlite` | `DB_*` (default) | local | `database/database.sqlite` | Catálogo local, caché, sesiones |
| `sqlsrv_central` | `DB_CENTRAL_SQLSRV_*` | `172.16.0.132` | `DBMSTR` | Central, cacheable |
| `mysql_central` | `DB_CENTRAL_MYSQL_*` | `172.16.0.134` | `lanumerouno` | Central, cacheable |
| `sqlsrv_tienda` | `DB_TIENDA_*` | Servidor de la tienda (*Ej. Base03*) | `DBINFOSAP_LANO1` | Tiempo real, local a la tienda |

Las credenciales siguen vacías en `.env.example` (no se modifican en esta fase).

## Inventario por ítem

### Ítem 1 — `Información_Manual_Usuario` (Manual)

| Campo | Valor |
|---|---|
| Origen | Manual (hoja adjunta del Excel) |
| Conexión destino | `sqlite` (tabla local de catálogo) |
| Para qué | Estandarizar el Usuario: `Usuario (Ventas Infosap)` → `Usuario (Ppto)` → `Usuario Global` |
| Columnas | `usuario_infosap`, `usuario_ppto`, `usuario_global` (nombres propuestos) |
| Estado | Confirmado (13 filas, ver [`reglas-negocio.md`](reglas-negocio.md#catálogo-información_manual_usuario)) |

### Ítem 2 — `[PPTOXBASE_2019]`

| Campo | Valor |
|---|---|
| Conexión | `sqlsrv_central` (`172.16.0.132` / `DBMSTR`) |
| Descripción (Excel) | Presupuesto por **Base / Usuario / Día** |
| Uso en el reporte | **Objetivo** por usuario (gráfico "Por Usuario", Pág. 02) y presupuesto por día/segmento (Pág. 01) |
| Columnas | **Falta** (se espera: Base, Usuario, Fecha, Presupuesto) |
| Estado | Nombre y propósito confirmados; columnas pendientes |

### Ítem 3 — `[SIG_Ventas_Detalle_Doc]`

| Campo | Valor |
|---|---|
| Conexión | `sqlsrv_central` |
| Descripción (Excel) | Ventas detalladas por fecha |
| Columnas conocidas (por Query 4) | `Tienda`, `Fecha`, `Hora`, `Importe_Total`, `documento`, `estilo` |
| Columnas posibles | `Marca` (regla DAMA TG, ver abajo) — **sin confirmar que exista** |
| Uso en el reporte | Venta histórica de los últimos 7 días (Pág. 01) y base de la proporción (A) vía Query 4 |
| Regla de negocio | `DAMA TG` no existe oficialmente: si `Marca = 'Magnolia'` entonces `DAMA TG` ("puede no ser necesario el cambio para el reporte") |
| Estado | Parcial: columnas completas pendientes |

### Ítem 4 — `[presupuesto_tiendas]`

| Campo | Valor |
|---|---|
| Conexión | `sqlsrv_central` |
| Descripción (Excel) | Presupuesto **ingresado por los coordinadores de Tienda** |
| Uso en el reporte | Pág. 02: KPI **Presupuesto** (total del día), columna **Presupuesto** por vendedor, % Cumplimiento |
| Columnas | **Falta** (se necesita: Base/`id_centro_labores`, fecha, llave de vendedor, monto) |
| Estado | Nombre y propósito confirmados; columnas pendientes |

> Distinto de `PPTOXBASE_2019`: este es el presupuesto **por vendedor** que ingresa el coordinador; `PPTOXBASE_2019` es el presupuesto **por usuario/segmento** (Dama, Caballero, …).

### Ítem 5 — `[ubicaciones_base]`

| Campo | Valor |
|---|---|
| Conexión | `sqlsrv_central` |
| Descripción (Excel) | Equivalencia de Base de la columna `id_centro_labores` de la tabla (`presupuesto_tiendas`) |
| Uso | Traducir la Base de la tienda (`STORE_BASE_CODE`, p. ej. `Base 03`) a `id_centro_labores` |
| Columnas | **Falta** |
| Relación con tabla local `ubicacion` (B01–B19) | Por confirmar si equivalen (la local se sembró desde la captura de intranet: `id_ubicacion`, `cod_ubi`, `id_sede`, `lugar`) |

### Ítem 6 — Query 1 · `uvw_venta_hora_usuario_y_bolsa`

| Campo | Valor |
|---|---|
| Conexión | `sqlsrv_tienda` — `DBINFOSAP_LANO1.dbo.uvw_venta_hora_usuario_y_bolsa` |
| Descripción | Venta x Usuario (por hora/turno). La vista no filtra fecha en la query: se asume "hoy" por ser una vista de tiempo real (*Inferido*) |
| Columnas | `Tienda`, `Fecha`, `Usuario` (normalizado en la query), `Turno`, `Cantidad`, `Importe_Total` |
| Uso | Pág. 02: Venta Total, Venta (sin bolsas), % Cumplimiento, gráfico "Por Usuario" |
| Archivo | [`queries/query-1-venta-por-usuario.sql`](queries/query-1-venta-por-usuario.sql) |
| Estado | Query confirmada. **Falta** saber cómo se aíslan las bolsas |

### Ítem 7 — Query 2 · `users` (MySQL)

| Campo | Valor |
|---|---|
| Conexión | `mysql_central` — `lanumerouno.users` |
| Descripción | Datos del vendedor (Nombre / Apellido) |
| Columnas | `id_usuario`, `num_doc`, `usuario_apater`, `usuario_amater`, `usuario_nombres`, `estado` |
| Filtro | `estado IN (1,4)` |
| Complemento | 7 filas sintéticas (`999999990`–`999999996`) añadidas con `UNION ALL` |
| Uso | Pág. 02: columna **Apellidos y Nombres** ("Alayo, Johnny" = `usuario_apater`, `usuario_nombres`) |
| Archivo | [`queries/query-2-vendedores.sql`](queries/query-2-vendedores.sql) |
| Estado | Confirmado |

### Ítem 8 — Query 3 · `uvw_ranking_hoy_vendedores`

| Campo | Valor |
|---|---|
| Conexión | `sqlsrv_tienda` — `DBINFOSAP_LANO1.dbo.uvw_ranking_hoy_vendedores` |
| Descripción | Venta por vendedor del día |
| Columnas | `Base` (fijo `'Base 03'` en el original), `Fecha`, `Fecha_cal`, `DocIdVendedor` (con CASE de IDs sintéticos), `Vendedor`, `Cantidad`, `Importe`, `Porcentaje`, `Atenciones` |
| Uso | Pág. 02: columnas **Venta**, **% Cumpl**, **# Aten** y gráfico "Participación" |
| Archivo | [`queries/query-3-venta-por-vendedor.sql`](queries/query-3-venta-por-vendedor.sql) |
| Ajuste requerido | Reemplazar `'Base 03'` por la Base de `STORE_BASE_CODE` |
| Estado | Confirmado |

### Ítem 9 — `[Fechas_estimacion]`

| Campo | Valor |
|---|---|
| Conexión | `sqlsrv_central` |
| Descripción | Fechas comparativas para estimar el cumplimiento |
| Columnas conocidas (por Query 4) | `Fecha` (día de hoy), `Fecha1`, `Fecha2` (fechas de comparación) |
| Uso | Define con qué 2 días históricos se calcula la proporción (A) |
| Estado | Confirmado parcialmente (columnas inferidas de Query 4) |

### Ítem 10 — Query 4 · ventas por hora de fechas estimadas

| Campo | Valor |
|---|---|
| Conexión | `sqlsrv_central` |
| Descripción | Ventas por hora de las fechas estimadas |
| Tablas | `Fechas_estimacion` + `SIG_Ventas_Detalle_Doc` |
| Filtros | `documento NOT IN ('NOTA DE CREDITO')` y `estilo NOT IN ('bolsas')` |
| Salida | `Tienda`, `Fecha`, `Hora`, `Venta` (suma de `Importe_Total`) |
| Archivo | [`queries/query-4-venta-fechas-estimacion.sql`](queries/query-4-venta-fechas-estimacion.sql) |
| Ajuste requerido | Filtrar por la tienda configurada (la query trae todas) |
| Estado | Confirmado |

## Tablas por página

| Página | Ítems usados | Fuente del dato |
|---|---|---|
| 01 — Inicio (Últimos 7 días) | 1, 2, 3 | PPT: *"Los Items del 01 al 03 de Inventario de tablas"* |
| 02 — Ppto por Vendedor | 1, 2, 4, 5, 6, 7, 8, 9, 10 | PPT láminas 3–7 |

## Datos locales a mantener en `sqlite`

| Tabla | Contenido | Estado |
|---|---|---|
| `ubicacion` | B01–B19 con `lugar` (Sede) | Existe |
| Catálogo de usuarios (`Información_Manual_Usuario`) | 13 filas de homologación | **Por crear** (migración + seeder, tarea UN-7) |
| Caché de fuentes centrales | Resultado de `sqlsrv_central` / `mysql_central` con TTL | **Por crear** |
