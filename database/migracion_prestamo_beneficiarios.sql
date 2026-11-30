-- RecurSoft: prestamo.id_usuario_entrega pasa a ser prestamo.id_beneficiario (FK a beneficiarios).
-- Ejecutar UNA vez. Haz copia de seguridad antes.
ALTER TABLE prestamo DROP FOREIGN KEY fk_prestamo_usuario_entrega;
ALTER TABLE prestamo DROP INDEX idx_prestamo_usuario_entrega;
ALTER TABLE prestamo CHANGE id_usuario_entrega id_beneficiario INT(11) NULL DEFAULT NULL;

-- Préstamos antiguos sin beneficiario válido quedan en NULL: revisar y asignar manualmente.
UPDATE prestamo p
LEFT JOIN beneficiarios b ON b.id_beneficiario = p.id_beneficiario
SET p.id_beneficiario = NULL
WHERE p.id_beneficiario IS NOT NULL AND b.id_beneficiario IS NULL;

ALTER TABLE prestamo
  ADD INDEX idx_prestamo_beneficiario (id_beneficiario),
  ADD CONSTRAINT fk_prestamo_beneficiario
  FOREIGN KEY (id_beneficiario) REFERENCES beneficiarios (id_beneficiario)
  ON DELETE SET NULL ON UPDATE CASCADE;
