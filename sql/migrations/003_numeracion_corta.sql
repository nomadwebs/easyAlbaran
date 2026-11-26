-- Cambia la numeración ALB-0001/26 al formato corto 0001-26.
-- Los números antiguos tipo ALB-20260409-144706 no se tocan.
-- Ejecutar UNA sola vez, después de 002, desde phpMyAdmin con la base de datos seleccionada.

UPDATE albaran_headers
SET albaran_number = CONCAT(
  SUBSTRING_INDEX(SUBSTRING(albaran_number, 5), '/', 1),
  '-',
  SUBSTRING_INDEX(albaran_number, '/', -1)
)
WHERE albaran_number REGEXP '^ALB-[0-9]+/[0-9]{2}$';
