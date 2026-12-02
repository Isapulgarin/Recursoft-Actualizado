<?php

$pageTitle = 'Dashboard';
$dashboardType = 'AD';
$activePage = 'dashboard';

require_once __DIR__ . '/../includes/auth.php';

$usuarioSesion = rs_requiere_admin();
$conexion = rs_pdo();

function rs_dashboard_escape($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$totalRecursos = 0;
$totalPrestamos = 0;
$totalDisponibles = 0;
$totalUsuarios = 0;

$actividadReciente = [];
$prestamosPorMes = [];
$estadosRecursos = [];

$errorDashboard = '';

$meses = [
    '01' => 'Enero',
    '02' => 'Febrero',
    '03' => 'Marzo',
    '04' => 'Abril',
    '05' => 'Mayo',
    '06' => 'Junio',
    '07' => 'Julio',
    '08' => 'Agosto',
    '09' => 'Septiembre',
    '10' => 'Octubre',
    '11' => 'Noviembre',
    '12' => 'Diciembre'
];

try {

    $totalRecursos = (int) $conexion->query("
        SELECT COUNT(*) FROM recurso
    ")->fetchColumn();

    $totalPrestamos = (int) $conexion->query("
        SELECT COUNT(*) FROM prestamo
    ")->fetchColumn();

    $totalDisponibles = (int) $conexion->query("
        SELECT COUNT(*)
        FROM recurso
        WHERE LOWER(TRIM(disponibilidad)) = 'disponible'
    ")->fetchColumn();

    $totalUsuarios = (int) $conexion->query("
        SELECT COUNT(*) FROM usuarios
    ")->fetchColumn();

    $consultaActividad = $conexion->prepare("
        SELECT
            p.id_prestamo,
            p.fecha_solicitud,
            p.estado,
            r.nombre_recurso
        FROM prestamo p
        INNER JOIN recurso r
            ON p.id_recurso = r.id_recurso
        ORDER BY
            p.fecha_solicitud DESC,
            p.id_prestamo DESC
        LIMIT 8
    ");

    $consultaActividad->execute();
    $actividadReciente = $consultaActividad->fetchAll(PDO::FETCH_ASSOC);

    $consultaGrafica = $conexion->prepare("
        SELECT
            DATE_FORMAT(fecha_solicitud, '%Y-%m') AS periodo,
            COUNT(*) AS cantidad
        FROM prestamo
        WHERE fecha_solicitud >= DATE_SUB(
            CURDATE(),
            INTERVAL 11 MONTH
        )
        GROUP BY DATE_FORMAT(fecha_solicitud, '%Y-%m')
        ORDER BY periodo ASC
    ");

    $consultaGrafica->execute();

    $resultadosGrafica = $consultaGrafica->fetchAll(PDO::FETCH_ASSOC);

    $datosPrestamos = [];

    foreach ($resultadosGrafica as $fila) {
        $datosPrestamos[$fila['periodo']] = (int) $fila['cantidad'];
    }

    $fechaActual = new DateTime('first day of this month');

    for ($i = 11; $i >= 0; $i--) {

        $fechaMes = (clone $fechaActual)->modify("-{$i} months");

        $periodo = $fechaMes->format('Y-m');
        $numeroMes = $fechaMes->format('m');

        $prestamosPorMes[] = [
            'periodo' => $periodo,
            'mes' => $meses[$numeroMes],
            'cantidad' => $datosPrestamos[$periodo] ?? 0
        ];
    }

    $consultaEstados = $conexion->query("
        SELECT
            LOWER(TRIM(disponibilidad)) AS disponibilidad,
            COUNT(*) AS cantidad
        FROM recurso
        GROUP BY LOWER(TRIM(disponibilidad))
    ");

    $resultadosEstados = $consultaEstados->fetchAll(PDO::FETCH_ASSOC);

    foreach ($resultadosEstados as $fila) {

        $estado = $fila['disponibilidad'] ?: 'sin estado';
        $cantidad = (int) $fila['cantidad'];

        if ($estado === 'disponible') {
            $nombreEstado = 'Disponible';
        } elseif ($estado === 'ocupado') {
            $nombreEstado = 'Ocupado';
        } else {
            $nombreEstado = 'No disponible';
        }

        if (!isset($estadosRecursos[$nombreEstado])) {
            $estadosRecursos[$nombreEstado] = 0;
        }

        $estadosRecursos[$nombreEstado] += $cantidad;
    }

    $estadosRecursos = [
        'Disponible' => $estadosRecursos['Disponible'] ?? 0,
        'Ocupado' => $estadosRecursos['Ocupado'] ?? 0,
        'No disponible' => $estadosRecursos['No disponible'] ?? 0
    ];

} catch (Throwable $e) {

    error_log('Error Dashboard Administrador: ' . $e->getMessage());

    $errorDashboard = 'No fue posible cargar toda la información del dashboard.';
}

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/slider.php';
require_once __DIR__ . '/../includes/navbar.php';

?>

<main class="main-content dashboard-content">

    <section class="admin-hero section-gap">
        <h2>Bienvenido al panel de administración</h2>
        <p>
            Supervise recursos, préstamos y catálogos institucionales
            desde un único entorno visual.
        </p>
    </section>

    <?php if ($errorDashboard !== ''): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= rs_dashboard_escape($errorDashboard) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <div class="row g-3 section-gap">

        <div class="col-12 col-sm-6 col-xxl-3">
            <article class="stat-card">
                <div class="stat-icon bg-1">
                    <i class="bi bi-box-seam"></i>
                </div>
                <div>
                    <div class="stat-label">Total de recursos</div>
                    <div class="stat-value">
                        <?= number_format($totalRecursos, 0, ',', '.') ?>
                    </div>
                    <div class="stat-hint">Recursos registrados</div>
                </div>
            </article>
        </div>

        <div class="col-12 col-sm-6 col-xxl-3">
            <article class="stat-card">
                <div class="stat-icon bg-2">
                    <i class="bi bi-clipboard-check"></i>
                </div>
                <div>
                    <div class="stat-label">Préstamos</div>
                    <div class="stat-value">
                        <?= number_format($totalPrestamos, 0, ',', '.') ?>
                    </div>
                    <div class="stat-hint">Préstamos registrados</div>
                </div>
            </article>
        </div>

        <div class="col-12 col-sm-6 col-xxl-3">
            <article class="stat-card">
                <div class="stat-icon bg-3">
                    <i class="bi bi-check2-circle"></i>
                </div>
                <div>
                    <div class="stat-label">Recursos disponibles</div>
                    <div class="stat-value">
                        <?= number_format($totalDisponibles, 0, ',', '.') ?>
                    </div>
                    <div class="stat-hint">Disponibles para préstamo</div>
                </div>
            </article>
        </div>

        <div class="col-12 col-sm-6 col-xxl-3">
            <article class="stat-card">
                <div class="stat-icon bg-4">
                    <i class="bi bi-people"></i>
                </div>
                <div>
                    <div class="stat-label">Usuarios</div>
                    <div class="stat-value">
                        <?= number_format($totalUsuarios, 0, ',', '.') ?>
                    </div>
                    <div class="stat-hint">Usuarios registrados</div>
                </div>
            </article>
        </div>

    </div>

    <div class="row g-3 section-gap">

        <div class="col-12 col-xl-8">
            <div class="card-rs h-100">
                <div class="card-header py-3">
                    Actividad de préstamos
                </div>
                <div class="p-3">
                    <div class="chart-container" style="position: relative; height: 320px;">
                        <canvas id="graficaPrestamos"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card-rs h-100">
                <div class="card-header py-3">
                    Estado operativo
                </div>
                <div class="p-3">
                    <div class="chart-container" style="position: relative; height: 320px;">
                        <canvas id="graficaRecursos"></canvas>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="page-heading d-flex flex-column flex-md-row justify-content-between gap-2 section-gap">
        <div>
            <h1>Accesos rápidos</h1>
            <p>Ingrese a los módulos de gestión del sistema.</p>
        </div>
    </div>

    <div class="row g-3 section-gap">

        <div class="col-12 col-sm-6 col-xxl-3">
            <a class="quick-access" href="usuarios.php">
                <i class="bi bi-people"></i>
                <strong>Usuarios</strong>
                <span>Administrar cuentas</span>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xxl-3">
            <a class="quick-access" href="recursos.php">
                <i class="bi bi-box-seam"></i>
                <strong>Recursos</strong>
                <span>Inventario institucional</span>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xxl-3">
            <a class="quick-access" href="prestamos.php">
                <i class="bi bi-clipboard-check"></i>
                <strong>Préstamos</strong>
                <span>Solicitudes y seguimiento</span>
            </a>
        </div>

        <div class="col-12 col-sm-6 col-xxl-3">
            <a class="quick-access" href="reportes.php">
                <i class="bi bi-graph-up"></i>
                <strong>Reportes</strong>
                <span>Consultas y reportes</span>
            </a>
        </div>

    </div>

    <div class="card-rs">

        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <span>Actividad reciente</span>
            <span class="badge bg-primary">Últimos 8 préstamos</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">

                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Módulo</th>
                        <th>Descripción</th>
                        <th>Estado</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($actividadReciente)): ?>

                        <?php foreach ($actividadReciente as $actividad): ?>

                            <?php
                            $estado = trim((string) ($actividad['estado'] ?? ''));
                            $estadoNormalizado = strtolower($estado);

                            $claseEstado = 'bg-secondary';

                            if (in_array($estadoNormalizado, ['activo', 'completado', 'devuelto'], true)) {
                                $claseEstado = 'bg-success';
                            } elseif (in_array($estadoNormalizado, ['vencido', 'cancelado', 'inactivo'], true)) {
                                $claseEstado = 'bg-danger';
                            } elseif (in_array($estadoNormalizado, ['pendiente', 'en proceso'], true)) {
                                $claseEstado = 'bg-warning text-dark';
                            }

                            $fecha = $actividad['fecha_solicitud'] ?? '';
                            $fechaFormateada = 'Sin fecha';

                            if (!empty($fecha)) {
                                $timestamp = strtotime($fecha);

                                if ($timestamp !== false) {
                                    $fechaFormateada = date('d/m/Y', $timestamp);
                                }
                            }
                            ?>

                            <tr>
                                <td><?= rs_dashboard_escape($fechaFormateada) ?></td>

                                <td>
                                    <span class="text-primary fw-semibold">Préstamos</span>
                                </td>

                                <td>
                                    Préstamo del recurso:
                                    <strong>
                                        <?= rs_dashboard_escape($actividad['nombre_recurso']) ?>
                                    </strong>
                                    <small class="text-muted d-block">
                                        Solicitud #<?= (int) $actividad['id_prestamo'] ?>
                                    </small>
                                </td>

                                <td>
                                    <span class="badge <?= $claseEstado ?>">
                                        <?= rs_dashboard_escape($estado !== '' ? ucfirst($estado) : 'Sin estado') ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4" class="text-center py-4">
                                <i class="bi bi-inbox fs-3 d-block text-secondary mb-2"></i>
                                <span class="text-muted">
                                    No hay préstamos registrados todavía.
                                </span>
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const prestamos = <?= json_encode(
        $prestamosPorMes,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    const estados = <?= json_encode(
        $estadosRecursos,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    const elementoPrestamos = document.getElementById('graficaPrestamos');

    if (elementoPrestamos && typeof Chart !== 'undefined') {

        new Chart(elementoPrestamos, {
            type: 'bar',
            data: {
                labels: prestamos.map(item => item.mes),
                datasets: [{
                    label: 'Préstamos registrados',
                    data: prestamos.map(item => item.cantidad),
                    backgroundColor: '#24558a',
                    borderRadius: 7,
                    maxBarThickness: 45
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            title: function (items) {
                                const indice = items[0].dataIndex;
                                return prestamos[indice].mes + ' de ' + prestamos[indice].periodo.substring(0, 4);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
    }

    const elementoRecursos = document.getElementById('graficaRecursos');

    if (elementoRecursos && typeof Chart !== 'undefined') {

        new Chart(elementoRecursos, {
            type: 'doughnut',
            data: {
                labels: Object.keys(estados),
                datasets: [{
                    data: Object.values(estados),
                    backgroundColor: [
                        '#f2c230',
                        '#202936',
                        '#c83b45'
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 18
                        }
                    }
                }
            }
        });
    }

});
</script>

<?php

require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/scripts.php';

?>