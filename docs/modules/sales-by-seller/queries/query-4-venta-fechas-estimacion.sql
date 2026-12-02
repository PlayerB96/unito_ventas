-- ============================================================
-- Modulo: SalesBySeller  |  Item 10 - Ventas por hora de las fechas comparativas
-- Origen: Inventario de tablas (1).xlsx  ->  hoja "Query 4"
-- Conexion Laravel: sqlsrv_central  |  Servidor/BD: 172.16.0.132 / DBMSTR
-- ESTADO: REFERENCIA TEXTUAL del Excel. No ejecutada ni probada.
-- Notas para la futura implementacion (NO aplicadas en este archivo):
--   * No filtra por Tienda: devuelve todas las tiendas; el repositorio debe filtrar por la Base configurada.
--   * convert(date, Fecha, 103) sugiere Fecha almacenada como texto dd/mm/aaaa; confirmar tipo antes de comparar con Fechas_estimacion.
--   * Devuelve la venta por hora de las 2 fechas comparativas; la proporcion (A) se calcula en el Service, no en SQL (ver reglas de negocio).
--   * Excluye NOTA DE CREDITO y estilo 'bolsas' (la base de A es venta sin bolsas).
-- ============================================================

    WITH FechasHoy AS (
    SELECT Fecha1, Fecha2
    FROM [DBMSTR].[dbo].[Fechas_estimacion]
    WHERE Fecha = CAST(GETDATE() AS date)
)
SELECT
      [Tienda]
    , convert(date,[Fecha],103) as Fecha
    , [Hora]

    , sum([Importe_Total]) as Venta
FROM [DBMSTR].[dbo].[SIG_Ventas_Detalle_Doc] V
JOIN FechasHoy F
ON V.Fecha IN (F.Fecha1, F.Fecha2)
where
documento not in ('NOTA DE CREDITO')
and
estilo not in ('bolsas')
group by
      [Tienda]
    , convert(date,[Fecha],103)
    , [Hora]

