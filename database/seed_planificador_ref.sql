SET NAMES utf8mb4;

-- Datos de referencia para desarrollo del planificador, no proveedores verificados.
-- Reemplazar por información real y consentimiento documentado antes de publicar.

INSERT INTO restaurantes (nombre, pueblo, descripcion, activo, orden)
SELECT 'Comedor de Referencia El Géiser', p.nombre,
       'Registro de referencia para el planificador; cocina hidalguense y antojitos de la región.',
       1, 0
FROM pueblos p
WHERE p.nombre = 'Tecozautla'
  AND NOT EXISTS (
      SELECT 1 FROM restaurantes r
      WHERE r.pueblo COLLATE utf8mb4_unicode_ci = p.nombre COLLATE utf8mb4_unicode_ci
        AND r.activo = 1
  );

INSERT INTO restaurantes (nombre, pueblo, descripcion, activo, orden)
SELECT 'Cocina de Referencia Portal de los Arcos', p.nombre,
       'Registro de referencia para el planificador; platillos tradicionales de Huichapan.',
       1, 0
FROM pueblos p
WHERE p.nombre = 'Huichapan'
  AND NOT EXISTS (
      SELECT 1 FROM restaurantes r
      WHERE r.pueblo COLLATE utf8mb4_unicode_ci = p.nombre COLLATE utf8mb4_unicode_ci
        AND r.activo = 1
  );

INSERT INTO restaurantes (nombre, pueblo, descripcion, activo, orden)
SELECT 'Comedor de Referencia Sierra Gorda', p.nombre,
       'Registro de referencia para el planificador; cocina regional y productos locales.',
       1, 0
FROM pueblos p
WHERE p.nombre = 'Zimapán'
  AND NOT EXISTS (
      SELECT 1 FROM restaurantes r
      WHERE r.pueblo COLLATE utf8mb4_unicode_ci = p.nombre COLLATE utf8mb4_unicode_ci
        AND r.activo = 1
  );

INSERT INTO guias (
    usuario_id, pueblo_id, nombre, telefono, correo, descripcion, actividades,
    precio_aprox, consentimiento_datos, activo, consentimiento_fecha
)
SELECT NULL, p.id, 'Guía de Referencia de Tecozautla', '0000000000',
       'referencia.teco@example.com',
       'Perfil de referencia para desarrollo; reemplazar por guía local con consentimiento verificado.',
       'termalismo,cultura,naturaleza', 650.00, 1, 1, NULL
FROM pueblos p
WHERE p.nombre = 'Tecozautla'
  AND NOT EXISTS (
      SELECT 1 FROM guias g
      WHERE g.pueblo_id = p.id AND g.activo = 1 AND g.consentimiento_datos = 1
  );

INSERT INTO guias (
    usuario_id, pueblo_id, nombre, telefono, correo, descripcion, actividades,
    precio_aprox, consentimiento_datos, activo, consentimiento_fecha
)
SELECT NULL, p.id, 'Guía de Referencia de Huichapan', '0000000000',
       'referencia.huichapan@example.com',
       'Perfil de referencia para desarrollo; reemplazar por guía local con consentimiento verificado.',
       'historia,arquitectura,cultura', 600.00, 1, 1, NULL
FROM pueblos p
WHERE p.nombre = 'Huichapan'
  AND NOT EXISTS (
      SELECT 1 FROM guias g
      WHERE g.pueblo_id = p.id AND g.activo = 1 AND g.consentimiento_datos = 1
  );

INSERT INTO guias (
    usuario_id, pueblo_id, nombre, telefono, correo, descripcion, actividades,
    precio_aprox, consentimiento_datos, activo, consentimiento_fecha
)
SELECT NULL, p.id, 'Guía de Referencia de Zimapán', '0000000000',
       'referencia.zimapan@example.com',
       'Perfil de referencia para desarrollo; reemplazar por guía local con consentimiento verificado.',
       'senderismo,naturaleza,historia', 700.00, 1, 1, NULL
FROM pueblos p
WHERE p.nombre = 'Zimapán'
  AND NOT EXISTS (
      SELECT 1 FROM guias g
      WHERE g.pueblo_id = p.id AND g.activo = 1 AND g.consentimiento_datos = 1
  );
