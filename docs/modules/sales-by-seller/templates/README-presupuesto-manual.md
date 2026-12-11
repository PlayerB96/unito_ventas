# Plantilla manual · presupuesto por usuario

Archivo: [`presupuesto_usuario_manual.csv`](presupuesto_usuario_manual.csv)

Uso: cuando el sync de central (`PPTOXBASE_2019`) falla o está desfasado, subir este CSV desde la alerta **Sync desfasado** de Página 01.

## Cabecera obligatoria

```text
local_code,usuario_ppto,fecha,monto
```

| Columna | Regla |
|---|---|
| `local_code` | Debe coincidir con la Base de la tienda (ej. `BASE 06`) |
| `usuario_ppto` | No vacío (CABALLERO, DAMA, …) |
| `fecha` | `YYYY-MM-DD` |
| `monto` | Número ≥ 0 |
| Rango fechas | Mes actual + mes siguiente (America/Lima) |
| Máx. filas | 20 000 |
| Máx. archivo | 2 MB |

El import reemplaza el presupuesto local de ese rango (igual que `reports:sync --only=presupuesto`) y marca el sync de ppto como exitoso.
