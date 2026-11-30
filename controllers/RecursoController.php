<?php

require_once __DIR__ . '/../includes/auth.php';

$usuarioSesion = rs_requiere_admin();
$conexion = rs_pdo();

/*
|--------------------------------------------------------------------------
| Redireccionar al módulo de recursos
|--------------------------------------------------------------------------
*/
function rs_volver_recursos(string $mensaje): void
{
    header(
        'Location: ../dashboardAD/recursos.php?mensaje=' .
        urlencode($mensaje)
    );
    exit;
}

/*

| Verificar método y token CSRF

*/
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rs_volver_recursos('Solicitud no válida.');
}

if (!rs_csrf_ok()) {
    rs_volver_recursos(
        'La sesión del formulario expiró. Intenta nuevamente.'
    );
}

/*
|--------------------------------------------------------------------------
| Funciones de validación
|--------------------------------------------------------------------------
*/

function rs_validar_longitudes(
    string $codigo,
    string $nombre,
    string $descripcion,
    string $serial,
    string $marca,
    string $modelo
): bool {
    return
        mb_strlen($codigo) <= 50 &&
        mb_strlen($nombre) <= 100 &&
        mb_strlen($descripcion) <= 150 &&
        mb_strlen($serial) <= 100 &&
        mb_strlen($marca) <= 50 &&
        mb_strlen($modelo) <= 50;
}

function rs_validar_fecha(string $fecha): bool
{
    if ($fecha === '') {
        return true;
    }

    $formato = DateTime::createFromFormat('!Y-m-d', $fecha);

    return $formato !== false &&
        $formato->format('Y-m-d') === $fecha;
}

function rs_validar_estado_disponibilidad(
    string $estado,
    string $disponibilidad
): bool {
    $estados = [
        'Bueno',
        'Regular',
        'Dañado'
    ];

    $disponibilidades = [
        'Disponible',
        'Prestado',
        'Mantenimiento',
        'Fuera de servicio'
    ];

    if (
        !in_array($estado, $estados, true) ||
        !in_array($disponibilidad, $disponibilidades, true)
    ) {
        return false;
    }

    if (
        $estado === 'Dañado' &&
        in_array(
            $disponibilidad,
            ['Disponible', 'Prestado'],
            true
        )
    ) {
        return false;
    }

    return true;
}

