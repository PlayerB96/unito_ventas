-- ============================================================
-- Modulo: SalesBySeller  |  Item 7 - Datos del vendedor (Nombre / Apellido)
-- Origen: Inventario de tablas (1).xlsx  ->  hoja "Query 2"
-- Conexion Laravel: mysql_central  |  Servidor/BD: 172.16.0.134 / lanumerouno
-- ESTADO: REFERENCIA TEXTUAL del Excel. No ejecutada ni probada.
-- Notas para la futura implementacion (NO aplicadas en este archivo):
--   * Los IDs 999999990..999999996 son vendedores sinteticos para agrupar ventas sin vendedor real (ver reglas de negocio).
--   * estado IN (1,4): solo usuarios activos segun regla del origen (significado de 1 y 4 por confirmar).
-- ============================================================

SELECT id_usuario, num_doc ,usuario_apater, usuario_amater, usuario_nombres
FROM lanumerouno.users where estado in (1,4)
union all
SELECT 999999990, 999999990,  NULL, NULL, 'Otros'
UNION ALL
SELECT 999999991, 999999991, NULL, NULL,  'Venta Tienda'
UNION ALL
SELECT 999999992, 999999992,  NULL, NULL,  'Otros'
UNION ALL
SELECT 999999993, 999999993,  NULL, NULL,  'Otros'
UNION ALL
SELECT 999999994, 999999994,  NULL, NULL,  'Venta Tienda'
UNION ALL
SELECT 999999995, 999999995,  NULL, NULL,  'Otros'
UNION ALL
SELECT 999999996, 999999996,  NULL, NULL,  'Postulantes'
