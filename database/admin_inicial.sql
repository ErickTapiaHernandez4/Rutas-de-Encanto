SET NAMES utf8mb4;

INSERT INTO usuarios (nombre, correo, password_hash, rol) VALUES
('Administrador', 'admin@rutasdeencanto.mx',
 '$2y$10$x9GiIi7suQI5qxiJga99uOj.A3m9KohOV9DmWmJ5DC3/mJYQBZPMS', 'admin')
ON DUPLICATE KEY UPDATE
  rol = 'admin',
  password_hash = VALUES(password_hash);