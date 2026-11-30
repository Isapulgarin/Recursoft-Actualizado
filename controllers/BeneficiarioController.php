<?php

require_once __DIR__ . '/../includes/auth.php';

rs_requiere_admin();

$conexion = rs_pdo();

header('Content-Type: application/json; charset=utf-8');

/* RESPUESTA JSON */

function responder($exito, $mensaje, $datos = [], $codigo = 200)
{
    global $conexion;

    if ($exito) {
        $consulta = $conexion->query("
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN estado = 'Activo' THEN 1 ELSE 0 END), 0) AS activos,
                COALESCE(SUM(CASE WHEN estado = 'Inactivo' THEN 1 ELSE 0 END), 0) AS inactivos
            FROM beneficiarios
        ");

        $datos['resumen'] = $consulta->fetch(PDO::FETCH_ASSOC);
    }

    http_response_code($codigo);

    echo json_encode([
        'exito' => $exito,
        'mensaje' => $mensaje,
        'datos' => $datos
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

/* FUNCIONES */

function limpiarDato($valor)
{
    return trim((string)($valor ?? ''));
}

function longitudTexto($texto)
{
    return function_exists('mb_strlen')
        ? mb_strlen($texto, 'UTF-8')
        : strlen($texto);
}

function idPositivo($valor)
{
    $id = filter_var($valor, FILTER_VALIDATE_INT);

    return ($id !== false && $id > 0) ? $id : false;
}

function validarPersona($nombre)
{
    return longitudTexto($nombre) >= 2
        && longitudTexto($nombre) <= 100
        && preg_match("/^[\p{L}\p{M}]+(?:[ '\-][\p{L}\p{M}]+)*$/u", $nombre);
}

function validarTelefono($telefono)
{
    return $telefono === ''
        || (
            longitudTexto($telefono) <= 20
            && preg_match('/^\+?[\d\s()-]{7,20}$/', $telefono)
        );
}

/* VALIDACIONES GENERALES */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.', [], 405);
}

$esAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';

if (!$esAjax) {
    responder(false, 'Solicitud no válida.', [], 400);
}

if (!rs_csrf_ok()) {
    responder(false, 'Tu sesión ha expirado. Recarga la página e inténtalo nuevamente.', [], 403);
}

$accion = limpiarDato($_POST['accion'] ?? '');

$tiposPermitidos = [
    'Docente',
    'Administrativo',
    'Estudiante',
    'Oficios varios'
];

$estadosPermitidos = [
    'Activo',
    'Inactivo'
];

try {

    /* REGISTRAR BENEFICIARIO */

    if ($accion === 'guardar') {

        $tipo = limpiarDato($_POST['tipo_beneficiario'] ?? '');
        $nombre = limpiarDato($_POST['nombre'] ?? '');
        $apellido = limpiarDato($_POST['apellido'] ?? '');
        $correo = strtolower(limpiarDato($_POST['correo'] ?? ''));
        $telefono = limpiarDato($_POST['telefono'] ?? '');
        $estado = limpiarDato($_POST['estado'] ?? 'Activo');

        if (!in_array($tipo, $tiposPermitidos, true)) {
            responder(false, 'Selecciona un tipo de beneficiario válido.', [], 422);
        }

        if (!validarPersona($nombre)) {
            responder(false, 'El nombre debe tener entre 2 y 100 caracteres y contener letras.', [], 422);
        }

        if (!validarPersona($apellido)) {
            responder(false, 'El apellido debe tener entre 2 y 100 caracteres y contener letras.', [], 422);
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || longitudTexto($correo) > 100) {
            responder(false, 'Ingresa un correo electrónico válido.', [], 422);
        }

        if (!validarTelefono($telefono)) {
            responder(false, 'Ingresa un teléfono válido.', [], 422);
        }

        if (!in_array($estado, $estadosPermitidos, true)) {
            responder(false, 'Selecciona un estado válido.', [], 422);
        }

        $consulta = $conexion->prepare("
            INSERT INTO beneficiarios
            (tipo_beneficiario, nombre, apellido, correo, telefono, estado)
            VALUES
            (:tipo, :nombre, :apellido, :correo, :telefono, :estado)
        ");

        $consulta->execute([
            ':tipo' => $tipo,
            ':nombre' => $nombre,
            ':apellido' => $apellido,
            ':correo' => $correo,
            ':telefono' => $telefono !== '' ? $telefono : null,
            ':estado' => $estado
        ]);

        $id = (int)$conexion->lastInsertId();

        responder(true, 'Beneficiario registrado correctamente.', [
            'id_beneficiario' => $id,
            'tipo_beneficiario' => $tipo,
            'nombre' => $nombre,
            'apellido' => $apellido,
            'correo' => $correo,
            'telefono' => $telefono,
            'estado' => $estado
        ]);
    }

    /* EDITAR BENEFICIARIO */

    if ($accion === 'editar') {

        $id = idPositivo($_POST['id_beneficiario'] ?? null);

        if (!$id) {
            responder(false, 'El beneficiario seleccionado no es válido.', [], 422);
        }

        $tipo = limpiarDato($_POST['tipo_beneficiario'] ?? '');
        $nombre = limpiarDato($_POST['nombre'] ?? '');
        $apellido = limpiarDato($_POST['apellido'] ?? '');
        $correo = strtolower(limpiarDato($_POST['correo'] ?? ''));
        $telefono = limpiarDato($_POST['telefono'] ?? '');
        $estado = limpiarDato($_POST['estado'] ?? '');

        if (!in_array($tipo, $tiposPermitidos, true)) {
            responder(false, 'Selecciona un tipo de beneficiario válido.', [], 422);
        }

        if (!validarPersona($nombre)) {
            responder(false, 'El nombre no es válido.', [], 422);
        }

        if (!validarPersona($apellido)) {
            responder(false, 'El apellido no es válido.', [], 422);
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || longitudTexto($correo) > 100) {
            responder(false, 'Ingresa un correo electrónico válido.', [], 422);
        }

        if (!validarTelefono($telefono)) {
            responder(false, 'Ingresa un teléfono válido.', [], 422);
        }

        if (!in_array($estado, $estadosPermitidos, true)) {
            responder(false, 'Selecciona un estado válido.', [], 422);
        }

        $consulta = $conexion->prepare("
            UPDATE beneficiarios
            SET
                tipo_beneficiario = :tipo,
                nombre = :nombre,
                apellido = :apellido,
                correo = :correo,
                telefono = :telefono,
                estado = :estado
            WHERE id_beneficiario = :id
        ");

        $consulta->execute([
            ':tipo' => $tipo,
            ':nombre' => $nombre,
            ':apellido' => $apellido,
            ':correo' => $correo,
            ':telefono' => $telefono !== '' ? $telefono : null,
            ':estado' => $estado,
            ':id' => $id
        ]);

        $verificar = $conexion->prepare("
            SELECT id_beneficiario
            FROM beneficiarios
            WHERE id_beneficiario = ?
        ");

        $verificar->execute([$id]);

        if (!$verificar->fetch(PDO::FETCH_ASSOC)) {
            responder(false, 'El beneficiario no existe.', [], 404);
        }

        responder(true, 'Beneficiario actualizado correctamente.', [
            'id_beneficiario' => $id,
            'tipo_beneficiario' => $tipo,
            'nombre' => $nombre,
            'apellido' => $apellido,
            'correo' => $correo,
            'telefono' => $telefono,
            'estado' => $estado
        ]);
    }

    /* ACTIVAR Y DESACTIVAR */

    if ($accion === 'cambiar_estado') {

        $id = idPositivo($_POST['id_beneficiario'] ?? null);
        $estado = limpiarDato($_POST['estado'] ?? '');

        if (!$id) {
            responder(false, 'El beneficiario seleccionado no es válido.', [], 422);
        }

        if (!in_array($estado, $estadosPermitidos, true)) {
            responder(false, 'El estado seleccionado no es válido.', [], 422);
        }

        $consulta = $conexion->prepare("
            UPDATE beneficiarios
            SET estado = :estado
            WHERE id_beneficiario = :id
        ");

        $consulta->execute([
            ':estado' => $estado,
            ':id' => $id
        ]);

        $verificar = $conexion->prepare("
            SELECT id_beneficiario
            FROM beneficiarios
            WHERE id_beneficiario = ?
        ");

        $verificar->execute([$id]);

        if (!$verificar->fetch(PDO::FETCH_ASSOC)) {
            responder(false, 'El beneficiario no existe.', [], 404);
        }

        responder(
            true,
            $estado === 'Activo'
                ? 'Beneficiario activado correctamente.'
                : 'Beneficiario desactivado correctamente.',
            [
                'id_beneficiario' => $id,
                'estado' => $estado
            ]
        );
    }

    responder(false, 'La acción solicitada no es válida.', [], 400);

} catch (PDOException $e) {

    error_log('Error BeneficiarioController: ' . $e->getMessage());

    if ($e->getCode() === '23000') {
        responder(false, 'Este correo electrónico ya está registrado.', [], 409);
    }

    responder(false, 'Ocurrió un error al guardar la información.', [], 500);

} catch (Throwable $e) {

    error_log('Error BeneficiarioController: ' . $e->getMessage());

    responder(false, 'Ocurrió un error inesperado.', [], 500);
}
