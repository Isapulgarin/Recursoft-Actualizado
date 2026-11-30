<?php

require_once __DIR__ . '/../includes/auth.php';

$usuarioSesion = rs_requiere_admin();
$conexion = rs_pdo();

$pageTitle = 'Devoluciones';
$dashboardType = 'AD';
$activePage = 'devoluciones';

require_once __DIR__ . '/../controllers/DevolucionController.php';

function h($valor)
{
    return htmlspecialchars(
        (string) ($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$idCuenta = (int) ($usuarioSesion['id_cuenta'] ?? 0);

if ($idCuenta <= 0 || (int) ($usuarioSesion['id_rol'] ?? 0) !== 1) {
    http_response_code(403);
    exit('No tienes permiso para acceder a este módulo.');
}

$controlador = new DevolucionController($conexion);

$mensaje = '';
$tipoMensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!rs_csrf_ok()) {
        $mensaje = 'La sesión del formulario no es válida. Recarga la página.';
        $tipoMensaje = 'danger';
    } else {
        try {
            $controlador->registrarDevolucion(
                (int) ($_POST['id_prestamo'] ?? 0),
                (int) ($_POST['cantidad_devuelta'] ?? 0),
                $idCuenta,
                trim($_POST['estado_recurso'] ?? ''),
                trim($_POST['observaciones'] ?? '')
            );

            $mensaje = 'La devolución se registró correctamente.';
            $tipoMensaje = 'success';

        } catch (Throwable $e) {
            $mensaje = $e->getMessage();
            $tipoMensaje = 'danger';
        }
    }
}

$busqueda = trim($_GET['buscar'] ?? '');

try {
    $resumen = $controlador->obtenerResumen();
    $prestamosPendientes = $controlador->obtenerPrestamosPendientes($busqueda);
    $devoluciones = $controlador->obtenerDevoluciones($busqueda);
} catch (Throwable $e) {
    $resumen = [
        'devoluciones_hoy' => 0,
        'total_devoluciones' => 0,
        'prestamos_pendientes' => 0,
        'recursos_danados' => 0
    ];

    $prestamosPendientes = [];
    $devoluciones = [];

    $mensaje = 'No fue posible cargar la información: ' . $e->getMessage();
    $tipoMensaje = 'danger';
}

require_once __DIR__ . '/../includes/head.php';
?>

<link rel="stylesheet" href="../CSS/devoluciones.css">

<?php require_once __DIR__ . '/../includes/slider.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main class="devoluciones-page">

        <div class="page-heading">
            <div>
                <span class="page-eyebrow">GESTIÓN DE INVENTARIO</span>
                <h1>Devoluciones</h1>
                <p>
                    Administra las devoluciones de los recursos prestados
                    y verifica su estado al momento de recibirlos.
                </p>
            </div>

            <button
                type="button"
                class="btn btn-primary btn-nueva-devolucion"
                data-bs-toggle="modal"
                data-bs-target="#modalDevolucion"
            >
                <i class="bi bi-plus-lg"></i>
                Registrar devolución
            </button>
        </div>

        <?php if ($mensaje !== ''): ?>
            <div class="alert alert-<?= h($tipoMensaje) ?> alert-dismissible fade show">
                <?= h($mensaje) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- INDICADORES -->
        <section class="resumen-devoluciones">

            <article class="devolucion-card">
                <div class="devolucion-icono icono-azul">
                    <i class="bi bi-arrow-return-left"></i>
                </div>
                <div>
                    <span>Devoluciones registradas</span>
                    <h3><?= (int) $resumen['total_devoluciones'] ?></h3>
                    <small>Total acumulado</small>
                </div>
            </article>

            <article class="devolucion-card">
                <div class="devolucion-icono icono-verde">
                    <i class="bi bi-calendar-check"></i>
                </div>
                <div>
                    <span>Devoluciones de hoy</span>
                    <h3><?= (int) $resumen['devoluciones_hoy'] ?></h3>
                    <small>Registros del día</small>
                </div>
            </article>

            <article class="devolucion-card">
                <div class="devolucion-icono icono-naranja">
                    <i class="bi bi-hourglass-split"></i>
                </div>
                <div>
                    <span>Préstamos pendientes</span>
                    <h3><?= (int) $resumen['prestamos_pendientes'] ?></h3>
                    <small>Con unidades por devolver</small>
                </div>
            </article>

            <article class="devolucion-card">
                <div class="devolucion-icono icono-rojo">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
                <div>
                    <span>Recursos dañados</span>
                    <h3><?= (int) $resumen['recursos_danados'] ?></h3>
                    <small>Reportados al devolver</small>
                </div>
            </article>

        </section>

        <!-- PRÉSTAMOS PENDIENTES -->
        <section class="panel-devoluciones">

            <div class="panel-heading">
                <div>
                    <h2>Préstamos pendientes</h2>
                    <p>Selecciona un préstamo para registrar su devolución.</p>
                </div>
            </div>

            <form method="GET" class="filtros-devoluciones">
                <div class="buscador-devoluciones">
                    <i class="bi bi-search"></i>
                    <input
                        type="text"
                        name="buscar"
                        value="<?= h($busqueda) ?>"
                        placeholder="Buscar por préstamo, recurso o usuario..."
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    Buscar
                </button>

                <a href="devoluciones.php" class="btn btn-light">
                    Limpiar
                </a>
            </form>

            <div class="tabla-devoluciones-contenedor">
                <table class="table tabla-devoluciones align-middle">
                    <thead>
                        <tr>
                            <th>Préstamo</th>
                            <th>Recurso</th>
                            <th>Usuario</th>
                            <th>Fecha programada</th>
                            <th>Cantidad pendiente</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($prestamosPendientes)): ?>
                            <tr>
                                <td colspan="7" class="tabla-vacia">
                                    <i class="bi bi-inbox"></i>
                                    <strong>No hay préstamos pendientes</strong>
                                    <span>Los préstamos pendientes aparecerán aquí.</span>
                                </td>
                            </tr>
                        <?php else: ?>

                            <?php foreach ($prestamosPendientes as $prestamo): ?>
                                <tr>
                                    <td>
                                        <strong>#<?= (int) $prestamo['id_prestamo'] ?></strong>
                                    </td>

                                    <td>
                                        <strong><?= h($prestamo['nombre_recurso']) ?></strong>
                                        <small class="d-block text-muted">
                                            Código: <?= h($prestamo['codigo_interno']) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <?= h(
                                            trim(
                                                $prestamo['nombre_usuario'] . ' ' .
                                                $prestamo['apellido_usuario']
                                            )
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= h($prestamo['fecha_devolucion_programada']) ?>
                                    </td>

                                    <td>
                                        <span class="cantidad-pendiente">
                                            <?= (int) $prestamo['cantidad_pendiente'] ?>
                                            unidad(es)
                                        </span>
                                    </td>

                                    <td>
                                        <span class="estado-prestamo estado-<?= strtolower(h($prestamo['estado_prestamo'])) ?>">
                                            <?= h($prestamo['estado_prestamo']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-registrar"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalDevolucion"
                                            data-id="<?= (int) $prestamo['id_prestamo'] ?>"
                                            data-recurso="<?= h($prestamo['nombre_recurso']) ?>"
                                            data-cantidad="<?= (int) $prestamo['cantidad_pendiente'] ?>"
                                        >
                                            <i class="bi bi-arrow-return-left"></i>
                                            Devolver
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- HISTORIAL -->
        <section class="panel-devoluciones historial-panel">

            <div class="panel-heading">
                <div>
                    <h2>Historial de devoluciones</h2>
                    <p>Consulta los movimientos registrados en el sistema.</p>
                </div>
            </div>

            <div class="tabla-devoluciones-contenedor">
                <table class="table tabla-devoluciones align-middle">
                    <thead>
                        <tr>
                            <th>Devolución</th>
                            <th>Préstamo</th>
                            <th>Recurso</th>
                            <th>Usuario</th>
                            <th>Cantidad</th>
                            <th>Fecha</th>
                            <th>Estado del recurso</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($devoluciones)): ?>
                            <tr>
                                <td colspan="7" class="tabla-vacia">
                                    <i class="bi bi-clock-history"></i>
                                    <strong>Aún no hay devoluciones registradas</strong>
                                    <span>Los registros aparecerán aquí.</span>
                                </td>
                            </tr>
                        <?php else: ?>

                            <?php foreach ($devoluciones as $devolucion): ?>
                                <tr>
                                    <td>
                                        <strong>#<?= (int) $devolucion['id_devolucion'] ?></strong>
                                    </td>

                                    <td>
                                        #<?= (int) $devolucion['id_prestamo'] ?>
                                    </td>

                                    <td>
                                        <strong><?= h($devolucion['nombre_recurso']) ?></strong>
                                        <small class="d-block text-muted">
                                            <?= h($devolucion['codigo_interno']) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <?= h(
                                            trim(
                                                $devolucion['nombre_usuario'] . ' ' .
                                                $devolucion['apellido_usuario']
                                            )
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= (int) $devolucion['cantidad_devuelta'] ?>
                                    </td>

                                    <td>
                                        <?= h($devolucion['fecha_hora']) ?>
                                    </td>

                                    <td>
                                        <?php
                                        $claseEstado = match ($devolucion['estado_recurso']) {
                                            'Bueno' => 'estado-bueno',
                                            'Regular' => 'estado-regular',
                                            'Dañado' => 'estado-danado',
                                            default => ''
                                        };
                                        ?>

                                        <span class="estado-recurso <?= h($claseEstado) ?>">
                                            <?= h($devolucion['estado_recurso']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>
</div>

<!-- MODAL REGISTRAR DEVOLUCIÓN -->
<div
    class="modal fade"
    id="modalDevolucion"
    tabindex="-1"
    aria-labelledby="modalDevolucionLabel"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-devolucion">

            <form method="POST" id="formDevolucion">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="modalDevolucionLabel">
                            Registrar devolución
                        </h5>
                        <p>Completa los datos del recurso recibido.</p>
                    </div>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                    ></button>
                </div>

                <div class="modal-body">

                    <?= rs_csrf_field() ?>

                    <div class="mb-3">
                        <label for="id_prestamo" class="form-label">
                            Préstamo pendiente
                        </label>

                        <select
                            name="id_prestamo"
                            id="id_prestamo"
                            class="form-select"
                            required
                        >
                            <option value="">Selecciona un préstamo</option>

                            <?php foreach ($prestamosPendientes as $prestamo): ?>
                                <option
                                    value="<?= (int) $prestamo['id_prestamo'] ?>"
                                    data-cantidad="<?= (int) $prestamo['cantidad_pendiente'] ?>"
                                >
                                    #<?= (int) $prestamo['id_prestamo'] ?>
                                    - <?= h($prestamo['nombre_recurso']) ?>
                                    (<?= (int) $prestamo['cantidad_pendiente'] ?> pendientes)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="cantidad_devuelta">
                            Cantidad que se devuelve
                        </label>

                        <input
                            type="number"
                            name="cantidad_devuelta"
                            id="cantidad_devuelta"
                            class="form-control"
                            min="1"
                            required
                        >

                        <small id="ayudaCantidad" class="form-text text-muted">
                            Selecciona un préstamo para conocer la cantidad pendiente.
                        </small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="estado_recurso">
                            Estado del recurso
                        </label>

                        <select
                            name="estado_recurso"
                            id="estado_recurso"
                            class="form-select"
                            required
                        >
                            <option value="">Selecciona el estado</option>
                            <option value="Bueno">Bueno</option>
                            <option value="Regular">Regular</option>
                            <option value="Dañado">Dañado</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="observaciones">
                            Observaciones
                        </label>

                        <textarea
                            name="observaciones"
                            id="observaciones"
                            class="form-control"
                            rows="3"
                            maxlength="150"
                            placeholder="Describe las condiciones en las que se recibe el recurso..."
                        ></textarea>

                        <small class="text-muted">
                            Máximo 150 caracteres.
                        </small>
                    </div>

                    <div class="aviso-devolucion">
                        <i class="bi bi-info-circle"></i>
                        Los recursos dañados no se sumarán al inventario disponible.
                    </div>

                </div>

                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn btn-light"
                        data-bs-dismiss="modal"
                    >
                        Cancelar
                    </button>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i>
                        Guardar devolución
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalDevolucion');
    const selectPrestamo = document.getElementById('id_prestamo');
    const cantidad = document.getElementById('cantidad_devuelta');
    const ayudaCantidad = document.getElementById('ayudaCantidad');

    function actualizarCantidad() {
        const opcion = selectPrestamo.options[selectPrestamo.selectedIndex];
        const maximo = opcion ? parseInt(opcion.dataset.cantidad || '0', 10) : 0;

        cantidad.max = maximo > 0 ? maximo : '';
        cantidad.value = '';
        cantidad.placeholder = maximo > 0
            ? 'Máximo: ' + maximo
            : 'Selecciona un préstamo';

        ayudaCantidad.textContent = maximo > 0
            ? 'Hay ' + maximo + ' unidad(es) pendientes por devolver.'
            : 'Selecciona un préstamo para conocer la cantidad pendiente.';
    }

    selectPrestamo.addEventListener('change', actualizarCantidad);

    modal.addEventListener('show.bs.modal', function (event) {
        const boton = event.relatedTarget;

        if (boton && boton.dataset.id) {
            selectPrestamo.value = boton.dataset.id;
            actualizarCantidad();
        }
    });

    modal.addEventListener('hidden.bs.modal', function () {
        document.getElementById('formDevolucion').reset();
        actualizarCantidad();
    });

    cantidad.addEventListener('input', function () {
        const maximo = parseInt(cantidad.max || '0', 10);

        if (maximo > 0 && parseInt(cantidad.value || '0', 10) > maximo) {
            cantidad.setCustomValidity(
                'No puedes devolver más unidades de las pendientes.'
            );
        } else {
            cantidad.setCustomValidity('');
        }
    });
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>