<?php
/**
 * Lógica compartida para administrar cuentas de la tabla `usuarios`
 * (Administrador / Empleado). Reemplaza a empleado, administrador y cuenta_acceso.
 */
function rs_cuentas_procesar(string $tipo, string $vista, array $sesion = []): void
{
    $conexion = rs_pdo();
    $nombreTipo = strtolower($tipo);
    $volver = function (string $mensaje) use ($vista): void {
        rs_redirect($vista . '?mensaje=' . urlencode($mensaje));
        exit;
    };

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $volver('Solicitud no válida.');
    }
    if (!rs_csrf_ok()) {
        $volver('La sesión del formulario expiró. Intenta de nuevo.');
    }

    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'guardar' || $accion === 'editar') {
            $nombre = trim($_POST['nombre_usuario'] ?? '');
            $correo = strtolower(trim($_POST['correo'] ?? ''));
            $estadoPost = $_POST['estado'] ?? null;
            $estado = $estadoPost ?? 'Activo';
            $password = (string) ($_POST['password'] ?? '');
            $confirmar = (string) ($_POST['confirmar_password'] ?? $password);
            $esNuevo = $accion === 'guardar';

            $longNombre = mb_strlen($nombre, 'UTF-8');
            if ($longNombre < 2 || $longNombre > 50) {
                $volver('El nombre de usuario debe tener entre 2 y 50 caracteres.');
            }
            if (strlen($correo) > 100 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $volver('Ingresa un correo electrónico válido.');
            }
            if (!in_array($estado, ['Activo', 'Inactivo'], true)) {
                $volver('El estado seleccionado no es válido.');
            }
            if ($password === '' && $esNuevo) {
                $volver('La contraseña es obligatoria.');
            }
            if ($password !== '') {
                if (strlen($password) < 8 || strlen($password) > 72) {
                    $volver('La contraseña debe tener entre 8 y 72 bytes.');
                }
                if ($password !== $confirmar) {
                    $volver('Las contraseñas no coinciden.');
                }
            }

            $id = 0;
            if (!$esNuevo) {
                $id = (int) filter_var($_POST['id_cuenta'] ?? null, FILTER_VALIDATE_INT);
                if ($id <= 0) {
                    $volver("El {$nombreTipo} seleccionado no es válido.");
                }
                $q = $conexion->prepare("SELECT 1 FROM usuarios WHERE id_cuenta = ? AND tipo_usuario = ? LIMIT 1");
                $q->execute([$id, $tipo]);
                if (!$q->fetch()) {
                    $volver("El {$nombreTipo} que intentas editar no existe.");
                }
            }

            $q = $conexion->prepare("SELECT 1 FROM usuarios WHERE LOWER(correo) = LOWER(?) AND id_cuenta <> ? LIMIT 1");
            $q->execute([$correo, $id]);
            if ($q->fetch()) {
                $volver('Ese correo ya está registrado en otra cuenta.');
            }
            $q = $conexion->prepare("SELECT 1 FROM usuarios WHERE nombre_usuario = ? AND id_cuenta <> ? LIMIT 1");
            $q->execute([$nombre, $id]);
            if ($q->fetch()) {
                $volver('Ese nombre de usuario ya está en uso.');
            }

            if ($esNuevo) {
                $conexion->prepare(
                    "INSERT INTO usuarios (nombre_usuario, tipo_usuario, correo, password, estado) VALUES (?, ?, ?, ?, ?)"
                )->execute([$nombre, $tipo, $correo, rs_password_hash_safe($password), $estado]);
                $volver(ucfirst($nombreTipo) . ' registrado correctamente.');
            }

            if ($estadoPost !== null && $id === (int) ($sesion['id_cuenta'] ?? 0) && $estado === 'Inactivo') {
                $volver('No puedes desactivar tu propia cuenta.');
            }
            $sets = 'nombre_usuario = ?, correo = ?';
            $params = [$nombre, $correo];
            if ($estadoPost !== null) {
                $sets .= ', estado = ?';
                $params[] = $estado;
            }
            if ($password !== '') {
                $sets .= ', password = ?';
                $params[] = rs_password_hash_safe($password);
            }
            $params[] = $id;
            $conexion->prepare("UPDATE usuarios SET $sets WHERE id_cuenta = ?")->execute($params);
            $volver(ucfirst($nombreTipo) . ' actualizado correctamente.');
        }

        if ($accion === 'cambiar_estado') {
            $id = (int) filter_var($_POST['id_cuenta'] ?? null, FILTER_VALIDATE_INT);
            if ($id <= 0) {
                $volver("El identificador del {$nombreTipo} no es válido.");
            }
            if ($id === (int) ($sesion['id_cuenta'] ?? 0)) {
                $volver('No puedes desactivar tu propia cuenta.');
            }
            $q = $conexion->prepare("SELECT estado FROM usuarios WHERE id_cuenta = ? AND tipo_usuario = ? LIMIT 1");
            $q->execute([$id, $tipo]);
            $fila = $q->fetch(PDO::FETCH_ASSOC);
            if (!$fila) {
                $volver("No se encontró el {$nombreTipo} seleccionado.");
            }
            $nuevo = $fila['estado'] === 'Activo' ? 'Inactivo' : 'Activo';
            $conexion->prepare("UPDATE usuarios SET estado = ? WHERE id_cuenta = ?")->execute([$nuevo, $id]);
            $volver('Estado del ' . $nombreTipo . ' actualizado correctamente.');
        }

        $volver('La acción solicitada no es válida.');
    } catch (Throwable $e) {
        error_log('Error en cuentas (' . $tipo . '): ' . $e->getMessage());
        $volver('Ocurrió un error al procesar la información. Revisa los datos y la base de datos.');
    }
}
