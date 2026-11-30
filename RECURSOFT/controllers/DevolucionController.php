<?php

class DevolucionController
{
    private PDO $conexion;

    public function __construct(PDO $conexion)
    {
        $this->conexion = $conexion;
    }

    
public function obtenerPrestamosPendientes(string $busqueda = ''): array
{
    $sql = "
        SELECT
            p.id_prestamo,
            p.cantidad,
            p.fecha_entrega,
            p.fecha_devolucion_programada,
            p.estado AS estado_prestamo,
            r.id_recurso,
            r.codigo_interno,
            r.nombre_recurso,
            CONCAT(u.nombre, ' ', u.apellido) AS nombre_usuario,
            '' AS apellido_usuario,
            COALESCE(SUM(d.cantidad_devuelta), 0) AS cantidad_devuelta,
            (
                p.cantidad - COALESCE(SUM(d.cantidad_devuelta), 0)
            ) AS cantidad_pendiente
        FROM prestamo p
        INNER JOIN recurso r
            ON r.id_recurso = p.id_recurso
        LEFT JOIN beneficiarios u
            ON u.id_beneficiario = p.id_beneficiario
        LEFT JOIN devolucion d
            ON d.id_prestamo = p.id_prestamo
        WHERE p.estado IN ('Activo', 'Vencido', 'Pendiente')
    ";

    $parametros = [];

    if ($busqueda !== '') {
        $sql .= "
            AND (
                CAST(p.id_prestamo AS CHAR) LIKE :busqueda
                OR r.nombre_recurso LIKE :busqueda
                OR r.codigo_interno LIKE :busqueda
                OR CONCAT(u.nombre, ' ', u.apellido) LIKE :busqueda
            )
        ";

        $parametros[':busqueda'] = '%' . $busqueda . '%';
    }

    $sql .= "
        GROUP BY
            p.id_prestamo,
            p.cantidad,
            p.fecha_entrega,
            p.fecha_devolucion_programada,
            p.estado,
            r.id_recurso,
            r.codigo_interno,
            r.nombre_recurso,
            CONCAT(u.nombre, ' ', u.apellido)
        HAVING cantidad_pendiente > 0
        ORDER BY p.fecha_devolucion_programada ASC
    ";

    $consulta = $this->conexion->prepare($sql);
    $consulta->execute($parametros);

    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}


