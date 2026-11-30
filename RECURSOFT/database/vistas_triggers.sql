-- ============================================================================
-- RecurSoft: VISTAS, PROCEDIMIENTO Y TRIGGERS
-- Ejecutar DESPUÉS de migracion_prestamo_beneficiarios.sql (en phpMyAdmin > SQL).
-- Es re-ejecutable: usa DROP IF EXISTS / CREATE OR REPLACE.
-- ============================================================================

-- ---------------------------- VISTAS ---------------------------------------

CREATE OR REPLACE VIEW v_prestamos_detalle AS
SELECT p.id_prestamo, p.id_recurso, r.codigo_interno, r.nombre_recurso,
       p.id_beneficiario AS id_beneficiario,
       CONCAT(b.nombre, ' ', b.apellido) AS beneficiario,
       p.id_empleado, e.nombre_usuario AS empleado,
       p.id_cuenta_responsable, ca.nombre_usuario AS responsable,
       p.cantidad,
       COALESCE(d.devuelto, 0) AS cantidad_devuelta,
       GREATEST(p.cantidad - COALESCE(d.devuelto, 0), 0) AS cantidad_pendiente,
       p.fecha_solicitud, p.fecha_entrega, p.fecha_devolucion_programada, p.fecha_devolucion_real,
       p.estado,
       (p.estado IN ('Activo','Vencido') AND p.fecha_devolucion_programada < CURDATE()) AS esta_vencido,
       p.observaciones
FROM prestamo p
LEFT JOIN recurso r        ON r.id_recurso = p.id_recurso
LEFT JOIN beneficiarios b  ON b.id_beneficiario = p.id_beneficiario
LEFT JOIN usuarios e       ON e.id_cuenta = p.id_empleado
LEFT JOIN usuarios ca      ON ca.id_cuenta = p.id_cuenta_responsable
LEFT JOIN (SELECT id_prestamo, SUM(cantidad_devuelta) AS devuelto
           FROM devolucion GROUP BY id_prestamo) d ON d.id_prestamo = p.id_prestamo;

CREATE OR REPLACE VIEW v_prestamos_vencidos AS
SELECT * FROM v_prestamos_detalle
WHERE estado IN ('Activo','Vencido') AND fecha_devolucion_programada < CURDATE();

CREATE OR REPLACE VIEW v_devoluciones_detalle AS
SELECT dv.id_devolucion, dv.id_prestamo, r.nombre_recurso, r.codigo_interno,
       CONCAT(b.nombre, ' ', b.apellido) AS beneficiario,
       dv.cantidad_devuelta, dv.fecha_devolucion, dv.estado_recurso,
       u.nombre_usuario AS registrado_por
FROM devolucion dv
JOIN prestamo p            ON p.id_prestamo = dv.id_prestamo
LEFT JOIN recurso r        ON r.id_recurso = p.id_recurso
LEFT JOIN beneficiarios b  ON b.id_beneficiario = p.id_beneficiario
LEFT JOIN usuarios u       ON u.id_cuenta = dv.id_cuenta_registra;

CREATE OR REPLACE VIEW v_recursos_stock AS
SELECT r.id_recurso, r.codigo_interno, r.nombre_recurso, c.nombre_categoria,
       r.estado, r.disponibilidad, r.stock_total, r.stock_disponible,
       (r.stock_total - r.stock_disponible) AS unidades_no_disponibles
FROM recurso r
LEFT JOIN categoria_recurso c ON c.id_categoria = r.id_categoria;

CREATE OR REPLACE VIEW v_resumen_dashboard AS
SELECT (SELECT COUNT(*) FROM recurso)                                         AS total_recursos,
       (SELECT COALESCE(SUM(stock_disponible),0) FROM recurso)                AS unidades_disponibles,
       (SELECT COUNT(*) FROM prestamo WHERE estado IN ('Activo','Vencido'))   AS prestamos_activos,
       (SELECT COUNT(*) FROM v_prestamos_vencidos)                            AS prestamos_vencidos,
       (SELECT COUNT(*) FROM beneficiarios WHERE estado = 'Activo')           AS beneficiarios_activos;

-- ------------------- PROCEDIMIENTO: recalcular stock ------------------------
DROP PROCEDURE IF EXISTS sp_recalcular_stock;
DELIMITER $$
CREATE PROCEDURE sp_recalcular_stock(IN p_id INT)
BEGIN
    DECLARE v_total INT; DECLARE v_estado VARCHAR(30); DECLARE v_disp VARCHAR(30);
    DECLARE v_pend INT DEFAULT 0; DECLARE v_dan INT DEFAULT 0;
    DECLARE v_libres INT; DECLARE v_nueva VARCHAR(30);

    IF p_id IS NOT NULL THEN
        SELECT stock_total, estado, disponibilidad INTO v_total, v_estado, v_disp
        FROM recurso WHERE id_recurso = p_id;

        IF v_total IS NOT NULL THEN
            SELECT COALESCE(SUM(GREATEST(p.cantidad - COALESCE(d.dev,0), 0)), 0) INTO v_pend
            FROM prestamo p
            LEFT JOIN (SELECT id_prestamo, SUM(cantidad_devuelta) dev FROM devolucion GROUP BY id_prestamo) d
                   ON d.id_prestamo = p.id_prestamo
            WHERE p.id_recurso = p_id AND p.estado IN ('Activo','Vencido');

            SELECT COALESCE(SUM(d.cantidad_devuelta), 0) INTO v_dan
            FROM devolucion d JOIN prestamo p ON p.id_prestamo = d.id_prestamo
            WHERE p.id_recurso = p_id AND d.estado_recurso = 'Dañado';

            SET v_libres = GREATEST(0, v_total - v_pend - v_dan);

            IF v_estado = 'Dañado' THEN SET v_nueva = 'Fuera de servicio';
            ELSEIF v_disp IN ('Mantenimiento','Fuera de servicio') THEN SET v_nueva = v_disp;
            ELSEIF v_libres > 0 THEN SET v_nueva = 'Disponible';
            ELSE SET v_nueva = 'Prestado';
            END IF;
            IF v_nueva IN ('Mantenimiento','Fuera de servicio') THEN SET v_libres = 0; END IF;

            UPDATE recurso SET stock_disponible = v_libres, disponibilidad = v_nueva
            WHERE id_recurso = p_id;
        END IF;
    END IF;
