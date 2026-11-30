<?php
$pageTitle = 'Mis Préstamos';
$dashboardType = 'EM';
$activePage = 'prestamos';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sliderEM.php';
require_once __DIR__ . '/../includes/navbarEM.php';

$conexion = rs_pdo();
$idEmpleado = (int) (rs_usuario_sesion()['id_empleado'] ?? 0);

$beneficiarios = $conexion->query("SELECT id_beneficiario, nombre, apellido, tipo_beneficiario FROM beneficiarios WHERE estado = 'Activo' ORDER BY nombre")
    ->fetchAll(PDO::FETCH_ASSOC);
$recursos = $conexion->query("SELECT id_recurso, codigo_interno, nombre_recurso, stock_disponible FROM recurso
    WHERE stock_disponible > 0 AND estado <> 'Dañado' AND disponibilidad = 'Disponible' ORDER BY nombre_recurso")
    ->fetchAll(PDO::FETCH_ASSOC);

$consulta = $conexion->prepare("
    SELECT p.id_prestamo, p.cantidad, p.fecha_entrega, p.fecha_devolucion_programada, p.estado,
           r.nombre_recurso, CONCAT(b.nombre, ' ', b.apellido) AS beneficiario
    FROM prestamo p
    LEFT JOIN recurso r ON r.id_recurso = p.id_recurso
    LEFT JOIN beneficiarios b ON b.id_beneficiario = p.id_beneficiario
    WHERE p.id_empleado = :e
    ORDER BY p.id_prestamo DESC");
$consulta->execute([':e' => $idEmpleado]);
$prestamos = $consulta->fetchAll(PDO::FETCH_ASSOC);
$mensaje = trim($_GET['mensaje'] ?? '');
$hoy = date('Y-m-d');
?>

<main class="main-content">
    <div class="page-heading d-flex flex-column flex-lg-row justify-content-between gap-3 section-gap">
        <div>
            <h1>Mis Préstamos</h1>
            <p>Registra préstamos y consulta únicamente los que has realizado.</p>
        </div>
        <button class="btn btn-rs" type="button" data-bs-toggle="modal" data-bs-target="#modalSolicitud">
            <i class="bi bi-plus-lg me-1"></i>Registrar préstamo
        </button>
    </div>

    <?php if ($mensaje !== ''): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <?= rs_h($mensaje) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <div class="card-rs">
        <div class="p-3 border-bottom">
            <input class="form-control" type="search" placeholder="Buscar por recurso, persona o estado..." aria-label="Buscar préstamo">
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Folio</th><th>Recurso</th><th>Beneficiario</th><th>Cant.</th>
                        <th>Entrega</th><th>Retorno estimado</th><th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$prestamos): rs_empty_table_row(7); endif; ?>
                    <?php foreach ($prestamos as $p): ?>
                        <tr>
                            <td>#<?= (int) $p['id_prestamo'] ?></td>
                            <td><?= rs_h($p['nombre_recurso']) ?></td>
                            <td><?= rs_h($p['beneficiario']) ?></td>
                            <td><?= (int) $p['cantidad'] ?></td>
                            <td><?= rs_h($p['fecha_entrega']) ?></td>
                            <td><?= rs_h($p['fecha_devolucion_programada']) ?></td>
                            <td><?= rs_h($p['estado']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<div class="modal fade" id="modalSolicitud" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5">Registrar préstamo</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form method="POST" action="../controllers/PrestamoController.php">
                <?= rs_csrf_field() ?>
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="fecha_solicitud" value="<?= rs_h($hoy) ?>">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="benefSol">Persona que recibe</label>
                            <select class="form-select" id="benefSol" name="id_beneficiario" required>
                                <option value="">Seleccionar persona</option>
                                <?php foreach ($beneficiarios as $b): ?>
                                    <option value="<?= (int) $b['id_beneficiario'] ?>"><?= rs_h($b['nombre'] . ' ' . $b['apellido'] . ' - ' . $b['tipo_beneficiario']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="recursoSol">Recurso</label>
                            <select class="form-select" id="recursoSol" name="id_recurso" required>
                                <option value="">Seleccionar recurso</option>
                                <?php foreach ($recursos as $r): ?>
                                    <option value="<?= (int) $r['id_recurso'] ?>"><?= rs_h($r['nombre_recurso'] . ' - ' . $r['codigo_interno'] . ' (' . (int) $r['stock_disponible'] . ' disp.)') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="cantSol">Cantidad</label>
                            <input class="form-control" id="cantSol" name="cantidad" type="number" min="1" value="1" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="fechaUso">Fecha de entrega</label>
                            <input class="form-control" id="fechaUso" name="fecha_entrega" type="date" value="<?= rs_h($hoy) ?>" min="<?= rs_h($hoy) ?>" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="fechaDevEst">Retorno estimado</label>
                            <input class="form-control" id="fechaDevEst" name="fecha_devolucion_programada" type="date" min="<?= rs_h($hoy) ?>" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="estadoEnt">Estado al entregar</label>
                            <select class="form-select" id="estadoEnt" name="estado_recurso_entrega">
                                <option value="Bueno">Bueno</option>
                                <option value="Regular">Regular</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="motivoSol">Observaciones</label>
                            <textarea class="form-control" id="motivoSol" name="observaciones" rows="2" maxlength="150"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-rs-outline" type="button" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-rs" type="submit">Registrar préstamo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/scripts.php';