    /**
     * Historial de devoluciones registradas.
     */
    public function obtenerDevoluciones(string $busqueda = ''): array
    {
        $sql = "
            SELECT
                d.id_devolucion,
                d.id_prestamo,
                d.cantidad_devuelta,
                d.fecha_devolucion,
                d.fecha_hora,
                d.estado_recurso,
                d.observaciones,
                r.nombre_recurso,
                r.codigo_interno,
                CONCAT(u.nombre, ' ', u.apellido) AS nombre_usuario,
                '' AS apellido_usuario,
                ca.nombre_usuario AS registrado_por
            FROM devolucion d
            INNER JOIN prestamo p
                ON p.id_prestamo = d.id_prestamo
            LEFT JOIN recurso r
                ON r.id_recurso = p.id_recurso
            LEFT JOIN beneficiarios u
                ON u.id_beneficiario = p.id_beneficiario
            LEFT JOIN usuarios ca
                ON ca.id_cuenta = d.id_cuenta_registra
        ";

        $parametros = [];

        if ($busqueda !== '') {
            $sql .= "
                WHERE
                    CAST(d.id_devolucion AS CHAR) LIKE :busqueda
                    OR CAST(d.id_prestamo AS CHAR) LIKE :busqueda
                    OR r.nombre_recurso LIKE :busqueda
                    OR r.codigo_interno LIKE :busqueda
                    OR CONCAT(u.nombre, ' ', u.apellido) LIKE :busqueda
            ";

            $parametros[':busqueda'] = '%' . $busqueda . '%';
        }

        $sql .= " ORDER BY d.fecha_hora DESC";

        $consulta = $this->conexion->prepare($sql);
        $consulta->execute($parametros);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Indicadores del módulo.
     */
    public function obtenerResumen(): array
    {
        $sql = "
            SELECT
                (
                    SELECT COUNT(*)
                    FROM devolucion
                    WHERE DATE(fecha_hora) = CURDATE()
                ) AS devoluciones_hoy,

                (
                    SELECT COUNT(*)
                    FROM devolucion
                ) AS total_devoluciones,

                (
                    SELECT COUNT(*)
                    FROM prestamo p
                    WHERE p.estado IN ('Activo', 'Vencido', 'Pendiente')
                    AND p.cantidad > (
                        SELECT COALESCE(SUM(d.cantidad_devuelta), 0)
                        FROM devolucion d
                        WHERE d.id_prestamo = p.id_prestamo
                    )
                ) AS prestamos_pendientes,

                (
                    SELECT COUNT(*)
                    FROM devolucion
                    WHERE estado_recurso = 'Dañado'
                ) AS recursos_danados
        ";

        return $this->conexion->query($sql)->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Registrar una devolución parcial o completa.
     */
    public function registrarDevolucion(
        int $idPrestamo,
        int $cantidad,
        int $idCuenta,
        string $estadoRecurso,
        string $observaciones
    ): void {
        if ($idPrestamo <= 0 || $cantidad <= 0 || $idCuenta <= 0) {
            throw new InvalidArgumentException(
                'Los datos de la devolución no son válidos.'
            );
        }

        $estadosPermitidos = ['Bueno', 'Regular', 'Dañado'];

        if (!in_array($estadoRecurso, $estadosPermitidos, true)) {
            throw new InvalidArgumentException(
                'Selecciona un estado válido para el recurso.'
            );
        }

        if (mb_strlen($observaciones) > 150) {
            throw new InvalidArgumentException(
                'Las observaciones no pueden superar los 150 caracteres.'
            );
        }

        try {
            $this->conexion->beginTransaction();

            // Bloquear el préstamo para evitar devoluciones simultáneas.
            $consulta = $this->conexion->prepare("
                SELECT
                    id_prestamo,
                    id_recurso,
                    cantidad,
                    estado
                FROM prestamo
                WHERE id_prestamo = :id
                FOR UPDATE
            ");

            $consulta->execute([':id' => $idPrestamo]);
            $prestamo = $consulta->fetch(PDO::FETCH_ASSOC);

            if (!$prestamo) {
                throw new RuntimeException(
                    'El préstamo seleccionado no existe.'
                );
            }

            if (!in_array(
                $prestamo['estado'],
                ['Activo', 'Vencido', 'Pendiente'],
                true
            )) {
                throw new RuntimeException(
                    'Este préstamo ya no admite devoluciones.'
                );
            }

            // Consultar las cantidades que ya se han devuelto.
            $consulta = $this->conexion->prepare("
                SELECT COALESCE(SUM(cantidad_devuelta), 0)
                FROM devolucion
                WHERE id_prestamo = :id
            ");

            $consulta->execute([':id' => $idPrestamo]);

            $cantidadDevueltaAnterior = (int) $consulta->fetchColumn();

            $cantidadPendiente =
                (int) $prestamo['cantidad'] - $cantidadDevueltaAnterior;

            if ($cantidadPendiente <= 0) {
                throw new RuntimeException(
                    'Este préstamo ya fue devuelto completamente.'
                );
            }

            if ($cantidad > $cantidadPendiente) {
                throw new RuntimeException(
                    "Solo quedan {$cantidadPendiente} unidades pendientes por devolver."
                );
            }

            // Bloquear el recurso.
            $consulta = $this->conexion->prepare("
                SELECT id_recurso, stock_disponible, stock_total
                FROM recurso
                WHERE id_recurso = :id
                FOR UPDATE
            ");

            $consulta->execute([
                ':id' => $prestamo['id_recurso']
            ]);

            $recurso = $consulta->fetch(PDO::FETCH_ASSOC);

            if (!$recurso) {
                throw new RuntimeException(
                    'No se encontró el recurso asociado al préstamo.'
                );
            }

            // Registrar la devolución.
            $consulta = $this->conexion->prepare("
                INSERT INTO devolucion (
                    id_prestamo,
                    cantidad_devuelta,
                    fecha_devolucion,
                    id_cuenta_registra,
                    estado_recurso,
                    observaciones
                ) VALUES (
                    :id_prestamo,
                    :cantidad,
                    CURDATE(),
                    :id_cuenta,
                    :estado,
                    :observaciones
                )
            ");

            $consulta->execute([
                ':id_prestamo' => $idPrestamo,
                ':cantidad' => $cantidad,
                ':id_cuenta' => $idCuenta,
                ':estado' => $estadoRecurso,
                ':observaciones' => $observaciones !== ''
                    ? $observaciones
                    : null
            ]);

            $nuevaCantidadDevuelta =
                $cantidadDevueltaAnterior + $cantidad;

            $devolucionCompleta =
                $nuevaCantidadDevuelta >= (int) $prestamo['cantidad'];

            // Actualizar el préstamo cuando se complete la devolución.
            if ($devolucionCompleta) {
                $consulta = $this->conexion->prepare("
                    UPDATE prestamo
                    SET
                        estado = 'Devuelto',
                        fecha_devolucion_real = CURDATE(),
                        estado_recurso_devolucion = :estado,
                        observaciones_devolucion = :observaciones
                    WHERE id_prestamo = :id
                ");

                $consulta->execute([
                    ':estado' => $estadoRecurso,
                    ':observaciones' => $observaciones !== ''
                        ? $observaciones
                        : null,
                    ':id' => $idPrestamo
                ]);
            } else {
                // Si es parcial, el préstamo sigue pendiente.
                $consulta = $this->conexion->prepare("
                    UPDATE prestamo
                    SET
                        estado_recurso_devolucion = :estado,
                        observaciones_devolucion = :observaciones
                    WHERE id_prestamo = :id
                ");

                $consulta->execute([
                    ':estado' => $estadoRecurso,
                    ':observaciones' => $observaciones !== ''
                        ? $observaciones
                        : null,
                    ':id' => $idPrestamo
                ]);
            }

            // Registrar el movimiento en el historial.
            $accion = $devolucionCompleta
                ? 'Devolución completa'
                : 'Devolución parcial';

            $detalle = "Se devolvieron {$cantidad} unidad(es). "
                . "Estado del recurso: {$estadoRecurso}. "
                . "Total devuelto: {$nuevaCantidadDevuelta} de "
                . "{$prestamo['cantidad']}.";

            if ($observaciones !== '') {
                $detalle .= " Observaciones: {$observaciones}";
            }

            $consulta = $this->conexion->prepare("
                INSERT INTO historial_prestamo (
                    id_prestamo,
                    id_cuenta_accion,
                    fecha_accion,
                    accion,
                    detalle
                ) VALUES (
                    :id_prestamo,
                    :id_cuenta,
                    CURDATE(),
                    :accion,
                    :detalle
                )
            ");

            $consulta->execute([
                ':id_prestamo' => $idPrestamo,
                ':id_cuenta' => $idCuenta,
                ':accion' => $accion,
                ':detalle' => $detalle
            ]);

            // Recalcular stock con la fórmula única (préstamos pendientes + dañados).
            rs_recalcular_stock($this->conexion, (int) $prestamo['id_recurso']);

            $this->conexion->commit();

        } catch (Throwable $e) {
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }

            throw $e;
        }
    }
}
