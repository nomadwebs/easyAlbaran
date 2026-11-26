-- Migración para bases de datos creadas con la versión anterior del esquema.
-- Ejecutar UNA sola vez desde phpMyAdmin (pestaña SQL) con la base de datos seleccionada.

CREATE TABLE IF NOT EXISTS clients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  tax_id VARCHAR(40) NULL,
  address VARCHAR(255) NULL,
  email VARCHAR(120) NULL,
  phone VARCHAR(40) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  tarifa DECIMAL(10,2) NULL,
  tara_bulto DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE albaran_headers
  ADD COLUMN client_id INT NULL AFTER lot_number,
  ADD COLUMN status ENUM('activo', 'anulado') NOT NULL DEFAULT 'activo' AFTER client_email,
  ADD COLUMN emailed_at DATETIME NULL AFTER status,
  ADD CONSTRAINT fk_albaran_headers_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL;

-- Opcional: dar de alta como clientes los que ya aparecen en albaranes anteriores
-- y enlazar esos albaranes con su ficha.
INSERT INTO clients (name, tax_id, address, email)
SELECT client_name, MAX(client_tax_id), MAX(client_address), MAX(client_email)
FROM albaran_headers
GROUP BY client_name;

UPDATE albaran_headers h
JOIN clients c ON c.name = h.client_name
SET h.client_id = c.id;
