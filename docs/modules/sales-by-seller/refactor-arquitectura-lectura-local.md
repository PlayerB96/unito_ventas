# Propuesta de refactor — Arquitectura de lectura local con sincronización

**Módulo:** `SalesBySeller` · **Fecha:** 02/12/2026 · **Estado:** propuesta pendiente de decisión (no implementada)

Este documento recoge la evaluación del flujo de datos planteado en el levantamiento, la arquitectura recomendada y las decisiones que hay que tomar antes de implementarla. No contiene credenciales.

---

## 1. Resumen ejecutivo

El flujo de datos funciona y está validado, pero **como está diseñado el reporte depende en cada refresco de tres servidores**, dos de ellos en la red corporativa (`172.16.0.132` y `172.16.0.134`) a los que la tienda llega por un enlace que depende de Internet. El reporte debe operar sin Internet, así que **conviene replantearlo**:

> El reporte lee **solo** de la BD de la tienda (tiempo real) y de **SQLite local**. La central se consulta únicamente desde un **comando de sincronización programado** que tolera fallos.

Con esto el reporte sigue funcionando con el enlace caído, baja de 8 o más consultas por pantalla a 2 consultas en vivo, y deja de ejecutar consultas pesadas sobre la central.

## 2. Situación actual (lo levantado hasta hoy)

### 2.1 Flujo previsto con conexión directa

```
Controller → Service ─┬─ sqlsrv_tienda  (Query 1, Query 3)                  tiempo real
                      ├─ sqlsrv_central (presupuesto, ventas, Query 4, ...) corporativa
                      ├─ mysql_central  (Query 2: nombres)                  corporativa
                      └─ sqlite         (catálogo de usuarios)              local
```

### 2.2 Problemas

| # | Problema | Impacto |
|---|---|---|
| P1 | Dos de los tres orígenes remotos dependen del enlace con la central | Sin enlace, la Página 01 y la Página 02 quedan rotas |
| P2 | Consultas pesadas sobre `SIG_Ventas_Detalle_Doc` central (tandas de 7 a 12 s en las pruebas) | Lentitud y carga innecesaria en la central |
| P3 | Query 4 y los 7 días de la Página 01 son datos inmutables durante el día, pero se recalcularían en cada refresco | Trabajo repetido |
| P4 | Una caché con TTL no cubre el arranque en frío (reinicio del servidor sin enlace) | El reporte no abre |
| P5 | Hasta 8 consultas sobre 3 motores por pantalla, cruzadas en PHP | Complejidad y más puntos de fallo |

## 3. Evidencia validada con datos reales (Base 10, solo lectura)

| Verificación | Resultado |
|---|---|
| La BD de la tienda tiene histórico de movimientos | Sí, desde 02/01/2025 |
| Venta diaria de 7 días reconstruida desde la tienda vs `SIG_Ventas_Detalle_Doc` central (25/11–01/12) | **Coincide exacta** (7,904.00 / 7,603.80 / 9,079.10 / 13,426.20 / 11,743.90 / 7,154.40 / 8,835.60) |
| Base de Query 4 desde la tienda (25/11 y 18/11, solo ventas, sin bolsas) | Total **17,464.20** = central. A las 17:36: 61.0 % y 59.17 % = central |
| Presupuesto en la tienda | **No existe** (solo `tge_orden_compra_cuotas`, ajena al tema) |
| `Fechas_estimacion` | Es un calendario con reglas propias (hoy usa 7 y 14 días atrás; en diciembre usa 1 y 2 años atrás). **No se puede derivar**, hay que sincronizarlo |
| Nombres de vendedor en la tienda | `vw_vendedores.per_apenom` viene como texto único (nombres + apellidos); para "Apellido, Nombre" separado hace falta `users` de MySQL |
| Query 1 y Query 3 en la tienda | Funcionan. Totales iguales entre sí (3,599.10); bolsas = filas con `Usuario = 'BOLSA'` |
| Simulación completa del reporte Base 10 cruzando tienda + central + MySQL | Funciona (Presupuesto 12,200 · Venta 3,599.10 · % Cumpl 29.5 % · A ≈ 60.2 % · B ≈ 49 %) |

**Conclusión:** de todo lo que el reporte necesita, solo **presupuesto, calendario de fechas, nombres y ubicaciones** viven únicamente en la central, y son datos pequeños y que cambian poco.

## 4. Arquitectura recomendada

### 4.1 Flujo

```
EN CADA REFRESCO (LAN local, sin central)
  sqlsrv_tienda → Query 1 + Query 3                       2 consultas en vivo
  sqlite        → presupuesto, nombres, calendario, curva (A)   lecturas locales

SINCRONIZACIÓN (comando programado, tolera fallos, registra el último éxito)
  central → sqlite   presupuesto de esta Base (mes en curso y siguiente)
                     Fechas_estimacion
                     users activos (~397 filas) y ubicaciones
  tienda  → sqlite   ventas diarias de los últimos días
                     curva por minuto de las 2 fechas comparativas (1 vez al día)
```

