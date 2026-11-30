
document.addEventListener('DOMContentLoaded', () => {
    const formulario = document.getElementById('formRecurso');
    const modalElemento = document.getElementById('modalRecurso');

    if (!formulario) {
        console.error('No se encontró el formulario de recursos.');
        return;
    }

    const campoAccion = document.getElementById('accionRecurso');
    const campoId = formulario.querySelector('[name="id_recurso"]');

    const estadosValidos = ['Bueno', 'Regular', 'Dañado'];

    const disponibilidadesValidas = [
        'Disponible',
        'Prestado',
        'Mantenimiento',
        'Fuera de servicio'
    ];

    // Validar antes de enviar el formulario
    formulario.addEventListener('submit', (event) => {
        // Indicar exactamente qué campos faltan
        const obligatorios = [
            ['codigo_interno', 'Código interno'],
            ['nombre_recurso', 'Nombre del recurso'],
            ['id_categoria', 'Categoría'],
            ['estado', 'Estado físico'],
            ['disponibilidad', 'Disponibilidad'],
            ['stock_total', 'Stock total']
        ];
        const faltantes = [];
        obligatorios.forEach(([nombre, etiqueta]) => {
            const campo = formulario.querySelector(`[name="${nombre}"]`);
            if (!campo) return;
            const vacio = !String(campo.value).trim() || (nombre === 'id_categoria' && campo.value === '0');
            campo.classList.toggle('is-invalid', vacio);
            if (vacio) faltantes.push(etiqueta);
        });
        if (faltantes.length) {
            event.preventDefault();
            window.rsToast('Falta completar: ' + faltantes.join(', ') + '.', 'error');
            return;
        }

        const estado = formulario.querySelector('[name="estado"]')?.value;
        const disponibilidad =
            formulario.querySelector('[name="disponibilidad"]')?.value;

        if (!estadosValidos.includes(estado)) {
            event.preventDefault();
            window.rsToast('Selecciona un estado físico válido.', 'error');
            return;
        }

        if (!disponibilidadesValidas.includes(disponibilidad)) {
            event.preventDefault();
            window.rsToast('Selecciona una disponibilidad válida.', 'error');
            return;
        }

        if (
            estado === 'Dañado' &&
            ['Disponible', 'Prestado'].includes(disponibilidad)
        ) {
            event.preventDefault();
            window.rsToast(
                'Un recurso dañado no puede estar disponible ni prestado.',
                'error'
            );
            return;
        }

        const botonEnviar = formulario.querySelector(
            'button[type="submit"], input[type="submit"]'
        );

        if (botonEnviar) {
            botonEnviar.disabled = true;
            botonEnviar.textContent = 'Guardando...';
        }
    });

    // Preparar el formulario para editar
    document.querySelectorAll('.btnEditarRecurso').forEach((boton) => {
        boton.addEventListener('click', () => {
            const datos = boton.dataset;

            const asignaciones = {
                id_recurso: datos.id,
                codigo_interno: datos.codigo,
                nombre_recurso: datos.nombre,
                id_categoria: datos.categoria,
                descripcion: datos.descripcion,
                serial: datos.serial,
                marca: datos.marca,
                modelo: datos.modelo,
                estado: datos.estado,
                disponibilidad: datos.disponibilidad,
                fecha_adquisicion: datos.fecha
            };

            Object.entries(asignaciones).forEach(([campo, valor]) => {
                const elemento = formulario.elements[campo];

                if (elemento) {
                    elemento.value = valor ?? '';
                }
            });

            if (campoAccion) {
                campoAccion.value = 'actualizar';
            }

            const titulo = modalElemento?.querySelector('.modal-title');

            if (titulo) {
                titulo.textContent = 'Editar recurso';
            }
        });
    });

    // Preparar formulario para un nuevo registro
    document.querySelectorAll('[data-bs-target="#modalRecurso"]').forEach(
        (boton) => {
            boton.addEventListener('click', () => {
                if (boton.classList.contains('btnEditarRecurso')) {
                    return;
                }

                formulario.reset();

                if (campoAccion) {
                    campoAccion.value = 'guardar';
                }

                if (campoId) {
                    campoId.value = '';
                }

                const titulo = modalElemento?.querySelector('.modal-title');

                if (titulo) {
                    titulo.textContent = 'Registrar recurso';
                }
            });
        }
    );

    // Evitar que el modal conserve datos después de cerrarse
    modalElemento?.addEventListener('hidden.bs.modal', () => {
        formulario.reset();

        if (campoAccion) {
            campoAccion.value = 'guardar';
        }

        if (campoId) {
            campoId.value = '';
        }
    });
});
