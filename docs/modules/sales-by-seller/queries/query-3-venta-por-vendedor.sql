-- ============================================================
-- Modulo: SalesBySeller  |  Item 8 - Venta x Vendedor (ranking de hoy)
-- Origen: Inventario de tablas (1).xlsx  ->  hoja "Query 3"
-- Conexion Laravel: sqlsrv_tienda  |  Servidor/BD: Servidor de la tienda (Ej. Base03) / DBINFOSAP_LANO1
-- ESTADO: REFERENCIA TEXTUAL del Excel. No ejecutada ni probada.
-- Notas para la futura implementacion (NO aplicadas en este archivo):
--   * 'Base 03' esta fijo en el original: debe parametrizarse con STORE_BASE_CODE (Base 05 -> 'Base 05').
--   * DocIdVendedor es la llave contra Query 2 (num_doc / id_usuario). Los 9999999xx salen del CASE.
-- ============================================================

SELECT
    'Base 03' as Base,
    CONVERT(DATETIME, GETDATE()) AS Fecha,
    CONVERT(DATE, GETDATE()) AS Fecha_cal,

    CASE
        WHEN Vendedor = 'VENTA P.PUNTA/ P.UNO' THEN 999999990
        WHEN Vendedor = 'VENTA TIENDA' THEN 999999991
        WHEN Vendedor = 'VENTAS COLABORADOR .' THEN 999999992
        WHEN Vendedor = 'VENTAS PRUEBA 01' THEN 999999993
        WHEN Vendedor = 'VENTAS TIENDAS .' THEN 999999994
        WHEN Vendedor = 'VENTAS VENTAS COLABORADOR' THEN 999999995
        WHEN Vendedor LIKE '%postulan%' THEN 999999996
        ELSE DocIdVendedor
    END AS DocIdVendedor,
    Vendedor,
    Cantidad,
    Importe,
    Porcentaje,
    Atenciones
FROM DBINFOSAP_LANO1.dbo.uvw_ranking_hoy_vendedores
