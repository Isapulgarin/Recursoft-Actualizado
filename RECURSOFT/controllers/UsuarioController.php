<?php
require_once __DIR__ . '/../includes/auth.php';
rs_requiere_admin();
$conexion = rs_pdo();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rs_redirect('dashboardAD/usuarios.php');
}

if (!rs_csrf_ok()) {
    rs_redirect('dashboardAD/usuarios.php?mensaje=' . urlencode('La sesión del formulario expiró. Vuelve a intentarlo.'));
}

function volver($mensaje) {
    rs_redirect('dashboardAD/usuarios.php?mensaje=' . urlencode($mensaje));
}

try {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar' || $accion === 'editar') {
        $nombreUsuario = trim($_POST['nombre_usuario'] ?? '');
        $tipoUsuario = trim($_POST['tipo_usuario'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $estado = trim($_POST['estado'] ?? 'Activo');

        if ($nombreUsuario === '' || $tipoUsuario === '' || $correo === '') {
            volver('Completa todos los campos obligatorios.');
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            volver('Ingresa un correo electrónico válido.');
        }

        if (!in_array($tipoUsuario, ['Administrador', 'Empleado'], true)) {
            volver('Selecciona un tipo de usuario válido.');
        }

        if (!in_array($estado, ['Activo', 'Inactivo'], true)) {
            volver('Selecciona un estado válido.');
        }

        if ($accion === 'guardar') {
            if ($password === '') {
                volver('Ingresa una contraseña para el usuario.');
            }

            $validarCorreo = $conexion->prepare(
                "SELECT COUNT(*) FROM usuarios WHERE correo = :correo"
            );
            $validarCorreo->execute([':correo' => $correo]);

            if ($validarCorreo->fetchColumn() > 0) {
                volver('Ese correo ya está registrado.');
            }

            $sql = "INSERT INTO usuarios
                    (nombre_usuario, tipo_usuario, correo, password, estado)
                    VALUES
                    (:nombre_usuario, :tipo_usuario, :correo, :password, :estado)";

            $consulta = $conexion->prepare($sql);
            $consulta->execute([
                ':nombre_usuario' => $nombreUsuario,
                ':tipo_usuario' => $tipoUsuario,
                ':correo' => $correo,
                ':password' => rs_password_hash_safe($password),
                ':estado' => $estado
            ]);

            volver('Usuario registrado correctamente.');
        }

        if ($accion === 'editar') {
            $idUsuario = filter_input(INPUT_POST, 'id_cuenta', FILTER_VALIDATE_INT);

            if (!$idUsuario) {
                volver('El usuario seleccionado no es válido.');
            }

            $validarCorreo = $conexion->prepare(
                "SELECT COUNT(*) FROM usuarios
                 WHERE correo = :correo AND id_cuenta <> :id_cuenta"
            );

            $validarCorreo->execute([
                ':correo' => $correo,
                ':id_cuenta' => $idUsuario
            ]);

            if ($validarCorreo->fetchColumn() > 0) {
                volver('Ese correo ya está registrado por otra persona.');
            }

            $sets = "nombre_usuario = :nombre_usuario, tipo_usuario = :tipo_usuario,
                     correo = :correo, estado = :estado";
            $params = [
                ':nombre_usuario' => $nombreUsuario,
                ':tipo_usuario' => $tipoUsuario,
                ':correo' => $correo,
                ':estado' => $estado,
                ':id_cuenta' => $idUsuario
            ];
            if ($password !== '') {
                $sets .= ", password = :password";
                $params[':password'] = rs_password_hash_safe($password);
            }

            $consulta = $conexion->prepare("UPDATE usuarios SET $sets WHERE id_cuenta = :id_cuenta");
            $consulta->execute($params);

            volver('Usuario actualizado correctamente.');
        }
    }

    if ($accion === 'eliminar') {
        $idUsuario = filter_input(INPUT_POST, 'id_cuenta', FILTER_VALIDATE_INT);

        if (!$idUsuario) {
            volver('El usuario seleccionado no es válido.');
        }

        $consulta = $conexion->prepare(
            "DELETE FROM usuarios WHERE id_cuenta = :id_cuenta"
        );

        $consulta->execute([':id_cuenta' => $idUsuario]);

        volver('Usuario eliminado correctamente.');
    }

    volver('La acción solicitada no es válida.');

} catch (PDOException $e) {
    error_log('Error UsuarioController: ' . $e->getMessage());

    if ($e->getCode() === '23000') {
        volver('No se puede eliminar este usuario porque tiene registros relacionados.');
    }

    volver('Ocurrió un error al procesar el usuario. Revisa la base de datos.');
} catch (Throwable $e) {
    error_log('Error UsuarioController: ' . $e->getMessage());
    volver('Ocurrió un error inesperado.');
}
