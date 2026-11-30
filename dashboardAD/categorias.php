
<?php
require_once __DIR__ . '/../includes/auth.php';

rs_requiere_admin();

require_once __DIR__ . '/../config/conexion.php';

// ==========================================
// CONFIGURACIÓN DE LA PÁGINA
// ==========================================

$pageTitle = 'Categorías';
$dashboardType = 'AD';
$activePage = 'categorias';

// ==========================================
// CONSULTAR CATEGORÍAS
// ==========================================

$categorias = [];
$errorConsulta = '';

try {
    $sql = "
        SELECT
            id_categoria,
            nombre_categoria,
            descripcion,
            estado
        FROM categoria_recurso
        ORDER BY id_categoria DESC
    ";

    $stmt = $conexion->prepare($sql);
    $stmt->execute();

    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('Error al consultar categorías: ' . $e->getMessage());

    $errorConsulta = 'No fue posible cargar las categorías.';
}

// ==========================================
// MENSAJES ENVIADOS DESDE EL CONTROLADOR
// ==========================================

$mensaje = trim($_GET['mensaje'] ?? '');
$tipoMensaje = $_GET['tipo'] ?? 'success';

$tiposPermitidos = ['success', 'error', 'warning', 'info'];

if (!in_array($tipoMensaje, $tiposPermitidos, true)) {
    $tipoMensaje = 'success';
}

$claseAlerta = ($tipoMensaje === 'error') ? 'danger' : $tipoMensaje;

// ==========================================
// INCLUDES
// ==========================================

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/slider.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<link rel="stylesheet" href="<?= rs_h(RS_BASE) ?>CSS/categorias.css?v=3">

