<?php
/**
 * RecurSoft - Controlador de autenticación.
 */

require_once __DIR__ . '/../includes/auth.php';

$conexion = rs_pdo();

/**
 * INICIAR SESIÓN
 */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'login'
) {
    $identificador = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identificador === '' || $password === '') {
        rs_flash('error', 'Ingrese su correo o nombre de usuario y contraseña.');
        rs_redirect('login.php');
    }

    if (!rs_csrf_ok()) {
        rs_flash('error', 'La sesión del formulario expiró. Vuelva a intentar.');
        rs_redirect('login.php');
    }

    try {
        $stmt = $conexion->prepare("
            SELECT id_cuenta, nombre_usuario, tipo_usuario, correo, password, estado
            FROM usuarios
            WHERE correo = :correo OR nombre_usuario = :usuario
            LIMIT 1
        ");
        $stmt->execute(['correo' => $identificador, 'usuario' => $identificador]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $guardado = $user ? (string) $user['password'] : '';
        $info = $guardado !== '' ? password_get_info($guardado) : ['algo' => null];
        $esHash = !empty($info['algo']);

        // Acepta hash (password_hash) o texto plano heredado de la BD.
        $passOk = $user && (
            $esHash
                ? password_verify($password, $guardado)
                : hash_equals($guardado, $password)
        );

        if (!$passOk) {
            rs_flash('error', 'Usuario o contraseña incorrectos.');
            rs_redirect('login.php');
        }

        if (strcasecmp(trim((string) $user['estado']), 'Activo') !== 0) {
            rs_flash('error', 'Esta cuenta se encuentra inactiva.');
            rs_redirect('login.php');
        }

        $tipo = strtolower(trim((string) $user['tipo_usuario']));
        if ($tipo === 'administrador') {
            $idRol = 1;
            $nombreRol = 'Administrador';
        } elseif ($tipo === 'empleado') {
            $idRol = 2;
            $nombreRol = 'Empleado';
        } else {
            rs_flash('error', 'El rol de esta cuenta no tiene acceso.');
            rs_redirect('login.php');
        }

        // Migrar a hash si estaba en texto plano o el hash es antiguo.
        if (!$esHash || password_needs_rehash($guardado, PASSWORD_DEFAULT)) {
            $conexion->prepare("UPDATE usuarios SET password = :p WHERE id_cuenta = :id")
                ->execute(['p' => rs_password_hash_safe($password), 'id' => $user['id_cuenta']]);
        }

        rs_login_usuario([
            'id_cuenta' => $user['id_cuenta'],
            'id_administrador' => $idRol === 1 ? $user['id_cuenta'] : null,
            'id_empleado' => $idRol === 2 ? $user['id_cuenta'] : null,
            'id_rol' => $idRol,
            'nombre_rol' => $nombreRol,
            'nombre' => $user['nombre_usuario'] ?? '',
            'apellido' => '',
            'correo' => $user['correo'],
        ]);

        rs_redirect($idRol === 1 ? 'dashboardAD/index.php' : 'dashboardEM/index.php');

    } catch (PDOException $e) {

        error_log(
            'Error de autenticación RecurSoft: ' . $e->getMessage()
        );

        rs_flash(
            'error',
            'Ocurrió un error al iniciar sesión. Verifique la configuración.'
        );

        rs_redirect('login.php');
    }
}

/**
 * CERRAR SESIÓN
 */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'logout'
) {
    if (!rs_csrf_ok()) {
        rs_flash('error', 'La sesión del formulario expiró. Vuelva a intentar.');
        rs_redirect('login.php');
    }

    rs_logout();
    rs_redirect('login.php?logout=success');
}

rs_redirect('login.php');