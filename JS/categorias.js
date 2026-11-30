
document.addEventListener('DOMContentLoaded', function () {

    // ==========================================
    // ELEMENTOS DEL DOM
    // ==========================================

    const buscador = document.getElementById('buscarCategoria');
    const tabla = document.getElementById('tablaCategorias');
    const cuerpo = document.getElementById('cuerpoCategorias');
    const contador = document.getElementById('contadorCategorias');

    const modal = document.getElementById('modalCategoria');
    const formulario = document.getElementById('formCategoria');

    const tituloModal = document.getElementById('tituloModalCategoria');
    const btnNuevaCategoria = document.getElementById('btnNuevaCategoria');
    const btnGuardarCategoria = document.getElementById('btnGuardarCategoria');

    const idCategoria = document.getElementById('id_categoria');
    const nombreCategoria = document.getElementById('nombre_categoria');
    const descripcion = document.getElementById('descripcion');
    const estado = document.getElementById('estado');

    const accionCategoria = document.getElementById('accionCategoria');

    // ==========================================
    // VERIFICAR ELEMENTOS
    // ==========================================

    if (!formulario || !modal || !cuerpo) {
        console.error('No se encontraron los elementos del módulo de categorías.');
        return;
    }

    // ==========================================
    // ACTUALIZAR CONTADOR
    // ==========================================

    function actualizarContador() {

        const filas = cuerpo.querySelectorAll('tr:not(.fila-vacia)');

        const visibles = Array.from(filas).filter(function (fila) {
            return fila.style.display !== 'none';
        });

        if (contador) {
            contador.textContent =
                visibles.length +
                (visibles.length === 1 ? ' categoría' : ' categorías');
        }
    }

    // ==========================================
    // BUSCADOR
    // ==========================================

    if (buscador) {

        buscador.addEventListener('input', function () {

            const texto = this.value.toLowerCase().trim();

            const filas = cuerpo.querySelectorAll('tr:not(.fila-vacia)');

            let resultados = 0;

            filas.forEach(function (fila) {

                const contenido = fila.textContent.toLowerCase();

                const coincide = contenido.includes(texto);

                fila.style.display = coincide ? '' : 'none';

                if (coincide) {
                    resultados++;
                }

            });

            let filaVacia = cuerpo.querySelector('.fila-vacia');

            if (resultados === 0 && filas.length > 0) {

                if (!filaVacia) {

                    filaVacia = document.createElement('tr');
                    filaVacia.className = 'fila-vacia';

                    filaVacia.innerHTML = `
                        <td colspan="5">
                            <i class="bi bi-search"></i>
                            <strong>No se encontraron categorías</strong>
                            <span>Intenta con otro nombre o identificador.</span>
                        </td>
                    `;

                    cuerpo.appendChild(filaVacia);
                }

                filaVacia.style.display = '';

            } else if (filaVacia) {

                filaVacia.style.display = filas.length === 0 ? '' : 'none';
            }

            actualizarContador();

        });

    }

    // ==========================================
    // LIMPIAR FORMULARIO
    // ==========================================

    function limpiarFormulario() {

        formulario.reset();

        idCategoria.value = '';

        if (accionCategoria) {
            accionCategoria.value = 'guardar';
        }

        estado.value = 'Activo';

        tituloModal.textContent = 'Registrar categoría';

        if (btnGuardarCategoria) {
            btnGuardarCategoria.innerHTML =
                '<i class="bi bi-check-lg"></i> Guardar categoría';

            btnGuardarCategoria.disabled = false;
        }

        formulario.classList.remove('was-validated');
    }

    // ==========================================
    // PREPARAR NUEVA CATEGORÍA
    // ==========================================

    if (btnNuevaCategoria) {

        btnNuevaCategoria.addEventListener('click', function () {

            limpiarFormulario();

        });

    }

    // ==========================================
    // PREPARAR EDICIÓN
    // ==========================================

    cuerpo.addEventListener('click', function (event) {

        // IMPORTANTE: coincide con la clase del PHP
        const botonEditar = event.target.closest('.btnEditarCategoria');

        if (!botonEditar) {
            return;
        }

        // Obtener información del botón
        const id = botonEditar.dataset.id;
        const nombre = botonEditar.dataset.nombre;
        const detalle = botonEditar.dataset.descripcion;
        const estadoActual = botonEditar.dataset.estado;

        if (!id) {
            alert('No se encontró el identificador de la categoría.');
            return;
        }

        // Cargar datos
        idCategoria.value = id;
        nombreCategoria.value = nombre || '';
        descripcion.value = detalle || '';
        estado.value = estadoActual || 'Activo';

        // CAMBIAR ACCIÓN A ACTUALIZAR
        if (accionCategoria) {
            accionCategoria.value = 'actualizar';
        }

        // Cambiar título
        tituloModal.textContent = 'Editar categoría';

        // Cambiar botón
        if (btnGuardarCategoria) {
            btnGuardarCategoria.innerHTML =
                '<i class="bi bi-check-lg"></i> Actualizar categoría';

            btnGuardarCategoria.disabled = false;
        }

        formulario.classList.remove('was-validated');

        // Abrir modal
        bootstrap.Modal.getOrCreateInstance(modal).show();

    });

    // ==========================================
    // VALIDACIÓN DEL FORMULARIO
    // ==========================================

    formulario.addEventListener('submit', function (event) {

        if (!formulario.checkValidity()) {

            event.preventDefault();
            event.stopPropagation();

            formulario.classList.add('was-validated');

            return;
        }

        // Verificar acción
        if (!accionCategoria || !accionCategoria.value) {

            event.preventDefault();

            alert('No se ha definido la operación de la categoría.');

            return;
        }

        // Verificar ID al actualizar
        if (
            accionCategoria.value === 'actualizar' &&
            (!idCategoria.value || Number(idCategoria.value) <= 0)
        ) {

            event.preventDefault();

            alert('No se encontró el ID de la categoría que deseas actualizar.');

            return;
        }

        formulario.classList.add('was-validated');

        if (btnGuardarCategoria) {
            btnGuardarCategoria.disabled = true;

            btnGuardarCategoria.innerHTML =
                '<span class="spinner-border spinner-border-sm"></span> Procesando...';
        }

    });

    // ==========================================
    // LIMPIAR AL CERRAR EL MODAL
    // ==========================================

    modal.addEventListener('hidden.bs.modal', function () {

        limpiarFormulario();

    });

    // ==========================================
    // INICIALIZAR
    // ==========================================

    actualizarContador();

});
