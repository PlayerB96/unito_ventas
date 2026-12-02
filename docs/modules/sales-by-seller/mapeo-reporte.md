# Mapeo del reporte — elemento → fuente → cálculo

Fuente: láminas 2–7 de la PPT `Ventas por Vendedor_V001` + hoja `Tablas` del Excel. Los ejemplos numéricos son los de la PPT (Base 03, 25/11/2026).

**Estado:** *Confirmado* = escrito en la PPT/Excel · *Inferido* = deducido de los ejemplos (validar con datos reales).

Archivos actuales que se reemplazarán de mock a real:

- Backend: `app/Modules/SalesBySeller/Services/SalesOverviewMockService.php` (Pág. 01) y `DailyBudgetMockService.php` (Pág. 02).
- Frontend: `resources/js/Pages/Reports/SalesBySeller/Overview.vue` y `DailyBudget.vue`.

---

## Página 01 — Inicio · "Venta (S/.) – Últimos 7 días"

PPT lámina 2: *"Se muestra la Venta de los últimos 7 días vs el Presupuesto y la diferencia en Soles y en porcentaje."* Tablas: ítems **1, 2 y 3**.

| Elemento UI | Valor de ejemplo | Fuente | Cálculo | Estado |
|---|---|---|---|---|
| Badge Base | `Base 03` | `.env` `STORE_BASE_CODE` / `STORE_NAME` + tabla local `ubicacion` | Ya implementado (`StoreConfigService`) | Confirmado |
| KPI Venta Ult. 7 días | 18,247 | `SIG_Ventas_Detalle_Doc` (ítem 3) | Suma de venta de los 7 días del gráfico | Inferido (por descripción del ítem 3) |
| KPI Presupuesto Ult. 7 días | 17,824 | `PPTOXBASE_2019` (ítem 2) | Suma del presupuesto de los 7 días | Inferido (por descripción del ítem 2) |
| KPI Diferencia | 423 | Derivado | Venta − Presupuesto (18,247 − 17,824) | Confirmado |
| KPI Presupuesto Hoy | 1,985 | `PPTOXBASE_2019` | Presupuesto del día actual para el segmento seleccionado | Inferido |
| Filtro segmento (CABALLERO / DAMA / NIÑOS) | NIÑOS activo | `Información_Manual_Usuario` (ítem 1) | Filtra por **Usuario Global** (venta vía `Usuario (Ventas Infosap)`, presupuesto vía `Usuario (Ppto)`) | Inferido |
| Gráfico Venta vs Presupuesto | 7 pares de barras | Ítems 2 y 3 | Por día: Presupuesto y Venta | Inferido (ítems 2 y 3) |
| Gráfico Diferencia por día | 1,097 ▲ / 65 % | Derivado | Diferencia = Venta − Presupuesto; % = Diferencia / Presupuesto (1,097 / 1,697 = 65 %) | Confirmado (numérico) |
| "Actualizado al" | 25 nov 2026 | Hora del servidor | Fecha actual | Confirmado |

**Ventana de días (Inferido, validado):** el ejemplo es del 25/11 y el gráfico va del **18 al 24 de nov**. Es decir: **hoy − 7 … hoy − 1**, sin incluir el día en curso. El día actual solo aparece como "Presupuesto Hoy".

**Validación numérica de la PPT:** ventas por día 2,794 + 2,187 + 2,795 + 5,275 + 1,939 + 1,560 + 1,698 = 18,248 (≈ 18,247 por redondeo); presupuestos 1,697 + 3,023 + 3,325 + 3,177 + 2,992 + 1,757 + 1,854 = 17,825 (≈ 17,824).

**Pendientes de esta página:** columnas de `PPTOXBASE_2019` y `SIG_Ventas_Detalle_Doc`; si la venta excluye `NOTA DE CREDITO` y bolsas (Query 4 sí lo hace); cómo se vincula la Base con el campo `Tienda`; origen del segmento en `SIG_Ventas_Detalle_Doc` (¿columna `Usuario`? ¿regla Magnolia → DAMA TG?).

---

## Página 02 — Ppto por Vendedor · "Cumplimiento de Presupuesto por Vendedor (S/.) – Hoy"

### Cabecera (KPIs)

PPT lámina 3 (*"% Variación de las ventas anteriores"*):

| Elemento UI | Valor ejemplo | Fuente | Cálculo | Estado |
|---|---|---|---|---|
| Base | Base 03 | `.env` + `ubicacion` | Ya implementado | Confirmado |
| Presupuesto | 12,000.00 | `presupuesto_tiendas` (ítem 4) | Total del presupuesto del día de la Base | Confirmado |
| Venta Total | 1,202.40 | Query 1 (ítem 6) | Suma de importe del día **con bolsas** | Confirmado |
| Venta (sin bolsas) | 1,200.20 | Query 1 | Suma de importe del día **sin bolsas** | Confirmado (método por definir) |
| % Cumplimiento | 10.0 % | Derivado | **Venta (sin bolsas) / Presupuesto** = 1,200.20 / 12,000 = 10.0 % | Inferido (los 2 ejemplos no distinguen entre venta con o sin bolsas) |
| Hora | 11:04:55 | Hora del servidor | Hora de la consulta | Confirmado |
| "Actualizado al" | miércoles, 25 de noviembre de 2026 | Servidor | Fecha actual | Confirmado |

### Tarjetas de proyección (izquierda)

PPT lámina 7:

