<?php
/**
 * CONTROLADOR DE CATEGORÍAS - RECURSOFT
 *
 * Operaciones CRUD:
 * CREATE: Registrar categoría.
 * READ: Consultar categorías y consultar por ID.
 * UPDATE: Actualizar categoría.
 * DELETE: Eliminar categoría.
 */

// ==========================================
// CONFIGURACIÓN INICIAL
// ==========================================

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/conexion.php';

// Solo el administrador puede gestionar categorías.
rs_requiere_admin();

// Dirección de retorno.
$redireccion = '../dashboardAD/categorias.php';

// Método y acción solicitada.
$metodo = $_SERVER['REQUEST_METHOD'];
$accion = trim($_POST['accion'] ?? $_GET['accion'] ?? '');

// ==========================================
// FUNCIONES AUXILIARES
// ==========================================

/**
 * Redirecciona a categorías mostrando un mensaje.
 */
function volverCategorias($mensaje, $tipo = 'success')
{
    global $redireccion;

    header(
        'Location: ' . $redireccion .
        '?mensaje=' . urlencode($mensaje) .
        '&tipo=' . urlencode($tipo)
    );

    exit;
}

/**
 * Devuelve una respuesta JSON.
 */
function responderJSON($datos, $codigo = 200)
{
    http_response_code($codigo);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

/**
 * Valida los datos de una categoría.
 */
function validarCategoria($nombre, $descripcion, $estado)
{
    if ($nombre === '') {
        return 'El nombre de la categoría es obligatorio.';
    }

    if (mb_strlen($nombre) > 100) {
        return 'El nombre no puede superar los 100 caracteres.';
    }

    if (mb_strlen($descripcion) > 150) {
        return 'La descripción no puede superar los 150 caracteres.';
    }

    if (!in_array($estado, ['Activo', 'Inactivo'], true)) {
        return 'Selecciona un estado válido.';
    }

    return null;
}

// ==========================================
// OBTENER DATOS DEL FORMULARIO
// ==========================================

$id_categoria = filter_var(
    $_POST['id_categoria'] ?? $_GET['id_categoria'] ?? null,
    FILTER_VALIDATE_INT
);

$nombre_categoria = trim($_POST['nombre_categoria'] ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$estado = trim($_POST['estado'] ?? '');

// ==========================================
// PROCESAR OPERACIONES CRUD
// ==========================================

try {

    // ==========================================
    // READ: CONSULTAR TODAS LAS CATEGORÍAS
    // ==========================================

    if ($metodo === 'GET' && $accion === 'listar') {

        $sql = "SELECT
                    id_categoria,
                    nombre_categoria,
                    descripcion,
                    estado
                FROM categoria_recurso
                ORDER BY id_categoria DESC";

        $stmt = $conexion->prepare($sql);
        $stmt->execute();

        $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);

        responderJSON([
            'success' => true,
            'mensaje' => 'Categorías consultadas correctamente.',
            'total' => count($categorias),
            'categorias' => $categorias
        ]);
    }

    // ==========================================
    // READ: CONSULTAR UNA CATEGORÍA POR ID
    // ==========================================

    if ($metodo === 'GET' && $accion === 'obtener') {

        if (!$id_categoria || $id_categoria <= 0) {
            responderJSON([
                'success' => false,
                'mensaje' => 'El identificador de la categoría no es válido.'
            ], 400);
        }

        $sql = "SELECT
                    id_categoria,
                    nombre_categoria,
                    descripcion,
                    estado
                FROM categoria_recurso
                WHERE id_categoria = :id_categoria";

        $stmt = $conexion->prepare($sql);

        $stmt->execute([
            ':id_categoria' => $id_categoria
        ]);

        $categoria = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$categoria) {
            responderJSON([
                'success' => false,
                'mensaje' => 'No se encontró la categoría.'
            ], 404);
        }

        responderJSON([
            'success' => true,
            'categoria' => $categoria
        ]);
    }

    // ==========================================
    // VALIDAR MÉTODO POST
    // ==========================================

    if ($metodo !== 'POST') {
        volverCategorias('Método de solicitud no permitido.', 'error');
    }

    if (!rs_csrf_ok()) {
        volverCategorias('La sesión del formulario expiró. Vuelve a intentarlo.', 'error');
    }

    // ==========================================
    // CREATE: REGISTRAR CATEGORÍA
    // ==========================================

    if ($accion === 'guardar') {

        // Validar los datos.
        $error = validarCategoria(
            $nombre_categoria,
            $descripcion,
            $estado
        );

        if ($error !== null) {
            volverCategorias($error, 'error');
        }

        // Verificar si ya existe el nombre.
        $sql = "SELECT COUNT(*)
                FROM categoria_recurso
                WHERE LOWER(nombre_categoria) = LOWER(:nombre)";

        $stmt = $conexion->prepare($sql);

        $stmt->execute([
            ':nombre' => $nombre_categoria
        ]);

        if ($stmt->fetchColumn() > 0) {
            volverCategorias(
                'Ya existe una categoría con ese nombre.',
                'error'
            );
        }

        // Insertar categoría.
        $sql = "INSERT INTO categoria_recurso
                    (nombre_categoria, descripcion, estado)
                VALUES
                    (:nombre_categoria, :descripcion, :estado)";

        $stmt = $conexion->prepare($sql);

        $stmt->execute([
            ':nombre_categoria' => $nombre_categoria,
            ':descripcion' => $descripcion,
            ':estado' => $estado
        ]);

        volverCategorias('Categoría registrada correctamente.');
    }

    // ==========================================
    // UPDATE: ACTUALIZAR CATEGORÍA
    // ==========================================

    if ($accion === 'actualizar') {

        if (!$id_categoria || $id_categoria <= 0) {
            volverCategorias(
                'El identificador de la categoría no es válido.',
                'error'
            );
        }

        // Validar los datos.
        $error = validarCategoria(
            $nombre_categoria,
            $descripcion,
            $estado
        );

        if ($error !== null) {
            volverCategorias($error, 'error');
        }

        // Verificar que la categoría exista.
        $sql = "SELECT id_categoria
                FROM categoria_recurso
                WHERE id_categoria = :id_categoria";

        $stmt = $conexion->prepare($sql);

        $stmt->execute([
            ':id_categoria' => $id_categoria
        ]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            volverCategorias(
                'La categoría que intentas actualizar no existe.',
                'error'
            );
        }

        // Verificar nombres duplicados, excluyendo la categoría actual.
        $sql = "SELECT COUNT(*)
                FROM categoria_recurso
                WHERE LOWER(nombre_categoria) = LOWER(:nombre)
                AND id_categoria != :id_categoria";

        $stmt = $conexion->prepare($sql);

        $stmt->execute([
            ':nombre' => $nombre_categoria,
            ':id_categoria' => $id_categoria
        ]);

        if ($stmt->fetchColumn() > 0) {
            volverCategorias(
                'Otra categoría ya utiliza ese nombre.',
                'error'
            );
        }

        // Actualizar categoría.
        $sql = "UPDATE categoria_recurso
                SET nombre_categoria = :nombre_categoria,
                    descripcion = :descripcion,
                    estado = :estado
                WHERE id_categoria = :id_categoria";

        $stmt = $conexion->prepare($sql);

        $stmt->execute([
            ':nombre_categoria' => $nombre_categoria,
            ':descripcion' => $descripcion,
            ':estado' => $estado,
            ':id_categoria' => $id_categoria
        ]);

        volverCategorias('Categoría actualizada correctamente.');
    }

    // ==========================================
    // DELETE: ELIMINAR CATEGORÍA
    // ==========================================

    if ($accion === 'eliminar') {

        if (!$id_categoria || $id_categoria <= 0) {
            volverCategorias(
                'El identificador de la categoría no es válido.',
                'error'
            );
        }

        // Verificar que exista.
        $sql = "SELECT id_categoria
                FROM categoria_recurso
                WHERE id_categoria = :id_categoria";

        $stmt = $conexion->prepare($sql);

        $stmt->execute([
            ':id_categoria' => $id_categoria
        ]);

        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            volverCategorias(
                'La categoría que deseas eliminar no existe.',
                'error'
            );
        }

        // Eliminar categoría.
        $sql = "DELETE FROM categoria_recurso
                WHERE id_categoria = :id_categoria";

        $stmt = $conexion->prepare($sql);

        $stmt->execute([
            ':id_categoria' => $id_categoria
        ]);

        volverCategorias('Categoría eliminada correctamente.');
    }

    // ==========================================
    // ACCIÓN NO RECONOCIDA
    // ==========================================

    volverCategorias('La operación solicitada no es válida.', 'error');

} catch (PDOException $e) {

    // Guardar el error técnico para revisión.
    error_log(
        'Error en CategoriaController: ' . $e->getMessage()
    );

    // Error por relaciones con otras tablas.
    if (
        $accion === 'eliminar' &&
        $e->getCode() === '23000'
    ) {
        volverCategorias(
            'No se puede eliminar esta categoría porque tiene recursos relacionados.',
            'error'
        );
    }

    volverCategorias(
        'Ocurrió un error al procesar la categoría. Inténtalo nuevamente.',
        'error'
    );

} catch (Throwable $e) {

    error_log(
        'Error general en CategoriaController: ' . $e->getMessage()
    );

    volverCategorias(
        'Ocurrió un error inesperado al procesar la solicitud.',
        'error'
    );
}
