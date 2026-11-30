<?php

$pageTitle = 'Mi Perfil';
$dashboardType = 'EM';
$activePage = 'perfil';

require_once __DIR__ . '/../includes/auth.php';

$usuarioSesion = rs_requiere_empleado();
$conexion = rs_pdo();

/* =====================================================
   CONSULTAR INFORMACIÓN DEL EMPLEADO
===================================================== */

$empleado = [];

try {

    $idEmpleado = $usuarioSesion['id_empleado'];

    $sql = "SELECT
                id_cuenta AS id_empleado,
                nombre_usuario AS nombre,
                tipo_usuario AS cargo,
                correo,
                estado
            FROM usuarios
            WHERE id_cuenta = :id_empleado
              AND tipo_usuario = 'Empleado'
            LIMIT 1";
    $consulta = $conexion->prepare($sql);

    $consulta->execute([
        ':id_empleado' => $idEmpleado
    ]);

    $empleado = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$empleado) {
        throw new Exception('No se encontró la información del empleado.');
    }

} catch (PDOException $e) {

    error_log('Error al consultar el perfil: ' . $e->getMessage());
    $error = 'No fue posible cargar la información del perfil.';

} catch (Exception $e) {

    $error = $e->getMessage();

}

/* =====================================================
   FUNCIÓN PARA MOSTRAR DATOS DE FORMA SEGURA
===================================================== */

function perfil_h($valor)
{
    return htmlspecialchars(
        (string)($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sliderEM.php';
require_once __DIR__ . '/../includes/navbarEM.php';

?>

<main class="main-content" id="inicioPerfil">

    <!-- ENCABEZADO -->
    <div class="page-heading section-gap">
        <h1>Mi Perfil</h1>
        <p>
            Consulta tu información personal y los datos registrados en RecurSoft.
        </p>
    </div>

    <!-- MENSAJES -->
    <?php if (!empty($error)): ?>

        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle me-2"></i>
            <?php echo perfil_h($error); ?>
        </div>

    <?php endif; ?>

    <?php if (!empty($empleado)): ?>

        <div class="card-rs overflow-hidden">

            <!-- PORTADA -->
            <div class="profile-cover"></div>

            <div class="px-3 px-md-4 pb-4">

                <!-- AVATAR -->
                <img
                    class="profile-avatar"
                    src="<?php echo rs_h(RS_BASE); ?>IMG/avatar.png"
                    alt="Avatar del empleado"
                >

                <!-- INFORMACIÓN DEL EMPLEADO -->
                <div class="mt-3">

                    <h3 class="fw-bold mb-1">
                        <?php
                        echo perfil_h(
                            $empleado['nombre']
                        );
                        ?>
                    </h3>

                    <p class="text-secondary mb-2">
                        <?php echo perfil_h($empleado['cargo']); ?>
                    </p>

                    <span class="badge bg-success">
                        <?php echo perfil_h($empleado['estado']); ?>
                    </span>

                </div>

                <hr class="my-4">

                <!-- FORMULARIO DE INFORMACIÓN -->
                <form class="form-visual row g-3 mt-1">

                    <div class="col-12 col-md-6">

                        <label class="form-label" for="nombrePerfil">
                            Nombre
                        </label>

                        <input
                            class="form-control"
                            id="nombrePerfil"
                            type="text"
                            value="<?php echo perfil_h($empleado['nombre']); ?>"
                            readonly
                        >

                    </div>

                    <div class="col-12 col-md-6">

                        <label class="form-label" for="correoPerfil">
                            Correo electrónico
                        </label>

                        <input
                            class="form-control"
                            id="correoPerfil"
                            type="email"
                            value="<?php echo perfil_h($empleado['correo']); ?>"
                            readonly
                        >

                    </div>

                    <div class="col-12 col-md-6">

                        <label class="form-label" for="cargoPerfil">
                            Cargo
                        </label>

                        <input
                            class="form-control"
                            id="cargoPerfil"
                            type="text"
                            value="<?php echo perfil_h($empleado['cargo']); ?>"
                            readonly
                        >

                    </div>

                    <div class="col-12 col-md-6">

                        <label class="form-label" for="estadoPerfil">
                            Estado
                        </label>

                        <input
                            class="form-control"
                            id="estadoPerfil"
                            type="text"
                            value="<?php echo perfil_h($empleado['estado']); ?>"
                            readonly
                        >

                    </div>

                </form>

            </div>
        </div>

    <?php endif; ?>

</main>

<!-- BOTÓN VOLVER ARRIBA -->
<a
    href="#inicioPerfil"
    class="btn-volver-arriba"
    title="Volver arriba"
    aria-label="Volver al inicio de la página"
>
    <i class="bi bi-arrow-up"></i>
</a>

<?php

require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/scripts.php';

?>