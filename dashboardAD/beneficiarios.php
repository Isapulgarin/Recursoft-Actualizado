<?php

$pageTitle = 'Beneficiarios';
$dashboardType = 'AD';
$activePage = 'beneficiarios';

require_once __DIR__ . '/../includes/auth.php';

rs_requiere_admin();

$conexion = rs_pdo();

/* FUNCIONES */

function limpiar($valor)
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

/* VARIABLES */

$beneficiarios = [];
$errorConsulta = '';

$buscar = trim($_GET['buscar'] ?? '');
$estado = trim($_GET['estado'] ?? '');

$totalBeneficiarios = 0;
$totalActivos = 0;
$totalInactivos = 0;

$tiposBeneficiarios = [
    'Docente',
    'Administrativo',
    'Estudiante',
    'Oficios varios'
];

/* CONSULTAR BENEFICIARIOS */

try {

    $sql = "SELECT * FROM beneficiarios WHERE 1=1";
    $parametros = [];

    if ($buscar !== '') {

        $sql .= " AND (
            tipo_beneficiario LIKE :tipo
            OR nombre LIKE :nombre
            OR apellido LIKE :apellido
            OR correo LIKE :correo
            OR telefono LIKE :telefono
        )";

        $texto = "%{$buscar}%";

        $parametros[':tipo'] = $texto;
        $parametros[':nombre'] = $texto;
        $parametros[':apellido'] = $texto;
        $parametros[':correo'] = $texto;
        $parametros[':telefono'] = $texto;
    }

    if (in_array($estado, ['Activo', 'Inactivo'], true)) {
        $sql .= " AND estado = :estado";
        $parametros[':estado'] = $estado;
    }

    $sql .= " ORDER BY id_beneficiario DESC";

    $consulta = $conexion->prepare($sql);
    $consulta->execute($parametros);

    $beneficiarios = $consulta->fetchAll(PDO::FETCH_ASSOC);

    $totalBeneficiarios = (int)$conexion
        ->query("SELECT COUNT(*) FROM beneficiarios")
        ->fetchColumn();

    $totalActivos = (int)$conexion
        ->query("SELECT COUNT(*) FROM beneficiarios WHERE estado = 'Activo'")
        ->fetchColumn();

    $totalInactivos = (int)$conexion
        ->query("SELECT COUNT(*) FROM beneficiarios WHERE estado = 'Inactivo'")
        ->fetchColumn();

} catch (PDOException $e) {

    error_log('Error en beneficiarios.php: ' . $e->getMessage());

    $errorConsulta = 'No fue posible cargar la información de los beneficiarios.';
}

?>

<?php include __DIR__ . '/../includes/head.php'; ?>

<link rel="stylesheet" href="../CSS/Empleados.css">

<?php include __DIR__ . '/../includes/slider.php'; ?>

