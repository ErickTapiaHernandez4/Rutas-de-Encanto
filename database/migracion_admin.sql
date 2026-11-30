-- =========================================================
--  RUTAS DE ENCANTO — Migración para el panel de administrador
--  Importar DESPUÉS de seed_hoteles.sql y restaurantes.sql
--  No borra nada: solo agrega columnas y una tabla.
-- =========================================================
SET NAMES utf8mb4;

-- ---------- Fotos del menú de cada restaurante ----------
CREATE TABLE IF NOT EXISTS restaurante_menu_fotos (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  restaurante_id  INT NOT NULL,
  foto            VARCHAR(200) NOT NULL,
  orden           INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_menu_foto_restaurante FOREIGN KEY (restaurante_id)
    REFERENCES restaurantes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- Datos extra de los hoteles ----------
ALTER TABLE hoteles
  ADD COLUMN IF NOT EXISTS descripcion TEXT NULL,
  ADD COLUMN IF NOT EXISTS foto        VARCHAR(200) NULL,
  ADD COLUMN IF NOT EXISTS servicios   VARCHAR(255) NULL,   -- desayuno,pet-friendly,alberca,centro,...
  ADD COLUMN IF NOT EXISTS direccion   VARCHAR(200) NULL,
  ADD COLUMN IF NOT EXISTS telefono    VARCHAR(20)  NULL,
  ADD COLUMN IF NOT EXISTS activo      TINYINT(1)   NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS orden       INT          NOT NULL DEFAULT 0;

-- Pasa a la base lo que estaba escrito a mano en hospedaje.html
UPDATE hoteles SET servicios = 'desayuno,centro',      foto = 'img/hospedaje/hotel-1.png', orden = 1 WHERE id = 3;
UPDATE hoteles SET servicios = 'alberca',                                                  orden = 2 WHERE id = 4;
UPDATE hoteles SET servicios = 'pet-friendly',         foto = 'img/hospedaje/hotel-3.png', orden = 3 WHERE id = 1;
UPDATE hoteles SET servicios = 'desayuno,pet-friendly',                                    orden = 4 WHERE id = 2;
UPDATE hoteles SET servicios = 'centro',                                                   orden = 5 WHERE id = 5;
UPDATE hoteles SET servicios = 'alberca,desayuno',                                         orden = 6 WHERE id = 6;