function rs_validar_categoria(
    PDO $conexion,
    int $categoria
): bool {
    $consulta = $conexion->prepare("
        SELECT id_categoria
        FROM categoria_recurso
        WHERE id_categoria = :id
        LIMIT 1
    ");

    $consulta->execute([
        ':id' => $categoria
    ]);

    return (bool) $consulta->fetchColumn();
}

function rs_codigo_existe(
    PDO $conexion,
    string $codigo,
    ?int $idExcluir = null
): bool {
    $sql = "
        SELECT id_recurso
        FROM recurso
        WHERE codigo_interno = :codigo
    ";

    $parametros = [
        ':codigo' => $codigo
    ];

    if ($idExcluir !== null) {
        $sql .= " AND id_recurso <> :id";
        $parametros[':id'] = $idExcluir;
    }

    $sql .= " LIMIT 1";

    $consulta = $conexion->prepare($sql);
    $consulta->execute($parametros);

    return (bool) $consulta->fetchColumn();
}

/*
|--------------------------------------------------------------------------
| Obtener información enviada
|--------------------------------------------------------------------------
*/

$accion = $_POST['accion'] ?? '';

$codigo = trim($_POST['codigo_interno'] ?? '');
$nombre = trim($_POST['nombre_recurso'] ?? '');
$categoria = (int) ($_POST['id_categoria'] ?? 0);
$descripcion = trim($_POST['descripcion'] ?? '');
$serial = trim($_POST['serial'] ?? '');
$marca = trim($_POST['marca'] ?? '');
$modelo = trim($_POST['modelo'] ?? '');
$estado = trim($_POST['estado'] ?? '');
$disponibilidad = trim($_POST['disponibilidad'] ?? '');

$fechaRegistro = trim($_POST['fecha_registro'] ?? '');
$fechaAdquisicion = trim($_POST['fecha_adquisicion'] ?? '');

$stockTotalRecibido = $_POST['stock_total'] ?? '';
$stockDisponibleRecibido = $_POST['stock_disponible'] ?? '';

// El stock disponible lo calcula el sistema: si llega vacío o inválido se ignora.
if (!ctype_digit((string) $stockDisponibleRecibido)) {
    $stockDisponibleRecibido = '0';
}

try {

    /*
    |--------------------------------------------------------------------------
    | REGISTRAR RECURSO
    |--------------------------------------------------------------------------
    */

    if ($accion === 'guardar') {

        if (
            $codigo === '' ||
            $nombre === '' ||
            $categoria <= 0 ||
            $estado === '' ||
            $disponibilidad === '' ||
            $stockTotalRecibido === ''
        ) {
            $faltan = [];
            if ($codigo === '') { $faltan[] = 'Código interno'; }
            if ($nombre === '') { $faltan[] = 'Nombre del recurso'; }
            if ($categoria <= 0) { $faltan[] = 'Categoría'; }
            if ($estado === '') { $faltan[] = 'Estado físico'; }
            if ($disponibilidad === '') { $faltan[] = 'Disponibilidad'; }
            if ($stockTotalRecibido === '') { $faltan[] = 'Stock total'; }
            rs_volver_recursos(
                'Faltan campos obligatorios: ' . implode(', ', $faltan) . '.'
            );
        }

        // Validar cantidades
        if (
            !ctype_digit((string) $stockTotalRecibido) ||
            !ctype_digit((string) $stockDisponibleRecibido)
        ) {
            rs_volver_recursos(
                'Las cantidades de stock deben ser números enteros.'
            );
        }

        $stockTotal = (int) $stockTotalRecibido;
        $stockDisponible = (int) $stockDisponibleRecibido;

        // El stock disponible NO se digita: un recurso nuevo arranca con todo su stock libre.
        $stockDisponible = ($estado === 'Dañado' || in_array($disponibilidad, ['Mantenimiento', 'Fuera de servicio'], true))
            ? 0
            : $stockTotal;
        if ($stockDisponible > 0) {
            $disponibilidad = 'Disponible';
        }

        if ($stockTotal < 1) {
            rs_volver_recursos(
                'El stock total debe ser mayor que cero.'
            );
        }

        if (
            $stockDisponible < 0 ||
            $stockDisponible > $stockTotal
        ) {
            rs_volver_recursos(
                'El stock disponible no puede ser negativo ni superar el stock total.'
            );
        }

        // Fecha de registro: si viene vacía, se utiliza la fecha actual
        if ($fechaRegistro === '') {
            $fechaRegistro = date('Y-m-d');
        }

        if (
            !rs_validar_fecha($fechaRegistro) ||
            !rs_validar_fecha($fechaAdquisicion)
        ) {
            rs_volver_recursos(
                'Una de las fechas ingresadas no es válida.'
            );
        }

        // Validar longitudes
        if (!rs_validar_longitudes(
            $codigo,
            $nombre,
            $descripcion,
            $serial,
            $marca,
            $modelo
        )) {
            rs_volver_recursos(
                'Uno o varios campos superan el tamaño permitido.'
            );
        }

        // Validar estado y disponibilidad
        if (!rs_validar_estado_disponibilidad(
            $estado,
            $disponibilidad
        )) {
            rs_volver_recursos(
                'La combinación de estado físico y disponibilidad no es válida.'
            );
        }

        // Validar categoría
        if (!rs_validar_categoria($conexion, $categoria)) {
            rs_volver_recursos(
                'La categoría seleccionada no existe.'
            );
        }

        // Verificar código duplicado
        if (rs_codigo_existe($conexion, $codigo)) {
            rs_volver_recursos(
                'Ya existe un recurso registrado con ese código interno.'
            );
        }

        // Insertar recurso
        $sql = "
            INSERT INTO recurso (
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
                disponibilidad,
                fecha_registro,
                fecha_adquisicion
            ) VALUES (
                :categoria,
                :codigo,
                :nombre,
                :descripcion,
                :serial,
                :marca,
                :modelo,
                :estado,
                :stock_total,
                :stock_disponible,
                :disponibilidad,
                :fecha_registro,
                :fecha_adquisicion
            )
        ";

        $consulta = $conexion->prepare($sql);

        $consulta->execute([
            ':categoria' => $categoria,
            ':codigo' => $codigo,
            ':nombre' => $nombre,
            ':descripcion' => $descripcion !== ''
                ? $descripcion : null,
            ':serial' => $serial !== ''
                ? $serial : null,
            ':marca' => $marca !== ''
                ? $marca : null,
            ':modelo' => $modelo !== ''
                ? $modelo : null,
            ':estado' => $estado,
            ':stock_total' => $stockTotal,
            ':stock_disponible' => $stockDisponible,
            ':disponibilidad' => $disponibilidad,
            ':fecha_registro' => $fechaRegistro,
            ':fecha_adquisicion' => $fechaAdquisicion !== ''
                ? $fechaAdquisicion : null
        ]);

        rs_volver_recursos(
            'Recurso registrado correctamente.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | EDITAR RECURSO
    |--------------------------------------------------------------------------
    */

    if ($accion === 'editar') {

        $id = (int) ($_POST['id_recurso'] ?? 0);

        if (
            $id <= 0 ||
            $codigo === '' ||
            $nombre === '' ||
            $categoria <= 0 ||
            $estado === '' ||
            $disponibilidad === '' ||
            $stockTotalRecibido === '' ||
            $stockDisponibleRecibido === ''
        ) {
            rs_volver_recursos(
                'Los datos del recurso están incompletos.'
            );
        }

        // Validar cantidades
        if (
            !ctype_digit((string) $stockTotalRecibido) ||
            !ctype_digit((string) $stockDisponibleRecibido)
        ) {
            rs_volver_recursos(
                'Las cantidades de stock deben ser números enteros.'
            );
        }

        $stockTotal = (int) $stockTotalRecibido;
        $stockDisponible = (int) $stockDisponibleRecibido;

        if ($stockTotal < 1) {
            rs_volver_recursos(
                'El stock total debe ser mayor que cero.'
            );
        }

        if (
            $stockDisponible < 0 ||
            $stockDisponible > $stockTotal
        ) {
            rs_volver_recursos(
                'El stock disponible no puede superar el stock total.'
            );
        }

        if (
            !rs_validar_fecha($fechaRegistro) ||
            !rs_validar_fecha($fechaAdquisicion)
        ) {
            rs_volver_recursos(
                'Una de las fechas ingresadas no es válida.'
            );
        }

        // Validar longitudes
        if (!rs_validar_longitudes(
            $codigo,
            $nombre,
            $descripcion,
            $serial,
            $marca,
            $modelo
        )) {
            rs_volver_recursos(
                'Uno o varios campos superan el tamaño permitido.'
            );
        }

        // Validar estado y disponibilidad
        if (!rs_validar_estado_disponibilidad(
            $estado,
            $disponibilidad
        )) {
            rs_volver_recursos(
                'La combinación de estado físico y disponibilidad no es válida.'
            );
        }

        // Validar categoría
        if (!rs_validar_categoria($conexion, $categoria)) {
            rs_volver_recursos(
                'La categoría seleccionada no existe.'
            );
        }

        // Verificar código duplicado
        if (rs_codigo_existe($conexion, $codigo, $id)) {
            rs_volver_recursos(
                'Ese código interno ya está registrado en otro recurso.'
            );
        }

        /*
         * Iniciar transacción y bloquear el recurso
         * para evitar modificaciones simultáneas.
         */
        $conexion->beginTransaction();

        $consultaRecurso = $conexion->prepare("
            SELECT id_recurso, fecha_registro
            FROM recurso
            WHERE id_recurso = :id
            FOR UPDATE
        ");

        $consultaRecurso->execute([
            ':id' => $id
        ]);

        $recursoActual = $consultaRecurso->fetch(PDO::FETCH_ASSOC);

        if (!$recursoActual) {
            $conexion->rollBack();

            rs_volver_recursos(
                'El recurso que deseas editar no existe.'
            );
        }

        // Si no se envía fecha de registro, conservar la existente
        if ($fechaRegistro === '') {
            $fechaRegistro = $recursoActual['fecha_registro']
                ?: date('Y-m-d');
        }

        /*
         * Contar préstamos que todavía no han sido devueltos.
         * Se mantiene la lógica existente: cada préstamo representa
         * una unidad prestada.
         */
        // Unidades prestadas pendientes + devueltas dañadas (misma fórmula que préstamos/devoluciones).
        $unidadesPrestadas = rs_stock_reservado($conexion, (int) $id);

        // El stock total no puede ser menor que las unidades prestadas
        if ($stockTotal < $unidadesPrestadas) {
            $conexion->rollBack();

            rs_volver_recursos(
                'No puedes establecer una cantidad menor a las unidades que actualmente están prestadas: ' .
                $unidadesPrestadas . '.'
            );
        }

        // Calcular el máximo stock disponible permitido
        $maximoDisponible = $stockTotal - $unidadesPrestadas;

        // El stock disponible se calcula solo; lo digitado en el formulario se ignora.
        if ($estado === 'Dañado' || in_array($disponibilidad, ['Mantenimiento', 'Fuera de servicio'], true)) {
            $stockDisponible = 0;
        } else {
            $stockDisponible = $maximoDisponible;
            $disponibilidad = $stockDisponible > 0 ? 'Disponible' : 'Prestado';
        }

        if ($stockDisponible > $maximoDisponible) {
            $conexion->rollBack();

            rs_volver_recursos(
                'El stock disponible no puede superar ' .
                $maximoDisponible .
                ' unidades porque hay ' .
                $unidadesPrestadas .
                ' unidades prestadas.'
            );
        }

        if ($estado === 'Dañado' && $unidadesPrestadas > 0) {
            $conexion->rollBack();

            rs_volver_recursos(
                'No puedes marcar el recurso como dañado mientras tenga unidades prestadas.'
            );
        }

        // Actualizar recurso
        $sql = "
            UPDATE recurso SET
                id_categoria = :categoria,
                codigo_interno = :codigo,
                nombre_recurso = :nombre,
                descripcion = :descripcion,
                serial = :serial,
                marca = :marca,
                modelo = :modelo,
                estado = :estado,
                stock_total = :stock_total,
                stock_disponible = :stock_disponible,
                disponibilidad = :disponibilidad,
                fecha_registro = :fecha_registro,
                fecha_adquisicion = :fecha_adquisicion
            WHERE id_recurso = :id
        ";

        $consulta = $conexion->prepare($sql);

        $consulta->execute([
            ':categoria' => $categoria,
            ':codigo' => $codigo,
            ':nombre' => $nombre,
            ':descripcion' => $descripcion !== ''
                ? $descripcion : null,
            ':serial' => $serial !== ''
                ? $serial : null,
            ':marca' => $marca !== ''
                ? $marca : null,
            ':modelo' => $modelo !== ''
                ? $modelo : null,
            ':estado' => $estado,
            ':stock_total' => $stockTotal,
            ':stock_disponible' => $stockDisponible,
            ':disponibilidad' => $disponibilidad,
            ':fecha_registro' => $fechaRegistro,
            ':fecha_adquisicion' => $fechaAdquisicion !== ''
                ? $fechaAdquisicion : null,
            ':id' => $id
        ]);

        $conexion->commit();

        rs_volver_recursos(
            'Recurso actualizado correctamente.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ELIMINAR RECURSO
    |--------------------------------------------------------------------------
    */

    if ($accion === 'eliminar') {

        $id = (int) ($_POST['id_recurso'] ?? 0);

        if ($id <= 0) {
            rs_volver_recursos(
                'El recurso seleccionado no es válido.'
            );
        }

        $consultaRecurso = $conexion->prepare("
            SELECT id_recurso
            FROM recurso
            WHERE id_recurso = :id
            LIMIT 1
        ");

        $consultaRecurso->execute([
            ':id' => $id
        ]);

        if (!$consultaRecurso->fetch(PDO::FETCH_ASSOC)) {
            rs_volver_recursos(
                'No se encontró el recurso que deseas eliminar.'
            );
        }

        // Verificar si tiene préstamos registrados
        $consultaPrestamos = $conexion->prepare("
            SELECT COUNT(*)
            FROM prestamo
            WHERE id_recurso = :id
        ");

        $consultaPrestamos->execute([
            ':id' => $id
        ]);

        if ((int) $consultaPrestamos->fetchColumn() > 0) {
            rs_volver_recursos(
                'No puedes eliminar este recurso porque tiene préstamos registrados. Puedes cambiar su disponibilidad a Fuera de servicio.'
            );
        }

        $consulta = $conexion->prepare("
            DELETE FROM recurso
            WHERE id_recurso = :id
        ");

        $consulta->execute([
            ':id' => $id
        ]);

        rs_volver_recursos(
            'Recurso eliminado correctamente.'
        );
    }

    rs_volver_recursos(
        'La operación solicitada no es válida.'
    );

} catch (Throwable $e) {

    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }

    error_log(
        'Error en RecursoController: ' . $e->getMessage()
    );

    rs_volver_recursos(
        'No fue posible completar la operación. Revisa los datos e intenta nuevamente.'
    );
}