<div class="main-content">

    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <div class="container-fluid empleados-page">

        <!-- ENCABEZADO -->

        <div class="page-heading">

            <div>
                <span class="empleados-etiqueta">
                    <i class="bi bi-people"></i>
                    ADMINISTRACIÓN
                </span>

                <h2>Gestión de beneficiarios</h2>

                <p>
                    Administra la información personal y los registros
                    de los beneficiarios de RecurSoft.
                </p>
            </div>

            <button
                class="btn btn-primary btn-registrar"
                type="button"
                data-bs-toggle="modal"
                data-bs-target="#modalBeneficiario">

                <i class="bi bi-person-plus"></i>
                Registrar beneficiario

            </button>

        </div>

        <!-- CONTENEDOR DE NOTIFICACIONES -->

        <div
            id="contenedorToastBeneficiarios"
            class="rs-toast-contenedor"
            aria-live="polite"
            aria-atomic="true">
        </div>

        <!-- ERROR DE CONSULTA -->

        <?php if ($errorConsulta): ?>

            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i>
                <?= limpiar($errorConsulta) ?>
            </div>

        <?php endif; ?>

        <!-- TARJETAS -->

        <div class="row resumen-empleados">

            <div class="col-md-4 mb-3">
                <div class="empleado-card">

                    <div class="empleado-card-icono icono-azul">
                        <i class="bi bi-people-fill"></i>
                    </div>

                    <div>
                        <span>Total beneficiarios</span>
                        <h3 id="totalBeneficiarios"><?= $totalBeneficiarios ?></h3>
                    </div>

                </div>
            </div>

            <div class="col-md-4 mb-3">
                <div class="empleado-card">

                    <div class="empleado-card-icono icono-verde">
                        <i class="bi bi-person-check-fill"></i>
                    </div>

                    <div>
                        <span>Beneficiarios activos</span>
                        <h3 id="totalActivos"><?= $totalActivos ?></h3>
                    </div>

                </div>
            </div>

            <div class="col-md-4 mb-3">
                <div class="empleado-card">

                    <div class="empleado-card-icono icono-gris">
                        <i class="bi bi-person-x-fill"></i>
                    </div>

                    <div>
                        <span>Beneficiarios inactivos</span>
                        <h3 id="totalInactivos"><?= $totalInactivos ?></h3>
                    </div>

                </div>
            </div>

        </div>

        <!-- FILTROS -->

        <div class="filtros-empleados">

            <div class="filtros-header">

                <div class="filtros-titulo">

                    <div class="filtros-icono">
                        <i class="bi bi-funnel"></i>
                    </div>

                    <div>
                        <h5>Buscar beneficiarios</h5>
                        <p>Utiliza los filtros para encontrar un beneficiario.</p>
                    </div>

                </div>

                <span class="filtros-etiqueta">FILTROS</span>

            </div>

            <form method="GET" class="form-filtros" id="formFiltrosBeneficiarios">

                <div class="row g-3">

                    <div class="col-lg-8 col-md-7">

                        <label class="form-label">Buscar beneficiario</label>

                        <div class="buscador-input">

                            <i class="bi bi-search"></i>

                            <input
                                type="text"
                                id="buscarBeneficiario"
                                name="buscar"
                                class="form-control"
                                placeholder="Nombre, apellido, correo, teléfono o tipo"
                                value="<?= limpiar($buscar) ?>"
                                autocomplete="off">

                        </div>

                    </div>

                    <div class="col-lg-4 col-md-5">

                        <label class="form-label">Estado</label>

                        <div class="filtro-select">

                            <i class="bi bi-toggle-on"></i>

                            <select
                                name="estado"
                                id="filtroEstadoBeneficiario"
                                class="form-select">

                                <option value="">Todos los estados</option>

                                <option
                                    value="Activo"
                                    <?= $estado === 'Activo' ? 'selected' : '' ?>>
                                    Activo
                                </option>

                                <option
                                    value="Inactivo"
                                    <?= $estado === 'Inactivo' ? 'selected' : '' ?>>
                                    Inactivo
                                </option>

                            </select>

                        </div>

                    </div>

                </div>

                <div class="filtros-footer">

                    <div class="filtros-info">
                        <i class="bi bi-info-circle"></i>
                        Los resultados se actualizarán automáticamente.
                    </div>

                    <div class="filtros-botones">

                        <a href="beneficiarios.php" class="btn-limpiar-filtros">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            Limpiar
                        </a>

                        <button type="submit" class="btn-aplicar-filtros">
                            <i class="bi bi-search"></i>
                            Aplicar filtros
                        </button>

                    </div>

                </div>

            </form>

        </div>

        <!-- TABLA -->

        <div class="tabla-empleados-contenedor">

            <div class="tabla-empleados-encabezado">

                <div>
                    <h5>Listado de beneficiarios</h5>
                    <p>Información de los beneficiarios registrados en el sistema.</p>
                </div>

                <span class="contador-empleados">

                    <i class="bi bi-people"></i>
                    <?= count($beneficiarios) ?> registros

                </span>

            </div>

            <div class="table-responsive">

                <table class="table tabla-empleados">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tipo de beneficiario</th>
                            <th>Nombre</th>
                            <th>Apellido</th>
                            <th>Correo</th>
                            <th>Teléfono</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody id="tablaBeneficiarios">

                    <?php if (!empty($beneficiarios)): ?>

                        <?php foreach ($beneficiarios as $beneficiario): ?>

                            <tr data-id="<?= limpiar($beneficiario['id_beneficiario']) ?>">

                                <td>
                                    <span class="id-empleado">
                                        #<?= limpiar($beneficiario['id_beneficiario']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= limpiar($beneficiario['tipo_beneficiario']) ?>
                                </td>

                                <td>

                                    <div class="empleado-identidad">

                                        <div class="empleado-avatar">

                                            <?= function_exists('mb_substr')
                                                ? limpiar(mb_strtoupper(mb_substr($beneficiario['nombre'] ?? 'B', 0, 1, 'UTF-8'), 'UTF-8'))
                                                : limpiar(strtoupper(substr($beneficiario['nombre'] ?? 'B', 0, 1))) ?>

                                        </div>

                                        <strong>
                                            <?= limpiar($beneficiario['nombre']) ?>
                                        </strong>

                                    </div>

                                </td>

                                <td>
                                    <?= limpiar($beneficiario['apellido']) ?>
                                </td>

                                <td>

                                    <span class="dato-empleado">
                                        <i class="bi bi-envelope"></i>
                                        <?= limpiar($beneficiario['correo']) ?>
                                    </span>

                                </td>

                                <td>

                                    <span class="dato-empleado">
                                        <i class="bi bi-telephone"></i>
                                        <?= limpiar($beneficiario['telefono']) ?>
                                    </span>

                                </td>

                                <td>

                                    <?php if ($beneficiario['estado'] === 'Activo'): ?>

                                        <span class="estado-empleado activo">
                                            <span></span>
                                            Activo
                                        </span>

                                    <?php else: ?>

                                        <span class="estado-empleado inactivo">
                                            <span></span>
                                            Inactivo
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <div class="acciones-empleado">

                                        <!-- EDITAR -->

                                        <button
                                            type="button"
                                            class="btn-accion editar btn-editar-beneficiario"
                                            title="Editar beneficiario"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditarBeneficiario"
                                            data-id="<?= limpiar($beneficiario['id_beneficiario']) ?>"
                                            data-tipo="<?= limpiar($beneficiario['tipo_beneficiario']) ?>"
                                            data-nombre="<?= limpiar($beneficiario['nombre']) ?>"
                                            data-apellido="<?= limpiar($beneficiario['apellido']) ?>"
                                            data-correo="<?= limpiar($beneficiario['correo']) ?>"
                                            data-telefono="<?= limpiar($beneficiario['telefono']) ?>"
                                            data-estado="<?= limpiar($beneficiario['estado']) ?>">

                                            <i class="bi bi-pencil-square"></i>

                                        </button>

                                        <!-- ACTIVAR / DESACTIVAR -->

                                        <form
                                            action="../controllers/BeneficiarioController.php"
                                            method="POST"
                                            class="form-cambiar-estado">

                                            <input
                                                type="hidden"
                                                name="accion"
                                                value="cambiar_estado">

                                            <input
                                                type="hidden"
                                                name="id_beneficiario"
                                                value="<?= limpiar($beneficiario['id_beneficiario']) ?>">

                                            <input
                                                type="hidden"
                                                name="estado"
                                                value="<?= $beneficiario['estado'] === 'Activo' ? 'Inactivo' : 'Activo' ?>">

                                            <?= rs_csrf_field() ?>

                                            <button
                                                type="submit"
                                                class="btn-accion <?= $beneficiario['estado'] === 'Activo' ? 'desactivar' : 'activar' ?>"
                                                title="<?= $beneficiario['estado'] === 'Activo' ? 'Desactivar' : 'Activar' ?>">

                                                <i class="bi <?= $beneficiario['estado'] === 'Activo' ? 'bi-person-dash' : 'bi-person-check' ?>"></i>

                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr class="fila-sin-resultados">

                            <td colspan="8">

                                <div class="tabla-vacia">

                                    <i class="bi bi-people"></i>

                                    <h6>No hay beneficiarios para mostrar</h6>

                                    <p>No se encontraron registros con los filtros seleccionados.</p>

                                </div>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<!-- =====================================================
     MODAL REGISTRAR