| Elemento UI | Valor ejemplo | Fuente | Cálculo | Estado |
|---|---|---|---|---|
| "% de Cumplimiento a esta hora debería ser mayor que" | 6.0 % | Query 4 + `Fechas_estimacion` | **(A)** Proporción de venta acumulada hasta la hora actual de las fechas comparativas sobre su total del día | Confirmado (detalle de agregación pendiente) |
| "Cumplimiento de Venta estimado al Cierre del día" | 166.9 % | Derivado | **(B)** `(Venta Total / A) / Presupuesto total del día` | Confirmado |

Validación de (B) con la PPT (lámina de 11:34:55): Venta Total 1,618.10, A = 8.7 %, Ppto 12,000 → (1,618.10 / 0.087) / 12,000 ≈ 155 % (se muestra 155.5 %; A real ≈ 8.67 %). **Se usa Venta Total (con bolsas), no la de "sin bolsas".** Detalle en [`reglas-negocio.md`](reglas-negocio.md#fórmulas-a-y-b).

### Panel derecho — 4 vistas (botones)

| Botón | Contenido | Fuentes | Lámina |
|---|---|---|---|
| **Por Vendedor** | Tabla `Apellidos y Nombres`, `Presupuesto`, `Venta`, `% Cumpl`, `Progreso`, `# Aten` + fila de totales | Nombre: Query 2 · Presupuesto: `presupuesto_tiendas` · Venta/Atenciones: Query 3 | 3 |
| **Por Usuario** | Gráfico de barras: % de cumplimiento por usuario (NIÑA, DAMA, CABALLERO, NIÑO, BEBE) con líneas de referencia 100 % (verde) y 85 % (rojo) | Venta x Usuario: Query 1 · `Usuario (Ppto)` · Objetivo: `PPTOXBASE_2019` | 4 |
| **Participación** | Dona de % de participación de la venta por vendedor | Venta x Vendedor: Query 3 | 5 |
| **Reporte** | Mismos datos que "Por Vendedor", **menos columnas** (sin Presupuesto ni Venta), para enviar por grupo de WhatsApp. Título = nombre de la Base | Igual que "Por Vendedor" | 6 |

### Tabla "Por Vendedor" — detalle por columna

| Columna | Fuente | Cálculo / regla | Estado |
|---|---|---|---|
| Apellidos y Nombres | Query 2 (`usuario_apater`, `usuario_nombres`) | "Alayo, Johnny"; IDs sintéticos muestran su etiqueta (`Venta Tienda`, `Otros`, `Postulantes`) | Confirmado |
| Presupuesto | `presupuesto_tiendas` | Por vendedor. Vacío si no tiene presupuesto asignado | Confirmado |
| Venta | Query 3 (`Importe`) | Por `DocIdVendedor`. 0.00 si no vendió | Confirmado |
| % Cumpl | Derivado | Venta / Presupuesto del vendedor (573.40 / 2,000 = 28.7 %). Sin presupuesto → `0.0 %` | Confirmado (numérico) |
| Indicador ▲ / ▼ | Derivado | ▲ verde si `% Cumpl` > (A) (ej. 28.7 % > 6.0 %); ▼ rojo si es menor (ej. 0.0 % < 6.0 %) | Inferido de 2 láminas; igualdad sin definir |
| Progreso | Derivado | Barra proporcional al % Cumpl; texto **"Sin Ppto"** si el vendedor no tiene presupuesto | Confirmado |
| # Aten | Query 3 (`Atenciones`) | Cantidad de atenciones; en blanco si no vendió | Confirmado |
| Fila total | Suma | Presupuesto 12,000.00 · Venta 1,202.40 · % 10.0 % · # Aten 16 | Confirmado |

**Vendedores listados (Inferido):** en el ejemplo aparecen 9 filas: 3 con venta (Alayo, Mendoza, Venta Tienda) y 6 con presupuesto pero **sin venta** (0.00). O sea, la lista es la **unión** de quienes tienen presupuesto en `presupuesto_tiendas` y quienes tienen venta en Query 3. Mendoza y Venta Tienda tienen venta pero "Sin Ppto".

**Coherencia numérica de la PPT (lámina 3):** 573.40 + 616.40 + 12.60 = 1,202.40 = Venta Total. Es decir, la columna Venta de la tabla (Query 3) **suma la Venta Total con bolsas**, mientras el KPI % Cumplimiento usa la venta sin bolsas.

### Interacciones ya construidas en el mock (sin cambios por esta fase)

Selector de tabs (Por Vendedor / Por Usuario / Participación / Reporte), botón de exportación de imagen (`html-to-image`) y dona/barras con ECharts. Al pasar a datos reales solo cambia la capa de datos (Controller → Service → Repository).

---

## Flujo de datos propuesto para la implementación

```
Controller (Inertia)
   └─ Service (cruce de fuentes + fórmulas A/B)
        ├─ Repository tienda   → sqlsrv_tienda   (Query 1, Query 3)        [tiempo real]
        ├─ Repository central  → sqlsrv_central  (presupuesto, ventas, Query 4) [caché]
        ├─ Repository usuarios → mysql_central   (Query 2)                 [caché]
        └─ Catálogo local      → sqlite          (Información_Manual_Usuario)
```

Reglas del flujo:

- Los cruces entre motores se resuelven **en PHP** (Service), nunca con joins entre servidores.
- Lo central se cachea con `store.central_cache_ttl_seconds`; lo de la tienda se consulta siempre en tiempo real.
- Toda query recibe la Base desde `StoreConfigService` (nada de `'Base 03'` fijo).
