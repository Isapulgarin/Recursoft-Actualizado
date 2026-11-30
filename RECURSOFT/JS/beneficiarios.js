document.addEventListener('DOMContentLoaded', function () {

    const formRegistrar = document.getElementById('formRegistrarBeneficiario');
    const formEditar = document.getElementById('formEditarBeneficiario');

    const modalRegistrar = document.getElementById('modalBeneficiario');
    const modalEditar = document.getElementById('modalEditarBeneficiario');

    const tabla = document.getElementById('tablaBeneficiarios');

    const contadorTabla = document.querySelector('.contador-empleados');

    const inputBuscar = document.getElementById('buscarBeneficiario');
    const filtroEstado = document.getElementById('filtroEstadoBeneficiario');
    const formFiltros = document.getElementById('formFiltrosBeneficiarios');

    if (
        !formRegistrar ||
        !formEditar ||
        !tabla ||
        !modalRegistrar ||
        !modalEditar
    ) {
        console.error('No se encontraron todos los elementos del módulo de beneficiarios.');
        return;
    }

    const tiposPermitidos = [
        'Docente',
        'Administrativo',
        'Estudiante',
        'Oficios varios'
    ];

    const regexNombre = /^[\p{L}\p{M}]+(?:[ '\-][\p{L}\p{M}]+)*$/u;
    const regexTelefono = /^\+?[\d\s()-]{7,20}$/;

    /* NOTIFICACIONES */

    function mostrarToast(mensaje, tipo = 'success') {
        window.rsToast(mensaje, tipo);
    }

    /* VALIDAR FORMULARIOS */

    function validarFormulario(formulario) {

        const datos = new FormData(formulario);

        const tipo = (datos.get('tipo_beneficiario') || '').trim();
        const nombre = (datos.get('nombre') || '').trim();
        const apellido = (datos.get('apellido') || '').trim();
        const correo = (datos.get('correo') || '').trim();
        const telefono = (datos.get('telefono') || '').trim();
        const estado = (datos.get('estado') || '').trim();

        if (!tiposPermitidos.includes(tipo)) {
            mostrarToast('Selecciona un tipo de beneficiario válido.', 'error');
            return false;
        }

        if (
            nombre.length < 2 ||
            nombre.length > 100 ||
            !regexNombre.test(nombre)
        ) {
            mostrarToast('El nombre no es válido.', 'error');
            return false;
        }

        if (
            apellido.length < 2 ||
            apellido.length > 100 ||
            !regexNombre.test(apellido)
        ) {
            mostrarToast('El apellido no es válido.', 'error');
            return false;
        }

        if (
            correo.length > 100 ||
            !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)
        ) {
            mostrarToast('Ingresa un correo electrónico válido.', 'error');
            return false;
        }

        if (telefono !== '' && !regexTelefono.test(telefono)) {
            mostrarToast('Ingresa un teléfono válido.', 'error');
            return false;
        }

        if (!['Activo', 'Inactivo'].includes(estado)) {
            mostrarToast('Selecciona un estado válido.', 'error');
            return false;
        }

        return true;
    }

    /* ESCAPAR HTML */

    function escapar(valor) {

        return String(valor ?? '').replace(/[&<>"']/g, caracter => ({

            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'

        })[caracter]);
    }

    /* CONSTRUIR FILA */

    function construirFila(b) {

        const activo = b.estado === 'Activo';

        const inicial = [...String(b.nombre || 'B')][0]
            .toLocaleUpperCase('es-CO');

        const csrf = formRegistrar.querySelector('[name="csrf_token"]').value;

        return `

            <tr data-id="${escapar(b.id_beneficiario)}">

                <td>
                    <span class="id-empleado">
                        #${escapar(b.id_beneficiario)}
                    </span>
                </td>

                <td>${escapar(b.tipo_beneficiario)}</td>

                <td>

                    <div class="empleado-identidad">

                        <div class="empleado-avatar">
                            ${escapar(inicial)}
                        </div>

                        <strong>${escapar(b.nombre)}</strong>

                    </div>

                </td>

                <td>${escapar(b.apellido)}</td>

                <td>

                    <span class="dato-empleado">
                        <i class="bi bi-envelope"></i>
                        ${escapar(b.correo)}
                    </span>

                </td>

                <td>

                    <span class="dato-empleado">
                        <i class="bi bi-telephone"></i>
                        ${escapar(b.telefono)}
                    </span>

                </td>

                <td>

                    <span class="estado-empleado ${activo ? 'activo' : 'inactivo'}">
                        <span></span>
                        ${activo ? 'Activo' : 'Inactivo'}
                    </span>

                </td>

                <td>

                    <div class="acciones-empleado">

                        <button
                            type="button"
                            class="btn-accion editar btn-editar-beneficiario"
                            title="Editar beneficiario"
                            data-bs-toggle="modal"
                            data-bs-target="#modalEditarBeneficiario"
                            data-id="${escapar(b.id_beneficiario)}"
                            data-tipo="${escapar(b.tipo_beneficiario)}"
                            data-nombre="${escapar(b.nombre)}"
                            data-apellido="${escapar(b.apellido)}"
                            data-correo="${escapar(b.correo)}"
                            data-telefono="${escapar(b.telefono)}"
                            data-estado="${escapar(b.estado)}">

                            <i class="bi bi-pencil-square"></i>

                        </button>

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
                                value="${escapar(b.id_beneficiario)}">

                            <input
                                type="hidden"
                                name="estado"
                                value="${activo ? 'Inactivo' : 'Activo'}">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="${escapar(csrf)}">

                            <button
                                type="submit"
                                class="btn-accion ${activo ? 'desactivar' : 'activar'}"
                                title="${activo ? 'Desactivar' : 'Activar'}">

                                <i class="bi ${activo ? 'bi-person-dash' : 'bi-person-check'}"></i>

                            </button>

                        </form>

                    </div>

                </td>

            </tr>

        `;
    }

    /* FILTROS ACTUALES */

    function coincideConFiltros(b) {

        const buscar = (inputBuscar?.value || '')
            .trim()
            .toLocaleLowerCase('es-CO');

        const estado = filtroEstado?.value || '';

        const texto = [

            b.tipo_beneficiario,
            b.nombre,
            b.apellido,
            b.correo,
            b.telefono

        ].join(' ').toLocaleLowerCase('es-CO');

        return (!buscar || texto.includes(buscar))
            && (!estado || b.estado === estado);
    }

    /* ACTUALIZAR TABLA VACÍA */

    function actualizarTablaVacia() {

        const filas = tabla.querySelectorAll('tr[data-id]');

        if (filas.length === 0) {

            tabla.innerHTML = `

                <tr class="fila-sin-resultados">

                    <td colspan="8">

                        <div class="tabla-vacia">

                            <i class="bi bi-people"></i>

                            <h6>No hay beneficiarios para mostrar</h6>

                            <p>No se encontraron registros con los filtros seleccionados.</p>

                        </div>

                    </td>

                </tr>

            `;

        } else {

            tabla.querySelector('.fila-sin-resultados')?.remove();
        }

        if (contadorTabla) {

            contadorTabla.innerHTML = `
                <i class="bi bi-people"></i>
                ${filas.length} registros
            `;
        }
    }

    /* ACTUALIZAR CONTADORES */

    function actualizarContadores(resumen) {

        if (!resumen) return;

        const total = document.getElementById('totalBeneficiarios');
        const activos = document.getElementById('totalActivos');
        const inactivos = document.getElementById('totalInactivos');

        if (total) total.textContent = resumen.total;
        if (activos) activos.textContent = resumen.activos;
        if (inactivos) inactivos.textContent = resumen.inactivos;
    }

    /* ACTUALIZAR FILA */

    function actualizarFila(b, esNuevo = false) {

        const id = String(b.id_beneficiario);

        const filaExistente = Array.from(
            tabla.querySelectorAll('tr[data-id]')
        ).find(fila => fila.dataset.id === id);

        if (!coincideConFiltros(b)) {

            filaExistente?.remove();

            actualizarTablaVacia();

            return;
        }

        const temporal = document.createElement('tbody');

        temporal.innerHTML = construirFila(b).trim();

        const nuevaFila = temporal.firstElementChild;

        if (filaExistente) {

            filaExistente.replaceWith(nuevaFila);

        } else if (esNuevo) {

            tabla.querySelector('.fila-sin-resultados')?.remove();

            tabla.prepend(nuevaFila);
        }

        actualizarTablaVacia();
    }

    /* ENVÍO AJAX */

    async function enviarFormulario(formulario) {

        const boton = formulario.querySelector('[type="submit"]');

        if (!boton || boton.disabled) return;

        const textoOriginal = boton.innerHTML;

        boton.disabled = true;

        boton.innerHTML = `
            <span class="spinner-border spinner-border-sm"></span>
        `;

        try {

            const respuesta = await fetch(formulario.action, {

                method: 'POST',

                body: new FormData(formulario),

                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }

            });

            const tipoContenido = respuesta.headers.get('content-type') || '';

            if (!tipoContenido.includes('application/json')) {

                throw new Error(
                    'El servidor no devolvió JSON. Comprueba la sesión y los errores de PHP.'
                );
            }

            const resultado = await respuesta.json();

            if (!respuesta.ok || resultado.exito !== true) {

                mostrarToast(
                    resultado.mensaje || 'No fue posible completar la operación.',
                    'error'
                );

                return;
            }

            const datos = resultado.datos;

            /* REGISTRAR */

            if (formulario === formRegistrar) {

                actualizarFila(datos, true);

                formRegistrar.reset();

                bootstrap.Modal
                    .getOrCreateInstance(modalRegistrar)
                    .hide();

            }

            /* EDITAR */

            else if (formulario === formEditar) {

                actualizarFila(datos, false);

                bootstrap.Modal
                    .getOrCreateInstance(modalEditar)
                    .hide();

            }

            /* ACTIVAR Y DESACTIVAR */

            else if (formulario.classList.contains('form-cambiar-estado')) {

                const fila = formulario.closest('tr');

                const botonEditar = fila?.querySelector(
                    '.btn-editar-beneficiario'
                );

                if (botonEditar) {

                    const beneficiario = {

                        id_beneficiario: datos.id_beneficiario,

                        tipo_beneficiario: botonEditar.dataset.tipo,

                        nombre: botonEditar.dataset.nombre,

                        apellido: botonEditar.dataset.apellido,

                        correo: botonEditar.dataset.correo,

                        telefono: botonEditar.dataset.telefono,

                        estado: datos.estado

                    };

                    actualizarFila(beneficiario, false);
                }
            }

            actualizarContadores(datos.resumen);

            mostrarToast(resultado.mensaje, 'success');

        } catch (error) {

            console.error('Error en beneficiarios:', error);

            mostrarToast(
                error.message || 'Error de conexión con el servidor.',
                'error'
            );

        } finally {

            boton.disabled = false;
            boton.innerHTML = textoOriginal;
        }
    }

    /* CONFIRMACIÓN PERSONALIZADA */

    function confirmarCambioEstado() {
        return window.rsConfirm(
            'Se actualizará el estado de este beneficiario.',
            {
                title: '¿Cambiar estado?',
                confirmText: 'Confirmar'
            }
        );
    }

    /* REGISTRAR */

    formRegistrar.addEventListener('submit', function (evento) {

        evento.preventDefault();

        if (validarFormulario(formRegistrar)) {

            enviarFormulario(formRegistrar);
        }

    });

    /* EDITAR */

    formEditar.addEventListener('submit', function (evento) {

        evento.preventDefault();

        if (validarFormulario(formEditar)) {

            enviarFormulario(formEditar);
        }

    });

    /* ACTIVAR / DESACTIVAR */

    tabla.addEventListener('submit', async function (evento) {

        const formulario = evento.target.closest('.form-cambiar-estado');

        if (!formulario) return;

        evento.preventDefault();

        if (!formulario.querySelector('[name="estado"]')) {

            mostrarToast('No se pudo identificar el nuevo estado.', 'error');

            return;
        }

        const confirmar = await confirmarCambioEstado();

        if (confirmar) {

            enviarFormulario(formulario);
        }

    });

    /* ABRIR MODAL DE EDICIÓN */

    tabla.addEventListener('click', function (evento) {

        const boton = evento.target.closest('.btn-editar-beneficiario');

        if (!boton) return;

        document.getElementById('editar_id_beneficiario').value = boton.dataset.id;

        document.getElementById('editar_tipo_beneficiario').value = boton.dataset.tipo;

        document.getElementById('editar_nombre').value = boton.dataset.nombre;

        document.getElementById('editar_apellido').value = boton.dataset.apellido;

        document.getElementById('editar_correo').value = boton.dataset.correo;

        document.getElementById('editar_telefono').value = boton.dataset.telefono;

        document.getElementById('editar_estado').value = boton.dataset.estado;

    });

    /* LIMPIAR MODAL DE REGISTRO */

    modalRegistrar.addEventListener('hidden.bs.modal', function () {

        formRegistrar.reset();

    });

    /* BUSCADOR AUTOMÁTICO */

    let temporizadorBusqueda = null;

    async function buscarAutomaticamente() {

        const parametros = new URLSearchParams();

        parametros.set('buscar', inputBuscar.value.trim());

        parametros.set('estado', filtroEstado.value);

        const url = `beneficiarios.php?${parametros.toString()}`;

        try {

            const respuesta = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!respuesta.ok) {
                throw new Error('No fue posible consultar los beneficiarios.');
            }

            const html = await respuesta.text();

            const documento = new DOMParser().parseFromString(html, 'text/html');

            const nuevaTabla = documento.querySelector('#tablaBeneficiarios');

            const nuevoContador = documento.querySelector('.contador-empleados');

            if (!nuevaTabla) {
                throw new Error('No se encontró la tabla de resultados.');
            }

            tabla.innerHTML = nuevaTabla.innerHTML;

            if (contadorTabla && nuevoContador) {
                contadorTabla.innerHTML = nuevoContador.innerHTML;
            }

            const nuevaUrl = new URL(window.location.href);

            nuevaUrl.searchParams.set('buscar', inputBuscar.value.trim());

            nuevaUrl.searchParams.set('estado', filtroEstado.value);

            window.history.replaceState({}, '', nuevaUrl);

        } catch (error) {

            console.error('Error en búsqueda:', error);

            mostrarToast('No fue posible actualizar los resultados.', 'error');
        }
    }

    if (inputBuscar && filtroEstado) {

        inputBuscar.addEventListener('input', function () {

            clearTimeout(temporizadorBusqueda);

            temporizadorBusqueda = setTimeout(
                buscarAutomaticamente,
                350
            );

        });

        filtroEstado.addEventListener('change', function () {

            clearTimeout(temporizadorBusqueda);

            buscarAutomaticamente();

        });

    }

    /* EVITAR RECARGA AL APLICAR FILTROS */

    if (formFiltros) {

        formFiltros.addEventListener('submit', function (evento) {

            evento.preventDefault();

            clearTimeout(temporizadorBusqueda);

            buscarAutomaticamente();

        });
    }

});