===================================================== -->

<div class="modal fade" id="modalBeneficiario" tabindex="-1">

    <div class="modal-dialog modal-lg modal-dialog-centered">

        <div class="modal-content modal-empleado">

            <div class="modal-header">

                <div>
                    <h5 class="modal-title">Registrar beneficiario</h5>
                    <small>Ingresa la información personal del beneficiario.</small>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>

            </div>

            <form
                id="formRegistrarBeneficiario"
                action="../controllers/BeneficiarioController.php"
                method="POST"
                autocomplete="off">

                <input type="hidden" name="accion" value="guardar">

                <?= rs_csrf_field() ?>

                <div class="modal-body">

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label class="form-label">Tipo de beneficiario</label>

                            <select
                                name="tipo_beneficiario"
                                class="form-select"
                                required>

                                <option value="" selected disabled>
                                    Selecciona el tipo
                                </option>

                                <?php foreach ($tiposBeneficiarios as $tipo): ?>

                                    <option value="<?= limpiar($tipo) ?>">
                                        <?= limpiar($tipo) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Nombre</label>

                            <input
                                type="text"
                                name="nombre"
                                class="form-control"
                                maxlength="100"
                                placeholder="Nombre del beneficiario"
                                required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Apellido</label>

                            <input
                                type="text"
                                name="apellido"
                                class="form-control"
                                maxlength="100"
                                placeholder="Apellido del beneficiario"
                                required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Correo electrónico</label>

                            <input
                                type="email"
                                name="correo"
                                class="form-control"
                                maxlength="100"
                                placeholder="beneficiario@correo.com"
                                required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Teléfono</label>

                            <input
                                type="tel"
                                name="telefono"
                                class="form-control"
                                maxlength="20"
                                placeholder="Número de teléfono">

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Estado</label>

                            <select
                                name="estado"
                                class="form-select"
                                required>

                                <option value="Activo">Activo</option>
                                <option value="Inactivo">Inactivo</option>

                            </select>

                        </div>

                    </div>

                    <div class="alert alert-light border mt-4 mb-0">

                        <i class="bi bi-info-circle me-2"></i>

                        Verifica que la información ingresada sea correcta antes de registrar.

                    </div>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-cancelar"
                        data-bs-dismiss="modal">

                        Cancelar

                    </button>

                    <button type="submit" class="btn btn-primary">

                        <i class="bi bi-person-plus"></i>
                        Registrar beneficiario

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<!-- =====================================================
     MODAL EDITAR
