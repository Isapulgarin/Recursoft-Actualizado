<?php
$pageTitle = 'Reportar Daños';
$dashboardType = 'EM';
$activePage = 'reporte_danos';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sliderEM.php';
require_once __DIR__ . '/../includes/navbarEM.php';

$conexion = rs_pdo();
$idCuenta = (int) (rs_usuario_sesion()['id_cuenta'] ?? 0);

$recursos = $conexion->query("SELECT id_recurso, codigo_interno, nombre_recurso FROM recurso ORDER BY nombre_recurso")
    ->fetchAll(PDO::FETCH_ASSOC);

$consulta = $conexion->prepare("
    SELECT d.*, r.nombre_recurso, r.codigo_interno
    FROM reporte_dano d
    INNER JOIN recurso r ON r.id_recurso = d.id_recurso
    WHERE d.id_cuenta_reporta = :c
    ORDER BY d.fecha_reporte DESC");
$consulta->execute([':c' => $idCuenta]);
$reportes = $consulta->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="main-content">
    <div class="page-heading section-gap">
        <h1>Reportar Daños</h1>
        <p>Registra, edita o elimina tus reportes de incidencias. Solo puedes modificar los que siguen en estado «Reportado».</p>
    </div>

    <?php rs_flash_html(); ?>

    <div class="card-rs p-3 p-md-4 section-gap">
        <h2 class="fs-5 mb-3" id="tituloFormDano">Nuevo reporte</h2>
        <form class="row g-3" method="POST" action="../controllers/ReporteDanoController.php" id="formDano">
            <?= rs_csrf_field() ?>
            <input type="hidden" name="accion" id="accionDano" value="guardar">
            <input type="hidden" name="id_reporte_dano" id="idDano" value="">

            <div class="col-12 col-md-6">
                <label class="form-label" for="recursoDano">Recurso</label>
                <select class="form-select" id="recursoDano" name="id_recurso" required>
                    <option value="">Seleccionar recurso</option>
                    <?php foreach ($recursos as $r): ?>
                        <option value="<?= (int) $r['id_recurso'] ?>"><?= rs_h($r['nombre_recurso'] . ' - ' . $r['codigo_interno']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label" for="tipoDano">Tipo</label>
                <select class="form-select" id="tipoDano" name="tipo_dano" required>
                    <option>Físico</option>
                    <option>Funcional</option>
                    <option>Pérdida de accesorio</option>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label" for="prioridadDano">Prioridad</label>
                <select class="form-select" id="prioridadDano" name="prioridad" required>
                    <option>Baja</option>
                    <option selected>Media</option>
                    <option>Alta</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label" for="descDano">Descripción</label>
                <textarea class="form-control" id="descDano" name="descripcion" rows="4" minlength="10" maxlength="500"
                          placeholder="Describe el daño observado (mínimo 10 caracteres)" required></textarea>
            </div>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-rs" type="submit" id="btnGuardarDano">Enviar reporte</button>
                <button class="btn btn-rs-outline d-none" type="button" id="btnCancelarDano">Cancelar edición</button>
            </div>
        </form>
    </div>

    <div class="card-rs">
        <div class="card-header py-3">Mis reportes</div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Folio</th><th>Recurso</th><th>Tipo</th><th>Fecha</th><th>Prioridad</th><th>Estado</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$reportes): rs_empty_table_row(7); endif; ?>
                    <?php foreach ($reportes as $d): $editable = $d['estado'] === 'Reportado'; ?>
                        <tr>
                            <td>#<?= (int) $d['id_reporte_dano'] ?></td>
                            <td><?= rs_h($d['nombre_recurso']) ?> <small class="text-muted"><?= rs_h($d['codigo_interno']) ?></small></td>
                            <td><?= rs_h($d['tipo_dano']) ?></td>
                            <td><?= rs_h(date('d/m/Y', strtotime($d['fecha_reporte']))) ?></td>
                            <td><?= rs_h($d['prioridad']) ?></td>
                            <td><?= rs_h($d['estado']) ?></td>
                            <td>
                                <?php if ($editable): ?>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-primary btnEditarDano"
                                            data-id="<?= (int) $d['id_reporte_dano'] ?>"
                                            data-recurso="<?= (int) $d['id_recurso'] ?>"
                                            data-tipo="<?= rs_h($d['tipo_dano']) ?>"
                                            data-prioridad="<?= rs_h($d['prioridad']) ?>"
                                            data-descripcion="<?= rs_h($d['descripcion']) ?>"
                                            title="Editar"><i class="bi bi-pencil"></i></button>
                                        <form method="POST" action="../controllers/ReporteDanoController.php"
                                              onsubmit="return confirm('¿Eliminar este reporte?');">
                                            <?= rs_csrf_field() ?>
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id_reporte_dano" value="<?= (int) $d['id_reporte_dano'] ?>">
                                            <button class="btn btn-sm btn-danger" type="submit" title="Eliminar"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted small">Atendido</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const f = document.getElementById('formDano');
    const $ = (id) => document.getElementById(id);
    const cancelar = $('btnCancelarDano');

    const reiniciar = () => {
        f.reset();
        $('accionDano').value = 'guardar';
        $('idDano').value = '';
        $('tituloFormDano').textContent = 'Nuevo reporte';
        $('btnGuardarDano').textContent = 'Enviar reporte';
        cancelar.classList.add('d-none');
    };
    cancelar.addEventListener('click', reiniciar);

    document.querySelectorAll('.btnEditarDano').forEach((b) => b.addEventListener('click', () => {
        $('accionDano').value = 'editar';
        $('idDano').value = b.dataset.id;
        $('recursoDano').value = b.dataset.recurso;
        $('tipoDano').value = b.dataset.tipo;
        $('prioridadDano').value = b.dataset.prioridad;
        $('descDano').value = b.dataset.descripcion;
        $('tituloFormDano').textContent = 'Editar reporte #' + b.dataset.id;
        $('btnGuardarDano').textContent = 'Guardar cambios';
        cancelar.classList.remove('d-none');
        f.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }));
});
</script>

<?php
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/scripts.php';
