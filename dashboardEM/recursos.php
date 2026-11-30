
<?php
$pageTitle = 'Catálogo de Recursos';
$dashboardType = 'EM';
$activePage = 'recursos';

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sliderEM.php';
require_once __DIR__ . '/../includes/navbarEM.php';

require_once __DIR__ . '/../config/conexion.php';

$recursos = [];
$errorConsulta = null;

try {
    $sql = "SELECT
                id_recurso,
                id_categoria,
                codigo_interno,
                nombre_recurso,
                descripcion,
                serial,
                marca,
                modelo,
                estado,
                stock_total,
                stock_disponible,
                disponibilidad
            FROM recurso
            ORDER BY nombre_recurso ASC";

    $consulta = $conexion->query($sql);
    $recursos = $consulta->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $errorConsulta = 'No fue posible cargar los recursos.';
}

// Función para proteger la salida HTML
function limpiarRecurso($valor) {
    return htmlspecialchars(
        (string)($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Estadísticas
$totalRecursos = count($recursos);

$recursosDisponibles = count(array_filter(
    $recursos,
    fn($r) => (int)$r['stock_disponible'] > 0
));

$recursosAgotados = count(array_filter(
    $recursos,
    fn($r) => (int)$r['stock_disponible'] <= 0
));

$totalUnidades = array_sum(
    array_column($recursos, 'stock_total')
);

$totalDisponibles = array_sum(
    array_column($recursos, 'stock_disponible')
);
?>
<link rel="stylesheet" href="../CSS/recursos.css">
<main class="main-content recursos-page">

    <!-- ENCABEZADO -->
    <div class="page-heading section-gap">

        <div>
            <div class="titulo-etiqueta">
                CONSULTA DE INVENTARIO
            </div>

            <h1>Catálogo de Recursos</h1>

            <p>
                Consulta los recursos institucionales y verifica
                su estado y disponibilidad para solicitar préstamos.
            </p>
        </div>

    </div>

    <!-- RESUMEN DE RECURSOS -->
    <section class="resumen-recursos">

        <article class="resumen-card">

            <div class="resumen-icono azul">
                <i class="bi bi-box-seam"></i>
            </div>

            <div>
                <span>Recursos registrados</span>
                <strong><?= $totalRecursos ?></strong>
            </div>

        </article>

        <article class="resumen-card">

            <div class="resumen-icono verde">
                <i class="bi bi-check-circle"></i>
            </div>

            <div>
                <span>Recursos disponibles</span>
                <strong><?= $recursosDisponibles ?></strong>
            </div>

        </article>

        <article class="resumen-card">

            <div class="resumen-icono rojo">
                <i class="bi bi-exclamation-circle"></i>
            </div>

            <div>
                <span>Sin existencias</span>
                <strong><?= $recursosAgotados ?></strong>
            </div>

        </article>

        <article class="resumen-card">

            <div class="resumen-icono naranja">
                <i class="bi bi-stack"></i>
            </div>

            <div>
                <span>Unidades disponibles</span>
                <strong><?= $totalDisponibles ?></strong>
            </div>

        </article>

    </section>

    <!-- FILTROS -->
    <section class="filtros-recursos">

        <div class="filtros-recursos-header">

            <div class="filtros-recursos-icono">
                <i class="bi bi-funnel"></i>
            </div>

            <div>
                <h5>Buscar recursos</h5>
                <p>
                    Utiliza los filtros para encontrar un recurso
                    del inventario institucional.
                </p>
            </div>

        </div>

        <div class="row g-3">

            <!-- BUSCADOR -->
            <div class="col-12 col-md-5">

                <label class="form-label" for="buscarRecurso">
                    Nombre o código
                </label>

                <div class="campo-icono">

                    <i class="bi bi-search"></i>

                    <input
                        type="search"
                        id="buscarRecurso"
                        class="form-control"
                        placeholder="Buscar recurso..."
                    >

                </div>

            </div>

            <!-- CATEGORÍA -->
            <div class="col-12 col-md-3">

                <label class="form-label" for="filtroCategoria">
                    Categoría
                </label>

                <select class="form-select" id="filtroCategoria">

                    <option value="">Todas las categorías</option>

                    <?php
                    $categorias = [];

                    foreach ($recursos as $recurso) {
                        $idCategoria = $recurso['id_categoria'];

                        if ($idCategoria !== null && $idCategoria !== '') {
                            $categorias[$idCategoria] = $idCategoria;
                        }
                    }

                    foreach ($categorias as $categoria):
                    ?>

                        <option value="<?= limpiarRecurso($categoria) ?>">
                            Categoría <?= limpiarRecurso($categoria) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- DISPONIBILIDAD -->
            <div class="col-12 col-md-4">

                <label class="form-label" for="filtroEstado">
                    Disponibilidad
                </label>

                <select class="form-select" id="filtroEstado">

                    <option value="">Todas</option>
                    <option value="disponible">Disponible</option>
                    <option value="agotado">Sin existencias</option>

                </select>

            </div>

        </div>

        <div class="filtros-recursos-footer">

            <span>
                <i class="bi bi-info-circle me-1"></i>
                Consulta de recursos. No puedes modificar el inventario.
            </span>

            <div class="d-flex gap-2">

                <button
                    type="button"
                    class="btn-limpiar"
                    id="limpiarFiltros"
                >
                    <i class="bi bi-arrow-counterclockwise"></i>
                    Limpiar
                </button>

                <button
                    type="button"
                    class="btn-buscar"
                    id="aplicarFiltros"
                >
                    <i class="bi bi-search"></i>
                    Buscar
                </button>

            </div>

        </div>

    </section>

    <!-- TABLA DE RECURSOS -->
    <section class="tabla-recursos">

        <div class="tabla-recursos-header">

            <div>
                <h5>
                    <i class="bi bi-boxes"></i>
                    Recursos institucionales
                </h5>

                <p>
                    Información general de los recursos registrados.
                </p>
            </div>

            <span class="contador-recursos">
                <span id="contadorRecursos"><?= $totalRecursos ?></span>
                recursos
            </span>

        </div>

        <?php if ($errorConsulta): ?>

            <div class="tabla-recursos-vacia">

                <i class="bi bi-exclamation-triangle"></i>

                <h6>Error al consultar los recursos</h6>

                <p><?= limpiarRecurso($errorConsulta) ?></p>

            </div>

        <?php elseif (empty($recursos)): ?>

            <div class="tabla-recursos-vacia">

                <i class="bi bi-inbox"></i>

                <h6>No hay recursos registrados</h6>

                <p>
                    Cuando el administrador registre recursos,
                    aparecerán disponibles en este catálogo.
                </p>

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>

                        <tr>
                            <th>Código</th>
                            <th>Recurso</th>
                            <th>Categoría</th>
                            <th>Disponibles</th>
                            <th>Estado</th>
                            <th>Disponibilidad</th>
                            <th>Acción</th>
                        </tr>

                    </thead>

                    <tbody id="tablaRecursos">

                        <?php foreach ($recursos as $recurso):

                            $stock = (int)$recurso['stock_disponible'];

                            $disponible = $stock > 0;

                            $estado = strtolower(trim(
                                $recurso['estado'] ?? ''
                            ));

                            $claseEstado = 'regular';

                            if ($estado === 'bueno') {
                                $claseEstado = 'bueno';
                            } elseif (
                                in_array($estado, ['dañado', 'danado', 'dañada', 'danada'])
                            ) {
                                $claseEstado = 'dañado';
                            }

                            $claseDisponibilidad = $disponible
                                ? 'disponible'
                                : 'agotado';

                            $datosRecurso = [
                                'nombre' => $recurso['nombre_recurso'],
                                'codigo' => $recurso['codigo_interno'],
                                'categoria' => $recurso['id_categoria'],
                                'descripcion' => $recurso['descripcion'],
                                'serial' => $recurso['serial'],
                                'marca' => $recurso['marca'],
                                'modelo' => $recurso['modelo'],
                                'estado' => $recurso['estado'],
                                'stock_total' => $recurso['stock_total'],
                                'stock_disponible' => $recurso['stock_disponible'],
                                'disponibilidad' => $disponible
                                    ? 'Disponible'
                                    : 'Sin existencias'
                            ];

                        ?>

                            <tr
                                class="fila-recurso"
                                data-nombre="<?= limpiarRecurso($recurso['nombre_recurso']) ?>"
                                data-codigo="<?= limpiarRecurso($recurso['codigo_interno']) ?>"
                                data-categoria="<?= limpiarRecurso($recurso['id_categoria']) ?>"
                                data-disponibilidad="<?= $disponible ? 'disponible' : 'agotado' ?>"
                            >

                                <!-- CÓDIGO -->
                                <td>
                                    <span class="codigo-recurso">
                                        <?= limpiarRecurso($recurso['codigo_interno']) ?>
                                    </span>
                                </td>

                                <!-- NOMBRE -->
                                <td>
                                    <div class="recurso-nombre">

                                        <strong>
                                            <?= limpiarRecurso($recurso['nombre_recurso']) ?>
                                        </strong>

                                        <small>
                                            <?= limpiarRecurso($recurso['marca']) ?>
                                            <?= limpiarRecurso($recurso['modelo']) ?>
                                        </small>

                                    </div>
                                </td>

                                <!-- CATEGORÍA -->
                                <td>
                                    <span class="categoria-recurso">
                                        Categoría <?= limpiarRecurso($recurso['id_categoria']) ?>
                                    </span>
                                </td>

                                <!-- STOCK -->
                                <td>
                                    <strong>
                                        <?= $stock ?>
                                    </strong>
                                    / <?= (int)$recurso['stock_total'] ?>
                                </td>

                                <!-- ESTADO FÍSICO -->
                                <td>
                                    <span class="estado-recurso <?= $claseEstado ?>">
                                        <?= limpiarRecurso($recurso['estado']) ?>
                                    </span>
                                </td>

                                <!-- DISPONIBILIDAD -->
                                <td>
                                    <span class="disponibilidad-recurso <?= $claseDisponibilidad ?>">
                                        <?= $disponible ? 'Disponible' : 'Sin existencias' ?>
                                    </span>
                                </td>

                                <!-- ACCIÓN DE CONSULTA -->
                                <td>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary btn-ver-recurso"
                                        data-recurso="<?= limpiarRecurso(json_encode(
                                            $datosRecurso,
                                            JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP
                                        )) ?>"
                                        title="Consultar detalles"
                                    >
                                        <i class="bi bi-eye"></i>
                                        Ver
                                    </button>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <!-- SIN RESULTADOS -->
            <div
                class="tabla-recursos-vacia d-none"
                id="sinResultados"
            >

                <i class="bi bi-search"></i>

                <h6>No se encontraron recursos</h6>

                <p>
                    Intenta modificar los filtros de búsqueda.
                </p>

            </div>

        <?php endif; ?>

    </section>

</main>


<!-- MODAL DE DETALLES -->
<div
    class="modal fade"
    id="modalDetalleRecurso"
    tabindex="-1"
    aria-hidden="true"
>

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title">
                    <i class="bi bi-box-seam text-primary me-2"></i>
                    Detalles del recurso
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Cerrar"
                ></button>

            </div>

            <div class="modal-body">

                <h5 class="text-primary mb-1" id="detalleNombre"></h5>

                <p class="small text-secondary" id="detalleCodigo"></p>

                <hr>

                <div class="row g-3">

                    <div class="col-6">
                        <small class="text-secondary">Categoría</small>
                        <p class="fw-semibold" id="detalleCategoria"></p>
                    </div>

                    <div class="col-6">
                        <small class="text-secondary">Marca</small>
                        <p class="fw-semibold" id="detalleMarca"></p>
                    </div>

                    <div class="col-6">
                        <small class="text-secondary">Modelo</small>
                        <p class="fw-semibold" id="detalleModelo"></p>
                    </div>

                    <div class="col-6">
                        <small class="text-secondary">Serial</small>
                        <p class="fw-semibold" id="detalleSerial"></p>
                    </div>

                    <div class="col-12">
                        <small class="text-secondary">Descripción</small>
                        <p id="detalleDescripcion"></p>
                    </div>

                    <div class="col-6">
                        <small class="text-secondary">Stock total</small>
                        <p class="fw-semibold" id="detalleTotal"></p>
                    </div>

                    <div class="col-6">
                        <small class="text-secondary">Disponibles</small>
                        <p class="fw-semibold" id="detalleStock"></p>
                    </div>

                    <div class="col-6">
                        <small class="text-secondary">Estado físico</small>
                        <p class="fw-semibold" id="detalleEstado"></p>
                    </div>

                    <div class="col-6">
                        <small class="text-secondary">Disponibilidad</small>
                        <p class="fw-semibold" id="detalleDisponibilidad"></p>
                    </div>

                </div>

            </div>

            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    Cerrar
                </button>

            </div>

        </div>

    </div>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const buscar = document.getElementById('buscarRecurso');
    const categoria = document.getElementById('filtroCategoria');
    const estado = document.getElementById('filtroEstado');

    const filas = document.querySelectorAll('.fila-recurso');

    const contador = document.getElementById('contadorRecursos');
    const sinResultados = document.getElementById('sinResultados');

    function filtrarRecursos() {

        const texto = buscar.value.toLowerCase().trim();
        const cat = categoria.value;
        const disp = estado.value;

        let encontrados = 0;

        filas.forEach(function (fila) {

            const nombre = fila.dataset.nombre.toLowerCase();
            const codigo = fila.dataset.codigo.toLowerCase();
            const categoriaRecurso = fila.dataset.categoria;
            const disponibilidad = fila.dataset.disponibilidad;

            const coincideTexto =
                nombre.includes(texto) || codigo.includes(texto);

            const coincideCategoria =
                cat === '' || categoriaRecurso === cat;

            const coincideDisponibilidad =
                disp === '' || disponibilidad === disp;

            const mostrar =
                coincideTexto &&
                coincideCategoria &&
                coincideDisponibilidad;

            fila.classList.toggle('d-none', !mostrar);

            if (mostrar) {
                encontrados++;
            }

        });

        contador.textContent = encontrados;

        if (sinResultados) {
            sinResultados.classList.toggle(
                'd-none',
                encontrados !== 0
            );
        }

    }

    buscar.addEventListener('input', filtrarRecursos);
    categoria.addEventListener('change', filtrarRecursos);
    estado.addEventListener('change', filtrarRecursos);

    document.getElementById('aplicarFiltros')
        .addEventListener('click', filtrarRecursos);

    document.getElementById('limpiarFiltros')
        .addEventListener('click', function () {

            buscar.value = '';
            categoria.value = '';
            estado.value = '';

            filtrarRecursos();

        });

    // CONSULTAR DETALLES
    document.querySelectorAll('.btn-ver-recurso')
        .forEach(function (boton) {

            boton.addEventListener('click', function () {

                const recurso = JSON.parse(this.dataset.recurso);

                const campos = {
                    detalleNombre: recurso.nombre,
                    detalleCodigo: 'Código: ' + recurso.codigo,
                    detalleCategoria: 'Categoría ' + recurso.categoria,
                    detalleMarca: recurso.marca,
                    detalleModelo: recurso.modelo,
                    detalleSerial: recurso.serial,
                    detalleDescripcion: recurso.descripcion,
                    detalleTotal: recurso.stock_total,
                    detalleStock: recurso.stock_disponible,
                    detalleEstado: recurso.estado,
                    detalleDisponibilidad: recurso.disponibilidad
                };

                Object.entries(campos).forEach(function ([id, valor]) {

                    document.getElementById(id).textContent =
                        valor || 'No registrado';

                });

                const modal = bootstrap.Modal.getOrCreateInstance(
                    document.getElementById('modalDetalleRecurso')
                );

                modal.show();

            });

        });

});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>
