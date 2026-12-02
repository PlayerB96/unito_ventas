# Reglas de negocio — `SalesBySeller`

Reglas extraídas de la hoja `Tablas`, las Query 1–4, la hoja `Información_Manual_Usuario` y las láminas 3–7 de la PPT.

## Catálogo `Información_Manual_Usuario`

Homologa el usuario (segmento) entre sistemas. Tabla local en `sqlite` (por crear, UN-7).

| Usuario (Ventas Infosap) | Usuario (Ppto) | Usuario Global |
|---|---|---|
| DAMA | DAMA | DAMA |
| DAMA TG | DAMA TG | DAMA |
| CABALLERO | CABALLERO | CABALLERO |
| NIÑO | NIÑO | NIÑOS |
| NIÑA | NIÑA | NIÑOS |
| BEBE | BEBE | NIÑOS |
| BEBA | BEBE | NIÑOS |
| BEBO | BEBE | NIÑOS |
| UNISEX INFANTIL | NIÑO | NIÑOS |
| UNISEX  ADULTO (2 espacios) | CABALLERO | CABALLERO |
| UNISEX | CABALLERO | CABALLERO |
| VARIOS | CABALLERO | CABALLERO |
| ESCOLAR | ESCOLAR | NIÑOS |

Uso:

- **Pág. 01:** el filtro CABALLERO / DAMA / NIÑOS es el **Usuario Global**.
- **Pág. 02 "Por Usuario":** se agrupa por **Usuario (Ppto)** para compararlo con el objetivo de `PPTOXBASE_2019`.

**Regla `DAMA TG`:** no existe oficialmente; se obtiene con `Marca = 'Magnolia'` → `DAMA TG`. El Excel indica que *"puede no ser necesario el cambio para el reporte"*. Está controlada por `BI_ENABLE_MAGNOLIA_RULE` (`config/store.php` → `enable_magnolia_rule`).

### Normalización dentro de Query 1 (CASE)

Query 1 ya aplica una parte de este catálogo directamente en SQL:

| Valor de origen (`v.Usuario`) | Resultado |
|---|---|
| `BEBA`, `BEBO` | `BEBE` |
| `AMERICAN CULTURE`, `JUNIOR`, `UNISEX`, `UNISEX  ADULTO`, `VARIOS`, `''` (vacío) | `CABALLERO` |
| `NIÐA` | `NIÑA` |
| `UNISEX INFANTIL`, `NIÐO` | `NIÑO` |
| cualquier otro | sin cambio |

Notas:

- `NIÐA` / `NIÐO` son texto con la `Ñ` alterada por codificación en el origen; **se conserva el literal** al comparar.
- **Diferencia con el catálogo:** `AMERICAN CULTURE`, `JUNIOR` y `''` solo están en el CASE de Query 1, no en la hoja manual. `ESCOLAR` está en la hoja pero no en el CASE (pasa sin cambio como `ESCOLAR`). Hay que decidir si el catálogo único reemplaza al CASE (ver pendientes en el README).

## Vendedores sintéticos (IDs 9999999xx)

Para ventas que no pertenecen a un vendedor real. Se generan en **dos lugares coordinados**: Query 3 (campo `DocIdVendedor`, desde el texto de `Vendedor`) y Query 2 (filas `UNION ALL` con nombre visible).

| ID | `Vendedor` en origen (Query 3) | Nombre visible (Query 2) |
|---|---|---|
| 999999990 | `VENTA P.PUNTA/ P.UNO` | Otros |
| 999999991 | `VENTA TIENDA` | Venta Tienda |
| 999999992 | `VENTAS COLABORADOR .` | Otros |
| 999999993 | `VENTAS PRUEBA 01` | Otros |
| 999999994 | `VENTAS TIENDAS .` | Venta Tienda |
| 999999995 | `VENTAS VENTAS COLABORADOR` | Otros |
| 999999996 | `Vendedor LIKE '%postulan%'` | Postulantes |
| (otro) | cualquier otro → `DocIdVendedor` real | `users.num_doc` |

Consecuencia: **varios IDs comparten el mismo nombre** (`Otros` ×4, `Venta Tienda` ×2). Si la UI debe mostrar una sola fila "Otros" o "Venta Tienda", hay que **agrupar por nombre visible** en el Service (decisión por confirmar; la PPT muestra una sola "Venta Tienda").

Los usuarios reales salen de `users` con `estado IN (1,4)`.

## Fórmulas (A) y (B)

PPT lámina 7 y ejemplos de las láminas 3–6.

