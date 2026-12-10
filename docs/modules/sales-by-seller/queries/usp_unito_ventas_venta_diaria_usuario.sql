-- =============================================================================
-- Unito Ventas · sqlsrv_tienda (Infosap)
-- Nomenclatura: usp_unito_ventas_*
--
-- SP: venta diaria por usuario Infosap (sin bolsas) en un rango de fechas.
-- Consumido por TiendaSalesRepository::SP_VENTA_DIARIA_USUARIO
-- Uso Pág. 01: @from = hoy-7, @to = hoy-1
-- Replicar en cada BD Infosap de tienda.
-- =============================================================================

IF OBJECT_ID(N'dbo.usp_unito_ventas_venta_diaria_usuario', N'P') IS NOT NULL
    DROP PROCEDURE dbo.usp_unito_ventas_venta_diaria_usuario;
GO

CREATE PROCEDURE dbo.usp_unito_ventas_venta_diaria_usuario
    @from date,
    @to   date
AS
BEGIN
    SET NOCOUNT ON;

    SELECT
        CONVERT(date, b.moc_fechdocu) AS fecha,
        LTRIM(RTRIM(
            usu.par_desusuario + CASE r.mca_codigo WHEN '1285' THEN ' TG' ELSE '' END
        )) AS usuario_infosap,
        SUM(CASE b.moc_tipomovi WHEN 'SA' THEN 1 ELSE -1 END * a.mod_impdeta) AS monto
    FROM dbo.mvm_movimiento_det AS a WITH (NOLOCK)
    INNER JOIN dbo.mvm_movimiento_cab AS b WITH (NOLOCK)
        ON a.mod_empresa = b.moc_empresa
        AND a.mod_sucursal = b.moc_sucursal
        AND a.mod_tdaalm = b.moc_tdaalm
        AND a.mod_secumov = b.moc_secumov
        AND a.doc_codigo = b.doc_codigo
        AND a.mod_docserie = b.moc_docserie
        AND a.mod_docnume = b.moc_docnume
    INNER JOIN dbo.tge_articulos AS r WITH (NOLOCK)
        ON a.mod_empresa = r.cia_codigo
        AND a.art_codigo = r.art_codigo
    INNER JOIN dbo.vw_usuarios AS usu WITH (NOLOCK)
        ON r.usu_codigo = usu.par_codusuario
    INNER JOIN dbo.tge_tipmovimiento AS mot WITH (NOLOCK)
        ON b.moc_codmoti = mot.tmv_codi_tmov
        AND mot.tmv_siglmovi = 'V'
    WHERE b.moc_tipdocrf1 IN ('08', '09', '13')
      AND b.moc_estado <> '*'
      AND CONVERT(date, b.moc_fechdocu) BETWEEN @from AND @to
      AND NOT EXISTS (
          SELECT 1
          FROM dbo.vw_estilos_bolsas AS v
          WHERE r.art_estiloprd = v.estilo
      )
    GROUP BY
        CONVERT(date, b.moc_fechdocu),
        usu.par_desusuario + CASE r.mca_codigo WHEN '1285' THEN ' TG' ELSE '' END
    ORDER BY
        fecha,
        usuario_infosap;
END;
GO

-- Ejemplo (Pág. 01, si hoy = 2026-03-10):
-- EXEC dbo.usp_unito_ventas_venta_diaria_usuario
--      @from = '2026-03-03',
--      @to   = '2026-03-09';