===================================================== -->

<div class="modal fade" id="modalEditarBeneficiario" tabindex="-1">

    <div class="modal-dialog modal-lg modal-dialog-centered">

        <div class="modal-content modal-empleado">

            <div class="modal-header">

                <div>
                    <h5 class="modal-title">Editar beneficiario</h5>
                    <small>Actualiza la información del beneficiario registrado.</small>
                </div>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>

            </div>

            <form
                id="formEditarBeneficiario"
                action="../controllers/BeneficiarioController.php"
                method="POST"
                autocomplete="off">

                <input type="hidden" name="accion" value="editar">

                <input
                    type="hidden"
                    name="id_beneficiario"
                    id="editar_id_beneficiario">

                <?= rs_csrf_field() ?>

                <div class="modal-body">

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label class="form-label">Tipo de beneficiario</label>

                            <select
                                name="tipo_beneficiario"
                                id="editar_tipo_beneficiario"
                                class="form-select"
                                required>

                                <option value="" disabled>
                                    Selecciona el tipo
                                </option>

                                <?php foreach ($tiposBeneficiarios as $tipo): ?>

                                    <option value="<?= limpiar($tipo) ?>">
                                        <?= limpiar($tipo) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Nombre</label>

                            <input
                                type="text"
                                name="nombre"
                                id="editar_nombre"
                                class="form-control"
                                maxlength="100"
                                required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Apellido</label>

                            <input
                                type="text"
                                name="apellido"
                                id="editar_apellido"
                                class="form-control"
                                maxlength="100"
                                required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Correo electrónico</label>

                            <input
                                type="email"
                                name="correo"
                                id="editar_correo"
                                class="form-control"
                                maxlength="100"
                                required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Teléfono</label>

                            <input
                                type="tel"
                                name="telefono"
                                id="editar_telefono"
                                class="form-control"
                                maxlength="20">

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Estado</label>

                            <select
                                name="estado"
                                id="editar_estado"
                                class="form-select"
                                required>

                                <option value="Activo">Activo</option>
                                <option value="Inactivo">Inactivo</option>

                            </select>

                        </div>

                    </div>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-cancelar"
                        data-bs-dismiss="modal">

                        Cancelar

                    </button>

                    <button type="submit" class="btn btn-primary">

                        <i class="bi bi-check-circle"></i>
                        Guardar cambios

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php include __DIR__ . '/../includes/scripts.php'; ?>
<script src="../JS/beneficiarios.js" defer></script>