# Módulo `SalesBySeller` — Levantamiento de información (data real)

Mapeo ordenado de **qué datos necesita el reporte "Ventas por Vendedor", de dónde salen y qué falta** para reemplazar los mocks (`SalesOverviewMockService`, `DailyBudgetMockService`) por datos reales.

> **Alcance de esta fase:** solo mapeo y orden de la información. **No se probó ninguna conexión, no se ejecutó ninguna query y no se tocaron credenciales.** Las queries están guardadas como referencia textual.

## Fuentes del levantamiento

| Fuente | Archivo | Qué aporta |
|---|---|---|
| PPT (fecha elaboración 25/11/2026) | `PPT - Ventas por Vendedor_V001 (1).pptx` | De dónde sale cada dato de cada página y las fórmulas (A) y (B) |
| Excel | `Inventario de tablas (1).xlsx` | Inventario de 10 ítems (servidor, BD, tabla), Query 1–4 y catálogo `Información_Manual_Usuario` |

Ambos archivos son idénticos (mismo hash) a las versiones sin "(1)" entregadas el 27/11.

## Índice

| Documento | Contenido |
|---|---|
| [`fuentes-de-datos.md`](fuentes-de-datos.md) | Los 10 ítems del inventario: servidor, BD, conexión Laravel, columnas conocidas/faltantes y estado |
| [`mapeo-reporte.md`](mapeo-reporte.md) | Cada elemento de la Página 01 y 02 → fuente → cálculo |
| [`reglas-negocio.md`](reglas-negocio.md) | Normalización de usuarios, IDs sintéticos, fórmulas (A)/(B), umbrales y validaciones numéricas con los ejemplos de la PPT |
| [`refactor-arquitectura-lectura-local.md`](refactor-arquitectura-lectura-local.md) | Propuesta de arquitectura de lectura local con sincronización y decisiones D1–D13 pendientes |
| [`queries/`](queries/) | Query 1–4 textuales del Excel (con notas de adaptación, sin modificar el SQL) |

Regla Cursor asociada: `.cursor/rules/sales-by-seller-data.mdc`.

## Resumen de fuentes y conexiones Laravel

| Conexión Laravel | Servidor / BD | Ítems | Se consulta |
|---|---|---|---|
| `sqlite` | local | 1 (`Información_Manual_Usuario`) | Catálogo local |
| `sqlsrv_central` | `172.16.0.132` / `DBMSTR` | 2, 3, 4, 5, 9, 10 | Presupuesto, ventas históricas, fechas comparativas (cacheable) |
| `mysql_central` | `172.16.0.134` / `lanumerouno` | 7 | Nombres de vendedores (cacheable) |
| `sqlsrv_tienda` | Servidor de la tienda / `DBINFOSAP_LANO1` | 6, 8 | Venta de hoy, tiempo real |

> **Consecuencia de diseño:** los datos de una misma pantalla viven en **3 motores distintos** (SQL Server tienda, SQL Server central, MySQL central). Los cruces (vendedor ↔ presupuesto ↔ venta) se hacen en la capa **Service** de Laravel, **nunca en SQL**.

## Qué hay vs. qué falta

| Elemento | Estado |
|---|---|
| Servidores, BD y nombres de tablas/vistas | Completo |
| Query 1–4 | Completo (textual) |
| Catálogo de usuarios (`Información_Manual_Usuario`) | Completo (13 filas) |
| Fórmulas (A) y (B) y reglas de color | Documentadas y validadas contra los números de la PPT |
| Columnas de `PPTOXBASE_2019`, `presupuesto_tiendas`, `ubicaciones_base`, `Fechas_estimacion`, `SIG_Ventas_Detalle_Doc` | **Faltan** (el Excel solo da el nombre y la descripción) |
| Credenciales de solo lectura de los 3 servidores | **Faltan** (no se piden aquí; irán en `.env`) |
| Cómo se separan las "bolsas" en Query 1/3 | **Por confirmar** |

## Pendientes (para la próxima entrega de información)

Prioridad alta (bloquean la implementación de queries):

1. **Columnas y tipos** de `PPTOXBASE_2019` y `presupuesto_tiendas` (llave de vendedor, Base, fecha, usuario, monto).
2. **Columnas y tipos** de `SIG_Ventas_Detalle_Doc` (¿existe `Usuario`/`Marca`/`Vendedor`?), `Fechas_estimacion` y `ubicaciones_base`.
3. **Llave de cruce de vendedores:** `DocIdVendedor` (Query 3) ↔ `num_doc` o `id_usuario` (Query 2) ↔ campo de `presupuesto_tiendas`.
4. **Bolsas:** ¿cómo distingue Query 1 "Venta Total" de "Venta (sin bolsas)"? La vista no expone ninguna columna de bolsa.
5. **Relación Base ↔ tienda:** cómo se enlaza `Base 03` / `B03` (tabla local `ubicacion`) con `ubicaciones_base.id_centro_labores` y con el campo `Tienda` de `SIG_Ventas_Detalle_Doc`.
6. **Host de `sqlsrv_tienda`:** el Excel dice "Servidor Base: Ej Base03"; confirmar si en cada tienda el reporte corre en el mismo servidor (`127.0.0.1`/local) o si hay un host por base.

Prioridad media (afectan exactitud de cálculos):

7. **Fórmula (A):** ¿se suman las 2 fechas comparativas (proporción agregada) o se promedian las proporciones de cada fecha? ¿"Hasta la hora actual" incluye la hora en curso?
8. **Umbral del check verde/alerta roja** del cierre estimado (B): la PPT solo muestra casos verdes (155.5 % y 166.9 %). El umbral exacto (¿100 %?, ¿85 %?) no está escrito; el gráfico "Por Usuario" trae líneas de referencia en 100 % y 85 %.
9. **Orden de filas** de la tabla "Por Vendedor" (en los ejemplos: % de cumplimiento descendente; empates por venta) y qué vendedores se listan (los de `presupuesto_tiendas` + los que tienen venta).
10. **Página 01:** ¿la venta de `SIG_Ventas_Detalle_Doc` excluye `NOTA DE CREDITO` y bolsas como en Query 4?
11. **Catálogo de usuarios incompleto** frente a Query 1: `AMERICAN CULTURE`, `JUNIOR` y `''` (vacío) se mapean a CABALLERO en Query 1 pero no figuran en la hoja `Información_Manual_Usuario`. Y `ESCOLAR`/`DAMA TG` existen en el catálogo pero no aparecen en el gráfico "Por Usuario" de la PPT.
12. **Significado de `estado IN (1,4)`** en `users` (activo / otro estado válido).
13. **Frecuencia de refresco y TTL de caché** por fuente central (hoy `config/store.php` define `central_cache_ttl_seconds` genérico).
14. Verificar al desplegar que PHP tenga `pdo_sqlsrv`/`sqlsrv` y `pdo_mysql` (requisito ya listado en el README raíz; no se verificó en esta fase).

## Relación con Jira (proyecto `UN`)

| Tarea | Se alimenta de este levantamiento |
|---|---|
| UN-7 | Conexiones múltiples + catálogo `Información_Manual_Usuario` |
| UN-8 / UN-9 | Backend / frontend Página 01 (ítems 1, 2, 3) |
| UN-10 | Backend Página 02, Queries 1–3 |
| UN-11 | Motor de proyección (fórmulas A y B, Query 4) |
| UN-12 | Cabecera Página 02 |