### 4.2 Qué se sincroniza (volúmenes pequeños)

| Dato | Origen | Alcance | Tabla local sugerida |
|---|---|---|---|
| Presupuesto por vendedor | `presupuesto_tiendas` (central) | Esta Base (`id_centro_labores`), mes actual y siguiente, `estado = 1` | `sync_presupuesto_vendedor` |
| Presupuesto por usuario/día | `PPTOXBASE_2019` (central) | Esta Base (`Local`), mes actual y siguiente | `sync_presupuesto_usuario` |
| Calendario comparativo | `Fechas_estimacion` (central) | Año en curso | `sync_fechas_estimacion` |
| Vendedores | `users` (MySQL `lanumerouno`) | `estado IN (1,4)` | `sync_vendedores` |
| Sedes / ubicaciones | `ubicaciones_base` + `ubicacion` | Completo (19 filas) | `ubicacion` (ya existe) |
| Venta diaria 7 días | Movimientos de la tienda vía SP `usp_unito_ventas_venta_diaria_usuario` | Últimos 7 días cerrados (hoy−7…hoy−1); sync diario 06:00; **Pág. 01 F5 solo lee SQLite** | `snapshot_venta_diaria` |
| Curva por minuto de fechas comparativas | Movimientos de la tienda | 2 fechas del día, 1 vez al día | `snapshot_curva_estimacion` |
| Homologación de usuarios | Hoja manual | 13 filas | `catalogo_usuario` (UN-7) |

### 4.3 Comportamiento ante fallos

| Situación | Comportamiento propuesto |
|---|---|
| Sin enlace con la central | El reporte usa el último snapshot y muestra "Presupuesto actualizado al dd/mm hh:mm" |
| Snapshot con más de X horas | Alerta visible en la cabecera (X por definir, ver decisión D3) |
| Arranque sin ningún snapshot y sin enlace | Mensaje explicativo (ver decisión D8); no falla con error técnico |
| Cae el servidor de la tienda | El reporte no puede mostrar venta; mensaje claro. No hay mitigación (es la fuente en vivo) |

### 4.4 Qué cambia en la capa de código

| Capa | Hoy (plan) | Propuesto |
|---|---|---|
| Repositories | 3 repositorios que consultan en vivo | `TiendaRepository` (en vivo) + `LocalSnapshotRepository` (SQLite) |
| Servicios | Cruces y fórmulas A/B en el `Service` | Igual; las fórmulas no cambian |
| Nuevo | — | Comando `reports:sync` (scheduler), `SyncStatusService` (último éxito/error) |
| Conexiones en runtime del reporte | `sqlsrv_tienda`, `sqlsrv_central`, `mysql_central`, `sqlite` | `sqlsrv_tienda` y `sqlite` |
| Conexiones solo en sync | — | `sqlsrv_central`, `mysql_central` |

## 5. Costos y riesgos

| Riesgo | Mitigación |
|---|---|
| Un componente nuevo (scheduler, tablas locales, desfase) | Comando simple, idempotente, con log del último éxito; se despliega con el mismo `.env` |
| Presupuesto editado en el día con el enlace caído se ve tarde | Poco frecuente; la insignia de "actualizado al" lo hace visible; sincronizar cada 30 a 60 min |
| La Query 1 viene con empresa `00040` / sucursal `02` fijas en su código | Validar en otras tiendas que cada servidor tiene su propia vista (ver V1) |
| El histórico de la tienda podría no estar completo en otras bases | Validar en 1 o 2 tiendas más antes de depender de él (ver V2) |

## 6. Decisiones a tomar

La columna **Recomendación** es mi sugerencia; la decisión es tuya.

