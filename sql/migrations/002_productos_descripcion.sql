-- Sustituye la tara por bulto de los productos por un campo de descripción / notas.
-- Ejecutar UNA sola vez, después de 001, desde phpMyAdmin con la base de datos seleccionada.

ALTER TABLE products
  DROP COLUMN tara_bulto,
  ADD COLUMN description TEXT NULL AFTER tarifa;
