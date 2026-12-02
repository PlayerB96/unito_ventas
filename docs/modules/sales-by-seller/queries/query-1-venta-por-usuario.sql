-- ============================================================
-- Modulo: SalesBySeller  |  Item 6 - Venta x Usuario (tiempo real, por hora/turno)
-- Origen: Inventario de tablas (1).xlsx  ->  hoja "Query 1"
-- Conexion Laravel: sqlsrv_tienda  |  Servidor/BD: Servidor de la tienda (Ej. Base03) / DBINFOSAP_LANO1
-- ESTADO: REFERENCIA TEXTUAL del Excel. No ejecutada ni probada.
-- Notas para la futura implementacion (NO aplicadas en este archivo):
--   * Sin filtro de fecha ni de tienda en la consulta original: la vista ya es local a la tienda; el filtro 'hoy' debe confirmarse (ver PENDIENTES).
--   * El CASE ya normaliza Usuario al valor de 'Usuario (Ppto)'. 'NIÐA'/'NIÐO' son texto con codificacion alterada de origen (Ñ): conservar literal.
--   * Nombre de BD en minusculas (dbinfosap_lano1): en Laravel la BD ya se fija en la conexion, usar solo dbo.uvw_venta_hora_usuario_y_bolsa.
-- ============================================================

SELECT
    v.Tienda,
    v.Fecha,
    CASE
        WHEN v.Usuario IN ('BEBA', 'BEBO') THEN 'BEBE'
        WHEN v.Usuario IN (
            'AMERICAN CULTURE',
            'JUNIOR',
            'UNISEX',
            'UNISEX  ADULTO',
            'VARIOS',
            ''
        ) THEN 'CABALLERO'
        WHEN v.Usuario = 'NIÐA' THEN 'NIÑA'
        WHEN v.Usuario IN ('UNISEX INFANTIL', 'NIÐO') THEN 'NIÑO'
        ELSE v.Usuario
    END AS Usuario,
    v.Turno,
    v.Cantidad,
    v.Importe_Total
FROM dbinfosap_lano1.dbo.uvw_venta_hora_usuario_y_bolsa AS v;