| ID | Decisión | Opciones | Recomendación | Bloquea |
|---|---|---|---|---|
| D1 | ¿Adoptar la arquitectura de lectura local con sincronización? | Sí / Mantener conexión directa a central con caché TTL | **Sí** | Todo lo demás |
| D2 | ¿Cuál es el presupuesto oficial del KPI "Presupuesto" de la Página 02? Hoy en Base 10 son 12,200 vs 11,146 | `presupuesto_tiendas` (coordinadores) / `PPTOXBASE_2019` | **`presupuesto_tiendas`** para KPI y vendedores (es lo que muestra la PPT), `PPTOXBASE_2019` para segmentos y Página 01 | Backend Pág. 02 |
| D3 | Frecuencia del sync y umbral de alerta por desfase | 15 / 30 / 60 min; alerta a 2 / 4 / 8 h | **30 min** y alerta a **4 h** | Comando de sync |
| D4 | ¿Dónde guardar el snapshot local? | SQLite / tablas en la SQL Server de la tienda | **SQLite** (ya es el default del proyecto, no toca la BD de la tienda) | Migraciones |
| D5 | ¿Histórico (7 días y curva de Query 4) desde la tienda o desde la central? | Tienda / Central | **Tienda**, tras validar V1 y V2 | Página 01 y proyección |
| D6 | Cálculo de (A): agregar las 2 fechas o promediar proporciones; hora completa o por minuto | Pooled / promedio; minuto / hora | **Pooled por minuto** (la diferencia con el promedio fue ≈ 0.07 puntos) | Motor de proyección |
| D7 | Umbral del check verde del cierre estimado (B) | ≥ 100 % / ≥ 85 % / según (A) | **≥ 100 %** (confirmar con el negocio; la PPT solo muestra casos verdes) | Frontend Pág. 02 |
| D8 | Qué mostrar si no hay ningún snapshot y no hay enlace (instalación nueva) | Mensaje / mostrar solo venta sin presupuesto | **Mostrar venta y avisar "sin presupuesto sincronizado"** | UX de arranque |
| D9 | IDs sintéticos que comparten nombre (`Otros` ×4, `Venta Tienda` ×2) | Agrupar por nombre / mostrar por ID | **Agrupar por nombre** (la PPT muestra una sola "Venta Tienda") | Tabla Por Vendedor |
| D10 | Catálogo de usuarios: ¿hoja manual única o seguir con el CASE de Query 1? | Catálogo único / CASE + catálogo | **Catálogo único** en SQLite; la regla `DAMA TG` ya viene en la vista de la tienda | UN-7 |
| D11 | Nombres de vendedor: ¿sync de MySQL o `vw_vendedores` de la tienda? | MySQL / tienda | **MySQL (sync)** para "Apellido, Nombre" separado; `vw_vendedores` como respaldo | Sync de vendedores |
| D12 | Correcciones a las queries del Excel | Aplicar / no | **Aplicar:** Query 4 `Estilo NOT LIKE 'BOLSA%'`; `presupuesto_tiendas` con `estado = 1`; Query 3 con la Base desde `STORE_BASE_CODE` | Repositorios |
| D13 | Cuentas de base de datos y nombres de variables de entorno | Mantener / cuentas de solo lectura separadas | **Cuentas de solo lectura por servidor, rotar las actuales** y unificar nombres (`DB_TIENDA_*`, `DB_CENTRAL_*`) con los de `.env.example` | Despliegue |

## 7. Validaciones previas recomendadas

| ID | Validación | Cómo |
|---|---|---|
| V1 | Cada servidor de tienda tiene su propia `uvw_venta_hora_usuario_y_bolsa` (la de Base 10 trae empresa y sucursal fijas) | Leer la definición de la vista en 1 o 2 tiendas más |
| V2 | El histórico de movimientos de la tienda llega hasta 7 días atrás y 2 fechas comparativas | Repetir la reconstrucción de ventas diarias en otras tiendas |
| V3 | Las fechas de `Fechas_estimacion` cubren todo el año en curso | Consultar el rango (hoy: 2025-01-01 a 2026-12-31, 730 filas) |
| V4 | Los vendedores sin `cod_vendedor` no rompen la tabla | La vista devuelve `DocIdVendedor` y `Vendedor` nulos; definir cómo mostrarlos |
| V5 | Hora y zona horaria de la tienda vs servidor del reporte | Comparar `GETDATE()` de la tienda con la hora de PHP (`America/Lima`) |

## 8. Impacto en Jira (proyecto `UN`)

| Tarea | Hoy | Con este refactor |
|---|---|---|
| UN-7 | Conexión múltiple + catálogo | Conexión de tienda + tablas locales de sync + catálogo + comando `reports:sync` |
| UN-8 / UN-9 | Backend / frontend Página 01 | Venta histórica desde snapshot local (tienda); presupuesto desde SQLite |
| UN-10 | Backend Página 02, Queries 1–3 | Query 1 y 3 en vivo (tienda); presupuesto y nombres desde SQLite |
| UN-11 | Motor de proyección | Curva (A) precalculada una vez al día; fórmulas A/B sin cambios |
| UN-12 | Cabecera Página 02 | Igual, más insignia de "actualizado al" y alerta de desfase |
| Nueva | — | Observabilidad del sync (estado, último éxito, errores) |

## 9. Plan de implementación sugerido

1. **Fase 0 — Decisiones:** cerrar D1 a D13 y las validaciones V1 a V5.
2. **Fase 1 — Tienda en vivo:** reemplazar el mock de la Página 02 con Query 1 y Query 3; el presupuesto se lee de la central de forma temporal, solo en desarrollo.
3. **Fase 2 — Sincronización:** tablas locales, comando `reports:sync` y estado del sync.
4. **Fase 3 — Histórico:** snapshots de venta diaria y curva (A) desde la tienda; Página 01 real.
5. **Fase 4 — Resiliencia y UX:** insignias de desfase, mensajes de arranque en frío, pruebas con el enlace cortado.

## 10. Estado de la documentación

Los demás documentos del módulo (`README.md`, `fuentes-de-datos.md`, `mapeo-reporte.md`, `reglas-negocio.md`) se escribieron **antes** de las pruebas contra los servidores y todavía muestran como "pendiente" lo que aquí quedó validado (columnas reales, llave de vendedores, bolsas, formato de `Hora`). Se actualizarán cuando se cierren las decisiones de la sección 6.