END$$

-- ------------------------------ TRIGGERS ------------------------------------
DROP TRIGGER IF EXISTS trg_prestamo_bi$$
CREATE TRIGGER trg_prestamo_bi BEFORE INSERT ON prestamo FOR EACH ROW
BEGIN
    DECLARE v_disp INT DEFAULT 0;
    IF NEW.cantidad IS NULL OR NEW.cantidad < 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad del préstamo debe ser mayor que cero.';
    END IF;
    IF NEW.fecha_entrega IS NOT NULL AND NEW.fecha_devolucion_programada IS NOT NULL
       AND NEW.fecha_devolucion_programada < NEW.fecha_entrega THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La devolución programada no puede ser anterior a la entrega.';
    END IF;
    IF NEW.estado IN ('Activo','Vencido') AND NEW.id_recurso IS NOT NULL THEN
        SELECT stock_disponible INTO v_disp FROM recurso WHERE id_recurso = NEW.id_recurso;
        IF NEW.cantidad > COALESCE(v_disp, 0) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock insuficiente para registrar el préstamo.';
        END IF;
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_prestamo_bu$$
CREATE TRIGGER trg_prestamo_bu BEFORE UPDATE ON prestamo FOR EACH ROW
BEGIN
    IF NEW.estado = 'Devuelto' AND OLD.estado <> 'Devuelto' AND NEW.fecha_devolucion_real IS NULL THEN
        SET NEW.fecha_devolucion_real = CURDATE();
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_prestamo_ai$$
CREATE TRIGGER trg_prestamo_ai AFTER INSERT ON prestamo FOR EACH ROW
BEGIN CALL sp_recalcular_stock(NEW.id_recurso); END$$

DROP TRIGGER IF EXISTS trg_prestamo_au$$
CREATE TRIGGER trg_prestamo_au AFTER UPDATE ON prestamo FOR EACH ROW
BEGIN
    CALL sp_recalcular_stock(NEW.id_recurso);
    IF OLD.id_recurso <> NEW.id_recurso THEN CALL sp_recalcular_stock(OLD.id_recurso); END IF;
END$$

DROP TRIGGER IF EXISTS trg_prestamo_ad$$
CREATE TRIGGER trg_prestamo_ad AFTER DELETE ON prestamo FOR EACH ROW
BEGIN CALL sp_recalcular_stock(OLD.id_recurso); END$$

DROP TRIGGER IF EXISTS trg_devolucion_bi$$
CREATE TRIGGER trg_devolucion_bi BEFORE INSERT ON devolucion FOR EACH ROW
BEGIN
    DECLARE v_cant INT DEFAULT 0; DECLARE v_prev INT DEFAULT 0;
    SELECT cantidad INTO v_cant FROM prestamo WHERE id_prestamo = NEW.id_prestamo;
    SELECT COALESCE(SUM(cantidad_devuelta),0) INTO v_prev FROM devolucion WHERE id_prestamo = NEW.id_prestamo;
    IF NEW.cantidad_devuelta < 1 OR NEW.cantidad_devuelta > (v_cant - v_prev) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad devuelta supera las unidades pendientes del préstamo.';
    END IF;
END$$

DROP TRIGGER IF EXISTS trg_devolucion_ai$$
CREATE TRIGGER trg_devolucion_ai AFTER INSERT ON devolucion FOR EACH ROW
BEGIN
    DECLARE v_rec INT;
    SELECT id_recurso INTO v_rec FROM prestamo WHERE id_prestamo = NEW.id_prestamo;
    CALL sp_recalcular_stock(v_rec);
END$$

DROP TRIGGER IF EXISTS trg_recurso_bi$$
CREATE TRIGGER trg_recurso_bi BEFORE INSERT ON recurso FOR EACH ROW
BEGIN
    SET NEW.stock_disponible = LEAST(GREATEST(NEW.stock_disponible, 0), NEW.stock_total);
END$$

DROP TRIGGER IF EXISTS trg_recurso_bu$$
CREATE TRIGGER trg_recurso_bu BEFORE UPDATE ON recurso FOR EACH ROW
BEGIN
    SET NEW.stock_disponible = LEAST(GREATEST(NEW.stock_disponible, 0), NEW.stock_total);
END$$
DELIMITER ;