### (A) % esperado a la hora actual — *"debería ser mayor que"*

> *"Es una proporción utilizando la Query 4. Lo que hace es dividir la venta hasta la hora actual considerando los datos de la tabla (Fechas establecidas de comparación) entre el Total."*

Pasos:

1. `Fechas_estimacion` entrega, para hoy, `Fecha1` y `Fecha2` (fechas históricas comparables).
2. Query 4 devuelve la **venta por hora** de esas fechas, sin `NOTA DE CREDITO` ni bolsas.
3. `A = venta acumulada de esas fechas hasta la hora actual / venta total del día de esas fechas`.

Pendiente: ¿se agregan las 2 fechas o se promedian proporciones?; ¿la hora en curso entra completa o parcial?

### (B) Cierre estimado

> *"El porcentaje se calcula tomando el dato de Venta Total (Ejemplo: 1,618.10) entre el porcentaje obtenido en el punto (A). El resultado se divide entre el Presupuesto total del día (Ejemplo 12,000)."*

```
B = ( Venta Total / A ) / Presupuesto total del día
```

### Validación numérica con la PPT

| Lámina | Hora | Venta Total | A | Presupuesto | B calculado | B en PPT |
|---|---|---|---|---|---|---|
| 3 | 11:04:55 | 1,202.40 | 6.0 % | 12,000 | (1,202.40 / 0.06) / 12,000 = 167.0 % | **166.9 %** (A real ≈ 6.00 %) |
| 4–6 | 11:34:55 | 1,618.10 | 8.7 % | 12,000 | (1,618.10 / 0.087) / 12,000 = 155.0 % | **155.5 %** (A real ≈ 8.67 %) |

Las diferencias se explican porque A se muestra redondeado a 1 decimal. Confirma que **B usa Venta Total (con bolsas)**; con "sin bolsas" (1,200.20) el resultado en la lámina 3 bajaría unos 0.2 puntos (≈ 166.7 %), por debajo del 166.9 % mostrado.

### % Cumplimiento (KPI)

```
% Cumplimiento = Venta (sin bolsas) / Presupuesto del día
```

Validado: 1,200.20 / 12,000 = **10.0 %** (lámina 3) y 1,615.50 / 12,000 = **13.5 %** (láminas 4–6). Con Venta Total daría 10.02 % y 13.48 %, que redondean igual: **no es concluyente** entre ambas bases en estos ejemplos, por eso se marca *Inferido* hasta confirmarlo con el equipo.

### % Cumplimiento por vendedor y fila total

- Por vendedor: `Venta (Query 3) / Presupuesto (presupuesto_tiendas)`. Sin presupuesto → `0.0 %` y progreso "Sin Ppto".
- Fila total: `Venta total de la tabla / Presupuesto total` (ej. 13.5 % = 1,618.10 / 12,000 en la lámina 6).

## Umbrales y colores

| Elemento | Regla | Estado |
|---|---|---|
| ▲ verde / ▼ rojo en `% Cumpl` | Verde si `% Cumpl` > (A); rojo si es menor. Ejemplos: 28.7 % ▲ y 0.0 % ▼ con A = 6.0 %; 32.7 % ▲ con A = 8.7 % | Inferido; igualdad sin definir |
| Tarjeta cierre estimado (B) | Check verde en 166.9 % y 155.5 %; la PPT no muestra el caso rojo | Umbral por confirmar (¿100 %?) |
| Líneas del gráfico "Por Usuario" | 100 % (verde) y 85 % (rojo) | Confirmado (visible en lámina 4) |
| Barra "Progreso" | Proporcional al % Cumpl; "Sin Ppto" si no hay presupuesto | Confirmado |

## Reglas de datos transversales

| Regla | Detalle |
|---|---|
| Exclusiones en ventas históricas (Query 4) | `documento NOT IN ('NOTA DE CREDITO')` y `estilo NOT IN ('bolsas')` |
| Venta Total vs sin bolsas | Venta Total = incluye bolsas; Venta (sin bolsas) = excluye; ambas salen de Query 1 (método de separación por confirmar) |
| Base dinámica | Toda query usa la Base de `STORE_BASE_CODE` (`Base 05` → `B05` para `ubicacion`); nada fijo a `Base 03` |
| Ventana Pág. 01 | Últimos 7 días **sin incluir hoy** (hoy − 7 … hoy − 1) |
| Zona horaria | `America/Lima` (ya usada en el controlador) |
| Moneda | Soles (S/.), 2 decimales en Pág. 02 y enteros en Pág. 01 |