<main class="main-content categorias-page">

    <!-- ======================================
         ENCABEZADO
    ======================================= -->

    <div class="page-heading section-gap">

        <div>
            <h1>Categorías</h1>
            <p>Administra las categorías de los recursos institucionales.</p>
        </div>

        <button
            class="btn btn-categoria-principal"
            type="button"
            data-bs-toggle="modal"
            data-bs-target="#modalCategoria"
            id="btnNuevaCategoria">

            <i class="bi bi-plus-lg"></i>
            Nueva categoría

        </button>

    </div>

    <!-- ======================================
         MENSAJES
    ======================================= -->

    <?php if (!empty($mensaje)): ?>

        <div
            class="alert alert-<?= htmlspecialchars($claseAlerta, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show"
            role="alert">

            <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Cerrar">
            </button>

        </div>

    <?php endif; ?>

    <?php if (!empty($errorConsulta)): ?>

        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($errorConsulta, ENT_QUOTES, 'UTF-8') ?>
        </div>

    <?php endif; ?>

    <!-- ======================================
         BUSCADOR
    ======================================= -->

    <div class="card-categoria filtros-categorias">

        <div class="filtro-titulo">
            <i class="bi bi-search"></i>
            <h5>Buscar categorías</h5>
        </div>

        <div class="mb-0">

            <label class="form-label" for="buscarCategoria">
                Nombre o identificador
            </label>

            <input
                type="search"
                class="form-control"
                id="buscarCategoria"
                placeholder="Buscar por nombre o ID..."
                autocomplete="off">

        </div>

    </div>

    <!-- ======================================
         TABLA DE CATEGORÍAS
    ======================================= -->

    <div class="card-categoria tabla-categorias-contenedor">

        <div class="tabla-categorias-header">

            <div>
                <h5>Listado de categorías</h5>
                <p>Consulta las categorías registradas en el sistema.</p>
            </div>

            <span class="contador-categorias" id="contadorCategorias">
                <?= count($categorias) ?>
                <?= count($categorias) === 1 ? 'categoría' : 'categorías' ?>
            </span>

        </div>

        <div class="table-responsive">

            <table class="table tabla-categorias mb-0" id="tablaCategorias">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre de categoría</th>
                        <th>Descripción</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>

                <tbody id="cuerpoCategorias">

                    <?php if (!empty($categorias)): ?>

                        <?php foreach ($categorias as $categoria): ?>

                            <tr>

                                <!-- ID -->

                                <td>
                                    <?= htmlspecialchars(
                                        (string) $categoria['id_categoria'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <!-- NOMBRE -->

                                <td>
                                    <?= htmlspecialchars(
                                        $categoria['nombre_categoria'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <!-- DESCRIPCIÓN -->

                                <td>
                                    <?= htmlspecialchars(
                                        $categoria['descripcion'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <!-- ESTADO -->

                                <td>

                                    <span class="badge <?= $categoria['estado'] === 'Activo' ? 'bg-success' : 'bg-secondary' ?>">

                                        <?= htmlspecialchars(
                                            $categoria['estado'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>

                                    </span>

                                </td>

                                <!-- ACCIONES -->

                                <td>

                                    <div class="d-flex gap-2">

                                        <!-- EDITAR -->

                                        <button
                                            type="button"
                                            class="btn btn-sm btn-primary btnEditarCategoria"

                                            data-id="<?= htmlspecialchars(
                                                (string) $categoria['id_categoria'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>"

                                            data-nombre="<?= htmlspecialchars(
                                                $categoria['nombre_categoria'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>"

                                            data-descripcion="<?= htmlspecialchars(
                                                $categoria['descripcion'] ?? '',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>"

                                            data-estado="<?= htmlspecialchars(
                                                $categoria['estado'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>"

                                            data-bs-toggle="modal"
                                            data-bs-target="#modalCategoria"
                                            title="Editar categoría">

                                            <i class="bi bi-pencil"></i>

                                        </button>

                                        <!-- ELIMINAR -->

                                        <form
                                            method="POST"
                                            action="../controllers/CategoriaController.php"
                                            data-rs-confirm
                                            data-confirm-message="¿Estás segura de que deseas eliminar esta categoría?">

                                            <input
                                                type="hidden"
                                                name="accion"
                                                value="eliminar">

                                            <input
                                                type="hidden"
                                                name="id_categoria"
                                                value="<?= htmlspecialchars(
                                                    (string) $categoria['id_categoria'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>">

                                            <?= rs_csrf_field() ?>

                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-danger"
                                                title="Eliminar categoría">

                                                <i class="bi bi-trash"></i>

                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr class="fila-vacia">

                            <td colspan="5">

                                <i class="bi bi-inbox"></i>

                                <strong>No hay categorías registradas</strong>

                                <span>
                                    Cuando registres una categoría,
                                    aparecerá aquí.
                                </span>

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

<!-- ==========================================
     MODAL DE CATEGORÍA
=========================================== -->

<div
    class="modal fade modal-categoria"
    id="modalCategoria"
    tabindex="-1"
    aria-labelledby="tituloModalCategoria"
    aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">

        <div class="modal-content">

            <form
                id="formCategoria"
                class="form-visual"
                method="POST"
                action="../controllers/CategoriaController.php">

                <!-- TOKEN DE SEGURIDAD -->

                <?= rs_csrf_field() ?>

                <!-- ACCIÓN DEL FORMULARIO -->

                <input
                    type="hidden"
                    name="accion"
                    id="accionCategoria"
                    value="guardar">

                <div class="modal-header">

                    <div>

                        <h5 class="modal-title" id="tituloModalCategoria">
                            Registrar categoría
                        </h5>

                        <p>Completa la información de la categoría.</p>

                    </div>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Cerrar">
                    </button>

                </div>

                <div class="modal-body">

                    <!-- ID PARA EDICIÓN -->

                    <input
                        type="hidden"
                        name="id_categoria"
                        id="id_categoria">

                    <!-- NOMBRE -->

                    <div class="mb-3">

                        <label class="form-label" for="nombre_categoria">
                            Nombre de la categoría
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            name="nombre_categoria"
                            id="nombre_categoria"
                            maxlength="100"
                            placeholder="Ej. Equipos tecnológicos"
                            required>

                    </div>

                    <!-- DESCRIPCIÓN -->

                    <div class="mb-3">

                        <label class="form-label" for="descripcion">
                            Descripción
                        </label>

                        <textarea
                            class="form-control"
                            name="descripcion"
                            id="descripcion"
                            rows="4"
                            maxlength="150"
                            placeholder="Describe brevemente la categoría..."></textarea>

                    </div>

                    <!-- ESTADO -->

                    <div class="mb-3">

                        <label class="form-label" for="estado">
                            Estado
                        </label>

                        <select
                            class="form-select"
                            name="estado"
                            id="estado"
                            required>

                            <option value="Activo" selected>
                                Activo
                            </option>

                            <option value="Inactivo">
                                Inactivo
                            </option>

                        </select>

                    </div>

                </div>

                <!-- BOTONES -->

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-categoria-cancelar"
                        data-bs-dismiss="modal">

                        Cancelar

                    </button>

                    <button
                        type="submit"
                        class="btn btn-categoria-principal"
                        id="btnGuardarCategoria">

                        <i class="bi bi-check-lg"></i>
                        Guardar categoría

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<!-- ==========================================
     FOOTER Y SCRIPTS
=========================================== -->

<?php
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>

<script src="../JS/categorias.js?v=3" defer></script>
