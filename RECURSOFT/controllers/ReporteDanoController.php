<?php
/**
 * CRUD de reportes de daño (empleado).
 * CREATE: guardar | UPDATE: editar | DELETE: eliminar | READ: dashboardEM/reporte_danos.php
 * Un empleado solo puede editar/eliminar SUS reportes mientras estén en estado "Reportado".
 */
require_once __DIR__ . '/_post.php';

$volver = 'dashboardEM/reporte_danos.php';

if (!rs_post_valido('empleado')) {
    rs_redirect($volver);
}

$conexion = rs_pdo();
$idCuenta = (int) (rs_usuario_sesion()['id_cuenta'] ?? 0);
$accion = $_POST['accion'] ?? '';
$tipos = ['Físico', 'Funcional', 'Pérdida de accesorio'];
$prioridades = ['Baja', 'Media', 'Alta'];

try {
    if ($accion === 'guardar' || $accion === 'editar') {
        $idRecurso = (int) ($_POST['id_recurso'] ?? 0);
        $tipo = trim($_POST['tipo_dano'] ?? '');
        $prioridad = trim($_POST['prioridad'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $largo = function_exists('mb_strlen') ? mb_strlen($descripcion, 'UTF-8') : strlen($descripcion);

        if ($idRecurso <= 0 || !in_array($tipo, $tipos, true) || !in_array($prioridad, $prioridades, true)) {
            throw new Exception('Completa recurso, tipo y prioridad correctamente.');
        }
        if ($largo < 10 || $largo > 500) {
            throw new Exception('La descripción debe tener entre 10 y 500 caracteres.');
        }
        $existe = $conexion->prepare('SELECT 1 FROM recurso WHERE id_recurso = :id');
        $existe->execute([':id' => $idRecurso]);
        if (!$existe->fetchColumn()) {
            throw new Exception('El recurso seleccionado no existe.');
        }

        if ($accion === 'guardar') {
            $conexion->prepare('INSERT INTO reporte_dano (id_cuenta_reporta, id_recurso, tipo_dano, prioridad, descripcion)
                                VALUES (:c, :r, :t, :p, :d)')
                ->execute([':c' => $idCuenta, ':r' => $idRecurso, ':t' => $tipo, ':p' => $prioridad, ':d' => $descripcion]);
            rs_flash('ok', 'Reporte de daño enviado correctamente.');
        } else {
            $id = (int) ($_POST['id_reporte_dano'] ?? 0);
            $act = $conexion->prepare("UPDATE reporte_dano
                SET id_recurso = :r, tipo_dano = :t, prioridad = :p, descripcion = :d
                WHERE id_reporte_dano = :id AND id_cuenta_reporta = :c AND estado = 'Reportado'");
            $act->execute([':r' => $idRecurso, ':t' => $tipo, ':p' => $prioridad, ':d' => $descripcion, ':id' => $id, ':c' => $idCuenta]);
            if ($act->rowCount() === 0) {
                throw new Exception('No se pudo editar: el reporte no existe, no es tuyo o ya fue atendido.');
            }
            rs_flash('ok', 'Reporte actualizado correctamente.');
        }
    } elseif ($accion === 'eliminar') {
        $id = (int) ($_POST['id_reporte_dano'] ?? 0);
        $del = $conexion->prepare("DELETE FROM reporte_dano
            WHERE id_reporte_dano = :id AND id_cuenta_reporta = :c AND estado = 'Reportado'");
        $del->execute([':id' => $id, ':c' => $idCuenta]);
        if ($del->rowCount() === 0) {
            throw new Exception('No se pudo eliminar: el reporte no existe, no es tuyo o ya fue atendido.');
        }
        rs_flash('ok', 'Reporte eliminado correctamente.');
    } else {
        throw new Exception('La acción solicitada no es válida.');
    }
} catch (PDOException $e) {
    error_log('ReporteDanoController: ' . $e->getMessage());
    rs_flash('error', 'No se pudo completar la operación. Intenta de nuevo.');
} catch (Exception $e) {
    rs_flash('error', $e->getMessage());
}

rs_redirect($volver);
