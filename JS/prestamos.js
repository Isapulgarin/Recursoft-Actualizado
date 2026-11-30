
document.addEventListener('DOMContentLoaded', function () {

    /* =====================================================
       ELEMENTOS DEL DOM
    ===================================================== */

    const modalPrestamo = document.getElementById('modalPrestamo');
    const formulario = modalPrestamo?.querySelector('form');

    const selectorReceptor = document.getElementById('id_beneficiario');
    const selectorRecurso = document.getElementById('id_recurso');

    const cantidad = document.getElementById('cantidad');

    const fechaSolicitud = document.getElementById('fecha_solicitud');
    const fechaEntrega = document.getElementById('fecha_entrega');
    const fechaDevolucion = document.getElementById('fecha_devolucion_programada');
    const fechaDevolucionReal = document.getElementById('fecha_devolucion_real');

    const grupoEstado = document.getElementById('grupoEstadoPrestamo');
    const grupoFechaReal = document.getElementById('grupoFechaReal');
    const grupoEstadoDevolucion = document.getElementById('grupoEstadoDevolucion');
    const grupoObservacionesDevolucion = document.getElementById('grupoObservacionesDevolucion');

    const botonGuardar = formulario?.querySelector('button[type="submit"]');

    /* =====================================================
       DATOS DE BENEFICIARIOS
    ===================================================== */

 const usuariosRecursoft = window.usuariosRecursoft || [];
    /* =====================================================
       MOSTRAR INFORMACIÓN DEL BENEFICIARIO
    ===================================================== */

    function mostrarDatosReceptor(idBeneficiario) {

        const usuario = usuariosRecursoft.find(
            u => String(u.id_beneficiario) === String(idBeneficiario)
        );

        document.getElementById('receptorTipo').value =
            usuario?.tipo_beneficiario || '';

        document.getElementById('receptorCorreo').value =
            usuario?.correo || '';

        document.getElementById('receptorTelefono').value =
            usuario?.telefono || '';

        document.getElementById('receptorEstado').value =
            usuario?.estado || '';
    }

    selectorReceptor?.addEventListener('change', function () {
        mostrarDatosReceptor(this.value);
    });

    /* =====================================================
       FECHA LOCAL
    ===================================================== */

    function obtenerFechaLocal() {

        const hoy = new Date();

        return new Date(
            hoy.getTime() - hoy.getTimezoneOffset() * 60000
        ).toISOString().slice(0, 10);
    }

    /* =====================================================
       MOSTRAR NOTIFICACIONES
    ===================================================== */

    function mostrarToast(mensaje, tipo = 'info') {
        window.rsToast(mensaje, tipo);
    }

    /* =====================================================
       PREPARAR NUEVO PRÉSTAMO
    ===================================================== */

    window.prepararNuevoPrestamo = function () {

        formulario.reset();

        document.getElementById('tituloModalPrestamo').textContent =
            'Registrar préstamo';

        document.getElementById('accionPrestamo').value = 'guardar';
        document.getElementById('id_prestamo').value = '';

        selectorReceptor.value = '';
        mostrarDatosReceptor('');

        selectorRecurso.value = '';

        cantidad.value = 1;

        const fechaLocal = obtenerFechaLocal();

        fechaSolicitud.value = fechaLocal;
        fechaEntrega.value = fechaLocal;
        fechaDevolucion.value = '';

        fechaDevolucionReal.value = '';

        document.getElementById('estado_recurso_entrega').value = '';
        document.getElementById('estado_recurso_devolucion').value = '';

        document.getElementById('observaciones').value = '';
        document.getElementById('observaciones_devolucion').value = '';

        document.getElementById('estado').value = 'Activo';

        grupoEstado.style.display = 'none';
        grupoFechaReal.style.display = 'none';
        grupoEstadoDevolucion.style.display = 'none';
        grupoObservacionesDevolucion.style.display = 'none';

        formulario.classList.remove('was-validated');
    };

    /* =====================================================
       EDITAR PRÉSTAMO
    ===================================================== */

    window.editarPrestamo = function (p) {

        prepararNuevoPrestamo();

        document.getElementById('tituloModalPrestamo').textContent =
            'Editar préstamo';

        document.getElementById('accionPrestamo').value = 'editar';
        document.getElementById('id_prestamo').value = p.id_prestamo;

        selectorReceptor.value = p.id_beneficiario || '';

        mostrarDatosReceptor(p.id_beneficiario);

        selectorRecurso.value = p.id_recurso || '';

        cantidad.value = p.cantidad || 1;

        fechaSolicitud.value = p.fecha_solicitud || '';
        fechaEntrega.value = p.fecha_entrega || '';
        fechaDevolucion.value = p.fecha_devolucion_programada || '';
        fechaDevolucionReal.value = p.fecha_devolucion_real || '';

        document.getElementById('estado').value = p.estado || 'Activo';

        document.getElementById('estado_recurso_entrega').value =
            p.estado_recurso_entrega || '';

        document.getElementById('estado_recurso_devolucion').value =
            p.estado_recurso_devolucion || '';

        document.getElementById('observaciones').value =
            p.observaciones || '';

        document.getElementById('observaciones_devolucion').value =
            p.observaciones_devolucion || '';

        grupoEstado.style.display = 'block';
        grupoFechaReal.style.display = 'block';
        grupoEstadoDevolucion.style.display = 'block';
        grupoObservacionesDevolucion.style.display = 'block';

        bootstrap.Modal.getOrCreateInstance(modalPrestamo).show();
    };

    /* =====================================================
       VALIDAR DISPONIBILIDAD DEL RECURSO
    ===================================================== */

    selectorRecurso?.addEventListener('change', function () {

        const opcion = this.options[this.selectedIndex];

        if (!opcion || !opcion.value) {
            cantidad.removeAttribute('max');
            return;
        }

        const disponibles = parseInt(opcion.dataset.disponible || 0);

        cantidad.max = disponibles;

        if (disponibles <= 0) {
            mostrarToast(
                'Este recurso no tiene unidades disponibles.',
                'warning'
            );
        }

        if (parseInt(cantidad.value) > disponibles) {
            cantidad.value = disponibles > 0 ? disponibles : 1;
        }
    });

    cantidad?.addEventListener('input', function () {

        const opcion = selectorRecurso.options[selectorRecurso.selectedIndex];

        if (!opcion || !opcion.value) return;

        const disponibles = parseInt(opcion.dataset.disponible || 0);

        if (parseInt(this.value) > disponibles) {
            this.value = disponibles;
            mostrarToast(
                `Solo hay ${disponibles} unidades disponibles.`,
                'warning'
            );
        }

        if (parseInt(this.value) < 1) {
            this.value = 1;
        }
    });

    /* =====================================================
       VALIDAR FECHAS
    ===================================================== */

    fechaEntrega?.addEventListener('change', function () {

        fechaDevolucion.min = this.value;

        if (fechaDevolucion.value && fechaDevolucion.value < this.value) {
            fechaDevolucion.value = '';
        }
    });

    fechaSolicitud?.addEventListener('change', function () {

        fechaEntrega.min = this.value;

        if (fechaEntrega.value && fechaEntrega.value < this.value) {
            fechaEntrega.value = this.value;
        }
    });

    fechaDevolucion?.addEventListener('change', function () {

        if (fechaEntrega.value && this.value < fechaEntrega.value) {
            mostrarToast(
                'La devolución programada no puede ser anterior a la entrega.',
                'warning'
            );

            this.value = '';
        }
    });

    fechaDevolucionReal?.addEventListener('change', function () {

        if (fechaDevolucion.value && this.value < fechaEntrega.value) {
            mostrarToast(
                'La fecha de devolución real no puede ser anterior a la entrega.',
                'warning'
            );

            this.value = '';
        }
    });

    /* =====================================================
       VALIDACIÓN DEL FORMULARIO
    ===================================================== */

    formulario?.addEventListener('submit', function (e) {

        const idReceptor = selectorReceptor.value;
        const idRecurso = selectorRecurso.value;

        const opcionRecurso = selectorRecurso.options[
            selectorRecurso.selectedIndex
        ];

        const unidadesDisponibles = parseInt(
            opcionRecurso?.dataset.disponible || 0
        );

        const unidadesSolicitadas = parseInt(cantidad.value || 0);

        if (!idReceptor) {
            e.preventDefault();
            mostrarToast('Selecciona la persona que recibirá el recurso.', 'warning');
            selectorReceptor.focus();
            return;
        }

        if (!idRecurso) {
            e.preventDefault();
            mostrarToast('Selecciona el recurso del préstamo.', 'warning');
            selectorRecurso.focus();
            return;
        }

        if (unidadesSolicitadas < 1) {
            e.preventDefault();
            mostrarToast('La cantidad debe ser como mínimo 1.', 'warning');
            cantidad.focus();
            return;
        }

        if (
            document.getElementById('accionPrestamo').value === 'guardar' &&
            unidadesSolicitadas > unidadesDisponibles
        ) {
            e.preventDefault();
            mostrarToast(
                `No hay suficientes unidades. Disponibles: ${unidadesDisponibles}.`,
                'warning'
            );
            cantidad.focus();
            return;
        }

        if (
            fechaSolicitud.value &&
            fechaEntrega.value &&
            fechaEntrega.value < fechaSolicitud.value
        ) {
            e.preventDefault();
            mostrarToast(
                'La fecha de entrega no puede ser anterior a la solicitud.',
                'warning'
            );
            fechaEntrega.focus();
            return;
        }

        if (
            fechaEntrega.value &&
            fechaDevolucion.value &&
            fechaDevolucion.value < fechaEntrega.value
        ) {
            e.preventDefault();
            mostrarToast(
                'La devolución programada debe ser posterior o igual a la entrega.',
                'warning'
            );
            fechaDevolucion.focus();
            return;
        }

        if (
            fechaDevolucionReal.value &&
            fechaEntrega.value &&
            fechaDevolucionReal.value < fechaEntrega.value
        ) {
            e.preventDefault();
            mostrarToast(
                'La devolución real no puede ser anterior a la entrega.',
                'warning'
            );
            fechaDevolucionReal.focus();
            return;
        }

        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();

            this.classList.add('was-validated');

            mostrarToast(
                'Completa correctamente los campos obligatorios.',
                'warning'
            );

            return;
        }

        if (botonGuardar) {
            botonGuardar.disabled = true;
            botonGuardar.innerHTML =
                '<span class="spinner-border spinner-border-sm"></span> Guardando...';
        }
    });

    /* =====================================================
       LIMPIAR MODAL AL CERRAR
    ===================================================== */

    modalPrestamo?.addEventListener('hidden.bs.modal', function () {

        formulario.reset();

        formulario.classList.remove('was-validated');

        mostrarDatosReceptor('');

        grupoEstado.style.display = 'none';
        grupoFechaReal.style.display = 'none';
        grupoEstadoDevolucion.style.display = 'none';
        grupoObservacionesDevolucion.style.display = 'none';

        if (botonGuardar) {
            botonGuardar.disabled = false;
            botonGuardar.innerHTML =
                '<i class="bi bi-save"></i> Guardar préstamo';
        }
    });

});
/* =====================================================
   PREPARAR MODAL AL ABRIR
===================================================== */

modalPrestamo?.addEventListener('show.bs.modal', function () {

    if (document.getElementById('accionPrestamo').value !== 'editar') {
        window.prepararNuevoPrestamo();
    }

});
